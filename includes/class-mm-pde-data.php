<?php
/**
 * Build WP_Query args and extract row data from posts.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Data
 */
class MM_PDE_Data {

	/**
	 * Whitelisted request parameters for list-table filters.
	 *
	 * @var string[]
	 */
	private static $allowed_params = array(
		'tag',
		'category_name',
		'author',
		'post_type',
		's',
		'post_status',
		'm',
	);

	/**
	 * Build WP_Query arguments from a sanitized request array.
	 *
	 * @param array $request Request data (typically $_POST).
	 * @return array
	 */
	public static function build_query_args_from_request( $request ) {
		$args = array(
			'posts_per_page' => -1,
			'post_type'      => 'post',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);

		if ( ! is_array( $request ) ) {
			$request = array();
		}

		foreach ( self::$allowed_params as $param ) {
			if ( ! isset( $request[ $param ] ) || '' === $request[ $param ] ) {
				continue;
			}

			switch ( $param ) {
				case 'tag':
					$args['tag'] = sanitize_text_field( wp_unslash( $request['tag'] ) );
					break;

				case 'category_name':
					$args['category_name'] = sanitize_text_field( wp_unslash( $request['category_name'] ) );
					break;

				case 'author':
					$args['author'] = absint( $request['author'] );
					break;

				case 'post_type':
					$post_type = sanitize_key( wp_unslash( $request['post_type'] ) );
					if ( self::is_allowed_post_type( $post_type ) ) {
						$args['post_type'] = $post_type;
					}
					break;

				case 's':
					$args['s'] = sanitize_text_field( wp_unslash( $request['s'] ) );
					break;

				case 'post_status':
					$status = sanitize_key( wp_unslash( $request['post_status'] ) );
					if ( self::is_allowed_post_status( $status ) ) {
						$args['post_status'] = $status;
					}
					break;

				case 'm':
					self::apply_date_filter( $args, sanitize_text_field( wp_unslash( $request['m'] ) ) );
					break;
			}
		}

		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}

		if ( ! isset( $args['post_status'] ) ) {
			$args['post_status'] = array_keys(
				get_post_stati( array( 'show_in_admin_all_list' => true ), 'names' )
			);
		}

		return $args;
	}

	/**
	 * Parse the `m` date filter used by the posts list table.
	 *
	 * @param array  $args Query args (passed by reference).
	 * @param string $m    Date string (YYYY, YYYYMM, or YYYYMMDD).
	 */
	private static function apply_date_filter( array &$args, $m ) {
		$m = preg_replace( '/[^0-9]/', '', $m );

		if ( strlen( $m ) >= 4 ) {
			$args['year'] = (int) substr( $m, 0, 4 );
		}
		if ( strlen( $m ) >= 6 ) {
			$args['monthnum'] = (int) substr( $m, 4, 2 );
		}
		if ( strlen( $m ) >= 8 ) {
			$args['day'] = (int) substr( $m, 6, 2 );
		}
	}

	/**
	 * Check whether a post type is allowed for export.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	private static function is_allowed_post_type( $post_type ) {
		$allowed = get_post_types( array( 'show_ui' => true ), 'names' );
		return in_array( $post_type, $allowed, true );
	}

	/**
	 * Check whether a post status is visible in the admin list.
	 *
	 * @param string $status Post status slug.
	 * @return bool
	 */
	private static function is_allowed_post_status( $status ) {
		$stati = get_post_stati( array( 'show_in_admin_status_list' => true ), 'names' );
		return in_array( $status, $stati, true );
	}

	/**
	 * Extract exportable column values for a single post.
	 *
	 * @param WP_Post $post Post object.
	 * @return array<string, string>
	 */
	public static function get_row_data( $post ) {
		$settings          = MM_PDE_Settings::get_settings();
		$multi_separator   = $settings['multi_separator'];
		$categories        = wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) );
		$tags              = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );
		$author            = get_userdata( $post->post_author );
		$post_type_object  = get_post_type_object( $post->post_type );
		$status_object     = get_post_status_object( $post->post_status );

		return array(
			'title'     => self::clean_text( $post->post_title ),
			'permalink' => get_permalink( $post ),
			'post_id'   => (string) $post->ID,
			'category'  => self::clean_text( implode( $multi_separator, $categories ) ),
			'tags'      => self::clean_text( implode( $multi_separator, $tags ) ),
			'author'    => $author ? self::clean_text( $author->display_name ) : '',
			'date'      => get_the_date( '', $post ),
			'status'    => $status_object ? self::clean_text( $status_object->label ) : self::clean_text( $post->post_status ),
			'excerpt'   => self::clean_text( get_the_excerpt( $post ) ),
			'post_type' => $post_type_object ? self::clean_text( $post_type_object->labels->singular_name ) : self::clean_text( $post->post_type ),
		);
	}

	/**
	 * Strip tags and decode HTML entities for clipboard-safe plain text.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	public static function clean_text( $text ) {
		$text = wp_strip_all_tags( (string) $text );
		return html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
	}
}

<?php
/**
 * AJAX handlers for export actions.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Ajax
 */
class MM_PDE_Ajax {

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_mm_pde_export_all', array( $this, 'handle_export_all' ) );
		add_action( 'wp_ajax_mm_pde_export_selected', array( $this, 'handle_export_selected' ) );
	}

	/**
	 * Export all posts matching current list-table filters.
	 */
	public function handle_export_all() {
		check_ajax_referer( 'mm_pde_export_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'mm-post-data-exporter' ) ),
				403
			);
		}

		$filters    = isset( $_POST['filters'] ) ? wp_unslash( $_POST['filters'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$query_args = MM_PDE_Data::build_query_args_from_request( is_array( $filters ) ? $filters : array() );
		$query      = new WP_Query( $query_args );

		$rows = array();
		foreach ( $query->posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$rows[] = MM_PDE_Data::get_row_data( $post );
		}

		if ( empty( $rows ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No posts found.', 'mm-post-data-exporter' ) )
			);
		}

		$text   = MM_PDE_Formatter::format_rows( $rows );
		$format = MM_PDE_Settings::get_settings()['output_format'];

		wp_send_json_success(
			array(
				'text'   => $text,
				'count'  => count( $rows ),
				'format' => $format,
			)
		);
	}

	/**
	 * Export selected posts by ID.
	 */
	public function handle_export_selected() {
		check_ajax_referer( 'mm_pde_export_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Insufficient permissions.', 'mm-post-data-exporter' ) ),
				403
			);
		}

		$post_ids = isset( $_POST['post_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['post_ids'] ) ) : array();
		$post_ids = array_filter( $post_ids );

		if ( empty( $post_ids ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No posts selected.', 'mm-post-data-exporter' ) )
			);
		}

		$rows = array();
		foreach ( $post_ids as $post_id ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			$post = get_post( $post_id );
			if ( ! $post ) {
				continue;
			}

			$rows[] = MM_PDE_Data::get_row_data( $post );
		}

		if ( empty( $rows ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No accessible posts found.', 'mm-post-data-exporter' ) )
			);
		}

		$text   = MM_PDE_Formatter::format_rows( $rows );
		$format = MM_PDE_Settings::get_settings()['output_format'];

		wp_send_json_success(
			array(
				'text'   => $text,
				'count'  => count( $rows ),
				'format' => $format,
			)
		);
	}
}

<?php
/**
 * Plugin settings page and option handling.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Settings
 */
class MM_PDE_Settings {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'mm_pde_settings';

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'output_format'    => 'text',
			'columns'          => array( 'title', 'permalink', 'category', 'tags', 'author' ),
			'delimiter'        => 'pipe',
			'custom_delimiter' => '|',
			'include_header'   => false,
			'multi_separator'  => ',',
		);
	}

	/**
	 * Get merged settings with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$settings = get_option( self::OPTION_NAME, array() );
		return wp_parse_args( $settings, self::get_defaults() );
	}

	/**
	 * Register Settings API fields.
	 */
	public function register_settings() {
		register_setting(
			'mm_pde_settings_group',
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'mm_pde_main_section',
			__( 'Export Options', 'mm-post-data-exporter' ),
			array( $this, 'render_section_description' ),
			'mm-pde-settings'
		);

		add_settings_field(
			'mm_pde_output_format',
			__( 'Output Format', 'mm-post-data-exporter' ),
			array( $this, 'render_output_format_field' ),
			'mm-pde-settings',
			'mm_pde_main_section'
		);

		add_settings_field(
			'mm_pde_columns',
			__( 'Columns to Export', 'mm-post-data-exporter' ),
			array( $this, 'render_columns_field' ),
			'mm-pde-settings',
			'mm_pde_main_section'
		);

		add_settings_field(
			'mm_pde_delimiter',
			__( 'Delimiter', 'mm-post-data-exporter' ),
			array( $this, 'render_delimiter_field' ),
			'mm-pde-settings',
			'mm_pde_main_section'
		);

		add_settings_field(
			'mm_pde_include_header',
			__( 'Include Header Row', 'mm-post-data-exporter' ),
			array( $this, 'render_include_header_field' ),
			'mm-pde-settings',
			'mm_pde_main_section'
		);

		add_settings_field(
			'mm_pde_multi_separator',
			__( 'Multi-value Separator', 'mm-post-data-exporter' ),
			array( $this, 'render_multi_separator_field' ),
			'mm-pde-settings',
			'mm_pde_main_section'
		);
	}

	/**
	 * Add settings page under Settings menu.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Post Data Exporter', 'mm-post-data-exporter' ),
			__( 'Post Data Exporter', 'mm-post-data-exporter' ),
			'manage_options',
			'mm-pde-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$output           = array();
		$allowed_columns  = array( 'title', 'permalink', 'post_id', 'category', 'tags', 'author', 'date', 'status', 'excerpt', 'post_type' );
		$allowed_formats  = array( 'text', 'csv', 'md', 'html' );
		$allowed_delims   = array( 'pipe', 'comma', 'semicolon', 'tab', 'custom' );

		$output['columns'] = array_values(
			array_intersect(
				(array) ( $input['columns'] ?? array() ),
				$allowed_columns
			)
		);

		if ( empty( $output['columns'] ) ) {
			$output['columns'] = self::get_defaults()['columns'];
		}

		$output_format = sanitize_key( $input['output_format'] ?? 'text' );
		if ( ! in_array( $output_format, $allowed_formats, true ) ) {
			$output_format = 'text';
		}
		$output['output_format'] = $output_format;

		$delimiter = sanitize_key( $input['delimiter'] ?? 'pipe' );
		if ( ! in_array( $delimiter, $allowed_delims, true ) ) {
			$delimiter = 'pipe';
		}

		if ( 'custom' === $delimiter ) {
			$output['delimiter']        = 'custom';
			$output['custom_delimiter'] = sanitize_text_field( $input['custom_delimiter'] ?? '|' );
			if ( '' === $output['custom_delimiter'] ) {
				$output['custom_delimiter'] = '|';
			}
		} else {
			$output['delimiter'] = $delimiter;
		}

		$output['include_header']  = ! empty( $input['include_header'] );
		$output['multi_separator'] = sanitize_text_field( $input['multi_separator'] ?? ',' );

		if ( '' === $output['multi_separator'] ) {
			$output['multi_separator'] = ',';
		}

		return $output;
	}

	/**
	 * Available column definitions.
	 *
	 * @return array<string, string>
	 */
	private function get_column_options() {
		return array(
			'title'     => __( 'Title', 'mm-post-data-exporter' ),
			'permalink' => __( 'Permalink', 'mm-post-data-exporter' ),
			'post_id'   => __( 'Post ID', 'mm-post-data-exporter' ),
			'category'  => __( 'Category', 'mm-post-data-exporter' ),
			'tags'      => __( 'Tags', 'mm-post-data-exporter' ),
			'author'    => __( 'Author', 'mm-post-data-exporter' ),
			'date'      => __( 'Date', 'mm-post-data-exporter' ),
			'status'    => __( 'Status', 'mm-post-data-exporter' ),
			'excerpt'   => __( 'Excerpt', 'mm-post-data-exporter' ),
			'post_type' => __( 'Post Type', 'mm-post-data-exporter' ),
		);
	}

	/**
	 * Render section description.
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__( 'Configure output format, columns, and delimiter used when copying post data to the clipboard.', 'mm-post-data-exporter' ) . '</p>';
	}

	/**
	 * Render output format radio group.
	 */
	public function render_output_format_field() {
		$settings = self::get_settings();
		$current  = $settings['output_format'];
		$options  = array(
			'text' => __( 'Plain Text (delimited)', 'mm-post-data-exporter' ),
			'csv'  => __( 'CSV', 'mm-post-data-exporter' ),
			'md'   => __( 'Markdown', 'mm-post-data-exporter' ),
			'html' => __( 'HTML', 'mm-post-data-exporter' ),
		);

		foreach ( $options as $value => $label ) {
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="radio" name="%1$s[output_format]" value="%2$s" %3$s /> %4$s</label>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $value ),
				checked( $current, $value, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( $label )
			);
		}

		echo '<p class="description">' . esc_html__( 'CSV exports comma-separated values with quoted fields. Markdown and HTML export as tables. Plain Text uses the delimiter setting below.', 'mm-post-data-exporter' ) . '</p>';
	}

	/**
	 * Render columns checkbox group.
	 */
	public function render_columns_field() {
		$settings = self::get_settings();
		$selected = (array) $settings['columns'];

		foreach ( $this->get_column_options() as $key => $label ) {
			$checked = in_array( $key, $selected, true ) ? 'checked="checked"' : '';
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="%s[columns][]" value="%s" %s /> %s</label>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $key ),
				$checked, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( $label )
			);
		}
	}

	/**
	 * Render delimiter radio group.
	 */
	public function render_delimiter_field() {
		$settings  = self::get_settings();
		$current   = $settings['delimiter'];
		$custom    = $settings['custom_delimiter'];
		$options   = array(
			'pipe'      => __( 'Pipe (|)', 'mm-post-data-exporter' ),
			'comma'     => __( 'Comma (,)', 'mm-post-data-exporter' ),
			'semicolon' => __( 'Semicolon (;)', 'mm-post-data-exporter' ),
			'tab'       => __( 'Tab', 'mm-post-data-exporter' ),
			'custom'    => __( 'Custom', 'mm-post-data-exporter' ),
		);

		foreach ( $options as $value => $label ) {
			printf(
				'<label style="display:block;margin-bottom:4px;"><input type="radio" name="%1$s[delimiter]" value="%2$s" %3$s /> %4$s</label>',
				esc_attr( self::OPTION_NAME ),
				esc_attr( $value ),
				checked( $current, $value, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html( $label )
			);
		}

		printf(
			'<p><label for="mm-pde-custom-delimiter">%1$s</label><br /><input type="text" id="mm-pde-custom-delimiter" name="%2$s[custom_delimiter]" value="%3$s" class="regular-text" maxlength="10" /></p>',
			esc_html__( 'Custom delimiter value:', 'mm-post-data-exporter' ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $custom )
		);

		echo '<p class="description">' . esc_html__( 'Applies only when Output Format is Plain Text.', 'mm-post-data-exporter' ) . '</p>';
	}

	/**
	 * Render include header checkbox.
	 */
	public function render_include_header_field() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[include_header]" value="1" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_NAME ),
			checked( ! empty( $settings['include_header'] ), true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Include a header row with column names', 'mm-post-data-exporter' )
		);
	}

	/**
	 * Render multi-value separator field.
	 */
	public function render_multi_separator_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" name="%1$s[multi_separator]" value="%2$s" class="small-text" maxlength="5" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $settings['multi_separator'] )
		);
		echo '<p class="description">' . esc_html__( 'Separator used within a cell when a post has multiple categories or tags.', 'mm-post-data-exporter' ) . '</p>';
	}

	/**
	 * Render settings page markup.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'mm_pde_settings_group' );
				do_settings_sections( 'mm-pde-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}

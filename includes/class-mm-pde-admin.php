<?php
/**
 * Admin UI: export buttons and asset loading.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Admin
 */
class MM_PDE_Admin {

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'manage_posts_extra_tablenav', array( $this, 'render_export_buttons' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Render export buttons above the posts list table.
	 *
	 * @param string $which Table nav position (top or bottom).
	 */
	public function render_export_buttons( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base ) {
			return;
		}

		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		?>
		<div class="mm-pde-toolbar alignleft actions">
			<button type="button" class="button" id="mm-pde-export-all">
				<?php esc_html_e( 'Copy All to Clipboard', 'mm-post-data-exporter' ); ?>
			</button>
			<button type="button" class="button" id="mm-pde-export-selected">
				<?php esc_html_e( 'Copy Selected to Clipboard', 'mm-post-data-exporter' ); ?>
			</button>
			<span class="mm-pde-status" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles on edit.php only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'edit.php' !== $hook ) {
			return;
		}

		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_style(
			'mm-pde-admin',
			MM_PDE_URL . 'assets/css/admin-export.css',
			array(),
			MM_PDE_VERSION
		);

		wp_enqueue_script(
			'mm-pde-admin',
			MM_PDE_URL . 'assets/js/admin-export.js',
			array( 'jquery' ),
			MM_PDE_VERSION,
			true
		);

		wp_localize_script(
			'mm-pde-admin',
			'mmPdeData',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'mm_pde_export_nonce' ),
				'outputFormat' => MM_PDE_Settings::get_settings()['output_format'],
				'strings'      => array(
					'copied'   => __( 'Copied to clipboard!', 'mm-post-data-exporter' ),
					'empty'    => __( 'No posts selected.', 'mm-post-data-exporter' ),
					'noPosts'  => __( 'No posts found.', 'mm-post-data-exporter' ),
					'error'    => __( 'Export failed. Please try again.', 'mm-post-data-exporter' ),
					'copying'  => __( 'Copying…', 'mm-post-data-exporter' ),
				),
			)
		);
	}
}

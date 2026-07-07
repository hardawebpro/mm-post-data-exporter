<?php
/**
 * Register and orchestrate plugin hooks.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Loader
 */
class MM_PDE_Loader {

	/**
	 * Run the plugin.
	 */
	public function run() {
		$this->load_dependencies();
		$this->define_hooks();
	}

	/**
	 * Load required class files.
	 */
	private function load_dependencies() {
		require_once MM_PDE_PATH . 'includes/class-mm-pde-data.php';
		require_once MM_PDE_PATH . 'includes/class-mm-pde-formatter.php';
		require_once MM_PDE_PATH . 'includes/class-mm-pde-settings.php';
		require_once MM_PDE_PATH . 'includes/class-mm-pde-admin.php';
		require_once MM_PDE_PATH . 'includes/class-mm-pde-ajax.php';
	}

	/**
	 * Register WordPress hooks.
	 */
	private function define_hooks() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		$settings = new MM_PDE_Settings();
		$settings->register_hooks();

		$admin = new MM_PDE_Admin();
		$admin->register_hooks();

		$ajax = new MM_PDE_Ajax();
		$ajax->register_hooks();
	}

	/**
	 * Load plugin text domain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'mm-post-data-exporter',
			false,
			dirname( plugin_basename( MM_PDE_FILE ) ) . '/languages'
		);
	}
}

<?php
/**
 * Plugin Name:       MM Post Data Exporter
 * Plugin URI:        https://hardawebpro.com/plugins/mm-post-data-exporter
 * Description:       Export post title, permalink, and metadata directly to clipboard for faster internal link building.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            HardaWebPro
 * Author URI:        https://hardawebpro.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mm-post-data-exporter
 * Domain Path:       /languages
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MM_PDE_VERSION', '1.1.0' );
define( 'MM_PDE_FILE', __FILE__ );
define( 'MM_PDE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MM_PDE_URL', plugin_dir_url( __FILE__ ) );

require_once MM_PDE_PATH . 'includes/class-mm-pde-loader.php';

/**
 * Begins execution of the plugin.
 */
function mm_pde_run() {
	$loader = new MM_PDE_Loader();
	$loader->run();
}

mm_pde_run();

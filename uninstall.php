<?php
/**
 * Uninstall handler.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mm_pde_settings' );

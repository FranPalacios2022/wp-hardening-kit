<?php
/**
 * Remove the plugin option when the plugin is deleted.
 *
 * @package WPHK
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wphk_options' );

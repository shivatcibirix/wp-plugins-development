<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings.
 *
 * @package WP_Media_Toolkit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpmt_settings' );
// Name of the watermark backup folder. Watermarked images keep their backups and post meta (the path is stored per image).
delete_option( 'wpmt_backup_dir' );

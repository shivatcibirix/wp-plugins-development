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
delete_option( 'wpmt_backup_protected' );
delete_option( 'wpmt_backup_check' );
// Duplicate-image fingerprints (includes/duplicates.php): only a cache, made again by a new scan.
delete_post_meta_by_key( '_wpmt_hash' );
// Unused-images scan results (admin/unused.php). The "Keep" marks are the admin's own choices, but only mean something to this plugin.
delete_post_meta_by_key( '_wpmt_usage' );
delete_post_meta_by_key( '_wpmt_unused_bytes' );
delete_post_meta_by_key( '_wpmt_keep' );
// Leftover files scan results (admin/leftovers.php).
delete_option( 'wpmt_leftovers' );

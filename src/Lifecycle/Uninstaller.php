<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice\Lifecycle;

defined( 'ABSPATH' ) or exit;

/**
 * Uninstaller class.
 *
 * Cleans up plugin options when the plugin is deleted.
 *
 * @since 2.0.0
 */
class Uninstaller {

	/**
	 * Remove plugin data on uninstall.
	 *
	 * @return void
	 * @since 2.0.0
	 */
	public static function uninstall(): void {
		delete_option( 'old_post_notice_settings' );
		delete_option( 'old_post_notice_version' );
	}
}

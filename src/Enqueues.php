<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice;

defined( 'ABSPATH' ) or exit;

/**
 * Enqueues class.
 *
 * @since 2.0.0
 */
class Enqueues {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
	}

	/**
	 * Enqueue the admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 * @since 2.0.0
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( 'settings_page_old-post-notice' !== $hook ) {
			return;
		}

		$asset_file = OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'assets/admin.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => OLD_POST_NOTICE_PLUGIN_VERSION,
			);

		// WordPress components styles for the React admin UI.
		wp_enqueue_style( 'wp-components' );

		wp_enqueue_script(
			'old-post-notice-admin',
			OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.js',
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_set_script_translations(
			'old-post-notice-admin',
			'old-post-notice',
			OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'i18n/languages'
		);

		wp_enqueue_style(
			'old-post-notice-admin',
			OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.css',
			array( 'wp-components' ),
			$asset['version']
		);
	}

	/**
	 * Enqueue the public assets.
	 *
	 * @return void
	 * @since 2.0.0
	 */
	public function enqueue_public_assets(): void {

		if ( ! is_singular() ) {
			return;
		}

		$settings  = Settings::get_settings();
		$styling   = $settings['styling'];
		$post_type = get_post_type();

		if ( true !== $settings['enable'] || 'none' === $styling ) {
			return;
		}

		if ( ! is_string( $post_type ) || ! in_array( $post_type, $settings['post_types'], true ) ) {
			return;
		}

		$asset_file = OLD_POST_NOTICE_PLUGIN_DIR_PATH . 'assets/public.asset.php';
		$asset      = file_exists( $asset_file )
			? require $asset_file
			: array(
				'dependencies' => array(),
				'version'      => OLD_POST_NOTICE_PLUGIN_VERSION,
			);

		wp_enqueue_style(
			'old-post-notice-public',
			OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/public.css',
			array(),
			$asset['version']
		);
	}
}

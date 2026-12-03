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

		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_script(
			'old-post-notice-admin',
			OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.js',
			array_unique(
				array_merge(
					$asset['dependencies'],
					array(
						'jquery',
						'wp-color-picker',
					)
				)
			),
			$asset['version'],
			true
		);

		wp_enqueue_style(
			'old-post-notice-admin',
			OLD_POST_NOTICE_PLUGIN_DIR_URL . 'assets/admin.css',
			array(),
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
		$enable    = ( isset( $settings['enable'] ) ? $settings['enable'] : '0' );
		$styling   = $settings['styling'];
		$post_type = get_post_type();

		if ( '1' !== $enable || 'none' === $styling ) {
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

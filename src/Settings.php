<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice;

defined( 'ABSPATH' ) or exit;

/**
 * Settings class.
 *
 * @since 2.0.0
 */
class Settings {

	/**
	 * Option name for settings.
	 *
	 * @since 2.2.0
	 */
	const OPTION_NAME = 'old_post_notice_settings';

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . OLD_POST_NOTICE_PLUGIN_BASENAME, array( $this, 'settings_plugin_action_link' ) );
		add_filter( 'admin_footer_text', array( $this, 'filter_admin_footer_text' ) );
		add_filter( 'update_footer', array( $this, 'filter_update_footer' ), 11 );
	}

	/**
	 * Get default settings.
	 *
	 * @return array Default settings array.
	 * @since 2.0.0
	 */
	public static function get_default_settings(): array {
		return array(
			'enable'           => true,
			'notice'           => esc_html__( 'This [post_type] is old, the information may be outdated.', 'old-post-notice' ),
			'days'             => 365,
			'date'             => 'published',
			'position'         => 'before',
			'styling'          => 'default',
			'color_background' => '#0000ff',
			'color_text'       => '#ffffff',
			'post_types'       => array( 'post' ),
		);
	}

	/**
	 * Get settings with defaults applied and legacy values normalized.
	 *
	 * @return array Settings array with defaults applied.
	 * @since 2.0.0
	 */
	public static function get_settings(): array {
		$saved_settings = get_option( self::OPTION_NAME, array() );
		$defaults       = self::get_default_settings();

		if ( ! is_array( $saved_settings ) ) {
			$saved_settings = array();
		}

		$post_types = $defaults['post_types'];
		if ( isset( $saved_settings['post_types'] ) && is_array( $saved_settings['post_types'] ) && ! empty( $saved_settings['post_types'] ) ) {
			$post_types = array_values( $saved_settings['post_types'] );
		}

		$merged = array(
			// Missing enable means off; new installs set enable via defaults.
			'enable'           => array_key_exists( 'enable', $saved_settings ) ? $saved_settings['enable'] : false,
			'notice'           => isset( $saved_settings['notice'] ) ? $saved_settings['notice'] : $defaults['notice'],
			'days'             => isset( $saved_settings['days'] ) ? $saved_settings['days'] : $defaults['days'],
			'date'             => isset( $saved_settings['date'] ) ? $saved_settings['date'] : $defaults['date'],
			'position'         => isset( $saved_settings['position'] ) ? $saved_settings['position'] : $defaults['position'],
			'styling'          => isset( $saved_settings['styling'] ) ? $saved_settings['styling'] : $defaults['styling'],
			'color_background' => isset( $saved_settings['color_background'] ) ? $saved_settings['color_background'] : $defaults['color_background'],
			'color_text'       => isset( $saved_settings['color_text'] ) ? $saved_settings['color_text'] : $defaults['color_text'],
			'post_types'       => $post_types,
		);

		return self::normalize_settings( $merged );
	}

	/**
	 * Normalize stored settings to the current boolean and integer types.
	 *
	 * Existing installs may still have enable stored as '1'/'0' and days as a string.
	 *
	 * @param array $settings Settings array.
	 * @return array Normalized settings.
	 * @since 2.4.0
	 */
	public static function normalize_settings( array $settings ): array {
		$defaults = self::get_default_settings();

		$settings['enable'] = self::normalize_enable( $settings['enable'] ?? false );
		$settings['days']   = self::normalize_days( $settings['days'] ?? $defaults['days'] );

		$date             = isset( $settings['date'] ) ? (string) $settings['date'] : $defaults['date'];
		$settings['date'] = in_array( $date, array( 'published', 'modified' ), true ) ? $date : $defaults['date'];

		$position             = isset( $settings['position'] ) ? (string) $settings['position'] : $defaults['position'];
		$settings['position'] = in_array( $position, array( 'before', 'after' ), true ) ? $position : $defaults['position'];

		$styling             = isset( $settings['styling'] ) ? (string) $settings['styling'] : $defaults['styling'];
		$settings['styling'] = in_array( $styling, array( 'default', 'none' ), true ) ? $styling : $defaults['styling'];

		$settings['notice']           = isset( $settings['notice'] ) ? (string) $settings['notice'] : $defaults['notice'];
		$settings['color_background'] = isset( $settings['color_background'] ) ? (string) $settings['color_background'] : $defaults['color_background'];
		$settings['color_text']       = isset( $settings['color_text'] ) ? (string) $settings['color_text'] : $defaults['color_text'];

		if ( ! isset( $settings['post_types'] ) || ! is_array( $settings['post_types'] ) || empty( $settings['post_types'] ) ) {
			$settings['post_types'] = $defaults['post_types'];
		} else {
			$settings['post_types'] = array_values( $settings['post_types'] );
		}

		return $settings;
	}

	/**
	 * Normalize the enable setting to a boolean.
	 *
	 * @param mixed $value Stored enable value.
	 * @return bool
	 * @since 2.4.0
	 */
	public static function normalize_enable( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			return 1 === (int) $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return false;
	}

	/**
	 * Normalize the days setting to an integer within the allowed range.
	 *
	 * @param mixed $value Stored days value.
	 * @return int
	 * @since 2.4.0
	 */
	public static function normalize_days( $value ): int {
		$days = is_numeric( $value ) ? (int) $value : 365;

		if ( $days < 1 ) {
			return 1;
		}

		if ( $days > 36525 ) {
			return 36525;
		}

		return $days;
	}

	/**
	 * Get public post types that can display the notice.
	 *
	 * @return array Associative array of post type slug => singular label.
	 * @since 2.3.0
	 */
	public static function get_available_post_types(): array {
		$post_types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		$available = array();

		foreach ( $post_types as $post_type ) {
			if ( 'attachment' === $post_type->name ) {
				continue;
			}

			$available[ $post_type->name ] = $post_type->labels->singular_name;
		}

		return $available;
	}

	/**
	 * Get public post types formatted for the React settings UI.
	 *
	 * @return array<int, array{value:string,label:string}>
	 * @since 2.4.0
	 */
	public static function get_post_types_for_ui(): array {
		$available  = self::get_available_post_types();
		$post_types = array();

		foreach ( $available as $value => $label ) {
			$post_types[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}

		return $post_types;
	}

	/**
	 * Register the settings.
	 *
	 * @return void
	 * @since 2.0.0
	 */
	public function register_settings(): void {
		register_setting(
			'old-post-notice',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'type'              => 'array',
			)
		);
	}

	/**
	 * Sanitize the settings.
	 *
	 * @param mixed $settings The settings to sanitize.
	 * @return array Sanitized settings.
	 * @since 2.0.0
	 */
	public function sanitize_settings( $settings ): array {
		$defaults        = self::get_default_settings();
		$available_types = array_keys( self::get_available_post_types() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$notice   = isset( $settings['notice'] ) ? wp_kses_post( (string) $settings['notice'] ) : $defaults['notice'];
		$date     = isset( $settings['date'] ) ? sanitize_text_field( (string) $settings['date'] ) : $defaults['date'];
		$position = isset( $settings['position'] ) ? sanitize_text_field( (string) $settings['position'] ) : $defaults['position'];
		$styling  = isset( $settings['styling'] ) ? sanitize_text_field( (string) $settings['styling'] ) : $defaults['styling'];

		$color_background = isset( $settings['color_background'] ) ? sanitize_hex_color( (string) $settings['color_background'] ) : $defaults['color_background'];
		$color_text       = isset( $settings['color_text'] ) ? sanitize_hex_color( (string) $settings['color_text'] ) : $defaults['color_text'];

		if ( ! is_string( $color_background ) || '' === $color_background ) {
			$color_background = $defaults['color_background'];
		}

		if ( ! is_string( $color_text ) || '' === $color_text ) {
			$color_text = $defaults['color_text'];
		}

		$sanitized = array(
			'enable'           => self::normalize_enable( $settings['enable'] ?? false ),
			'notice'           => $notice,
			'days'             => self::normalize_days( $settings['days'] ?? $defaults['days'] ),
			'date'             => $date,
			'position'         => $position,
			'styling'          => $styling,
			'color_background' => $color_background,
			'color_text'       => $color_text,
			'post_types'       => self::sanitize_post_types( $settings['post_types'] ?? array( 'post' ), $available_types ),
		);

		return self::normalize_settings( $sanitized );
	}

	/**
	 * Sanitize selected post types.
	 *
	 * @param mixed $value           Submitted post types value.
	 * @param array $available_types Allowed post type slugs.
	 * @return array
	 * @since 2.3.0
	 */
	private static function sanitize_post_types( $value, array $available_types ): array {
		if ( ! is_array( $value ) ) {
			return array( 'post' );
		}

		$sanitized = array();

		foreach ( $value as $post_type ) {
			$post_type = sanitize_key( (string) $post_type );

			if ( in_array( $post_type, $available_types, true ) ) {
				$sanitized[] = $post_type;
			}
		}

		$sanitized = array_values( array_unique( $sanitized ) );

		if ( empty( $sanitized ) ) {
			return array( 'post' );
		}

		return $sanitized;
	}

	/**
	 * Add the settings page.
	 *
	 * @return void
	 * @since 2.0.0
	 */
	public function add_settings_page(): void {
		add_options_page(
			esc_html__( 'Old Post Notice Settings', 'old-post-notice' ),
			esc_html__( 'Old Post Notice', 'old-post-notice' ),
			'manage_options',
			'old-post-notice',
			array( $this, 'render_settings_page' ),
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 * @since 2.0.0
	 */
	public function render_settings_page(): void {
		?>
		<div id="old-post-notice-settings" class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<div id="old-post-notice-app"></div>
		</div>
		<?php
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links The plugin action links.
	 * @return array Plugin action links.
	 * @since 2.0.0
	 */
	public function settings_plugin_action_link( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( get_admin_url() . 'options-general.php?page=old-post-notice' ) . '">' . esc_html__( 'Settings', 'old-post-notice' ) . '</a>' );
		return $links;
	}

	/**
	 * Filter the admin footer text on the Old Post Notice settings page.
	 *
	 * @param string $text Default footer text.
	 * @return string
	 * @since 2.4.0
	 */
	public function filter_admin_footer_text( string $text ): string {
		$screen = get_current_screen();
		if ( ! $screen || 'settings_page_old-post-notice' !== $screen->id ) {
			return $text;
		}

		$review_url = 'https://wordpress.org/support/plugin/old-post-notice/reviews/?rate=5#new-post';

		return sprintf(
			/* translators: %1$s: opening link tag to WordPress.org reviews, %2$s: closing link tag */
			__( 'Like Old Post Notice? Leave a %1$s★★★★★%2$s review!', 'old-post-notice' ),
			'<a href="' . esc_url( $review_url ) . '" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
	}

	/**
	 * Filter the admin footer version text on the Old Post Notice settings page.
	 *
	 * @param string $text Default version text.
	 * @return string
	 * @since 2.4.0
	 */
	public function filter_update_footer( string $text ): string {
		$screen = get_current_screen();
		if ( ! $screen || 'settings_page_old-post-notice' !== $screen->id ) {
			return $text;
		}

		return sprintf(
			/* translators: %s: plugin version number */
			esc_html__( 'Old Post Notice %s', 'old-post-notice' ),
			esc_html( 'v' . OLD_POST_NOTICE_PLUGIN_VERSION )
		);
	}
}

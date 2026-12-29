<?php

declare( strict_types = 1 );

namespace OPN\OldPostNotice;

defined( 'ABSPATH' ) or exit;

/**
 * Notice class.
 *
 * @since 2.0.0
 */
class Notice {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		add_filter( 'the_content', array( $this, 'render_notice' ) );
	}

	/**
	 * Render the notice.
	 *
	 * @param string $content The content of the post.
	 * @return string The content of the post with the notice added.
	 * @since 2.0.0
	 */
	public function render_notice( string $content ): string {
		// Check if we should display the notice.
		if ( ! $this->should_display_notice() ) {
			return $content;
		}

		// Get the notice HTML.
		$notice_html = $this->get_notice();

		// If no notice HTML, return original content.
		if ( empty( $notice_html ) ) {
			return $content;
		}

		// Get position setting.
		$settings = Settings::get_settings();
		$position = $settings['position'];

		// Add notice to content based on position.
		if ( 'before' === $position ) {
			$content = $notice_html . $content;
		} else {
			$content = $content . $notice_html;
		}

		return $content;
	}

	/**
	 * Get the notice HTML markup.
	 *
	 * @return string The notice HTML.
	 * @since 2.0.0
	 */
	public function get_notice(): string {
		$settings = Settings::get_settings();

		// Check if notice should be displayed based on age.
		if ( ! self::is_post_old_enough( $settings ) ) {
			return '';
		}

		// Get the notice text with placeholder replacement.
		$notice_text = $this->get_notice_text( $settings );

		// Sanitize and format the notice text.
		$notice_text = wp_kses_post( wpautop( $notice_text ) );

		// Generate inline styles.
		$inline_styles = $this->get_inline_styles( $settings );

		// Build the notice HTML.
		$notice_html = '<div class="old-post-notice" role="note"' . ( '' !== $inline_styles ? ' ' . $inline_styles : '' ) . '>' . $notice_text . '</div>';

		return $notice_html;
	}

	/**
	 * Check if the notice should be displayed.
	 *
	 * @return bool True if notice should be displayed, false otherwise.
	 * @since 2.0.0
	 */
	private function should_display_notice(): bool {
		// Singular views cover posts, pages, and public custom post types.
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return false;
		}

		return self::current_post_can_show_notice();
	}

	/**
	 * Check whether the current post qualifies for the notice.
	 *
	 * Safe to call before the loop, including when deciding whether to load public CSS.
	 *
	 * @return bool True if the current post qualifies, false otherwise.
	 * @since 2.5.0
	 */
	public static function current_post_can_show_notice(): bool {
		$settings  = Settings::get_settings();
		$post_type = get_post_type();

		if ( ! is_string( $post_type ) || ! in_array( $post_type, $settings['post_types'], true ) ) {
			return false;
		}

		// Check if notice is enabled and has required settings.
		if ( true !== $settings['enable'] || empty( $settings['notice'] ) || empty( $settings['days'] ) ) {
			return false;
		}

		if ( ! self::is_post_old_enough( $settings ) ) {
			return false;
		}

		/**
		 * Filters whether the notice can be displayed on the current post.
		 *
		 * Runs after the plugin's own checks pass, including the age check.
		 * Return false to hide the notice, for example to limit it to certain categories.
		 *
		 * @since 2.5.0
		 *
		 * @param bool     $should_display Whether the notice can be displayed. Default true.
		 * @param \WP_Post $post           The current post.
		 * @param array    $settings       The plugin settings.
		 */
		return (bool) apply_filters( 'old_post_notice_should_display', true, get_post(), $settings );
	}

	/**
	 * Check if the post is old enough to show the notice.
	 *
	 * @param array $settings The plugin settings.
	 * @return bool True if post is old enough, false otherwise.
	 * @since 2.0.0
	 */
	private static function is_post_old_enough( array $settings ): bool {
		$date = ( 'modified' === $settings['date'] ) ? get_the_modified_date( 'Y-m-d' ) : get_the_date( 'Y-m-d' );

		// Return false if date is invalid or false.
		if ( false === $date || empty( $date ) ) {
			// get_the_modified_date() and get_the_date() can return false in certain circumstances (like when called outside the loop or when there's no post data).
			return false;
		}

		// Post dates are in the site timezone. Compare them there instead of with strtotime(), which uses UTC.
		$post_date = date_create_immutable( $date . ' 00:00:00', wp_timezone() );

		if ( false === $post_date ) {
			return false;
		}

		$cutoff = current_datetime()->modify( '-' . (int) $settings['days'] . ' days' );

		return $post_date < $cutoff;
	}

	/**
	 * Get the notice text with placeholder replacement.
	 *
	 * @param array $settings The plugin settings.
	 * @return string The notice text.
	 * @since 2.0.0
	 */
	private function get_notice_text( array $settings ): string {
		$notice         = $settings['notice'];
		$date_formatted = ( 'modified' === $settings['date'] ) ? get_the_modified_date() : get_the_date();

		$notice = str_replace( '[date]', (string) $date_formatted, $notice );
		$notice = str_replace( '[post_type]', $this->get_post_type_label(), $notice );

		return $notice;
	}

	/**
	 * Get the singular label for the current post type.
	 *
	 * Returned in lowercase so the default notice reads naturally
	 * (e.g. "This post is old" rather than "This Post is old").
	 *
	 * @return string Singular post type label in lowercase.
	 * @since 2.3.0
	 */
	private function get_post_type_label(): string {
		$post_type = get_post_type();

		if ( ! is_string( $post_type ) || '' === $post_type ) {
			return '';
		}

		$post_type_object = get_post_type_object( $post_type );

		if ( $post_type_object && isset( $post_type_object->labels->singular_name ) ) {
			return strtolower( (string) $post_type_object->labels->singular_name );
		}

		return strtolower( $post_type );
	}

	/**
	 * Get inline styles for the notice.
	 *
	 * @param array $settings The plugin settings.
	 * @return string The inline styles.
	 * @since 2.0.0
	 */
	private function get_inline_styles( array $settings ): string {
		$inline_styles = '';

		if ( 'none' !== $settings['styling'] && ( ! empty( $settings['color_background'] ) || ! empty( $settings['color_text'] ) ) ) {
			$inline_styles .= 'style="';
			$inline_styles .= ( ! empty( $settings['color_background'] ) ? 'background-color: ' . $settings['color_background'] . ';' : '' );
			$inline_styles .= ( ! empty( $settings['color_text'] ) ? 'color: ' . $settings['color_text'] . ';' : '' );
			$inline_styles .= '"';
		}

		return $inline_styles;
	}
}

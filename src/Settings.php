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
	}

	/**
	 * Get default settings.
	 *
	 * @return array Default settings array.
	 * @since 2.0.0
	 */
	public static function get_default_settings(): array {
		return array(
			'enable'           => '1',
			'notice'           => esc_html__( 'This [post_type] is old, the information may be outdated.', 'old-post-notice' ),
			'days'             => '365',
			'date'             => 'published',
			'position'         => 'before',
			'styling'          => 'default',
			'color_background' => '#0000ff',
			'color_text'       => '#ffffff',
			'post_types'       => array( 'post' ),
		);
	}

	/**
	 * Get settings with defaults applied.
	 *
	 * @return array Settings array with defaults applied.
	 * @since 2.0.0
	 */
	public static function get_settings(): array {
		$saved_settings = get_option( self::OPTION_NAME, array() );
		$defaults       = self::get_default_settings();

		$post_types = $defaults['post_types'];
		if ( isset( $saved_settings['post_types'] ) && is_array( $saved_settings['post_types'] ) && ! empty( $saved_settings['post_types'] ) ) {
			$post_types = array_values( $saved_settings['post_types'] );
		}

		return array(
			// Missing enable means off (unchecked checkbox is omitted on save); new installs set enable via defaults.
			'enable'           => isset( $saved_settings['enable'] ) ? $saved_settings['enable'] : '0',
			'notice'           => isset( $saved_settings['notice'] ) ? $saved_settings['notice'] : $defaults['notice'],
			'days'             => isset( $saved_settings['days'] ) ? $saved_settings['days'] : $defaults['days'],
			'date'             => isset( $saved_settings['date'] ) ? $saved_settings['date'] : $defaults['date'],
			'position'         => isset( $saved_settings['position'] ) ? $saved_settings['position'] : $defaults['position'],
			'styling'          => isset( $saved_settings['styling'] ) ? $saved_settings['styling'] : $defaults['styling'],
			'color_background' => isset( $saved_settings['color_background'] ) ? $saved_settings['color_background'] : $defaults['color_background'],
			'color_text'       => isset( $saved_settings['color_text'] ) ? $saved_settings['color_text'] : $defaults['color_text'],
			'post_types'       => $post_types,
		);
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

		add_settings_section(
			'old-post-notice-section',
			'',
			'__return_false',
			'old-post-notice'
		);

		$fields = array(
			array(
				'id'          => 'enable',
				'label'       => esc_html__( 'Enable', 'old-post-notice' ),
				'description' => esc_html__( 'Toggle the display of the old post notice.', 'old-post-notice' ),
				'type'        => 'checkbox',
			),
			array(
				'id'          => 'post_types',
				'label'       => esc_html__( 'Post types', 'old-post-notice' ),
				'description' => esc_html__( 'Choose which post types can show the notice. Posts are selected by default.', 'old-post-notice' ),
				'type'        => 'post_types',
			),
			array(
				'id'          => 'notice',
				'label'       => esc_html__( 'Notice', 'old-post-notice' ),
				'description' => sprintf(
					/* translators: 1: date placeholder, 2: post type placeholder. */
					esc_html__( 'Enter the message to display on old content. Use %1$s to insert the date and %2$s to insert the singular post type label (for example, Post or Page).', 'old-post-notice' ),
					'<code>[date]</code>',
					'<code>[post_type]</code>'
				),
				'type'        => 'textarea',
			),
			array(
				'id'          => 'days',
				'label'       => esc_html__( 'Days', 'old-post-notice' ),
				'description' => esc_html__( 'Set the number of days after which a post is considered old and the notice will appear.', 'old-post-notice' ),
				'type'        => 'number',
			),
			array(
				'id'          => 'date',
				'label'       => esc_html__( 'Date', 'old-post-notice' ),
				'description' => esc_html__( 'Choose whether to base the notice on the post\'s published or last modified date.', 'old-post-notice' ),
				'type'        => 'select',
				'options'     => array(
					'published' => esc_html__( 'Published date', 'old-post-notice' ),
					'modified'  => esc_html__( 'Modified date', 'old-post-notice' ),
				),
			),
			array(
				'id'          => 'position',
				'label'       => esc_html__( 'Position', 'old-post-notice' ),
				'description' => esc_html__( 'Select where the notice should appear within the post.', 'old-post-notice' ),
				'type'        => 'select',
				'options'     => array(
					'before' => esc_html__( 'Before the content', 'old-post-notice' ),
					'after'  => esc_html__( 'After the content', 'old-post-notice' ),
				),
			),
			array(
				'id'          => 'styling',
				'label'       => esc_html__( 'Styling', 'old-post-notice' ),
				// translators: %s: class name.
				'description' => sprintf( esc_html__( 'Select the styling type. The Default option applies basic styling using the colors defined below. Choose None to style the notice manually via CSS (targeting the %s class).', 'old-post-notice' ), '<code>old-post-notice</code>' ),
				'type'        => 'select',
				'options'     => array(
					'default' => esc_html__( 'Default', 'old-post-notice' ),
					'none'    => esc_html__( 'None', 'old-post-notice' ),
				),
			),
			array(
				'id'          => 'color_background',
				'label'       => esc_html__( 'Background color', 'old-post-notice' ),
				'description' => esc_html__( 'Background color of the notice (applies when using the Default styling option).', 'old-post-notice' ),
				'type'        => 'color',
			),
			array(
				'id'          => 'color_text',
				'label'       => esc_html__( 'Text color', 'old-post-notice' ),
				'description' => esc_html__( 'Text color of the notice (applies when using the Default styling option).', 'old-post-notice' ),
				'type'        => 'color',
			),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				$field['id'],
				$field['label'],
				array( $this, 'render_settings_field' ),
				'old-post-notice',
				'old-post-notice-section',
				array(
					'label_for' => $field['id'],
					'field'     => $field,
				)
			);
		}
	}

	/**
	 * Sanitize the settings.
	 *
	 * @param array $settings The settings to sanitize.
	 * @return array Sanitized settings.
	 * @since 2.0.0
	 */
	public function sanitize_settings( array $settings ): array {
		$sanitized_settings = array();
		$available_types    = array_keys( self::get_available_post_types() );

		foreach ( $settings as $key => $value ) {
			if ( 'notice' === $key ) {
				$sanitized_settings[ $key ] = wp_kses_post( $value );
			} elseif ( 'post_types' === $key ) {
				$sanitized_settings[ $key ] = self::sanitize_post_types( $value, $available_types );
			} else {
				$sanitized_settings[ $key ] = sanitize_text_field( $value );
			}
		}

		if ( ! isset( $sanitized_settings['post_types'] ) ) {
			$sanitized_settings['post_types'] = array( 'post' );
		}

		return $sanitized_settings;
	}

	/**
	 * Sanitize selected post types.
	 *
	 * @param mixed $value          Submitted post types value.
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
	 * Render the settings field.
	 *
	 * @param array $args The arguments for the field.
	 * @return void
	 * @since 2.0.0
	 */
	public function render_settings_field( array $args ): void {

		$field            = $args['field'];
		$settings         = get_option( self::OPTION_NAME );
		$show_description = false;

		if ( 'checkbox' === $field['type'] ) {

			?>

			<input type="checkbox" id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]" value="1"<?php echo isset( $settings[ $field['id'] ] ) ? ( checked( $settings[ $field['id'] ], 1, false ) ) : ( '' ); ?>>

			<?php

			$show_description = true;

		} elseif ( 'post_types' === $field['type'] ) {

			$selected_post_types  = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array( 'post' );
			$available_post_types = self::get_available_post_types();

			?>

			<fieldset id="<?php echo esc_attr( $field['id'] ); ?>" class="old-post-notice-post-types">
				<?php foreach ( $available_post_types as $post_type => $label ) { ?>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[post_types][]" value="<?php echo esc_attr( $post_type ); ?>"<?php checked( in_array( $post_type, $selected_post_types, true ) ); ?>>
						<?php echo esc_html( $label ); ?>
					</label>
				<?php } ?>
			</fieldset>

			<?php

			$show_description = true;

		} elseif ( 'color' === $field['type'] ) {

			?>

			<input type="text" id="<?php echo esc_attr( $field['id'] ); ?>" class="old-post-notice-color-picker" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo isset( $settings[ $field['id'] ] ) ? esc_attr( $settings[ $field['id'] ] ) : ''; ?>">

			<?php

			$show_description = true;

		} elseif ( 'number' === $field['type'] ) {

			?>

			<input type="number" id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo isset( $settings[ $field['id'] ] ) ? esc_attr( $settings[ $field['id'] ] ) : ''; ?>" min="1" step="1" max="36525">

			<?php

			$show_description = true;

		} elseif ( 'select' === $field['type'] ) {

			?>

			<select id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]">
				<?php
				foreach ( $field['options'] as $key => $option ) {
					?>
					<option value="<?php echo esc_html( $key ); ?>"<?php echo isset( $settings[ $field['id'] ] ) ? ( selected( $settings[ $field['id'] ], $key, false ) ) : ( '' ); ?>><?php echo esc_html( $option ); ?></option>
					<?php
				}
				?>
			</select>

			<?php

			$show_description = true;

		} elseif ( 'text' === $field['type'] ) {

			?>

			<input type="text" id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo isset( $settings[ $field['id'] ] ) ? esc_html( $settings[ $field['id'] ] ) : ''; ?>">

			<?php

			$show_description = true;

		} elseif ( 'textarea' === $field['type'] ) {

			?>

			<textarea id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $field['id'] ); ?>]"><?php echo isset( $settings[ $field['id'] ] ) ? esc_textarea( $settings[ $field['id'] ] ) : ''; ?></textarea>

			<?php

			$show_description = true;

		}

		if ( true === $show_description ) {

			?>

			<p class="description"><?php echo wp_kses_post( $field['description'] ); ?></p>

			<?php

		}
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
			<form action="options.php" method="post">
				<?php
				settings_fields( 'old-post-notice' );
				do_settings_sections( 'old-post-notice' );
				submit_button();
				?>
			</form>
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
}

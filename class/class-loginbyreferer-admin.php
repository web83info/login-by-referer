<?php
/**
 * LoginByReferer_Admin
 *
 * @package Login_By_Referer
 */

namespace LoginByReferer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class LoginByReferer_Admin {

	// Singleton trait.
	use Singleton;

	/**
	 * Constructor.
	 *
	 * @return void
	 */
	private function __construct() {
		// Plugin setting page.
		add_action( 'admin_menu', array( $this, 'register_option_page' ) );
		add_action( 'admin_init', array( $this, 'register_section_field' ) );

		// Register settings.
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Option page.
	 *
	 * @return void
	 */
	public function register_option_page() {
		add_options_page(
			'Login by Referer',
			'Login by Referer',
			'manage_options',
			LoginByReferer_Core::PLUGIN_PREFIX,
			array( $this, 'register_option_page_html' ),
		);
	}

	/**
	 * Option page HTML.
	 *
	 * @return void
	 */
	public function register_option_page_html() {
		echo '<div class="wrap">';
		echo '<h1>Login by Referer Setting</h1>';
		echo '<form method="post" action="options.php">';
		settings_fields( LoginByReferer_Core::PLUGIN_PREFIX . '-field' );
		do_settings_sections( LoginByReferer_Core::PLUGIN_PREFIX );
		submit_button();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Add section and field.
	 *
	 * @return void
	 */
	public function register_section_field() {
		// Add section 1.
		// ID, Title, Callback function, Setting page slug.
		add_settings_section(
			LoginByReferer_Core::PLUGIN_PREFIX . '-section1',
			__( 'Referer settings', 'login-by-referer' ),
			array( $this, 'register_section1_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX
		);
		// Add field 1-1 (Allowed Referer).
		// ID, Label, Callback function, Setting page slug, Section ID.
		add_settings_field(
			LoginByReferer_Core::PLUGIN_PREFIX . '_referer_allowed',
			__( 'Allowed referer', 'login-by-referer' ),
			array( $this, 'register_field_referer_allowed_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX,
			LoginByReferer_Core::PLUGIN_PREFIX . '-section1',
			array(
				'label_for' => LoginByReferer_Core::PLUGIN_PREFIX . '_referer_allowed',
			),
		);

		// Add section 2.
		add_settings_section(
			LoginByReferer_Core::PLUGIN_PREFIX . '-section2',
			__( 'User settings', 'login-by-referer' ),
			array( $this, 'register_section2_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX
		);
		// Add field 2-1 (User to login).
		add_settings_field(
			LoginByReferer_Core::PLUGIN_PREFIX . '_user_id',
			__( 'User to login', 'login-by-referer' ),
			array( $this, 'register_field_user_id_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX,
			LoginByReferer_Core::PLUGIN_PREFIX . '-section2',
			array(
				'label_for' => LoginByReferer_Core::PLUGIN_PREFIX . '_user_id',
			),
		);

		// Add section 3.
		add_settings_section(
			LoginByReferer_Core::PLUGIN_PREFIX . '-section3',
			__( 'Other settings', 'login-by-referer' ),
			array( $this, 'register_section3_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX
		);
		// Add field 3-1 (Init).
		add_settings_field(
			LoginByReferer_Core::PLUGIN_PREFIX . '_other_init',
			__( 'Initialize the settings', 'login-by-referer' ),
			array( $this, 'register_field_other_init_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX,
			LoginByReferer_Core::PLUGIN_PREFIX . '-section3',
			array(
				'label_for' => LoginByReferer_Core::PLUGIN_PREFIX . '_other_init',
			),
		);
		// Add field 3-2 (Uninstall).
		add_settings_field(
			LoginByReferer_Core::PLUGIN_PREFIX . '_other_uninstall',
			__( 'Delete the settings when uninstall', 'login-by-referer' ),
			array( $this, 'register_field_other_uninstall_html' ),
			LoginByReferer_Core::PLUGIN_PREFIX,
			LoginByReferer_Core::PLUGIN_PREFIX . '-section3',
			array(
				'label_for' => LoginByReferer_Core::PLUGIN_PREFIX . '_other_uninstall',
			),
		);
	}

	/**
	 * Section 1 HTML.
	 *
	 * @return void
	 */
	public function register_section1_html() {
		echo esc_html__( 'Setting about referer', 'login-by-referer' );
	}

	/**
	 * Field 1-1 HTML.
	 *
	 * @return void
	 */
	public function register_field_referer_allowed_html() {
		printf(
			'<textarea rows="8" cols="50" name="%s_referer_allowed" id="%s_referer_allowed">%s</textarea>',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_textarea( (string) get_option( LoginByReferer_Core::PLUGIN_PREFIX . '_referer_allowed' ) )
		);
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Enter one full URL per line including http:// or https:// (e.g., https://example.com/ or https://example.com/portal/). Lines without a valid http/https scheme are ignored.', 'login-by-referer' )
		);
	}

	/**
	 * Section 2 HTML.
	 *
	 * @return void
	 */
	public function register_section2_html() {
		echo esc_html__( 'Setting about user', 'login-by-referer' );
	}

	/**
	 * Field 2-1 HTML.
	 *
	 * @return void
	 */
	public function register_field_user_id_html() {
		$current_user_id = get_current_user_id();
		$saved_user_id   = absint( get_option( LoginByReferer_Core::PLUGIN_PREFIX . '_user_id' ) );

		if ( $saved_user_id > 0 ) {
			$saved_user = get_user_by( 'id', $saved_user_id );
			if ( $saved_user && ! LoginByReferer_Core::is_allowed_autologin_user( $saved_user ) ) {
				printf(
					'<div class="notice notice-warning inline"><p>%s</p></div>',
					esc_html__( 'The previously selected user has elevated privileges, so automatic login is currently disabled for security. Please select a low-privilege user (such as Subscriber).', 'login-by-referer' )
				);
			}
		}

		$users         = get_users();
		$allowed_users = array();
		foreach ( $users as $user ) {
			// Do not allow registering yourself or elevated-privilege users.
			if ( $current_user_id === (int) $user->ID ) {
				continue;
			}
			if ( ! LoginByReferer_Core::is_allowed_autologin_user( $user ) ) {
				continue;
			}
			$allowed_users[] = $user;
		}

		if ( empty( $allowed_users ) ) {
			printf(
				'<p class="description">%s</p>',
				esc_html__( 'No eligible low-privilege users found. Please create a read-only user account (such as Subscriber) for automatic login.', 'login-by-referer' )
			);
			return;
		}

		echo esc_html__( 'Login as the following low-privilege user (only read-only accounts such as Subscriber are shown).', 'login-by-referer' );
		echo '<ul>';
		foreach ( $allowed_users as $user ) {
			echo '<li>';
			printf(
				'<input type="radio" name="%s_user_id" id="%s_user_id_%s" value="%s" %s />',
				esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
				esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
				esc_attr( $user->ID ),
				esc_attr( $user->ID ),
				checked( $saved_user_id, (int) $user->ID, false )
			);
			printf(
				'<label for="%s_user_id_%s">%s (%s)</label>',
				esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
				esc_attr( $user->ID ),
				esc_html( $user->display_name ),
				esc_html( $user->user_login )
			);
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Section 3 HTML.
	 *
	 * @return void
	 */
	public function register_section3_html() {
		echo esc_html__( 'Other settings which are not included in the above', 'login-by-referer' );
	}

	/**
	 * Field 3-1 HTML.
	 *
	 * @return void
	 */
	public function register_field_other_init_html() {
		printf(
			'<input type="hidden" name="%s_other_init" value="0" />',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX )
		);
		printf(
			'<input type="checkbox" name="%s_other_init" id="%s_other_init" value="1" %s />',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			checked( get_option( LoginByReferer_Core::PLUGIN_PREFIX . '_other_init' ), '1', false )
		);
		printf(
			'<label for="%s_other_init">%s</label>',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_html__( 'Initialize all the settings to default values', 'login-by-referer' )
		);
	}

	/**
	 * Field 3-2 HTML.
	 *
	 * @return void
	 */
	public function register_field_other_uninstall_html() {
		printf(
			'<input type="hidden" name="%s_other_uninstall" value="0" />',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX )
		);
		printf(
			'<input type="checkbox" name="%s_other_uninstall" id="%s_other_uninstall" value="1" %s />',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			checked( get_option( LoginByReferer_Core::PLUGIN_PREFIX . '_other_uninstall' ), '1', false )
		);
		printf(
			'<label for="%s_other_uninstall">%s</label>',
			esc_attr( LoginByReferer_Core::PLUGIN_PREFIX ),
			esc_html__( 'Delete all the settings when this plugin is uninstalled', 'login-by-referer' )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			LoginByReferer_Core::PLUGIN_PREFIX . '-field',
			LoginByReferer_Core::PLUGIN_PREFIX . '_referer_allowed',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_referer_allowed' ),
			)
		);
		register_setting(
			LoginByReferer_Core::PLUGIN_PREFIX . '-field',
			LoginByReferer_Core::PLUGIN_PREFIX . '_user_id',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_user_id' ),
			)
		);
		register_setting(
			LoginByReferer_Core::PLUGIN_PREFIX . '-field',
			LoginByReferer_Core::PLUGIN_PREFIX . '_other_init',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			)
		);
		register_setting(
			LoginByReferer_Core::PLUGIN_PREFIX . '-field',
			LoginByReferer_Core::PLUGIN_PREFIX . '_other_uninstall',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			)
		);
	}

	/**
	 * Sanitize allowed referer URLs (one full http/https URL per line).
	 *
	 * @param mixed $value Raw input value.
	 * @return string
	 */
	public function sanitize_referer_allowed( $value ) {
		$raw           = str_replace( array( "\r\n", "\r", "\n" ), "\n", (string) $value );
		$lines         = explode( "\n", $raw );
		$clean_lines   = array();
		$invalid_count = 0;

		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			$parts  = wp_parse_url( $line );
			$scheme = is_array( $parts ) && ! empty( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';
			$host   = is_array( $parts ) && ! empty( $parts['host'] ) ? $parts['host'] : '';
			$path   = is_array( $parts ) && isset( $parts['path'] ) ? $parts['path'] : '';

			if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host || false !== strpos( $path, '..' ) ) {
				++$invalid_count;
				continue;
			}

			$sanitized_url = esc_url_raw( $line, array( 'http', 'https' ) );
			if ( '' !== $sanitized_url ) {
				$clean_lines[] = $sanitized_url;
			} else {
				++$invalid_count;
			}
		}

		if ( $invalid_count > 0 ) {
			add_settings_error(
				LoginByReferer_Core::PLUGIN_PREFIX . '_referer_allowed',
				'invalid_referer_url',
				__( 'Some allowed referer entries were skipped because they did not include a valid http:// or https:// URL.', 'login-by-referer' ),
				'warning'
			);
		}

		return implode( "\n", $clean_lines );
	}

	/**
	 * Sanitize target auto-login user ID and enforce privilege ceiling.
	 *
	 * @param mixed $value Raw input value.
	 * @return string
	 */
	public function sanitize_user_id( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		$user_id = absint( $value );
		$user    = $user_id > 0 ? get_user_by( 'id', $user_id ) : false;

		if (
			! $user ||
			get_current_user_id() === (int) $user->ID ||
			! LoginByReferer_Core::is_allowed_autologin_user( $user )
		) {
			add_settings_error(
				LoginByReferer_Core::PLUGIN_PREFIX . '_user_id',
				'invalid_autologin_user',
				__( 'Selected user is not eligible for automatic login. Only low-privilege read-only users (such as Subscriber) are allowed.', 'login-by-referer' ),
				'error'
			);

			$existing_id   = absint( get_option( LoginByReferer_Core::PLUGIN_PREFIX . '_user_id' ) );
			$existing_user = $existing_id > 0 ? get_user_by( 'id', $existing_id ) : false;
			if ( $existing_user && get_current_user_id() !== (int) $existing_user->ID && LoginByReferer_Core::is_allowed_autologin_user( $existing_user ) ) {
				return (string) $existing_id;
			}
			return '';
		}

		return (string) $user->ID;
	}

	/**
	 * Sanitize checkbox option value.
	 *
	 * @param mixed $value Raw input value.
	 * @return string
	 */
	public function sanitize_checkbox( $value ) {
		return '1' === (string) $value ? '1' : '0';
	}
}

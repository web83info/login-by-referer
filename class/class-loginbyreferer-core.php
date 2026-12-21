<?php
/**
 * LoginByReferer_Core
 *
 * @package Login_By_Referer
 */

namespace LoginByReferer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core class
 */
class LoginByReferer_Core {

	// Singleton trait.
	use Singleton;

	/**
	 * Plugin constant.
	 */
	const PLUGIN_VERSION = '1.0.9';
	const PLUGIN_PREFIX  = 'login-by-referer';
	const PLUGIN_GITHUB  = 'https://github.com/web83info/login-by-referer';

	const OPTION_DEFAULT_REFERER_ALLOWED = 'https://example.com/';
	const OPTION_DEFAULT_USER_ID         = '';

	const OPTION_DEFAULT_OTHER_INIT      = 0;
	const OPTION_DEFAULT_OTHER_UNINSTALL = 0;

	/**
	 * Default values for table 'options'.
	 * Saved under the key 'login-by-referer_*'.
	 *
	 * @var array
	 */
	private $settings = array(
		'referer_allowed' => self::OPTION_DEFAULT_REFERER_ALLOWED,
		'user_id'         => self::OPTION_DEFAULT_USER_ID,
		'other_init'      => self::OPTION_DEFAULT_OTHER_INIT,
		'other_uninstall' => self::OPTION_DEFAULT_OTHER_UNINSTALL,
	);

	/**
	 * Constructor.
	 *
	 * @return void
	 */
	private function __construct() {

		// Initialize if option 'login-by-referer_other_init' is checked.
		if ( '1' === get_option( self::PLUGIN_PREFIX . '_other_init' ) ) {
			foreach ( $this->settings as $option_key => $option_value ) {
				delete_option( self::PLUGIN_PREFIX . '_' . $option_key );
			}
		}

		// Load default value.
		foreach ( $this->settings as $option_key => $option_value ) {
			if ( false === get_option( self::PLUGIN_PREFIX . '_' . $option_key ) ) {
				update_option( self::PLUGIN_PREFIX . '_' . $option_key, $option_value );
				$this->settings[ $option_key ] = $option_value;
			}
		}

		// Load CSS and JS.
		add_action( 'wp_enqueue_scripts', array( $this, 'load_css_js' ) );

		// Auto login.
		add_action( 'init', array( $this, 'auto_login' ) );

		// Auto login user can't go to dashboard.
		add_action( 'auth_redirect', array( $this, 'auto_login_user_no_dashboard' ) );

		// Add logout button on admin bar.
		add_action( 'admin_bar_menu', array( $this, 'add_logout_in_admin_bar' ), 9999 );
	}

	/**
	 * Load CSS and JS.
	 *
	 * @return void
	 */
	public function load_css_js() {
		// CSS.
		wp_enqueue_style(
			self::PLUGIN_PREFIX . '-css',
			plugins_url( 'assets/login-by-referer.min.css', __DIR__ ),
			array(),
			self::PLUGIN_VERSION
		);
	}

	/**
	 * Normalize default ports for http and https schemes.
	 *
	 * @param string   $scheme Lowercase URL scheme.
	 * @param int|null $port   Explicit port number or null.
	 * @return int|null
	 */
	public static function normalize_port( $scheme, $port ) {
		if ( null !== $port ) {
			return (int) $port;
		}
		if ( 'https' === $scheme ) {
			return 443;
		}
		if ( 'http' === $scheme ) {
			return 80;
		}
		return null;
	}

	/**
	 * Strictly match an incoming HTTP Referer against an allowed URL entry.
	 *
	 * Requires explicit http or https scheme, exact host and port match,
	 * and boundary-safe path prefix match.
	 *
	 * @param string $http_referer Incoming HTTP_REFERER value.
	 * @param string $allowed      Configured allowed URL.
	 * @return bool
	 */
	public static function referer_matches( $http_referer, $allowed ) {
		$http_referer = trim( (string) $http_referer );
		$allowed      = trim( (string) $allowed );

		if ( '' === $http_referer || '' === $allowed ) {
			return false;
		}

		$actual_parts  = wp_parse_url( $http_referer );
		$allowed_parts = wp_parse_url( $allowed );

		if (
			! is_array( $actual_parts ) ||
			! is_array( $allowed_parts ) ||
			empty( $actual_parts['scheme'] ) ||
			empty( $allowed_parts['scheme'] ) ||
			empty( $actual_parts['host'] ) ||
			empty( $allowed_parts['host'] )
		) {
			return false;
		}

		$actual_scheme  = strtolower( $actual_parts['scheme'] );
		$allowed_scheme = strtolower( $allowed_parts['scheme'] );

		if ( ! in_array( $actual_scheme, array( 'http', 'https' ), true ) || $actual_scheme !== $allowed_scheme ) {
			return false;
		}

		if ( strtolower( $actual_parts['host'] ) !== strtolower( $allowed_parts['host'] ) ) {
			return false;
		}

		$actual_port  = self::normalize_port( $actual_scheme, isset( $actual_parts['port'] ) ? $actual_parts['port'] : null );
		$allowed_port = self::normalize_port( $allowed_scheme, isset( $allowed_parts['port'] ) ? $allowed_parts['port'] : null );

		if ( $actual_port !== $allowed_port ) {
			return false;
		}

		$actual_path  = ( isset( $actual_parts['path'] ) && '' !== $actual_parts['path'] ) ? $actual_parts['path'] : '/';
		$allowed_path = ( isset( $allowed_parts['path'] ) && '' !== $allowed_parts['path'] ) ? $allowed_parts['path'] : '/';

		// Reject path traversal segments.
		if ( false !== strpos( $actual_path, '..' ) || false !== strpos( $allowed_path, '..' ) ) {
			return false;
		}

		if ( '/' === $allowed_path ) {
			return true;
		}

		$allowed_path = rtrim( $allowed_path, '/' );

		return $actual_path === $allowed_path || 0 === strpos( $actual_path, $allowed_path . '/' );
	}

	/**
	 * Check whether a user is allowed to be used as an auto-login target.
	 *
	 * Restricts auto login to low-privilege read-only accounts (e.g. Subscriber).
	 *
	 * @param \WP_User|mixed $user User object to validate.
	 * @return bool
	 */
	public static function is_allowed_autologin_user( $user ) {
		if ( ! ( $user instanceof \WP_User ) || ! $user->exists() ) {
			return false;
		}

		if ( is_super_admin( $user->ID ) ) {
			return false;
		}

		$disallowed_caps = array(
			'edit_posts',
			'publish_posts',
			'delete_posts',
			'upload_files',
			'manage_options',
			'moderate_comments',
			'edit_users',
			'manage_categories',
			'unfiltered_html',
		);

		foreach ( $disallowed_caps as $cap ) {
			if ( user_can( $user, $cap ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Auto login
	 *
	 * @return void
	 */
	public function auto_login() {
		if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$user_id = absint( get_option( self::PLUGIN_PREFIX . '_user_id' ) );
		if ( ! $user_id ) {
			return;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! self::is_allowed_autologin_user( $user ) ) {
			return;
		}

		if ( ! isset( $_SERVER['HTTP_REFERER'] ) ) {
			return;
		}

		$http_referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ), array( 'http', 'https' ) );
		if ( '' === $http_referer ) {
			return;
		}

		$referer_raw = str_replace(
			array( "\r\n", "\r", "\n" ),
			"\n",
			(string) get_option( self::PLUGIN_PREFIX . '_referer_allowed' )
		);
		$referers    = explode( "\n", $referer_raw );

		foreach ( $referers as $referer ) {
			if ( self::referer_matches( $http_referer, $referer ) ) {
				wp_set_current_user( $user->ID, $user->user_login );
				wp_set_auth_cookie( $user->ID );
				break;
			}
		}
	}

	/**
	 * Auto login user can't go to dashboard.
	 *
	 * @return void
	 */
	public function auto_login_user_no_dashboard() {
		if ( $this->is_autologin_user() ) {
			wp_safe_redirect( get_home_url() );
			exit();
		}
	}

	/**
	 * Am I a auto logined user?
	 *
	 * @return bool
	 */
	public function is_autologin_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$autologin_user_id = absint( get_option( self::PLUGIN_PREFIX . '_user_id' ) );
		return $autologin_user_id > 0 && get_current_user_id() === $autologin_user_id;
	}

	/**
	 * Add logout button on admin bar.
	 *
	 * @return void
	 */
	public function add_logout_in_admin_bar() {
		global $wp_admin_bar;
		if ( ! is_object( $wp_admin_bar ) ) {
			return;
		}

		if ( $this->is_autologin_user() ) {

			// Delete all nodes.
			$nodes = $wp_admin_bar->get_nodes();
			foreach ( $nodes as $node ) {
				// 'top-secondary' is located on right top.
				if ( ! $node->parent || 'top-secondary' === $node->parent ) {
					$wp_admin_bar->remove_menu( $node->id );
				}
			}

			$wp_admin_bar->add_menu(
				array(
					'id'    => 'loginbyreferer-logout',
					'title' => __( 'Logout', 'login-by-referer' ),
					'href'  => wp_logout_url(),
					'meta'  => array(
						'class' => 'ab-top-secondary',
					),
				)
			);
		}
	}
}

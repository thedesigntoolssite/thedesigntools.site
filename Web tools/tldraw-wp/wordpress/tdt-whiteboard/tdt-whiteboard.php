<?php
/**
 * Plugin Name:       TDT Whiteboard
 * Plugin URI:        https://github.com/tldraw/tldraw
 * Description:       A lightweight, guest-proof whiteboard for WordPress. No accounts, no sign-ups, no server-side storage — every visitor's drawing stays in their own browser. Powered by the tldraw SDK. Production use of the tldraw SDK requires a license key (tldraw.dev/pricing); set one via the shortcode attribute or the TDT_WHITEBOARD_LICENSE_KEY constant.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            TDT
 * License:           MIT
 * Text Domain:       tdt-whiteboard
 *
 * Security model:
 *  - No REST endpoints, no AJAX, no options, no database writes.
 *  - No user input ever reaches this plugin or your server. Drawings live in
 *    localStorage on the visitor's own device only.
 *  - All dynamic output is validated and escaped (see shortcode atts below).
 *  - The heavy SDK bundle is only injected when the whiteboard scrolls into
 *    view, so pages without the shortcode are untouched.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access is not allowed.
}

final class TDT_Whiteboard {

	const VERSION = '1.0.0';

	/** @var bool */
	private static $used = false;

	/** @var int */
	private static $instances = 0;

	public static function init() {
		add_shortcode( 'tdt_whiteboard', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_footer', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'admin_license_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __CLASS__, 'plugin_action_links' ) );
	}

	/** Absolute path to the plugin folder. */
	private static function dir() {
		return plugin_dir_path( __FILE__ );
	}

	/** Absolute URL to the plugin folder. */
	private static function url() {
		return plugin_dir_url( __FILE__ );
	}

	/**
	 * Resolve a hashed build asset. The bundle is content-hashed by Vite, so we
	 * glob the assets dir for the current hash each request and cache it in a
	 * static for the lifetime of the request. Falls back to the bare name.
	 *
	 * @param string $prefix  Asset prefix, e.g. 'tdt-whiteboard-main' or the loader name.
	 * @param string $ext     'js' or 'css'.
	 * @return string|false   Asset URL, or false when missing.
	 */
	private static function asset_url( $prefix, $ext ) {
		$matches = glob( self::dir() . 'assets/' . $prefix . '.*.' . $ext );
		$file    = $matches ? basename( $matches[0] ) : $prefix . '.' . $ext;
		$path    = self::dir() . 'assets/' . $file;

		if ( ! file_exists( $path ) ) {
			return false;
		}

		return self::url() . 'assets/' . $file;
	}

	/** License key source, in priority order: shortcode attr < filter < constant. */
	public static function license_key() {
		$key = defined( 'TDT_WHITEBOARD_LICENSE_KEY' ) ? TDT_WHITEBOARD_LICENSE_KEY : '';

		return apply_filters( 'tdt_whiteboard_license_key', $key );
	}

	/**
	 * Validate the height attribute. Whitelist of units only, no user strings
	 * other than digits ever reach the attribute.
	 */
	private static function sanitize_height( $raw ) {
		$raw = trim( (string) $raw );

		if ( '' === $raw || 'auto' === $raw ) {
			return '';
		}

		if ( preg_match( '/^([0-9]+(?:\.[0-9]+)?)(px|vh|rem|em|%)$/', $raw, $m ) ) {
			return $m[1] . $m[2];
		}

		return '600px';
	}

	private static function sanitize_theme( $raw ) {
		$theme = strtolower( trim( (string) $raw ) );

		return in_array( $theme, array( 'light', 'dark' ), true ) ? $theme : 'auto';
	}

	/**
	 * @param array  $atts
	 * @param string $content
	 * @return string  Escaped container markup.
	 */
	public static function render_shortcode( $atts, $content = '' ) {
		$defaults = apply_filters(
			'tdt_whiteboard_defaults',
			array(
				'height' => '600px',
				'theme'  => 'auto',
				'key'    => '',
				'name'   => 'Whiteboard',
			)
		);

		$atts = shortcode_atts(
			array(
				'height'  => isset( $defaults['height'] ) ? $defaults['height'] : '600px',
				'theme'   => isset( $defaults['theme'] ) ? $defaults['theme'] : 'auto',
				'key'     => isset( $defaults['key'] ) ? $defaults['key'] : '',
				'name'    => isset( $defaults['name'] ) ? $defaults['name'] : 'Whiteboard',
				'license' => '',
			),
			$atts,
			'tdt_whiteboard'
		);

		$height = self::sanitize_height( $atts['height'] );
		$theme  = self::sanitize_theme( $atts['theme'] );

		self::$instances++;
		$key = trim( (string) $atts['key'] );
		$key = ( '' !== $key ) ? sanitize_title( substr( $key, 0, 40 ) ) : ( 1 === self::$instances ? 'whiteboard' : 'whiteboard-' . self::$instances );
		if ( '' === $key ) {
			$key = 'whiteboard-' . self::$instances;
		}

		$name    = sanitize_text_field( wp_unslash( (string) $atts['name'] ) );
		$name    = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 60 ) : substr( $name, 0, 60 );
		$license = sanitize_text_field( wp_unslash( (string) $atts['license'] ) );
		if ( '' === $license ) {
			$license = self::license_key();
		}
		$license = preg_replace( '/[^A-Za-z0-9._-]/', '', $license );

		$js  = self::asset_url( 'tdt-whiteboard-main', 'js' );
		$css = self::asset_url( 'tdt-whiteboard-main', 'css' );
		if ( false === $js || false === $css ) {
			return '<p class="tdt-wb-error">' . esc_html__( 'TDT Whiteboard: build assets are missing. Re-run the build or re-install the plugin.', 'tdt-whiteboard' ) . '</p>';
		}

		self::$used = true;

		$height_style = ( '' !== $height ) ? ' style="--wb-height:' . esc_attr( $height ) . '"' : '';

		$out  = '<div class="tdt-wb" data-tdt-whiteboard' . $height_style . ' data-wb-js="' . esc_url( $js ) . '" data-wb-css="' . esc_url( $css ) . '" data-storage-key="' . esc_attr( $key ) . '" data-wb-theme="' . esc_attr( $theme ) . '" data-wb-name="' . esc_attr( $name ) . '"' . ( '' !== $license ? ' data-wb-license="' . esc_attr( $license ) . '"' : '' ) . ' aria-label="' . esc_attr( $name ) . '">';
		$out .= '<noscript>' . esc_html__( 'Enable JavaScript to use the whiteboard.', 'tdt-whiteboard' ) . '</noscript>';
		$out .= '</div>';

		return $out;
	}

	/** Enqueue the tiny loader only when a shortcode was rendered. */
	public static function maybe_enqueue() {
		if ( ! self::$used ) {
			return;
		}

		$loader = self::asset_url( 'tdt-whiteboard-loader', 'js' );
		if ( false === $loader ) {
			return;
		}

		$version = get_bloginfo( 'version' );
		$args    = version_compare( $version, '6.3', '>=' )
			? array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
			: true;

		wp_enqueue_script(
			'tdt-whiteboard-loader',
			$loader,
			array(),
			self::VERSION,
			$args
		);
	}

	/** One quiet admin reminder about the tldraw production license, max once a day. */
	public static function admin_license_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$key = self::license_key();
		$configured = ! empty( $key ) && ! preg_match( '/^(your|add|license|key)-?/i', $key );

		if ( $configured ) {
			return;
		}

		$transient = 'tdt_wb_license_notice_ts';
		$last      = get_transient( $transient );
		if ( false !== $last ) {
			return;
		}
		set_transient( $transient, time(), DAY_IN_SECONDS );

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'TDT Whiteboard: the tldraw SDK is licensed for production use. On a site with revenue, a tldraw license key is required — the free 100-day trial covers evaluation. Get one at ', 'tdt-whiteboard' );
		echo '<a href="https://tldraw.dev/pricing" target="_blank" rel="noopener noreferrer">tldraw.dev/pricing</a>. ';
		echo esc_html__( 'Set it with a shortcode attribute ([tdt_whiteboard license="…"]) or define TDT_WHITEBOARD_LICENSE_KEY in wp-config.php.', 'tdt-whiteboard' );
		echo '</p></div>';
	}

	public static function plugin_action_links( $links ) {
		array_unshift(
			$links,
			'<a href="https://tldraw.dev/pricing" target="_blank" rel="noopener noreferrer">' . esc_html__( 'tldraw license', 'tdt-whiteboard' ) . '</a>'
		);

		return $links;
	}
}

TDT_Whiteboard::init();
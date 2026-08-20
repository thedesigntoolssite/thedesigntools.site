<?php
/**
 * Plugin Name:       TDT Screenshot Beautifier
 * Description:       Privacy-first, fully browser-based screenshot & image beautifier — device frames, backgrounds, 3D tilt, annotations, watermarks. No accounts, no server-side processing: everything runs client-side and nothing ever leaves the visitor's browser. Built on the MIT-licensed core of Snapgroove by Taqui Imam; attribution in the app's About modal.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            TDT
 * License:           MIT
 * Text Domain:       tdt-screenshot-beautifier
 *
 * Security model:
 *  - No REST endpoints, no AJAX, no options, no database writes.
 *  - Serves a single static bundle (dist/) via an iframe on a shortcode.
 *  - The only dynamic output is the shortcode's height attribute, cast to
 *    an integer before it ever reaches markup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access is not allowed.
}

function tdt_sb_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'height' => '760' ), $atts );
	$src  = plugin_dir_url( __FILE__ ) . 'dist/';
	return sprintf(
		'<iframe src="%s" title="Screenshot Beautifier" width="100%%" height="%d" style="border:0;border-radius:16px;" loading="lazy" allow="clipboard-write"></iframe>',
		esc_url( $src ),
		max( 300, intval( $atts['height'] ) )
	);
}
add_shortcode( 'screenshot_beautifier', 'tdt_sb_shortcode' );

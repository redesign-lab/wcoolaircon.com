<?php
/**
 * W COOL AIRCON — theme bootstrap.
 * Constants + requires only; all behaviour lives in inc/.
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCOOL_VERSION', '1.0.0' );
define( 'WCOOL_DIR', get_template_directory() );
define( 'WCOOL_URI', get_template_directory_uri() );

require_once WCOOL_DIR . '/inc/setup.php';
require_once WCOOL_DIR . '/inc/customizer.php';
require_once WCOOL_DIR . '/inc/walker.php';
require_once WCOOL_DIR . '/inc/render.php';
require_once WCOOL_DIR . '/inc/blocks.php';
require_once WCOOL_DIR . '/inc/forms.php';
require_once WCOOL_DIR . '/inc/schema.php';
require_once WCOOL_DIR . '/inc/page-data.php';
require_once WCOOL_DIR . '/inc/installer.php';

/*
 * Contact / company constants — single source of truth.
 * Each can be overridden in Appearance → Customize → W COOL AIRCON contact.
 */
define( 'WCOOL_BRAND', get_theme_mod( 'wcool_brand', 'W COOL AIRCON' ) );
define( 'WCOOL_COMPANY', get_theme_mod( 'wcool_company', 'W Cool Aircon Engineering Pte. Ltd.' ) );
define( 'WCOOL_PHONE', get_theme_mod( 'wcool_phone', '+65 8627 8810' ) );
define( 'WCOOL_TEL', get_theme_mod( 'wcool_tel', '+6586278810' ) );
define( 'WCOOL_WA', get_theme_mod( 'wcool_wa', '6586278810' ) );
define( 'WCOOL_EMAIL', get_theme_mod( 'wcool_email', 'sales@wcoolaircon.com' ) );
define( 'WCOOL_ADDR', get_theme_mod( 'wcool_addr', '50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874' ) );
define( 'WCOOL_UEN', get_theme_mod( 'wcool_uen', '202655024M' ) );
define( 'WCOOL_GST_NOTE', get_theme_mod( 'wcool_gst_note', 'All prices quoted on this site are inclusive of GST (9%) unless stated otherwise.' ) );
define( 'WCOOL_BOOKING_URL', home_url( '/booking/' ) );
define( 'WCOOL_SERVICES_URL', home_url( '/services/' ) );
define( 'WCOOL_WA_URL', 'https://wa.me/' . WCOOL_WA );

/**
 * Inline SVG icons (line icons, 24×24, currentColor) — copied from the static site.
 */
function wcool_icon( $name ) {
	$icons = array(
		'phone'  => '<path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6 6L16.5 13l4 1.5v3a2.5 2.5 0 0 1-2.7 2.5C10.4 19.6 4.4 13.6 4 6.2A2.5 2.5 0 0 1 6.5 3.5Z"/>',
		'map'    => '<path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
		'mail'   => '<rect height="14" rx="2" width="18" x="3" y="5"/><path d="m4 7 8 6 8-6"/>',
		'wa'     => '<path d="M12 3.5a8.5 8.5 0 0 0-7.3 12.8L3.5 20.5l4.3-1.1A8.5 8.5 0 1 0 12 3.5Z"/><path d="M8.9 8.4c.4 3.4 3.3 6.2 6.7 6.6l1.2-1.5-2.1-1-.9.9c-1.2-.5-2.2-1.5-2.7-2.7l.9-.9-1-2.1-1.5 1.2Z" fill="currentColor" stroke="none"/>',
		'cal'    => '<rect height="15.5" rx="2" width="17" x="3.5" y="5"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/>',
		'chev'   => '<path d="m7 10 5 5 5-5"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'check'  => '<path d="m5 13 4 4L19 7"/>',
	);
	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg aria-hidden="true" class="ico" viewBox="0 0 24 24" focusable="false">' . $icons[ $name ] . '</svg>';
}

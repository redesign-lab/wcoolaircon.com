<?php
/**
 * Theme setup: supports, menus, enqueues, head output.
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme supports + menu locations.
 */
function wcool_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 385,
			'width'       => 1100,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/main.css', 'assets/css/editor.css' ) );

	register_nav_menus(
		array(
			'primary' => __( 'Primary navigation', 'wcool-aircon' ),
			'footer'  => __( 'Footer navigation', 'wcool-aircon' ),
		)
	);
}
add_action( 'after_setup_theme', 'wcool_setup' );

/**
 * Front-end styles and scripts. No jQuery, no external requests, deferred JS.
 */
function wcool_assets() {
	wp_enqueue_style(
		'wcool-main',
		WCOOL_URI . '/assets/css/main.css',
		array(),
		WCOOL_VERSION
	);

	wp_enqueue_script(
		'wcool-main',
		WCOOL_URI . '/assets/js/main.js',
		array(),
		WCOOL_VERSION,
		array(
			'in_footer' => false,
			'strategy'  => 'defer',
		)
	);

	// No inline CSS/JS anywhere — everything is a versioned file (guide rule).
}
add_action( 'wp_enqueue_scripts', 'wcool_assets' );

/**
 * Preconnect-free, privacy-friendly resource hints — none needed (all local).
 * Kept as a filter stub so no plugin/theme adds external hosts silently.
 */
function wcool_resource_hints( $urls, $relation_type ) {
	return $urls;
}
add_filter( 'wp_resource_hints', 'wcool_resource_hints', 10, 2 );

/**
 * Body classes: mirror static page kinds (pg--service etc. come from page data).
 */
function wcool_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'is-home';
	}
	if ( is_singular() ) {
		$classes[] = 'is-singular';
	}
	return $classes;
}
add_filter( 'body_class', 'wcool_body_class' );

/**
 * Defer is set at enqueue; also ensure main.js runs with defer attribute
 * (WP < 6.3 compatibility for the 'strategy' arg).
 */
function wcool_script_tag_attrs( $tag, $handle ) {
	if ( 'wcool-main' === $handle && false === strpos( $tag, 'defer' ) ) {
		$tag = str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'wcool_script_tag_attrs', 10, 2 );

/**
 * Rank Math detection helper — theme suppresses its own title/meta when active
 * so nothing is printed twice.
 */
function wcool_seo_active() {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Fallback <title> is handled by add_theme_support('title-tag').
 * Description / canonical / robots when Rank Math is NOT active:
 * values come from inc/page-data.php.
 */
function wcool_meta_tags() {
	if ( wcool_seo_active() || ! is_singular() ) {
		return;
	}
	$pd = wcool_page_data_current();
	if ( ! $pd ) {
		return;
	}
	if ( ! empty( $pd['meta'] ) ) {
		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $pd['meta'] ) );
	}
	$robots = ! empty( $pd['noindex'] ) ? 'noindex, follow' : 'index, follow';
	printf( '<meta name="robots" content="%s" />' . "\n", esc_attr( $robots ) );
	printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( home_url( add_query_arg( array() ) ) ) );
}
add_action( 'wp_head', 'wcool_meta_tags', 2 );

/**
 * Document title = static <title> when Rank Math is not active.
 */
function wcool_document_title( $title ) {
	if ( wcool_seo_active() || ! is_singular() ) {
		return $title;
	}
	$pd = wcool_page_data_current();
	if ( $pd && ! empty( $pd['seo_title'] ) ) {
		return $pd['seo_title'];
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'wcool_document_title', 20 );

/**
 * og:/twitter: tags when Rank Math is not active (static site parity).
 */
function wcool_og_tags() {
	if ( wcool_seo_active() || ! is_singular() ) {
		return;
	}
	$pd = wcool_page_data_current();
	if ( ! $pd ) {
		return;
	}
	$title = ! empty( $pd['seo_title'] ) ? $pd['seo_title'] : wp_get_document_title();
	$desc  = ! empty( $pd['meta'] ) ? $pd['meta'] : '';
	$url   = home_url( add_query_arg( array() ) );
	$img   = ! empty( $pd['og_image'] ) ? WCOOL_URI . $pd['og_image'] : WCOOL_URI . '/assets/images/hero.jpg';
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
	echo '<meta property="og:type" content="website" />' . "\n";
	echo '<meta property="og:locale" content="en_SG" />' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $img ) . '" />' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
}
add_action( 'wp_head', 'wcool_og_tags', 3 );

/**
 * Favicon: site icon (Appearance → Customize → Site Identity) — installed by setup.
 * theme-color meta like the static site.
 */
function wcool_theme_color() {
	echo '<meta name="theme-color" content="#05233b" />' . "\n";
}
add_action( 'wp_head', 'wcool_theme_color', 1 );

/**
 * Block editor scripts — spec list first, then registrations (no build step).
 */
function wcool_editor_assets() {
	wp_enqueue_block_editor_script(
		'wcool-blocks-spec',
		WCOOL_URI . '/assets/js/blocks-specs.js',
		array( 'wp-blocks' ),
		WCOOL_VERSION
	);
	wp_enqueue_block_editor_script(
		'wcool-blocks',
		WCOOL_URI . '/assets/js/blocks.js',
		array(
			'wp-blocks',
			'wp-element',
			'wp-block-editor',
			'wp-components',
			'wcool-blocks-spec',
		),
		WCOOL_VERSION
	);
}
add_action( 'enqueue_block_editor_assets', 'wcool_editor_assets' );

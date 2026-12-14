<?php
/**
 * Block specifications — SINGLE SOURCE OF TRUTH.
 *
 * The same list is exported to JS by tools/gen-spec.php → assets/js/blocks-specs.js
 * so PHP render and JS registration can never diverge (guide rule).
 *
 * Every block is dynamic (save = null, or InnerBlocks.Content for parents):
 * the converter writes only block comments + attributes, so Gutenberg can never
 * report "unexpected content" / validation errors.
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All block specs.
 *
 * @return array<string,array>
 */
function wcool_block_specs() {
	$img = array(
		'imageId'  => array( 'type' => 'number' ),
		'imageUrl' => array( 'type' => 'string' ),
		'imageAlt' => array( 'type' => 'string' ),
	);
	$lnk = array(
		'url'     => array( 'type' => 'string' ),
		'text'    => array( 'type' => 'string' ),
		'newTab'  => array( 'type' => 'boolean', 'default' => false ),
	);

	return array(

		// ---------- Page / home heroes ----------
		'wcool/hero'         => array(
			'title'   => __( 'Home hero', 'wcool-aircon' ),
			'icon'    => 'cover-image',
			'dynamic' => true,
			'attrs'   => array(
				'kicker'  => array( 'type' => 'string' ),
				'title'   => array( 'type' => 'string' ),
				'sub'     => array( 'type' => 'string' ),
				'actions' => array( 'type' => 'array', 'default' => array() ),
				'facts'   => array( 'type' => 'array', 'default' => array() ),
				'imageId' => array( 'type' => 'number' ),
				'imageUrl'=> array( 'type' => 'string' ),
				'imageAlt'=> array( 'type' => 'string' ),
			),
		),
		'wcool/page-hero'    => array(
			'title'   => __( 'Page hero', 'wcool-aircon' ),
			'icon'    => 'align-full-width',
			'dynamic' => true,
			'attrs'   => array_merge(
				array(
					'variant' => array( 'type' => 'string', 'default' => 'service' ),
					'crumbs'  => array( 'type' => 'array', 'default' => array() ),
					'eyebrow' => array( 'type' => 'string' ),
					'title'   => array( 'type' => 'string' ),
					'badge'   => array( 'type' => 'string' ),
					'lede'    => array( 'type' => 'string' ),
					'actions' => array( 'type' => 'array', 'default' => array() ),
				),
				$img
			),
		),

		// ---------- Generic wrapper ----------
		'wcool/heading'      => array(
			'title'   => __( 'Heading (with anchor)', 'wcool-aircon' ),
			'icon'    => 'heading',
			'dynamic' => true,
			'attrs'   => array(
				'level'     => array( 'type' => 'number', 'default' => 2 ),
				'content'   => array( 'type' => 'string' ),
				'id'        => array( 'type' => 'string' ),
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/about-split'  => array(
			'title'   => __( 'About split', 'wcool-aircon' ),
			'icon'    => 'align-pull-left',
			'dynamic' => true,
			'attrs'   => array_merge(
				array(
					'kicker'    => array( 'type' => 'string' ),
					'title'     => array( 'type' => 'string' ),
					'lead'      => array( 'type' => 'string' ),
					'body'      => array( 'type' => 'string' ),
					'points'    => array( 'type' => 'array', 'default' => array() ),
					'linkText'  => array( 'type' => 'string' ),
					'linkUrl'   => array( 'type' => 'string' ),
					'className' => array( 'type' => 'string' ),
				),
				$img
			),
		),
		'wcool/section'      => array(
			'title'      => __( 'Section', 'wcool-aircon' ),
			'icon'       => 'archive',
			'dynamic'    => true,
			'inner'      => true,
			'attrs'      => array(
				'id'        => array( 'type' => 'string' ),
				'className' => array( 'type' => 'string', 'default' => 'content-sec' ),
			),
		),

		// ---------- Content pieces ----------
		'wcool/media-block'  => array(
			'title'   => __( 'Media block (feature / split)', 'wcool-aircon' ),
			'icon'    => 'media-spread',
			'dynamic' => true,
			'attrs'   => array_merge(
				array(
					'variant'  => array( 'type' => 'string', 'default' => 'split' ),
					'heading'  => array( 'type' => 'string' ),
					'body'     => array( 'type' => 'string' ),
					'list'     => array( 'type' => 'array', 'default' => array() ),
					'link'     => array( 'type' => 'object' ),
					'badge'    => array( 'type' => 'object' ),
					'className'=> array( 'type' => 'string' ),
				),
				$img
			),
		),
		'wcool/button'       => array(
			'title'   => __( 'Button', 'wcool-aircon' ),
			'icon'    => 'button',
			'dynamic' => true,
			'attrs'   => array(
				'text'    => array( 'type' => 'string' ),
				'url'     => array( 'type' => 'string' ),
				'variant' => array( 'type' => 'string', 'default' => 'teal' ),
				'newTab'  => array( 'type' => 'boolean', 'default' => false ),
				'icon'    => array( 'type' => 'string', 'default' => '' ),
				'className' => array( 'type' => 'string' ),
			),
		),  // button: className = extra modifier e.g. btn--lg
		'wcool/cta-band'     => array(
			'title'   => __( 'CTA band', 'wcool-aircon' ),
			'icon'    => 'megaphone',
			'dynamic' => true,
			'attrs'   => array(
				'kicker'   => array( 'type' => 'string' ),
				'title'    => array( 'type' => 'string' ),
				'text'     => array( 'type' => 'string' ),
				'buttons'  => array( 'type' => 'array', 'default' => array() ),
				'className'=> array( 'type' => 'string' ),
			),
		),
		'wcool/alert'        => array(
			'title'   => __( 'Warning / callout', 'wcool-aircon' ),
			'icon'    => 'warning',
			'dynamic' => true,
			'attrs'   => array(
				'title'  => array( 'type' => 'string' ),
				'body'   => array( 'type' => 'string' ),
				'id'     => array( 'type' => 'string' ),
				'className' => array( 'type' => 'string', 'default' => 'sec--warn' ),
			),
		),
		'wcool/compare'      => array(
			'title'   => __( 'Compare (VS)', 'wcool-aircon' ),
			'icon'    => 'columns',
			'dynamic' => true,
			'attrs'   => array(
				'left'    => array( 'type' => 'object' ),
				'right'   => array( 'type' => 'object' ),
				'variant' => array( 'type' => 'string', 'default' => '' ),
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/flow'         => array(
			'title'   => __( 'Flow (step rows)', 'wcool-aircon' ),
			'icon'    => 'list-view',
			'dynamic' => true,
			'attrs'   => array(
				'title'   => array( 'type' => 'string' ),
				'items'   => array( 'type' => 'array', 'default' => array() ),
				'id'      => array( 'type' => 'string' ),
				'className' => array( 'type' => 'string', 'default' => 'sec--flow' ),
			),
		),
		'wcool/table'        => array(
			'title'   => __( 'Table', 'wcool-aircon' ),
			'icon'    => 'table',
			'dynamic' => true,
			'attrs'   => array(
				'head'      => array( 'type' => 'array', 'default' => array() ),
				'rows'      => array( 'type' => 'array', 'default' => array() ),
				'className' => array( 'type' => 'string' ),
			),
		),

		// ---------- Repeats: parent + child ----------
		'wcool/card-grid'    => array(
			'title'   => __( 'Card grid', 'wcool-aircon' ),
			'icon'    => 'grid-view',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/card'         => array(
			'title'   => __( 'Card', 'wcool-aircon' ),
			'icon'    => 'sticky',
			'dynamic' => true,
			'attrs'   => array(
				'variant' => array( 'type' => 'string', 'default' => 'rel' ),
				'tag'     => array( 'type' => 'string' ),
				'title'   => array( 'type' => 'string' ),
				'text'    => array( 'type' => 'string' ),
				'url'     => array( 'type' => 'string' ),
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/steps'        => array(
			'title'   => __( 'Steps', 'wcool-aircon' ),
			'icon'    => 'editor-ol',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/step'         => array(
			'title'   => __( 'Step', 'wcool-aircon' ),
			'icon'    => 'list-view',
			'dynamic' => true,
			'attrs'   => array(
				'no'    => array( 'type' => 'string' ),
				'title' => array( 'type' => 'string' ),
				'text'  => array( 'type' => 'string' ),
			),
		),
		'wcool/value-grid'   => array(
			'title'   => __( 'Value grid', 'wcool-aircon' ),
			'icon'    => 'star-filled',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/value-item'   => array(
			'title'   => __( 'Value item', 'wcool-aircon' ),
			'icon'    => 'star-empty',
			'dynamic' => true,
			'attrs'   => array(
				'title' => array( 'type' => 'string' ),
				'text'  => array( 'type' => 'string' ),
				'no'    => array( 'type' => 'string' ),
			),
		),
		'wcool/faq'          => array(
			'title'   => __( 'FAQ list', 'wcool-aircon' ),
			'icon'    => 'editor-help',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'variant'  => array( 'type' => 'string', 'default' => 'page' ),
				'kicker'   => array( 'type' => 'string' ),
				'title'    => array( 'type' => 'string' ),
				'intro'    => array( 'type' => 'string' ),
				'className'=> array( 'type' => 'string' ),
			),
		),
		'wcool/faq-item'     => array(
			'title'   => __( 'FAQ item', 'wcool-aircon' ),
			'icon'    => 'editor-help',
			'dynamic' => true,
			'attrs'   => array(
				'question' => array( 'type' => 'string' ),
				'answer'   => array( 'type' => 'string' ),
			),
		),
		'wcool/price-strip'  => array(
			'title'   => __( 'Price strip', 'wcool-aircon' ),
			'icon'    => 'money',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/price-cell'   => array(
			'title'   => __( 'Price cell', 'wcool-aircon' ),
			'icon'    => 'money-alt',
			'dynamic' => true,
			'attrs'   => array(
				'label' => array( 'type' => 'string' ),
				'value' => array( 'type' => 'string' ),
				'note'  => array( 'type' => 'string' ),
				'url'   => array( 'type' => 'string' ),
				'linkText' => array( 'type' => 'string' ),
			),
		),
		'wcool/related'      => array(
			'title'   => __( 'Related strip', 'wcool-aircon' ),
			'icon'    => 'admin-links',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'kicker' => array( 'type' => 'string' ),
			),
		),
		'wcool/rel-card'     => array(
			'title'   => __( 'Related card', 'wcool-aircon' ),
			'icon'    => 'admin-links',
			'dynamic' => true,
			'attrs'   => array(
				'tag'   => array( 'type' => 'string' ),
				'title' => array( 'type' => 'string' ),
				'url'   => array( 'type' => 'string' ),
			),
		),
		'wcool/chip-list'    => array(
			'title'   => __( 'Chip list', 'wcool-aircon' ),
			'icon'    => 'tag',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'label'     => array( 'type' => 'string' ),
				'variant'   => array( 'type' => 'string', 'default' => 'chips' ),
				'className' => array( 'type' => 'string' ),
			),
		),
		'wcool/chip-item'    => array(
			'title'   => __( 'Chip item', 'wcool-aircon' ),
			'icon'    => 'tag',
			'dynamic' => true,
			'attrs'   => array(
				'label'   => array( 'type' => 'string' ),
				'url'     => array( 'type' => 'string' ),
				'accent'  => array( 'type' => 'boolean', 'default' => false ),
				'current' => array( 'type' => 'boolean', 'default' => false ),
			),
		),

		// ---------- Homepage-specific designed sections ----------
		'wcool/trust-strip'  => array(
			'title'   => __( 'Trust strip', 'wcool-aircon' ),
			'icon'    => 'shield',
			'dynamic' => true,
			'attrs'   => array(
				'items' => array( 'type' => 'array', 'default' => array() ),
			),
		),
		'wcool/feature-index'=> array(
			'title'   => __( 'Feature cards + index list', 'wcool-aircon' ),
			'icon'    => 'images-alt2',
			'dynamic' => true,
			'attrs'   => array(
				'cards' => array( 'type' => 'array', 'default' => array() ),
				'rows'  => array( 'type' => 'array', 'default' => array() ),
			),
		),
		'wcool/solutions-panels' => array(
			'title'   => __( 'Solutions panels', 'wcool-aircon' ),
			'icon'    => 'align-wide',
			'dynamic' => true,
			'attrs'   => array(
				'panels' => array( 'type' => 'array', 'default' => array() ),
			),
		),
		'wcool/price-snapshot' => array(
			'title'   => __( 'Price snapshot', 'wcool-aircon' ),
			'icon'    => 'money',
			'dynamic' => true,
			'attrs'   => array(
				'cells'   => array( 'type' => 'array', 'default' => array() ),
				'actions' => array( 'type' => 'array', 'default' => array() ),
			),
		),
		'wcool/areas-band'   => array(
			'title'   => __( 'Areas band', 'wcool-aircon' ),
			'icon'    => 'location',
			'dynamic' => true,
			'attrs'   => array_merge(
				array(
					'lead'  => array( 'type' => 'string' ),
					'chips' => array( 'type' => 'array', 'default' => array() ),
				),
				$img
			),
		),
		'wcool/brand-groups' => array(
			'title'   => __( 'Brand / system groups', 'wcool-aircon' ),
			'icon'    => 'awards',
			'dynamic' => true,
			'attrs'   => array(
				'groups' => array( 'type' => 'array', 'default' => array() ),
			),
		),
		'wcool/brand-marquee'=> array(
			'title'   => __( 'Brand marquee', 'wcool-aircon' ),
			'icon'    => 'image-flip',
			'dynamic' => true,
			'attrs'   => array(
				'title'  => array( 'type' => 'string', 'default' => 'Brands we serve' ),
				'images' => array( 'type' => 'array', 'default' => array() ),
			),
		),

		// ---------- Layout / form / sidebar ----------
		'wcool/layout'       => array(
			'title'   => __( 'Page layout (main + sidebar)', 'wcool-aircon' ),
			'icon'    => 'layout',
			'dynamic' => true,
			'inner'   => true,
			'attrs'   => array(
				'hasSide' => array( 'type' => 'boolean', 'default' => true ),
			),
		),
		'wcool/sidebar'      => array(
			'title'   => __( 'Sidebar card', 'wcool-aircon' ),
			'icon'    => 'layout-small',
			'dynamic' => true,
			'attrs'   => array(
				'priceTitle' => array( 'type' => 'string' ),
				'priceRows'  => array( 'type' => 'array', 'default' => array() ),
				'priceLink'  => array( 'type' => 'object' ),
				'toc'        => array( 'type' => 'boolean', 'default' => false ),
				'office'     => array( 'type' => 'object' ),
			),
		),
		'wcool/enquiry-form' => array(
			'title'   => __( 'Enquiry form', 'wcool-aircon' ),
			'icon'    => 'forms',
			'dynamic' => true,
			'attrs'   => array(
				'note' => array( 'type' => 'string' ),
			),
		),
	);
}

/**
 * Register every spec with WordPress.
 */
function wcool_register_blocks() {
	$specs = wcool_block_specs();

	// Render callbacks for dynamic blocks (function_exists guard per guide).
	$renders = array(
		'wcool/hero'             => 'wcool_render_hero',
		'wcool/heading'          => 'wcool_render_heading',
		'wcool/about-split'      => 'wcool_render_about_split',
		'wcool/page-hero'        => 'wcool_render_page_hero',
		'wcool/section'          => 'wcool_render_section',
		'wcool/media-block'      => 'wcool_render_media_block',
		'wcool/button'           => 'wcool_render_button',
		'wcool/cta-band'         => 'wcool_render_cta_band',
		'wcool/alert'            => 'wcool_render_alert',
		'wcool/compare'          => 'wcool_render_compare',
		'wcool/flow'             => 'wcool_render_flow',
		'wcool/table'            => 'wcool_render_table',
		'wcool/card-grid'        => 'wcool_render_inner_wrapper',
		'wcool/card'             => 'wcool_render_card',
		'wcool/steps'            => 'wcool_render_inner_wrapper',
		'wcool/step'             => 'wcool_render_step',
		'wcool/value-grid'       => 'wcool_render_inner_wrapper',
		'wcool/value-item'       => 'wcool_render_value_item',
		'wcool/faq'              => 'wcool_render_faq',
		'wcool/faq-item'         => 'wcool_render_faq_item',
		'wcool/price-strip'      => 'wcool_render_inner_wrapper',
		'wcool/price-cell'       => 'wcool_render_price_cell',
		'wcool/related'          => 'wcool_render_related',
		'wcool/rel-card'         => 'wcool_render_rel_card',
		'wcool/chip-list'        => 'wcool_render_chip_list',
		'wcool/chip-item'        => 'wcool_render_chip_item',
		'wcool/trust-strip'      => 'wcool_render_trust_strip',
		'wcool/feature-index'    => 'wcool_render_feature_index',
		'wcool/solutions-panels' => 'wcool_render_solutions_panels',
		'wcool/price-snapshot'   => 'wcool_render_price_snapshot',
		'wcool/areas-band'       => 'wcool_render_areas_band',
		'wcool/brand-groups'     => 'wcool_render_brand_groups',
		'wcool/brand-marquee'    => 'wcool_render_brand_marquee',
		'wcool/layout'           => 'wcool_render_layout',
		'wcool/sidebar'          => 'wcool_render_sidebar',
		'wcool/enquiry-form'     => 'wcool_render_enquiry_form',
	);

	foreach ( $specs as $name => $spec ) {
		$reg = array(
			'api_version' => 2,
			'title'       => $spec['title'],
			'category'    => 'wcool',
			'icon'        => $spec['icon'],
			'attributes'  => $spec['attrs'],
			'supports'    => array(
				'html'    => false,
				'align'   => false,
				'reusable' => false,
			),
		);

		$cb = isset( $renders[ $name ] ) && function_exists( $renders[ $name ] ) ? $renders[ $name ] : null;
		if ( $cb ) {
			$reg['render_callback'] = $cb;
		}

		register_block_type( $name, $reg );
	}
}
add_action( 'init', 'wcool_register_blocks' );

/**
 * Editor category for our blocks.
 */
function wcool_block_categories( $cats ) {
	foreach ( $cats as $cat ) {
		if ( 'reusable' === $cat['slug'] ) {
			return $cats;
		}
	}
	$cats[] = array(
		'title'  => __( 'W COOL AIRCON', 'wcool-aircon' ),
		'slug'   => 'wcool',
		'icon'   => 'admin-tools',
	);
	return $cats;
}
add_filter( 'block_categories_all', 'wcool_block_categories' );

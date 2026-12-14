<?php
/**
 * Block render callbacks — reproduce the static site's markup exactly.
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------- */

/**
 * Image from Media Library (srcset + lazy + dimensions) with static fallback.
 *
 * @param array  $attrs Block attrs with imageId/imageUrl/imageAlt.
 * @param string $class Extra class.
 * @param array  $extra Extra <img> attributes (e.g. fetchpriority).
 * @return string
 */
function wcool_img( $attrs, $class = '', $extra = array() ) {
	$id   = isset( $attrs['imageId'] ) ? (int) $attrs['imageId'] : 0;
	$url  = isset( $attrs['imageUrl'] ) ? $attrs['imageUrl'] : '';
	$alt  = isset( $attrs['imageAlt'] ) ? $attrs['imageAlt'] : '';
	$atts = array(
		'class' => $class,
		'alt'   => $alt,
	);
	if ( 'hero-img' === $class || isset( $extra['fetchpriority'] ) ) {
		$atts['fetchpriority'] = 'high';
		$atts['loading']       = 'eager';
	} else {
		$atts['loading'] = 'lazy';
	}
	$atts = array_merge( $atts, $extra );

	if ( $id && function_exists( 'wp_get_attachment_image' ) ) {
		$html = wp_get_attachment_image( $id, 'full', $atts, false );
		if ( $html ) {
			return $html;
		}
	}
	if ( ! $url ) {
		return '';
	}
	$out = '<img src="' . esc_url( $url ) . '"';
	foreach ( $atts as $k => $v ) {
		$out .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $out . ' />';
}

/**
 * One button link (static site markup).
 *
 * @param array $b {text,url,variant,newTab,icon}.
 * @return string
 */
function wcool_btn( $b ) {
	$text    = isset( $b['text'] ) ? $b['text'] : '';
	$url     = isset( $b['url'] ) ? $b['url'] : '';
	$variant = isset( $b['variant'] ) && $b['variant'] ? $b['variant'] : 'teal';
	$new_tab = ! empty( $b['newTab'] );
	$icon    = isset( $b['icon'] ) && $b['icon'] ? $b['icon'] : '';
	$cls     = 'btn btn--' . sanitize_html_class( $variant );
	if ( ! empty( $b['className'] ) ) {
		$cls .= ' ' . trim( preg_replace( '/[^a-zA-Z0-9 _-]/', '', $b['className'] ) );
	}
	$target  = $new_tab ? ' target="_blank" rel="noopener"' : '';
	$icon_html = $icon ? wcool_icon( $icon ) : '';
	return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '"' . $target . '>'
		. $icon_html
		. esc_html( $text ) . '</a>';
}

/**
 * Normalize the render callback's third argument: modern WP passes a
 * WP_Block object; older paths pass the parsed block array.
 *
 * @param WP_Block|array $block Block object or parsed block.
 * @return array Parsed block array.
 */
function wcool_block_arr( $block ) {
	if ( $block instanceof WP_Block ) {
		return $block->parsed_block;
	}
	return is_array( $block ) ? $block : array();
}

/**
 * Render all inner blocks of the current block.
 *
 * @param WP_Block|array $block Block object or parsed block.
 * @return string
 */
function wcool_inner( $block ) {
	$block = wcool_block_arr( $block );
	$out   = '';
	if ( empty( $block['innerBlocks'] ) ) {
		return $out;
	}
	foreach ( $block['innerBlocks'] as $inner ) {
		$out .= render_block( $inner );
	}
	return $out;
}

/**
 * Section head (kicker + h2 + optional intro) used by several blocks.
 *
 * @param array $a Attrs: kicker, title(html), intro, light(bool).
 * @return string
 */
function wcool_head( $a ) {
	$light  = ! empty( $a['light'] );
	$kicker = isset( $a['kicker'] ) ? $a['kicker'] : '';
	$title  = isset( $a['title'] ) ? $a['title'] : '';
	$intro  = isset( $a['intro'] ) ? $a['intro'] : '';
	$out    = '';
	if ( $kicker || $title ) {
		$out .= '<header class="section__head' . ( $intro ? ' section__head--split' : '' ) . '">';
		$out .= '<div>';
		if ( $kicker ) {
			$out .= '<p class="kicker' . ( $light ? ' kicker--light' : '' ) . '"><span class="kicker__line"></span>'
				. esc_html( $kicker ) . '</p>';
		}
		if ( $title ) {
			$out .= '<h2 class="h2">' . wp_kses_post( $title ) . '</h2>';
		}
		$out .= '</div>';
		if ( $intro ) {
			$out .= '<p class="section__intro">' . wp_kses_post( $intro ) . '</p>';
		}
		$out .= '</header>';
	}
	return $out;
}

/* ---------------------------------------------------------------------------
 * Heroes
 * ------------------------------------------------------------------------- */

/**
 * Homepage hero.
 */
function wcool_render_hero( $attrs ) {
	$actions = isset( $attrs['actions'] ) ? $attrs['actions'] : array();
	$facts   = isset( $attrs['facts'] ) ? $attrs['facts'] : array();
	$out     = '<section class="hero" aria-label="Introduction">';
	$out    .= '<div class="hero__media" aria-hidden="true">' . wcool_img( $attrs, 'img', array( 'fetchpriority' => 'high' ) ) . '</div>';
	$out    .= '<div class="hero__scrim" aria-hidden="true"></div>';
	$out    .= '<div class="container hero__content">';
	if ( ! empty( $attrs['kicker'] ) ) {
		$out .= '<p class="kicker kicker--light" data-reveal><span class="kicker__line"></span>'
			. esc_html( $attrs['kicker'] ) . '</p>';
	}
	$out .= '<h1 class="hero__title" data-reveal>' . wp_kses_post( $attrs['title'] ?? '' ) . '</h1>';
	if ( ! empty( $attrs['sub'] ) ) {
		$out .= '<p class="hero__sub" data-reveal>' . wp_kses_post( $attrs['sub'] ) . '</p>';
	}
	if ( $actions ) {
		$out .= '<div class="hero__actions" data-reveal>';
		foreach ( $actions as $b ) {
			$out .= wcool_btn( $b );
		}
		$out .= '</div>';
	}
	if ( $facts ) {
		$out .= '<ul class="hero__facts" data-reveal>';
		foreach ( $facts as $f ) {
			$out .= '<li><strong>' . esc_html( $f['strong'] ?? '' ) . '</strong><span>'
				. esc_html( $f['span'] ?? '' ) . '</span></li>';
		}
		$out .= '</ul>';
	}
	$out .= '</div>';
	$out .= '<div class="hero__rail" aria-hidden="true"><span>+16°C</span><span></span><span>+24°C</span><span></span><span>+30°C</span></div>';
	$out .= '</section>';
	return $out;
}

/**
 * Breadcrumb <nav> markup.
 *
 * @param array $crumbs List of {label,url}.
 * @return string
 */
function wcool_crumbs_html( $crumbs ) {
	if ( ! $crumbs ) {
		return '';
	}
	$out = '<nav aria-label="Breadcrumb" class="crumbs"><ol>';
	foreach ( $crumbs as $i => $c ) {
		$last = ( $i === count( $crumbs ) - 1 );
		if ( $last || empty( $c['url'] ) ) {
			$out .= '<li aria-current="page">' . esc_html( $c['label'] ) . '</li>';
		} else {
			$out .= '<li><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['label'] ) . '</a></li>';
		}
	}
	$out .= '</ol></nav>';
	return $out;
}

/**
 * Interior page hero (all variants).
 */
function wcool_render_page_hero( $attrs ) {
	$variant = isset( $attrs['variant'] ) ? $attrs['variant'] : 'service';
	$crumbs  = isset( $attrs['crumbs'] ) ? $attrs['crumbs'] : array();
	$actions = isset( $attrs['actions'] ) ? $attrs['actions'] : array();
	$has_img = ! empty( $attrs['imageId'] ) || ! empty( $attrs['imageUrl'] );

	// Solutions pages use the split-hero layout instead of pg-hero.
	if ( 0 === strpos( $variant, 'split-hero' ) ) {
		$out  = '<section class="split-hero ' . esc_attr( $variant ) . '">';
		$out .= $has_img ? '<div class="split-hero__media">' . wcool_img( $attrs, 'img' ) . '</div>' : '';
		$out .= '<div class="split-hero__body"><div class="container">';
		$out .= wcool_crumbs_html( $crumbs );
		if ( ! empty( $attrs['eyebrow'] ) ) {
			$out .= '<p class="kicker kicker--light"><span class="kicker__line"></span>'
				. esc_html( $attrs['eyebrow'] ) . '</p>';
		}
		$out .= '<h1 class="pg-hero__title">' . wp_kses_post( $attrs['title'] ?? '' ) . '</h1>';
		if ( ! empty( $attrs['lede'] ) ) {
			$out .= '<p class="pg-hero__lede">' . wp_kses_post( $attrs['lede'] ) . '</p>';
		}
		$out .= '</div></div></section>';
		return $out;
	}

	$out  = '<section class="pg-hero pg-hero--' . sanitize_html_class( $variant ) . '">';
	if ( $has_img ) {
		$out .= '<div class="pg-hero__bg" aria-hidden="true">' . wcool_img( $attrs, 'img' ) . '</div>';
	}
	$out .= '<div class="container pg-hero__inner">';
	$out .= wcool_crumbs_html( $crumbs );
	if ( ! empty( $attrs['eyebrow'] ) ) {
		$out .= '<p class="kicker kicker--light pg-hero__eyebrow"><span class="kicker__line"></span>'
			. esc_html( $attrs['eyebrow'] ) . '</p>';
	}
	$out .= '<h1 class="pg-hero__title">' . wp_kses_post( $attrs['title'] ?? '' ) . '</h1>';
	if ( ! empty( $attrs['badge'] ) ) {
		$out .= '<span class="pg-hero__badge">' . esc_html( $attrs['badge'] ) . '</span>';
	}
	if ( ! empty( $attrs['lede'] ) ) {
		$out .= '<p class="pg-hero__lede">' . wp_kses_post( $attrs['lede'] ) . '</p>';
	}
	if ( $actions ) {
		$out .= '<div class="pg-hero__actions">';
		foreach ( $actions as $b ) {
			$out .= wcool_btn( $b );
		}
		$out .= '</div>';
	}
	$out .= '</div></section>';
	return $out;
}

/* ---------------------------------------------------------------------------
 * Generic section + content pieces
 * ------------------------------------------------------------------------- */

/**
 * Heading with anchor id (TOC targets) — levels 2-4.
 */
function wcool_render_heading( $attrs ) {
	$level   = ! empty( $attrs['level'] ) ? (int) $attrs['level'] : 2;
	$level   = max( 2, min( 4, $level ) );
	$class  = ! empty( $attrs['className'] ) ? trim( $attrs['className'] ) : '';
	$cls    = $class ? ' class="' . esc_attr( $class ) . '"' : '';
	$id     = ! empty( $attrs['id'] ) ? ' id="' . esc_attr( $attrs['id'] ) . '"' : '';
	return '<h' . $level . $cls . $id . '>'
		. wp_kses_post( $attrs['content'] ?? '' ) . '</h' . $level . '>';
}

/**
 * About split (homepage): visual + badge, body copy with points.
 */
function wcool_render_about_split( $attrs ) {
	$points = (array) ( $attrs['points'] ?? array() );
	$out    = '<section class="about section">';
	$out   .= '<div class="container about__grid">';
	$out   .= '<div class="about__visual">' . wcool_img( $attrs, 'img' );
	if ( ! empty( $attrs['badge'] ) ) {
		$badge = (array) $attrs['badge'];
		$out  .= '<div class="about__badge"><span class="about__badge-label">'
			. esc_html( $badge['label'] ?? '' ) . '</span><strong>'
			. esc_html( $badge['value'] ?? '' ) . '</strong><span class="about__badge-sub">'
			. esc_html( $badge['sub'] ?? '' ) . '</span></div>';
	}
	$out .= '</div><div class="about__body">';
	$out .= '<p class="kicker"><span class="kicker__line"></span>' . esc_html( $attrs['kicker'] ?? '' ) . '</p>';
	$out .= '<h2 class="h2">' . wp_kses_post( $attrs['title'] ?? '' ) . '</h2>';
	$out .= '<p class="lead">' . wp_kses_post( $attrs['lead'] ?? '' ) . '</p>';
	if ( ! empty( $attrs['body'] ) ) {
		$out .= '<p class="p">' . wp_kses_post( $attrs['body'] ) . '</p>';
	}
	if ( $points ) {
		$out .= '<ul class="about__points">';
		foreach ( $points as $li ) {
			$out .= '<li class="li">' . wp_kses_post( $li ) . '</li>';
		}
		$out .= '</ul>';
	}
	if ( ! empty( $attrs['linkUrl'] ) ) {
		$out .= wcool_btn(
			array(
				'text'    => $attrs['linkText'] ?? '',
				'url'     => $attrs['linkUrl'],
				'variant' => 'outline',
			)
		);
	}
	$out .= '</div></div></section>';
	return $out;
}

/**
 * Generic <section> wrapper around inner blocks (className = static classes).
 */
function wcool_render_section( $attrs, $content, $block ) {
	$class = isset( $attrs['className'] ) ? trim( $attrs['className'] ) : 'content-sec';
	$id    = ! empty( $attrs['id'] ) ? ' id="' . esc_attr( $attrs['id'] ) . '"' : '';
	return '<section class="' . esc_attr( $class ) . '"' . $id . '>' . wcool_inner( $block ) . '</section>';
}

/**
 * Media block: split (image + side text), feature (image + steps list),
 * about-style visual (image + badge), solutions-style panel text.
 */
function wcool_render_media_block( $attrs ) {
	$variant = isset( $attrs['variant'] ) ? $attrs['variant'] : 'split';
	$heading = isset( $attrs['heading'] ) ? $attrs['heading'] : '';
	$body    = isset( $attrs['body'] ) ? $attrs['body'] : '';
	$list    = isset( $attrs['list'] ) ? $attrs['list'] : array();
	$link    = isset( $attrs['link'] ) ? $attrs['link'] : array();
	$badge   = isset( $attrs['badge'] ) ? $attrs['badge'] : array();

	if ( 'feature' === $variant ) {
		$out  = '<div class="feature">';
		$out .= '<div class="feature__media">' . wcool_img( $attrs, 'img' ) . '</div>';
		$out .= '<div class="feature__body">';
		if ( $heading ) {
			$out .= '<h2 class="h2">' . wp_kses_post( $heading ) . '</h2>';
		}
		if ( $body ) {
			$out .= '<p class="p">' . wp_kses_post( $body ) . '</p>';
		}
		if ( $list ) {
			$out .= '<ol class="steps-list">';
			foreach ( $list as $li ) {
				$out .= '<li class="li">' . wp_kses_post( $li ) . '</li>';
			}
			$out .= '</ol>';
		}
		$out .= '</div></div>';
		return $out;
	}

	// split (default): media + side copy, optional badge overlay.
	$out  = '<div class="split' . ( 'about' === $variant ? ' split--about' : '' ) . '">';
	$out .= '<div class="split__media">' . wcool_img( $attrs, 'img' );
	if ( $badge ) {
		$out .= '<div class="about__badge"><span class="about__badge-label">'
			. esc_html( $badge['label'] ?? '' ) . '</span><strong>'
			. esc_html( $badge['value'] ?? '' ) . '</strong><span class="about__badge-sub">'
			. esc_html( $badge['sub'] ?? '' ) . '</span></div>';
	}
	$out .= '</div>';
	$out .= '<div class="split__side">';
	if ( $heading ) {
		$out .= '<h2 class="h2">' . wp_kses_post( $heading ) . '</h2>';
	}
	if ( $body ) {
		$out .= '<p class="lead">' . wp_kses_post( $body ) . '</p>';
	}
	if ( $list ) {
		$out .= '<ul class="about__points">';
		foreach ( $list as $li ) {
			$out .= '<li class="li">' . wp_kses_post( $li ) . '</li>';
		}
		$out .= '</ul>';
	}
	if ( $link && ! empty( $link['url'] ) ) {
		$out .= wcool_btn(
			array(
				'text'    => $link['text'] ?? '',
				'url'     => $link['url'],
				'variant' => $link['variant'] ?? 'outline',
			)
		);
	}
	$out .= '</div></div>';
	return $out;
}

/**
 * Button.
 */
function wcool_render_button( $attrs ) {
	return wcool_btn( $attrs );
}

/**
 * CTA band (kicker/title/text/buttons) — used inside prose.
 */
function wcool_render_cta_band( $attrs ) {
	$class = isset( $attrs['className'] ) ? ' ' . trim( $attrs['className'] ) : '';
	$out   = '<div class="ctaband' . esc_attr( $class ) . '">';
	if ( ! empty( $attrs['title'] ) ) {
		$out .= '<h2 class="h2">' . wp_kses_post( $attrs['title'] ) . '</h2>';
	}
	if ( ! empty( $attrs['text'] ) ) {
		$out .= '<p class="p">' . wp_kses_post( $attrs['text'] ) . '</p>';
	}
	$out .= '<div class="ctaband__actions">';
	foreach ( (array) ( $attrs['buttons'] ?? array() ) as $b ) {
		$out .= wcool_btn( $b );
	}
	$out .= '</div></div>';
	return $out;
}

/**
 * Warning callout (content-sec sec--warn + warnbox).
 */
function wcool_render_alert( $attrs ) {
	$id    = ! empty( $attrs['id'] ) ? ' id="' . esc_attr( $attrs['id'] ) . '"' : '';
	$class = ! empty( $attrs['className'] ) ? ' ' . trim( $attrs['className'] ) : ' sec--warn';
	$out   = '<section class="content-sec' . esc_attr( $class ) . '"' . $id . '>';
	$out  .= '<h2>' . wp_kses_post( $attrs['title'] ?? '' ) . '</h2>';
	$out  .= '<div class="warnbox" data-reveal>';
	$out  .= '<span aria-hidden="true" class="warnbox__ico"><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="M12 4 3 20h18L12 4Z"/><path d="M12 10.5v4.2"/><path d="M12 17.4h.01"/></svg></span>';
	$out  .= '<div class="warnbox__body"><p>' . wp_kses_post( $attrs['body'] ?? '' ) . '</p></div>';
	$out  .= '</div></section>';
	return $out;
}

/**
 * Compare (VS) block.
 */
function wcool_render_compare( $attrs ) {
	$left    = isset( $attrs['left'] ) ? $attrs['left'] : array();
	$right   = isset( $attrs['right'] ) ? $attrs['right'] : array();
	$variant = ! empty( $attrs['variant'] ) ? ' ' . sanitize_html_class( $attrs['variant'] ) : '';
	$class   = ! empty( $attrs['className'] ) ? ' ' . trim( $attrs['className'] ) : '';
	$out     = '<div class="vs' . $variant . esc_attr( $class ) . '">';
	foreach ( array( $left, $right ) as $i => $side ) {
		$alt = 1 === $i ? ' vs__side--alt' : '';
		$out .= '<div class="vs__side' . $alt . '">';
		$out .= '<p class="vs__head">' . esc_html( $side['head'] ?? '' ) . '</p>';
		$out .= '<dl class="vs__rows">';
		foreach ( (array) ( $side['rows'] ?? array() ) as $r ) {
			$out .= '<div class="vs__row"><dt class="dt">' . wp_kses_post( $r['dt'] ?? '' )
				. '</dt><dd class="dd">' . wp_kses_post( $r['dd'] ?? '' ) . '</dd></div>';
		}
		$out .= '</dl></div>';
		if ( 0 === $i ) {
			$out .= '<span class="vs__badge">VS</span>';
		}
	}
	$out .= '</div>';
	return $out;
}

/**
 * Flow (ordered steps as rows).
 */
function wcool_render_flow( $attrs ) {
	$id    = ! empty( $attrs['id'] ) ? ' id="' . esc_attr( $attrs['id'] ) . '"' : '';
	$class = ! empty( $attrs['className'] ) ? ' ' . trim( $attrs['className'] ) : ' sec--flow';
	$out   = '<section class="content-sec' . esc_attr( $class ) . '"' . $id . '>';
	$out  .= '<h2>' . wp_kses_post( $attrs['title'] ?? '' ) . '</h2>';
	$out  .= '<ol class="flow">';
	foreach ( (array) ( $attrs['items'] ?? array() ) as $i => $item ) {
		$out .= '<li class="flow__item" data-reveal><span class="flow__no">'
			. esc_html( $item['no'] ?? str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) )
			. '</span><span class="flow__txt">' . wp_kses_post( $item['text'] ?? '' ) . '</span></li>';
	}
	$out .= '</ol></section>';
	return $out;
}

/**
 * Table (head + rows), static-site markup (no figure wrapper).
 */
function wcool_render_table( $attrs ) {
	$class = ! empty( $attrs['className'] ) ? trim( $attrs['className'] ) : 'tbl';
	$head  = (array) ( $attrs['head'] ?? array() );
	$rows  = (array) ( $attrs['rows'] ?? array() );
	$out   = '<table class="' . esc_attr( $class ) . '">';
	if ( $head ) {
		$out .= '<thead><tr>';
		foreach ( $head as $h ) {
			$out .= '<th>' . wp_kses_post( $h ) . '</th>';
		}
		$out .= '</tr></thead>';
	}
	$out .= '<tbody>';
	foreach ( $rows as $r ) {
		$out .= '<tr>';
		foreach ( (array) $r as $c ) {
			$out .= '<td>' . wp_kses_post( $c ) . '</td>';
		}
		$out .= '</tr>';
	}
	$out .= '</tbody></table>';
	return $out;
}

/* ---------------------------------------------------------------------------
 * Repeats (parent renders wrapper + inner; child renders one item)
 * ------------------------------------------------------------------------- */

/**
 * Generic inner wrapper — per-block class map.
 */
function wcool_render_inner_wrapper( $attrs, $content, $block ) {
	$block = wcool_block_arr( $block );
	$map   = array(
		'wcool/card-grid'   => array( 'div', 'dir-grid' ),
		'wcool/steps'       => array( 'ol', 'steps' ),
		'wcool/value-grid'  => array( 'ol', 'why__grid' ),
		'wcool/price-strip' => array( 'div', 'pricestrip' ),
	);
	$name  = $block['blockName'];
	$tag   = $map[ $name ][0];
	$class = $map[ $name ][1];
	if ( ! empty( $attrs['className'] ) ) {
		$class .= ' ' . trim( $attrs['className'] );
	}
	return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . wcool_inner( $block ) . '</' . $tag . '>';
}

/**
 * Card (related/dir/blog style).
 */
function wcool_render_card( $attrs ) {
	$url     = $attrs['url'] ?? '';
	$variant = $attrs['variant'] ?? 'rel';
	$inner   = '';
	if ( 'dir' === $variant || 'post' === $variant ) {
		$inner .= '<strong>' . wp_kses_post( $attrs['title'] ?? '' ) . '</strong>';
		if ( ! empty( $attrs['text'] ) ) {
			$inner .= '<span>' . wp_kses_post( $attrs['text'] ) . '</span>';
		}
		$inner .= '<span class="dir-card__go">&rarr;</span>';
		$cls    = 'dir-card' . ( 'post' === $variant ? ' dir-card--post' : '' );
	} else {
		if ( ! empty( $attrs['tag'] ) ) {
			$inner .= '<span class="rel-card__tag">' . esc_html( $attrs['tag'] ) . '</span>';
		}
		$inner .= '<strong class="strong">' . wp_kses_post( $attrs['title'] ?? '' ) . '</strong>';
		if ( ! empty( $attrs['text'] ) ) {
			$inner .= '<span class="rel-card__text">' . wp_kses_post( $attrs['text'] ) . '</span>';
		}
		$inner .= '<span class="rel-card__go">' . esc_html__( 'View page →', 'wcool-aircon' ) . '</span>';
		$cls    = 'rel-card';
	}
	if ( ! empty( $attrs['className'] ) ) {
		$cls .= ' ' . trim( $attrs['className'] );
	}
	return '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $url ) . '">' . $inner . '</a>';
}

/**
 * Step (inside wcool/steps).
 */
function wcool_render_step( $attrs ) {
	$no = $attrs['no'] ?? '';
	return '<li class="steps__item"><span class="steps__no">' . esc_html( $no ) . '</span>'
		. '<h3 class="h3">' . wp_kses_post( $attrs['title'] ?? '' ) . '</h3>'
		. '<p class="p">' . wp_kses_post( $attrs['text'] ?? '' ) . '</p></li>';
}

/**
 * Value item (inside wcool/value-grid).
 */
function wcool_render_value_item( $attrs ) {
	return '<li class="why__item"><span class="why__no">' . esc_html( $attrs['no'] ?? '' ) . '</span>'
		. '<h3 class="h3">' . wp_kses_post( $attrs['title'] ?? '' ) . '</h3>'
		. '<p class="p">' . wp_kses_post( $attrs['text'] ?? '' ) . '</p></li>';
}

/**
 * FAQ list — details/summary everywhere (homepage + page variants).
 */
function wcool_render_faq( $attrs, $content, $block ) {
	$variant = $attrs['variant'] ?? 'page';
	$list    = '';
	if ( 'page' === $variant ) {
		$class = 'faq__list faq__list--page';
		if ( ! empty( $attrs['className'] ) ) {
			$class .= ' ' . trim( $attrs['className'] );
		}
		$list = '<div class="' . esc_attr( $class ) . '">' . wcool_inner( $block ) . '</div>';
	} else {
		$list = '<div class="faq__list">' . wcool_inner( $block ) . '</div>';
		$head = '<header class="section__head faq__head"><div>';
		if ( ! empty( $attrs['kicker'] ) ) {
			$head .= '<p class="kicker"><span class="kicker__line"></span>' . esc_html( $attrs['kicker'] ) . '</p>';
		}
		if ( ! empty( $attrs['title'] ) ) {
			$head .= '<h2 class="h2">' . wp_kses_post( $attrs['title'] ) . '</h2>';
		}
		$head .= '</div>';
		if ( ! empty( $attrs['intro'] ) ) {
			$head .= '<p class="section__intro">' . wp_kses_post( $attrs['intro'] ) . '</p>';
		}
		$head .= '</header>';
		return '<section class="faq section"><div class="container faq__grid">' . $head . $list . '</div></section>';
	}
	return $list;
}

/**
 * FAQ item (details/summary).
 */
function wcool_render_faq_item( $attrs ) {
	$q = $attrs['question'] ?? '';
	$a = $attrs['answer'] ?? '';
	return '<details class="faq__item"><summary class="summary"><span class="faq__sign" aria-hidden="true"></span>'
		. '<span class="faq__q">' . wp_kses_post( $q ) . '</span></summary>'
		. '<div class="faq__body"><p class="p">' . wp_kses_post( $a ) . '</p></div></details>';
}

/**
 * Price cell (kept for completeness; pricing sections use wcool/section).
 */
function wcool_render_price_cell( $attrs ) {
	$out  = '<li class="snapshot__cell">';
	$out .= '<span class="snapshot__label">' . esc_html( $attrs['label'] ?? '' ) . '</span>';
	$out .= '<strong class="snapshot__fig">' . wp_kses_post( $attrs['value'] ?? '' ) . '</strong>';
	if ( ! empty( $attrs['note'] ) ) {
		$out .= '<span class="snapshot__note">' . esc_html( $attrs['note'] ) . '</span>';
	}
	if ( ! empty( $attrs['url'] ) ) {
		$out .= '<a href="' . esc_url( $attrs['url'] ) . '">' . esc_html( $attrs['linkText'] ?? '' ) . '</a>';
	}
	$out .= '</li>';
	return $out;
}

/**
 * Related strip.
 */
function wcool_render_related( $attrs, $content, $block ) {
	$out  = '<section class="related">';
	$out .= '<div class="container">';
	$out .= '<header class="related__head"><p class="kicker"><span class="kicker__line"></span>'
		. esc_html( $attrs['kicker'] ?? __( 'Related', 'wcool-aircon' ) ) . '</p></header>';
	$out .= '<div class="related__grid">' . wcool_inner( $block ) . '</div>';
	$out .= '</div></section>';
	return $out;
}

/**
 * Related card.
 */
function wcool_render_rel_card( $attrs ) {
	return '<a class="rel-card" href="' . esc_url( $attrs['url'] ?? '' ) . '">'
		. '<span class="rel-card__tag">' . esc_html( $attrs['tag'] ?? '' ) . '</span>'
		. '<strong class="strong">' . wp_kses_post( $attrs['title'] ?? '' ) . '</strong>'
		. '<span class="rel-card__go">' . esc_html__( 'View page →', 'wcool-aircon' ) . '</span></a>';
}

/**
 * Chip list (chip-wall / areas chips / brand chips).
 */
function wcool_render_chip_list( $attrs, $content, $block ) {
	$variant = $attrs['variant'] ?? 'chips';

	if ( 'brandbar' === $variant ) {
		$out  = '<div class="brandbar"><div class="container">';
		$out .= '<span class="brandbar__label">' . esc_html( $attrs['label'] ?? '' ) . '</span>';
		$out .= '<ul>' . wcool_inner( $block ) . '</ul>';
		$out .= '</div></div>';
		return $out;
	}

	$ul_class = 'chip-wall';
	if ( 'areas' === $variant ) {
		$ul_class = 'areas__chips';
	}
	if ( ! empty( $attrs['className'] ) ) {
		$ul_class .= ' ' . trim( $attrs['className'] );
	}
	$out = '';
	if ( ! empty( $attrs['label'] ) ) {
		$out .= '<span class="solutions__props-label">' . esc_html( $attrs['label'] ) . '</span>';
	}
	$out .= '<ul class="' . esc_attr( $ul_class ) . '">' . wcool_inner( $block ) . '</ul>';
	return $out;
}

/**
 * Chip item.
 */
function wcool_render_chip_item( $attrs ) {
	$classes = array();
	if ( ! empty( $attrs['accent'] ) ) {
		$classes[] = 'areas__chip--accent';
	}
	if ( ! empty( $attrs['current'] ) ) {
		$classes[] = 'is-current';
	}
	$li_class = $classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : '';
	$label    = esc_html( $attrs['label'] ?? '' );
	$url      = $attrs['url'] ?? '';
	$inner    = $url ? '<a href="' . esc_url( $url ) . '">' . $label . '</a>' : $label;
	return '<li' . $li_class . '>' . $inner . '</li>';
}

/* ---------------------------------------------------------------------------
 * Homepage designed sections (self-contained)
 * ------------------------------------------------------------------------- */

/**
 * Trust strip.
 */
function wcool_render_trust_strip( $attrs ) {
	$out  = '<section class="trust">';
	$out .= '<div class="container trust__grid">';
	foreach ( (array) ( $attrs['items'] ?? array() ) as $it ) {
		$icon = $it['icon'] ?? 'check';
		$out .= '<div class="trust__item">';
		$out .= '<span class="trust__ico">' . wcool_icon( $icon ) . '</span>';
		$out .= '<div><strong>' . esc_html( $it['strong'] ?? '' ) . '</strong><span>'
			. esc_html( $it['span'] ?? '' ) . '</span></div></div>';
	}
	$out .= '</div></section>';
	return $out;
}

/**
 * Feature cards + numbered index (homepage services section).
 */
function wcool_render_feature_index( $attrs ) {
	$out  = '<section class="services section section--dark">';
	$out .= '<div class="container">';
	$out .= wcool_head(
		array(
			'kicker' => $attrs['kicker'] ?? '',
			'title'  => $attrs['title'] ?? '',
			'intro'  => $attrs['intro'] ?? '',
			'light'  => true,
		)
	);
	$out .= '<div class="feat">';
	foreach ( (array) ( $attrs['cards'] ?? array() ) as $c ) {
		$cls = 'feat__card';
		if ( ! empty( $c['size'] ) ) {
			$cls .= ' feat__card--' . sanitize_html_class( $c['size'] );
		}
		$out .= '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $c['url'] ?? '' ) . '">';
		$out .= wcool_img( $c, 'img' );
		$out .= '<span class="feat__label">' . esc_html( $c['label'] ?? '' ) . '</span></a>';
	}
	$out .= '</div>';
	$out .= '<ol class="index">';
	foreach ( (array) ( $attrs['rows'] ?? array() ) as $r ) {
		$out .= '<li class="index__row"><a href="' . esc_url( $r['url'] ?? '' ) . '">'
			. '<span class="index__no">' . esc_html( $r['no'] ?? '' ) . '</span>'
			. '<span class="index__name">' . esc_html( $r['name'] ?? '' ) . '</span>'
			. ( ! empty( $r['note'] ) ? '<span class="index__note">' . esc_html( $r['note'] ) . '</span>' : '' )
			. '</a></li>';
	}
	$out .= '</ol>';
	$out .= '</div></section>';
	return $out;
}

/**
 * Solutions panels + property chips (homepage).
 */
function wcool_render_solutions_panels( $attrs ) {
	$out  = '<section class="solutions">';
	$out .= '<div class="container solutions__head">';
	if ( ! empty( $attrs['kicker'] ) ) {
		$out .= '<p class="kicker"><span class="kicker__line"></span>' . esc_html( $attrs['kicker'] ) . '</p>';
	}
	if ( ! empty( $attrs['title'] ) ) {
		$out .= '<h2 class="h2">' . wp_kses_post( $attrs['title'] ) . '</h2>';
	}
	$out .= '</div>';
	foreach ( (array) ( $attrs['panels'] ?? array() ) as $p ) {
		$out .= '<a class="solutions__panel" href="' . esc_url( $p['url'] ?? '' ) . '">';
		$out .= wcool_img( $p, 'img' );
		$out .= '<span class="solutions__scrim"></span>';
		$out .= '<span class="solutions__text">';
		$out .= '<span class="solutions__tag">' . esc_html( $p['tag'] ?? '' ) . '</span>';
		$out .= '<strong class="strong">' . esc_html( $p['strong'] ?? '' ) . '</strong>';
		$out .= '<span class="solutions__copy">' . esc_html( $p['copy'] ?? '' ) . '</span>';
		$out .= '<span class="solutions__link">' . esc_html( $p['link'] ?? '' ) . '</span>';
		$out .= '</span></a>';
	}
	$out .= '<div class="container solutions__props">';
	$out .= wcool_render_chip_list(
		array(
			'label'   => $attrs['propsLabel'] ?? '',
			'variant' => 'chips',
		),
		'',
		array(
			'innerBlocks' => array_map(
				function ( $c ) {
					return array(
						'blockName'    => 'wcool/chip-item',
						'attrs'        => $c,
						'innerBlocks'  => array(),
						'innerHTML'    => '',
						'innerContent' => array(),
					);
				},
				(array) ( $attrs['props'] ?? array() )
			),
		)
	);
	$out .= '</div></section>';
	return $out;
}

/**
 * Price snapshot (homepage).
 */
function wcool_render_price_snapshot( $attrs ) {
	$out  = '<section class="snapshot section section--dark">';
	$out .= '<div class="container">';
	$out .= wcool_head(
		array(
			'kicker' => $attrs['kicker'] ?? '',
			'title'  => $attrs['title'] ?? '',
			'intro'  => $attrs['intro'] ?? '',
			'light'  => true,
		)
	);
	$out .= '<ul class="snapshot__grid">';
	foreach ( (array) ( $attrs['cells'] ?? array() ) as $c ) {
		$out .= wcool_render_price_cell( $c );
	}
	$out .= '</ul>';
	if ( ! empty( $attrs['actions'] ) ) {
		$out .= '<div class="snapshot__actions">';
		foreach ( $attrs['actions'] as $b ) {
			$out .= wcool_btn( $b );
		}
		$out .= '</div>';
	}
	$out .= '</div></section>';
	return $out;
}

/**
 * Areas band (homepage, dark with photo).
 */
function wcool_render_areas_band( $attrs ) {
	$out  = '<section class="areas section--dark">';
	$out .= '<div class="areas__media" aria-hidden="true">' . wcool_img( $attrs, 'img' ) . '</div>';
	$out .= '<div class="areas__scrim" aria-hidden="true"></div>';
	$out .= '<div class="container areas__content">';
	$out .= '<div>';
	if ( ! empty( $attrs['kicker'] ) ) {
		$out .= '<p class="kicker kicker--light"><span class="kicker__line"></span>' . esc_html( $attrs['kicker'] ) . '</p>';
	}
	if ( ! empty( $attrs['title'] ) ) {
		$out .= '<h2 class="h2">' . wp_kses_post( $attrs['title'] ) . '</h2>';
	}
	if ( ! empty( $attrs['lead'] ) ) {
		$out .= '<p class="areas__lead">' . wp_kses_post( $attrs['lead'] ) . '</p>';
	}
	$out .= '<ul class="areas__chips">';
	foreach ( (array) ( $attrs['chips'] ?? array() ) as $i => $c ) {
		$accent = ( $i === count( $attrs['chips'] ) - 1 ) ? ' class="areas__chip--accent"' : '';
		$out   .= '<li' . $accent . '>' . esc_html( $c ) . '</li>';
	}
	$out .= '</ul></div>';
	$out .= '<address class="areas__card"><strong class="strong">' . esc_html__( 'Registered Office', 'wcool-aircon' ) . '</strong>';
	$out .= '<span class="span">' . esc_html( WCOOL_ADDR ) . '</span>';
	$out .= '<a href="tel:' . esc_attr( WCOOL_TEL ) . '">' . esc_html( WCOOL_PHONE ) . '</a>';
	$out .= '<a href="mailto:' . esc_attr( WCOOL_EMAIL ) . '">' . esc_html( WCOOL_EMAIL ) . '</a>';
	$out .= '</address>';
	$out .= '</div></section>';
	return $out;
}

/**
 * Brand / system groups (homepage).
 */
function wcool_render_brand_groups( $attrs ) {
	$out  = '<section class="brandsys section section--tint">';
	$out .= '<div class="container">';
	$out .= wcool_head(
		array(
			'kicker' => $attrs['kicker'] ?? '',
			'title'  => $attrs['title'] ?? '',
		)
	);
	$out .= '<div class="brandsys__groups">';
	foreach ( (array) ( $attrs['groups'] ?? array() ) as $g ) {
		$out .= '<div class="brandsys__group"><h3 class="h3">' . esc_html( $g['title'] ?? '' ) . '</h3>';
		$out .= '<ul class="chip-wall">';
		foreach ( (array) ( $g['items'] ?? array() ) as $it ) {
			$out .= isset( $it['url'] ) && $it['url']
				? '<li class="li"><a href="' . esc_url( $it['url'] ) . '">' . esc_html( $it['label'] ) . '</a></li>'
				: '<li class="li">' . esc_html( $it['label'] ?? $it ) . '</li>';
		}
		$out .= '</ul></div>';
	}
	$out .= '</div></div></section>';
	return $out;
}

/**
 * Brand marquee (images[] — rendered twice, second copy aria-hidden).
 */
function wcool_render_brand_marquee( $attrs ) {
	$images = (array) ( $attrs['images'] ?? array() );
	$seq    = '';
	foreach ( $images as $im ) {
		$alt   = $im['imageAlt'] ?? ( $im['alt'] ?? '' );
		$url   = $im['url'] ?? $im['imageUrl'] ?? '';
		$id    = $im['imageId'] ?? 0;
		$link  = $im['link'] ?? '';
		$w     = $im['width'] ?? 0;
		$h     = $im['height'] ?? 0;
		$img   = '';
		if ( $id ) {
			$img = wp_get_attachment_image(
				(int) $id,
				'full',
				array(
					'alt'     => $alt,
					'loading' => 'lazy',
					'width'   => $w ? $w : null,
					'height'  => $h ? $h : null,
				),
				false
			);
		}
		if ( ! $img && $url ) {
			$img = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy"'
				. ( $w ? ' width="' . (int) $w . '"' : '' ) . ( $h ? ' height="' . (int) $h . '"' : '' ) . ' />';
		}
		if ( ! $img ) {
			continue;
		}
		$seq .= '<a class="brandmq__item" href="' . esc_url( $link ? $link : home_url( '/' ) ) . '">' . $img . '</a>';
	}
	$title = $attrs['title'] ?? __( 'Brands we serve', 'wcool-aircon' );
	$id    = 'brandband-title';
	return '<section class="brandband" aria-labelledby="' . esc_attr( $id ) . '">'
		. '<div class="container"><h2 class="brandband__title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2>'
		. '<div class="brandmq" aria-label="Brands we service and install"><div class="brandmq__viewport"><div class="brandmq__track">'
		. '<div class="brandmq__seq">' . $seq . '</div>'
		. '<div class="brandmq__seq" aria-hidden="true">' . $seq . '</div>'
		. '</div></div></div></div></section>';
}

/* ---------------------------------------------------------------------------
 * Layout / sidebar / form
 * ------------------------------------------------------------------------- */

/**
 * Page layout: article (all inner blocks except the sidebar card) + aside.
 * TOC is built from the rendered article headings (static parity).
 */
function wcool_render_layout( $attrs, $content, $block ) {
	$block    = wcool_block_arr( $block );
	$has_side = ! array_key_exists( 'hasSide', $attrs ) || ! empty( $attrs['hasSide'] );
	$article  = '';
	$side     = '';
	foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $inner ) {
		$html = render_block( $inner );
		if ( 'wcool/sidebar' === ( $inner['blockName'] ?? '' ) ) {
			$side = $html;
		} else {
			$article .= $html;
		}
	}
	$out  = '<div class="container pg__layout">';
	$out .= '<article class="pg__main prose">' . $article . '</article>';
	if ( $has_side && '' !== $side ) {
		$toc = wcool_build_toc( $article );
		$out .= '<aside class="side" aria-label="Page utilities"><div class="side__sticky">';
		$out .= $toc;
		$out .= $side;
		$out .= '</div></aside>';
	}
	$out .= '</div>';
	return $out;
}

/**
 * "On this page" TOC from rendered article headings (h2 with id).
 *
 * @param string $article_html Rendered article HTML.
 * @return string
 */
function wcool_build_toc( $article_html ) {
	if ( ! preg_match_all( '/<h2[^>]*id="([^"]+)"[^>]*>(.*?)<\/h2>/is', $article_html, $m, PREG_SET_ORDER ) ) {
		return '';
	}
	$items = '';
	foreach ( $m as $row ) {
		$text = trim( wp_strip_all_tags( $row[2] ) );
		if ( '' === $text ) {
			continue;
		}
		$items .= '<li><a href="#' . esc_attr( $row[1] ) . '">' . esc_html( $text ) . '</a></li>';
	}
	if ( '' === $items ) {
		return '';
	}
	return '<details class="side__toc" open><summary>' . esc_html__( 'On this page', 'wcool-aircon' ) . '</summary><ul>' . $items . '</ul></details>';
}

/**
 * Sidebar card (price teaser + CTA). TOC is added by wcool_render_layout.
 */
function wcool_toc_items() {
	$post = get_post();
	if ( ! $post ) {
		return array();
	}
	$items = array();
	$walk  = function ( $blocks ) use ( &$walk, &$items ) {
		foreach ( $blocks as $b ) {
			if ( 'wcool/section' === ( $b['blockName'] ?? '' ) && ! empty( $b['attrs']['id'] ) ) {
				$title = '';
				foreach ( ( $b['innerBlocks'] ?? array() ) as $in ) {
					if ( 'core/heading' === ( $in['blockName'] ?? '' ) ) {
						if ( preg_match( '/<h[23][^>]*>(.*?)<\/h[23]>/s', $in['innerHTML'] ?? '', $m ) ) {
							$title = trim( wp_strip_all_tags( $m[1] ) );
						}
						break;
					}
				}
				if ( $title ) {
					$items[] = array(
						'id'    => (string) $b['attrs']['id'],
						'title' => $title,
					);
				}
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$walk( $b['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( $post->post_content ) );
	return $items;
}

function wcool_render_sidebar( $attrs ) {
	$out = '';
	if ( ! empty( $attrs['office'] ) ) {
		$o   = (array) $attrs['office'];
		$out .= '<div class="side__card">';
		$out .= '<span class="side__label">' . esc_html( $o['label'] ?? '' ) . '</span>';
		if ( ! empty( $o['text'] ) ) {
			$out .= '<p>' . esc_html( $o['text'] ) . '</p>';
		}
		foreach ( (array) ( $o['buttons'] ?? array() ) as $b ) {
			$variant = ( 'ghost-dark' === ( $b['variant'] ?? '' ) ) ? 'ghost-dark' : 'navy';
			$out    .= '<a class="btn btn--' . $variant . '" href="' . esc_url( $b['url'] ?? '' ) . '">'
				. esc_html( $b['text'] ?? '' ) . '</a>';
		}
		$out .= '</div>';
		return $out;
	}
	if ( ! empty( $attrs['toc'] ) ) {
		$toc = wcool_toc_items();
		if ( $toc ) {
			$out .= '<details class="side__toc" open><summary>' . esc_html__( 'On this page', 'wcool-aircon' ) . '</summary><ul>';
			foreach ( $toc as $it ) {
				$out .= '<li><a href="#' . esc_attr( $it['id'] ) . '">' . esc_html( $it['title'] ) . '</a></li>';
			}
			$out .= '</ul></details>';
		}
	}
	if ( ! empty( $attrs['priceTitle'] ) || ! empty( $attrs['priceRows'] ) ) {
		$out .= '<div class="side__price">';
		$out .= '<span class="side__label">' . esc_html( $attrs['priceTitle'] ?? __( 'Rate guide', 'wcool-aircon' ) ) . '</span>';
		foreach ( (array) ( $attrs['priceRows'] ?? array() ) as $row ) {
			$out .= '<p>' . wp_kses_post( $row ) . '</p>';
		}
		if ( ! empty( $attrs['priceLink']['url'] ) ) {
			$out .= '<a class="btn btn--outline" href="' . esc_url( $attrs['priceLink']['url'] ) . '">'
				. esc_html( $attrs['priceLink']['text'] ?? '' ) . '</a>';
		}
		$out .= '</div>';
	}
	$out .= '<div class="side__cta">';
	$out .= '<span class="side__label">' . esc_html__( 'Need this service?', 'wcool-aircon' ) . '</span>';
	$out .= wcool_btn(
		array(
			'text'    => 'Call ' . WCOOL_PHONE,
			'url'     => 'tel:' . WCOOL_TEL,
			'variant' => 'teal',
			'icon'    => 'phone',
		)
	);
	$out .= wcool_btn(
		array(
			'text'    => __( 'WhatsApp us', 'wcool-aircon' ),
			'url'     => WCOOL_WA_URL,
			'variant' => 'navy',
			'icon'    => 'wa',
			'newTab'  => true,
		)
	);
	$out .= wcool_btn(
		array(
			'text'    => __( 'Book online', 'wcool-aircon' ),
			'url'     => WCOOL_BOOKING_URL,
			'variant' => 'outline',
			'icon'    => 'cal',
		)
	);
	$out .= '</div>';
	return $out;
}

/**
 * Enquiry form block — Fluent Forms when active, theme fallback otherwise.
 */
function wcool_render_enquiry_form( $attrs ) {
	return wcool_form_slot( $attrs );
}

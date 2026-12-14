<?php
/**
 * Custom nav walkers reproducing the static site's header mega menu and
 * footer column markup exactly.
 *
 * Menu tree expected (built by the installer):
 *
 * Primary:
 *   Services        (depth 0, URL '#', has children → button + mega--services)
 *     Servicing & maintenance   (depth 1 → .mega__col + h4 + ul)
 *       …5 links                (depth 2 → li > a)
 *     Repairs & fault finding   (…)
 *     Installation & works      (…)
 *   Solutions       (depth 0 → mega--solutions)
 *     Residential / Commercial  (depth 1 → .mega__panel + h4 + ul)
 *   Areas we serve  (depth 0 → mega--areas)
 *     Singapore — by town       (depth 1 → .mega__panel--wide + h4 + ul.mega__areas)
 *   Pricing / Blog / About (depth 0, no children → li.nav__item--plain > a.nav__link)
 *
 * Footer:
 *   6 top-level items (URL '#' → h3 heading, no link), each with link children.
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extra markup injected into the services mega menu (lead card + brand list).
 * These are theme content, not menu items — same on every page (static parity).
 *
 * @param string $slug Menu item slug.
 * @return array{lead:string,brands:string}
 */
function wcool_mega_extras( $slug ) {
	$extras = array(
		'lead'   => '',
		'brands' => '',
	);
	if ( 'services' !== $slug ) {
		return $extras;
	}
	$extras['lead'] = sprintf(
		'<a class="mega__lead" href="%s"><strong>%s</strong><span>%s</span></a>',
		esc_url( home_url( '/services/' ) ),
		esc_html__( 'All services hub', 'wcool-aircon' ),
		esc_html__( 'Every service we offer — routed to the right one.', 'wcool-aircon' )
	);

	$brands = array(
		'daikin-aircon-servicing'           => __( 'Daikin', 'wcool-aircon' ),
		'mitsubishi-electric-aircon-servicing' => __( 'Mitsubishi Electric', 'wcool-aircon' ),
		'mitsubishi-heavy-industries-aircon-servicing' => __( 'Mitsubishi Heavy Industries', 'wcool-aircon' ),
		'panasonic-aircon-servicing'        => __( 'Panasonic', 'wcool-aircon' ),
		'toshiba-aircon-servicing'          => __( 'Toshiba', 'wcool-aircon' ),
		'midea-aircon-servicing'            => __( 'Midea', 'wcool-aircon' ),
		'fujitsu-aircon-servicing'          => __( 'Fujitsu', 'wcool-aircon' ),
	);
	$items = '';
	foreach ( $brands as $path => $name ) {
		$items .= sprintf(
			'<li><a href="%s">%s</a></li>',
			esc_url( home_url( '/' . $path . '/' ) ),
			esc_html( $name )
		);
	}
	$extras['brands'] = '<div class="mega__brands"><span class="mega__brands-label">'
		. esc_html__( 'Brands we service', 'wcool-aircon' )
		. '</span><ul>' . $items . '</ul></div>';

	return apply_filters( 'wcool_mega_extras', $extras, $slug );
}

/**
 * Primary navigation walker (header + mega menus).
 */
class WCOOL_Walker extends Walker_Nav_Menu {

	/**
	 * IDs that have children in this menu.
	 *
	 * Separate from core Walker::$has_children — core's display_element()
	 * overwrites that property with a bool during the walk.
	 *
	 * @var array
	 */
	protected $wcool_children = array();

	/**
	 * Slug of the current depth-0 item (mega variant).
	 *
	 * @var string
	 */
	protected $current_slug = '';

	/**
	 * Build the children map, then walk.
	 */
	public function walk( $elements, $max_depth, ...$args ) {
		$this->wcool_children = array();
		foreach ( $elements as $element ) {
			if ( ! empty( $element->menu_item_parent ) ) {
				$this->wcool_children[ (int) $element->menu_item_parent ] = true;
			}
		}
		$args = func_get_args();
		return call_user_func_array( array( 'parent', 'walk' ), $args );
	}

	/**
	 * Structure is fully emitted by start_el/end_el — core's sub-menu
	 * lists would nest inside the mega markup.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * See start_lvl().
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * Depth-0 item: button (mega) or plain link.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		if ( 0 === $depth ) {
			// Mega slug from the title's first word: "Areas we serve" → areas.
			$this->current_slug = sanitize_title( (string) strtok( $item->title, ' ' ) );
			$has_kids          = isset( $this->wcool_children[ (int) $item->ID ] );
			if ( $has_kids ) {
				$output .= '<li class="nav__item has-mega" data-mega>';
				$output .= '<button class="nav__link" type="button" aria-expanded="false">'
					. esc_html( $item->title )
					. '<svg aria-hidden="true" class="chev" viewBox="0 0 24 24" focusable="false"><path d="m7 10 5 5 5-5"/></svg>'
					. '</button>';
				$mega_class = 'mega mega--' . sanitize_html_class( $this->current_slug );
				$inner      = 'mega__inner';
				if ( 'solutions' === $this->current_slug ) {
					$inner .= ' mega__inner--two';
				}
				$output .= '<div class="' . esc_attr( $mega_class ) . '"><div class="' . esc_attr( $inner ) . '">';
				$extras  = wcool_mega_extras( $this->current_slug );
				$output .= $extras['lead']; // phpcs:ignore WordPress.Security.EscapeOutput -- static theme HTML.
				if ( 'services' === $this->current_slug ) {
					$output .= '<div class="mega__cols">';
				}
			} else {
				$output .= '<li class="nav__item nav__item--plain">';
				$output .= '<a class="nav__link" href="' . esc_url( $item->url ) . '">'
					. esc_html( $item->title ) . '</a>';
			}
			return;
		}

		// Depth 1: group heading (h4, not a link) + open the column/panel.
		if ( 1 === $depth ) {
			if ( 'services' === $this->current_slug ) {
				$output .= '<div class="mega__col">';
			} elseif ( 'areas' === $this->current_slug ) {
				$output .= '<div class="mega__panel mega__panel--wide">';
			} else {
				$output .= '<div class="mega__panel">';
			}
			$output .= '<h4>' . esc_html( $item->title ) . '</h4><ul'
				. ( 'areas' === $this->current_slug ? ' class="mega__areas"' : '' ) . '>';
			return;
		}

		// Depth 2: plain link.
		$output .= '<li><a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a></li>';
	}

	/**
	 * Close tags per depth.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$has_kids = isset( $this->wcool_children[ (int) $item->ID ] );
			if ( $has_kids ) {
				if ( 'services' === $this->current_slug ) {
					$output .= '</div>'; // .mega__cols
					$extras  = wcool_mega_extras( $this->current_slug );
					$output .= $extras['brands']; // phpcs:ignore WordPress.Security.EscapeOutput -- static theme HTML.
				}
				$output .= '</div></div>'; // .mega__inner, .mega
			}
			$output .= '</li>';
			return;
		}
		if ( 1 === $depth ) {
			$output .= '</ul></div>';
		}
	}
}

/**
 * Footer walker: 6 columns (h3 heading + link list), no <ul> wrapper
 * (items_wrap outputs items only).
 */
class WCOOL_Footer_Walker extends Walker_Nav_Menu {

	/**
	 * Columns/lists are opened by start_el — no core sub-menu lists.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * See start_lvl().
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ) {}

	/**
	 * Open column + heading + list.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		if ( 0 === $depth ) {
			$output .= '<div class="footer__col"><h3>' . esc_html( $item->title ) . '</h3><ul>';
			return;
		}
		$output .= '<li><a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a></li>';
	}

	/**
	 * Close list + column.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</ul></div>';
		}
	}
}

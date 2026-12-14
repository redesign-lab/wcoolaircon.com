<?php
/**
 * Structured data — only the five schema.org types the static site ships:
 * WebSite, HVACBusiness, FAQPage (max 1), Service (max 1), BreadcrumbList.
 * AboutPage/ContactPage/Blog/CollectionPage are deliberately omitted
 * (DECISIONS §A.4 / README: Rank Math Pages → Schema=None).
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collect FAQ question/answer pairs from the post's wcool/faq blocks.
 *
 * @param WP_Post|null $post Post object.
 * @return array<int,array{name:string,text:string}>
 */
function wcool_schema_faqs( $post ) {
	$faqs = array();
	if ( ! $post ) {
		return $faqs;
	}
	$walk = function ( $blocks ) use ( &$walk ) {
		$found = array();
		foreach ( $blocks as $block ) {
			if ( 'wcool/faq' === ( $block['blockName'] ?? '' ) ) {
				$found[] = $block;
				continue; // FAQPage max 1 block per branch.
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = array_merge( $found, $walk( $block['innerBlocks'] ) );
			}
		}
		return $found;
	};
	foreach ( $walk( parse_blocks( $post->post_content ) ) as $block ) {
		if ( 'wcool/faq' !== ( $block['blockName'] ?? '' ) ) {
			continue;
		}
		$items = array();
		$take  = function ( $q, $a ) use ( &$items ) {
			if ( $q ) {
				$items[] = array(
					'name' => wp_strip_all_tags( $q ),
					'text' => wp_strip_all_tags( $a ?? '' ),
				);
			}
		};
		if ( ! empty( $block['attrs']['items'] ) && is_array( $block['attrs']['items'] ) ) {
			foreach ( $block['attrs']['items'] as $it ) {
				$take( $it['q'] ?? $it['question'] ?? '', $it['a'] ?? $it['answer'] ?? '' );
			}
		}
		foreach ( ( $block['innerBlocks'] ?? array() ) as $inner ) {
			if ( 'wcool/faq-item' === ( $inner['blockName'] ?? '' ) ) {
				$at = $inner['attrs'] ?? array();
				$take( $at['q'] ?? $at['question'] ?? '', $at['a'] ?? $at['answer'] ?? '' );
			}
		}
		if ( $items ) {
			$faqs = $items;
			break; // FAQPage max 1 block.
		}
	}
	return $faqs;
}

/**
 * Shared Organization provider block (static Service schema shape).
 *
 * @return array
 */
function wcool_schema_provider() {
	return array(
		'@type'       => 'Organization',
		'name'        => 'W COOL AIRCON ENGINEERING PTE. LTD.',
		'url'         => home_url( '/' ),
		'telephone'   => '+6586278810',
		'email'       => WCOOL_EMAIL,
		'taxID'       => '202655024M',
		'address'     => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => '50 Chin Swee Road, #05-05, Thong Chai Building',
			'addressLocality' => 'Singapore',
			'postalCode'      => '169874',
			'addressCountry'  => 'SG',
		),
	);
}

/**
 * Print ld+json scripts for the current request.
 */
function wcool_schema_print() {
	if ( wcool_seo_active() ) {
		return; // Rank Math handles schema when active.
	}
	$pd = wcool_page_data_current();
	if ( ! $pd ) {
		return;
	}

	$scripts = array();

	if ( is_front_page() ) {
		$scripts[] = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'HVACBusiness',
			'id'              => home_url( '/#org' ),
			'name'            => 'W Cool Aircon Engineering Pte. Ltd.',
			'alternateName'   => 'W COOL Aircon Engineering',
			'url'             => home_url( '/' ),
			'image'           => home_url( '/assets/images/hero.jpg' ),
			'telephone'       => WCOOL_PHONE,
			'email'           => WCOOL_EMAIL,
			'taxID'           => '202655024M',
			'address'         => wcool_schema_provider()['address'],
			'areaServed'      => array( '@type' => 'Country', 'name' => 'Singapore' ),
			'knowsAbout'      => array(
				'Aircon Installation',
				'Aircon Servicing',
				'Aircon Repair',
				'Aircon Chemical Wash',
				'Aircon Chemical Overhaul',
				'Aircon Gas Top-Up',
			),
		);
		$scripts[] = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'WebSite',
			'name'      => 'W COOL AIRCON',
			'url'       => home_url( '/' ),
			'publisher' => array( '@id' => home_url( '/#org' ) ),
		);
	}

	// BreadcrumbList — relative URLs for non-last items (static parity).
	if ( ! empty( $pd['crumbs'] ) ) {
		$items = array();
		$n     = count( $pd['crumbs'] );
		foreach ( $pd['crumbs'] as $i => $c ) {
			$url = $c['url'];
			if ( $i < $n - 1 && $url ) {
				$url = str_replace( untrailingslashit( home_url() ), '', $url );
			}
			$li = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $c['label'],
			);
			if ( $url ) {
				$li['item'] = $url;
			}
			$items[] = $li;
		}
		$scripts[] = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	// Service (max 1) — service pages only.
	if ( ! empty( $pd['service_type'] ) ) {
		$page_url = home_url( '/' );
		if ( ! is_front_page() && get_queried_object() instanceof WP_Post ) {
			$page_url = home_url( '/' . get_queried_object()->post_name . '/' );
		}
		$scripts[] = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'name'        => $pd['h1'],
			'provider'    => wcool_schema_provider(),
			'areaServed'  => array( '@type' => 'Country', 'name' => 'Singapore' ),
			'url'         => $page_url,
			'serviceType' => $pd['service_type'],
		);
	}

	// FAQPage (max 1).
	$faqs = wcool_schema_faqs( get_queried_object() );
	if ( $faqs ) {
		$main = array();
		foreach ( $faqs as $f ) {
			$main[] = array(
				'@type'          => 'Question',
				'name'           => $f['name'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $f['text'],
				),
			);
		}
		$scripts[] = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $main,
		);
	}

	foreach ( $scripts as $data ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'wcool_schema_print', 5 );

<?php
/**
 * Run-setup: builds the entire site from content/*.html + assets.
 *
 * Appearance → Setup → "Run setup" — never runs automatically.
 * Idempotent: pages skip when their content hash is unchanged
 * ("Force rebuild" overrides per page or for all).
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin page under Appearance.
 */
function wcool_setup_menu() {
	add_theme_page(
		__( 'W COOL AIRCON Setup', 'wcool-aircon' ),
		__( 'Setup', 'wcool-aircon' ),
		'manage_options',
		'wcool-setup',
		'wcool_setup_page'
	);
}
add_action( 'admin_menu', 'wcool_setup_menu' );

/**
 * Handle the Run-setup POST (nonce + capability checked).
 */
function wcool_setup_handle() {
	if ( ! isset( $_GET['page'] ) || 'wcool-setup' !== $_GET['page'] ) {
		return;
	}
	$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_key( $_REQUEST['_wpnonce'] ) : '';
	$run   = isset( $_POST['wcool_run_setup'] );
	$force = isset( $_POST['wcool_force'] ) ? sanitize_key( wp_unslash( $_POST['wcool_force'] ) ) : '';
	if ( isset( $_GET['force'] ) ) {
		$force = sanitize_key( wp_unslash( $_GET['force'] ) );
		$run   = true;
	}
	if ( ! $run ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You cannot run setup.', 'wcool-aircon' ), 403 );
	}
	$action = '' === $force || 'all' === $force ? 'wcool_run_setup' : 'wcool_run_setup';
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		// Per-page force links carry their own nonce.
		if ( ! isset( $_GET['force'] ) || ! wp_verify_nonce( $nonce, 'wcool_run_setup' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wcool-aircon' ), 403 );
		}
	}
	$report = wcool_run_setup( $force );
	update_option( 'wcool_setup_report', $report );
	wp_safe_redirect( admin_url( 'admin.php?page=wcool-setup&ran=1' ) );
	exit;
}
add_action( 'admin_init', 'wcool_setup_handle' );

/**
 * The Appearance → Setup screen.
 */
function wcool_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = get_option( 'wcool_setup_report', null );
	$force  = isset( $_GET['force'] ) ? sanitize_key( wp_unslash( $_GET['force'] ) ) : '';
	$nonce  = wp_create_nonce( 'wcool_run_setup' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'W COOL AIRCON — Run setup', 'wcool-aircon' ); ?></h1>
		<p><?php esc_html_e( 'Imports media, builds every page from the theme’s content, sets the front page, menus, logo/favicon, SEO fields and the enquiry form. Safe to re-run: unchanged pages are skipped.', 'wcool-aircon' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wcool-setup' ) ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $nonce ); ?>">
			<p class="submit">
				<button type="submit" name="wcool_run_setup" value="1" class="button button-primary button-hero"><?php esc_html_e( 'Run setup', 'wcool-aircon' ); ?></button>
				&nbsp;
				<label style="margin-left:8px">
					<input type="checkbox" name="wcool_force" value="all">
					<?php esc_html_e( 'Force rebuild all pages', 'wcool-aircon' ); ?>
				</label>
			</p>
		</form>

		<?php if ( is_array( $report ) ) : ?>
			<h2><?php esc_html_e( 'Last run', 'wcool-aircon' ); ?> — <?php echo esc_html( gmdate( 'Y-m-d H:i:s', (int) $report['time'] ) ); ?> UTC</h2>
			<p>
				<?php
				printf(
					/* translators: 1: created, 2: updated, 3: skipped, 4: errors */
					esc_html__( 'Pages — created: %1$d, updated: %2$d, skipped (unchanged): %3$d, errors: %4$d', 'wcool-aircon' ),
					count( $report['created'] ),
					count( $report['updated'] ),
					count( $report['skipped'] ),
					count( $report['errors'] )
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: media count */
					esc_html__( 'Media imported: %s', 'wcool-aircon' ),
					'<strong>' . esc_html( (string) $report['media'] ) . '</strong>'
				);
				echo ' · ';
				printf(
					/* translators: %s: menu status */
					esc_html__( 'Menus: %s', 'wcool-aircon' ),
					'<strong>' . esc_html( $report['menus'] ) . '</strong>'
				);
				echo ' · ';
				printf(
					/* translators: %s: form status */
					esc_html__( 'Enquiry form: %s', 'wcool-aircon' ),
					'<strong>' . esc_html( $report['fluent'] ) . '</strong>'
				);
				echo ' · ';
				printf(
					/* translators: %s: sitemap status */
					esc_html__( 'sitemap.xml: %s', 'wcool-aircon' ),
					'<strong>' . esc_html( $report['sitemap'] ) . '</strong>'
				);
				?>
			</p>

			<?php if ( $report['errors'] ) : ?>
				<div class="notice notice-error"><ul>
					<?php foreach ( $report['errors'] as $e ) : ?>
						<li><?php echo esc_html( $e ); ?></li>
					<?php endforeach; ?>
				</ul></div>
			<?php endif; ?>

			<?php if ( $report['skipped'] ) : ?>
				<details>
					<summary><?php esc_html_e( 'Force rebuild this page', 'wcool-aircon' ); ?></summary>
					<ul class="ul-disc">
						<?php foreach ( $report['skipped'] as $slug ) : ?>
							<li>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=wcool-setup&force=' . rawurlencode( $slug ) . '&_wpnonce=' . $nonce ) ); ?>">
									<?php echo esc_html( $slug ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Primary menu tree (static header: 3 mega buttons + plain links).
 *
 * @return array<string,array>
 */
function wcool_menu_primary() {
	$svc = array(
		array(
			'title'    => 'Servicing & maintenance',
			'url'      => '#',
			'children' => array(
				array( 'Aircon Servicing', 'aircon-servicing-singapore' ),
				array( 'Aircon Maintenance', 'aircon-maintenance-singapore' ),
				array( 'Aircon Chemical Wash', 'aircon-chemical-wash-singapore' ),
				array( 'Aircon Chemical Overhaul', 'aircon-chemical-overhaul-singapore' ),
				array( 'Condenser Cleaning', 'aircon-condenser-cleaning-singapore' ),
			),
		),
		array(
			'title'    => 'Repairs & fault finding',
			'url'      => '#',
			'children' => array(
				array( 'Aircon Repair', 'aircon-repair-singapore' ),
				array( 'Aircon Troubleshooting', 'aircon-troubleshooting-singapore' ),
				array( 'Refrigerant Leak Diagnosis', 'aircon-gas-leak-repair-singapore' ),
				array( 'Aircon Water Leakage Repair', 'aircon-water-leakage-repair-singapore' ),
				array( 'Aircon Gas Top-Up', 'aircon-gas-top-up-singapore' ),
				array( 'Aircon Parts Replacement', 'aircon-parts-replacement-singapore' ),
			),
		),
		array(
			'title'    => 'Installation & works',
			'url'      => '#',
			'children' => array(
				array( 'Aircon Installation', 'aircon-installation-singapore' ),
				array( 'Aircon Replacement', 'aircon-replacement-singapore' ),
				array( 'Aircon Piping Installation', 'aircon-piping-installation-singapore' ),
			),
		),
	);
	$sol = array(
		array(
			'title'    => 'Residential',
			'url'      => '#',
			'children' => array(
				array( 'HDB Aircon Services', 'hdb-aircon-servicing' ),
				array( 'Condo Aircon Services', 'condo-aircon-servicing' ),
				array( 'Landed Property Aircon Services', 'landed-property-aircon-servicing' ),
			),
		),
		array(
			'title'    => 'Commercial',
			'url'      => '#',
			'children' => array(
				array( 'Commercial Aircon Services', 'commercial-aircon-servicing-singapore' ),
				array( 'Office Aircon Servicing', 'office-aircon-servicing' ),
				array( 'Ducted Aircon Services', 'ducted-aircon-services-singapore' ),
				array( 'VRV / VRF Aircon Services', 'vrv-vrf-aircon-services-singapore' ),
				array( 'Cassette Aircon Services', 'cassette-aircon-servicing-singapore' ),
				array( 'Commercial Maintenance Contracts', 'commercial-aircon-maintenance-contract' ),
			),
		),
	);
	$areas = array(
		array(
			'title'    => 'Singapore — by town',
			'url'      => '#',
			'children' => array(
				array( 'Tampines', 'aircon-servicing-tampines' ),
				array( 'Bedok', 'aircon-servicing-bedok' ),
				array( 'Jurong', 'aircon-servicing-jurong' ),
				array( 'Woodlands', 'aircon-servicing-woodlands' ),
				array( 'Yishun', 'aircon-servicing-yishun' ),
				array( 'Sengkang & Punggol', 'aircon-servicing-sengkang-punggol' ),
				array( 'Hougang', 'aircon-servicing-hougang' ),
				array( 'Ang Mo Kio', 'aircon-servicing-ang-mo-kio' ),
				array( 'Clementi', 'aircon-servicing-clementi' ),
				array( 'Toa Payoh & Novena', 'aircon-servicing-toa-payoh-novena' ),
			),
		),
	);

	$leaf = function ( $pairs ) {
		$out = array();
		foreach ( $pairs as $p ) {
			$out[] = array(
				'title'    => $p[0],
				'url'      => home_url( '/' . trim( $p[1], '/' ) . '/' ),
				'children' => array(),
			);
		}
		return $out;
	};

	return array(
		array(
			'title'    => 'Services',
			'url'      => '#',
			'children' => array(
				array( 'title' => $svc[0]['title'], 'url' => '#', 'children' => $leaf( $svc[0]['children'] ) ),
				array( 'title' => $svc[1]['title'], 'url' => '#', 'children' => $leaf( $svc[1]['children'] ) ),
				array( 'title' => $svc[2]['title'], 'url' => '#', 'children' => $leaf( $svc[2]['children'] ) ),
			),
		),
		array(
			'title'    => 'Solutions',
			'url'      => '#',
			'children' => array(
				array( 'title' => $sol[0]['title'], 'url' => '#', 'children' => $leaf( $sol[0]['children'] ) ),
				array( 'title' => $sol[1]['title'], 'url' => '#', 'children' => $leaf( $sol[1]['children'] ) ),
			),
		),
		array(
			'title'    => 'Areas we serve',
			'url'      => '#',
			'children' => array(
				array( 'title' => $areas[0]['title'], 'url' => '#', 'children' => $leaf( $areas[0]['children'] ) ),
			),
		),
		array( 'title' => 'Pricing', 'url' => home_url( '/aircon-servicing-price/' ), 'children' => array() ),
		array( 'title' => 'Blog', 'url' => home_url( '/blog/' ), 'children' => array() ),
		array( 'title' => 'About', 'url' => home_url( '/about-us/' ), 'children' => array() ),
	);
}

/**
 * Footer menu tree (6 columns of links).
 *
 * @return array<string,array>
 */
function wcool_menu_footer() {
	$cols = array(
		array(
			'Services',
			array(
				array( 'Aircon Servicing', 'aircon-servicing-singapore' ),
				array( 'Aircon Chemical Wash', 'aircon-chemical-wash-singapore' ),
				array( 'Aircon Chemical Overhaul', 'aircon-chemical-overhaul-singapore' ),
				array( 'Aircon Repair', 'aircon-repair-singapore' ),
				array( 'Aircon Installation', 'aircon-installation-singapore' ),
				array( 'Aircon Gas Top-Up', 'aircon-gas-top-up-singapore' ),
				array( 'Aircon Maintenance', 'aircon-maintenance-singapore' ),
				array( 'Condenser Cleaning', 'aircon-condenser-cleaning-singapore' ),
				array( '/services/ — all services', 'services' ),
			),
		),
		array(
			'Solutions',
			array(
				array( 'HDB Aircon Services', 'hdb-aircon-servicing' ),
				array( 'Condo Aircon Services', 'condo-aircon-servicing' ),
				array( 'Landed Property Aircon Services', 'landed-property-aircon-servicing' ),
				array( 'Commercial Aircon Services', 'commercial-aircon-servicing-singapore' ),
				array( 'Office Aircon Servicing', 'office-aircon-servicing' ),
				array( 'Ducted Aircon Services', 'ducted-aircon-services-singapore' ),
				array( 'VRV / VRF Aircon Services', 'vrv-vrf-aircon-services-singapore' ),
				array( 'Cassette Aircon Services', 'cassette-aircon-servicing-singapore' ),
				array( 'Commercial Maintenance Contracts', 'commercial-aircon-maintenance-contract' ),
			),
		),
		array(
			'Resources',
			array(
				array( 'Servicing price & packages', 'aircon-servicing-price' ),
				array( 'Installation cost guide', 'aircon-installation-cost-singapore' ),
				array( 'Blog & guides', 'blog' ),
				array( 'Promotions', 'promotions' ),
				array( 'Customer reviews', 'reviews' ),
				array( 'Our work', 'our-work' ),
			),
		),
		array(
			'Areas we serve',
			array(
				array( 'Tampines', 'aircon-servicing-tampines' ),
				array( 'Bedok', 'aircon-servicing-bedok' ),
				array( 'Jurong', 'aircon-servicing-jurong' ),
				array( 'Woodlands', 'aircon-servicing-woodlands' ),
				array( 'Yishun', 'aircon-servicing-yishun' ),
				array( 'Sengkang & Punggol', 'aircon-servicing-sengkang-punggol' ),
				array( 'Hougang', 'aircon-servicing-hougang' ),
				array( 'Ang Mo Kio', 'aircon-servicing-ang-mo-kio' ),
				array( 'Clementi', 'aircon-servicing-clementi' ),
				array( 'Toa Payoh & Novena', 'aircon-servicing-toa-payoh-novena' ),
			),
		),
		array(
			'Company',
			array(
				array( 'About us', 'about-us' ),
				array( 'Contact us', 'contact-us' ),
				array( 'Booking / request a quote', 'booking' ),
			),
		),
		array(
			'Legal',
			array(
				array( 'Privacy policy', 'privacy-policy' ),
				array( 'Terms of service', 'terms-of-service' ),
				array( 'Sitemap', 'sitemap.xml' ),
			),
		),
	);

	$tree = array();
	foreach ( $cols as $col ) {
		$children = array();
		foreach ( $col[1] as $pair ) {
			$url = ( 'sitemap.xml' === $pair[1] )
				? home_url( '/sitemap.xml' )
				: home_url( '/' . trim( $pair[1], '/' ) . '/' );
			$children[] = array(
				'title'    => $pair[0],
				'url'      => $url,
				'children' => array(),
			);
		}
		$tree[] = array(
			'title'    => $col[0],
			'url'      => '#',
			'children' => $children,
		);
	}
	return $tree;
}

/**
 * Create/replace a menu with the given tree.
 *
 * @param string $name Menu name.
 * @param array  $tree Nested items.
 * @return int Menu term ID.
 */
function wcool_sync_menu( $name, $tree ) {
	$menu = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $menu_id ) ) {
		throw new RuntimeException( $menu_id->get_error_message() );
	}

	// Clear existing items (idempotent rebuild).
	$old = wp_get_nav_menu_items( $menu_id );
	if ( $old ) {
		foreach ( $old as $item ) {
			wp_delete_post( $item->ID, true );
		}
	}

	$add = function ( $items, $parent_id ) use ( &$add, $menu_id ) {
		foreach ( $items as $i => $item ) {
			$id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $item['title'],
					'menu-item-url'       => $item['url'],
					'menu-item-parent-id' => $parent_id,
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $i + 1,
				)
			);
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() );
			}
			if ( ! empty( $item['children'] ) ) {
				$add( $item['children'], (int) $id );
			}
		}
	};
	$add( $tree, 0 );

	return (int) $menu_id;
}

/**
 * Import one local image into the media library (once).
 *
 * @param string $file Absolute path.
 * @param string $title Attachment title.
 * @return int Attachment ID.
 */
/**
 * Resolve @image:file.jpg placeholders in serialized block content
 * to Media Library attachment IDs + URLs.
 *
 * @param string $content Post content.
 * @param array  $map     Basename => attachment ID.
 * @return string Content with resolved image attrs.
 */
function wcool_resolve_images( $content, $map ) {
	if ( false === strpos( $content, '@image:' ) || empty( $map ) ) {
		return $content;
	}
	return preg_replace_callback(
		'/(<!-- wp:[a-z0-9\/-]+ )(.*?)(\/?-->)/s',
		function ( $m ) use ( $map ) {
			if ( false === strpos( $m[2], '@image:' ) ) {
				return $m[0];
			}
			$attrs = json_decode( trim( $m[2] ), true );
			if ( ! is_array( $attrs ) ) {
				return $m[0];
			}
			$resolve = static function ( $node ) use ( &$resolve, $map ) {
				if ( ! is_array( $node ) ) {
					return $node;
				}
				$att_from_here = 0;
				foreach ( $node as $k => $v ) {
					if ( is_string( $v ) && 0 === strpos( $v, '@image:' ) ) {
						$base = substr( $v, 7 );
						if ( ! isset( $map[ $base ] ) ) {
							continue;
						}
						$att_id = (int) $map[ $base ];
						$url    = wp_get_attachment_url( $att_id );
						if ( $url ) {
							$node[ $k ]    = $url;
							$att_from_here = $att_id;
						}
					} else {
						$node[ $k ] = $resolve( $v );
					}
				}
				if ( $att_from_here && isset( $node['imageId'] ) && ! (int) $node['imageId'] ) {
					$node['imageId'] = $att_from_here;
				}
				return $node;
			};
			$attrs = $resolve( $attrs );
			return $m[1] . wp_json_encode( $attrs ) . ' ' . $m[3];
		},
		$content
	);
}

function wcool_import_image( $file, $title ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$map    = get_option( 'wcool_media_map', array() );
	$base   = basename( $file );
	if ( isset( $map[ $base ] ) && get_post( $map[ $base ] ) ) {
		return (int) $map[ $base ];
	}

	$tmp = wp_tempnam( $base );
	if ( ! $tmp || ! copy( $file, $tmp ) ) {
		throw new RuntimeException( 'Copy failed: ' . $base );
	}
	$att_id = media_handle_sideload(
		array(
			'name'     => $base,
			'tmp_name' => $tmp,
		),
		0,
		$title
	);
	if ( is_wp_error( $att_id ) ) {
		throw new RuntimeException( $att_id->get_error_message() );
	}
	$map[ $base ] = (int) $att_id;
	update_option( 'wcool_media_map', $map );
	update_post_meta( (int) $att_id, '_wcool_source', $base );
	return (int) $att_id;
}

/**
 * @param string $force '' | 'all' | page slug.
 * @return array Report.
 */
function wcool_run_setup( $force ) {
	$report = array(
		'time'     => time(),
		'created'  => array(),
		'updated'  => array(),
		'skipped'  => array(),
		'errors'   => array(),
		'media'    => 0,
		'menus'    => 'not run',
		'fluent'   => 'not run',
		'sitemap'  => 'not run',
	);

	// 1) Permalinks.
	update_option( 'permalink_structure', '/%postname%/' );
	flush_rewrite_rules();

	// 2) Media (photos, brand logos, logos, favicon).
	try {
		$images = array();
		foreach ( array( 'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif' ) as $ext ) {
			$images = array_merge( $images, (array) glob( WCOOL_DIR . '/assets/images/*.' . $ext ) );
		}
		sort( $images );
		foreach ( $images as $img ) {
			wcool_import_image( $img, ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $img, PATHINFO_FILENAME ) ) ) );
			$report['media']++;
		}
	} catch ( Exception $e ) {
		$report['errors'][] = 'Media: ' . $e->getMessage();
	}

	// 3) Logo + favicon.
	try {
		$map     = get_option( 'wcool_media_map', array() );
		$logo_id = isset( $map['logo-primary.png'] ) ? (int) $map['logo-primary.png'] : 0;
		if ( $logo_id ) {
			set_theme_mod( 'custom_logo', $logo_id );
		}
		$icon_id = 0;
		foreach ( array( 'logo-icon-512.png', 'favicon-512.png' ) as $icon ) {
			if ( isset( $map[ $icon ] ) ) {
				$icon_id = (int) $map[ $icon ];
				break;
			}
		}
		if ( $icon_id ) {
			update_option( 'site_icon', $icon_id );
		}
	} catch ( Exception $e ) {
		$report['errors'][] = 'Logo/favicon: ' . $e->getMessage();
	}

	// 4) Pages from content/*.html.
	$media_map     = get_option( 'wcool_media_map', array() );
	$content_files = glob( WCOOL_DIR . '/content/*.html' );
	sort( $content_files );
	foreach ( $content_files as $file ) {
		$slug = basename( $file, '.html' );
		try {
			$path     = ( 'home' === $slug ) ? '/' : '/' . $slug . '/';
			$hash     = sha1_file( $file );
			$existing = get_page_by_path( $slug );

			if ( $existing && 'all' !== $force && $slug !== $force ) {
				if ( get_post_meta( $existing->ID, '_wcool_content_hash', true ) === $hash ) {
					$report['skipped'][] = $slug;
					continue;
				}
			}

			$pd   = wcool_page_data_for( $path );
			$title = $pd && $pd['h1'] ? $pd['h1'] : ucfirst( str_replace( array( '-', '_' ), ' ', $slug ) );
			$post  = array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => wp_slash( wcool_resolve_images( file_get_contents( $file ), $media_map ) ),
			);

			if ( $existing ) {
				$post['ID'] = $existing->ID;
				$post_id    = wp_update_post( $post, true );
				$report['updated'][] = $slug;
			} else {
				$post_id = wp_insert_post( $post, true );
				$report['created'][] = $slug;
			}
			if ( is_wp_error( $post_id ) ) {
				throw new RuntimeException( $post_id->get_error_message() );
			}

			update_post_meta( $post_id, '_wcool_content_hash', $hash );

			// Rank Math fields (underscore-ful keys — see DECISIONS §A.5).
			if ( $pd && class_exists( '\RankMath' ) ) {
				update_post_meta( $post_id, 'rank_math_title', $pd['seo_title'] );
				update_post_meta( $post_id, 'rank_math_description', $pd['meta'] );
				update_post_meta( $post_id, 'rank_math_focus_keyword', $pd['primary_keyword'] );
				update_post_meta( $post_id, 'rank_math_robots', 'noindex,nofollow' );
			}
		} catch ( Exception $e ) {
			$report['errors'][] = $slug . ': ' . $e->getMessage();
		}
	}

	// 5) Thank-you page (form confirmation target).
	try {
		$ty = get_page_by_path( 'thank-you' );
		if ( ! $ty ) {
			$ty_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => 'Thank you',
						'post_name'    => 'thank-you',
						'post_content' => "<!-- wp:heading --><h2>Thank you</h2><!-- /wp:heading -->\n\n<!-- wp:paragraph --><p>We've received your message and our sales team will get back to you shortly.</p><!-- /wp:paragraph -->",
					)
				),
				true
			);
			if ( is_wp_error( $ty_id ) ) {
				throw new RuntimeException( $ty_id->get_error_message() );
			}
			$report['created'][] = 'thank-you';
			$ty = get_post( $ty_id );
		}
		$thankyou_id = (int) $ty->ID;
	} catch ( Exception $e ) {
		$thankyou_id = 0;
		$report['errors'][] = 'thank-you: ' . $e->getMessage();
	}

	// 6) Front page.
	try {
		$home = get_page_by_path( 'home' );
		if ( $home ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $home->ID );
		}
	} catch ( Exception $e ) {
		$report['errors'][] = 'front page: ' . $e->getMessage();
	}

	// 7) Menus.
	try {
		$primary_id = wcool_sync_menu( 'Primary', wcool_menu_primary() );
		$footer_id  = wcool_sync_menu( 'Footer', wcool_menu_footer() );
		set_theme_mod(
			'nav_menu_locations',
			array(
				'primary' => $primary_id,
				'footer'  => $footer_id,
			)
		);
		$report['menus'] = 'Primary + Footer rebuilt';
	} catch ( Exception $e ) {
		$report['errors'][] = 'menus: ' . $e->getMessage();
	}

	// 8) Fluent Forms import (once).
	try {
		$existing_form = (int) get_option( 'wcool_fluent_form_id', 0 );
		if ( $existing_form && get_post( $existing_form ) ) {
			$report['fluent'] = 'imported (id ' . $existing_form . ')';
		} elseif ( class_exists( '\FluentForm\App\Models\Form' ) && $thankyou_id ) {
			$json = json_decode( file_get_contents( WCOOL_DIR . '/forms/enquiry-form.json' ), true );
			$item = $json[0];
			$form_id = \FluentForm\App\Models\Form::insertGetId(
				array(
					'title'        => $item['title'],
					'form_fields'  => wp_json_encode( $item['form'] ),
					'status'       => 'published',
					'has_payment'  => 0,
					'type'         => 'form',
					'created_by'   => get_current_user_id(),
				)
			);
			if ( is_wp_error( $form_id ) ) {
				throw new RuntimeException( $form_id->get_error_message() );
			}
			foreach ( $item['metas'] as $meta ) {
				$value = str_replace( '"%%THANKYOU_ID%%"', (string) $thankyou_id, $meta['value'] );
				\FluentForm\App\Models\FormMeta::insert(
					array(
						'form_id'  => $form_id,
						'meta_key' => $meta['meta_key'],
						'value'    => $value,
					)
				);
			}
			update_option( 'wcool_fluent_form_id', (int) $form_id );
			$report['fluent'] = 'imported (id ' . $form_id . ')';
		} else {
			$report['fluent'] = 'inactive — fallback form in use';
		}
	} catch ( Exception $e ) {
		$report['errors'][] = 'fluent: ' . $e->getMessage();
	}

	// 9) sitemap.xml (best-effort; Rank Math users get their own index).
	try {
		$pd_all = wcool_page_data();
		$xml    = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
		foreach ( $pd_all as $path => $d ) {
			$loc = ( '/' === $path ) ? home_url( '/' ) : home_url( $path );
			$xml .= "  <url><loc>" . esc_xml( $loc ) . "</loc></url>\n";
		}
		$xml .= "</urlset>\n";
		if ( @file_put_contents( ABSPATH . 'sitemap.xml', $xml ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- webroot sitemap.
			$report['sitemap'] = 'written';
		} else {
			$report['sitemap'] = 'not writable (skip)';
		}
	} catch ( Exception $e ) {
		$report['sitemap'] = 'error: ' . $e->getMessage();
	}

	return $report;
}

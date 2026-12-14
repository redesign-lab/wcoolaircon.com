<?php
/**
 * Header: topbar + sticky header (brand, nav with mega menus, CTA trio, burger).
 * Exact structure of the static site's header.
 *
 * @package wcool_aircon
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>

<?php if ( is_front_page() ) : ?>
<div class="topbar">
	<div class="container topbar__inner">
		<p class="topbar__item">
			<?php echo wcool_icon( 'map'); // phpcs:ignore -- static markup ?>
			<?php echo esc_html( WCOOL_ADDR ); ?>
		</p>
		<div class="topbar__right">
			<a class="topbar__item" href="tel:<?php echo esc_attr( WCOOL_TEL ); ?>">
				<?php echo wcool_icon( 'phone' ); ?>
				<?php echo esc_html( WCOOL_PHONE ); ?>
			</a>
			<a class="topbar__item" href="mailto:<?php echo esc_attr( WCOOL_EMAIL ); ?>">
				<?php echo wcool_icon( 'mail' ); ?>
				<?php echo esc_html( WCOOL_EMAIL ); ?>
			</a>
		</div>
	</div>
</div>
<?php endif; ?>

<header class="header" id="top">
	<div class="container header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( WCOOL_COMPANY . ' — home' ); ?>">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image(
					(int) get_theme_mod( 'custom_logo' ),
					'full',
					array(
						'alt'    => WCOOL_COMPANY . ' — Repair, Service, Engineering',
						'width'  => 1100,
						'height' => 385,
					),
					false
				);
			} else {
				?>
				<img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-primary.png' ); ?>" alt="<?php echo esc_attr( WCOOL_COMPANY . ' — Repair, Service, Engineering' ); ?>" width="1100" height="385" />
				<?php
			}
			?>
		</a>

		<nav aria-label="Main navigation" class="nav" id="site-nav">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'items_wrap'     => '<ul class="nav__list">%3$s</ul>',
					'fallback_cb'    => false,
					'depth'          => 3,
					'walker'         => new WCOOL_Walker(),
				)
			);
			?>
			<div class="nav__cta">
				<a class="header__phone" href="tel:<?php echo esc_attr( WCOOL_TEL ); ?>">
					<?php echo wcool_icon( 'phone' ); ?>
					<span><?php echo esc_html( WCOOL_PHONE ); ?></span>
				</a>
				<a class="btn btn--wa-icon" href="<?php echo esc_url( WCOOL_WA_URL ); ?>" rel="noopener" target="_blank" aria-label="WhatsApp us">
					<?php echo wcool_icon( 'wa' ); ?>
				</a>
				<a class="btn btn--teal" href="<?php echo esc_url( WCOOL_BOOKING_URL ); ?>">Book Now</a>
			</div>
		</nav>

		<a class="btn btn--teal header__callbtn" href="tel:<?php echo esc_attr( WCOOL_TEL ); ?>" aria-label="Call <?php echo esc_attr( WCOOL_PHONE ); ?>">
			<?php echo wcool_icon( 'phone' ); ?>
			<span>Call Now</span>
		</a>
		<button class="burger" id="nav-toggle" aria-controls="site-nav" aria-expanded="false" aria-label="Open menu">
			<span class="burger__line"></span>
			<span class="burger__line"></span>
			<span class="burger__line"></span>
		</button>
	</div>
</header>

<?php
/**
 * Footer: brand column, 6 menu columns, NAP, bottom bar, floating dock.
 * Exact structure of the static site's footer. wp_footer runs before </body>.
 *
 * @package wcool_aircon
 */
?>
<footer class="footer">
	<div class="container footer__grid">
		<div class="footer__brand">
			<?php
			if ( has_custom_logo() ) {
				echo wp_get_attachment_image(
					(int) get_theme_mod( 'custom_logo' ),
					'full',
					array(
						'alt'     => WCOOL_COMPANY,
						'loading' => 'lazy',
						'width'   => 1100,
						'height'  => 385,
					),
					false
				);
			} else {
				?>
				<img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo-light.png' ); ?>" alt="<?php echo esc_attr( WCOOL_COMPANY ); ?>" width="1100" height="385" loading="lazy" />
				<?php
			}
			?>
			<p><?php esc_html_e( 'Professional aircon installation, servicing, repair and maintenance solutions in Singapore.', 'wcool-aircon' ); ?></p>
			<p class="footer__uen">
				<?php esc_html_e( 'Company Reg. No. (UEN)', 'wcool-aircon' ); ?>
				<strong><?php echo esc_html( WCOOL_UEN ); ?></strong><br />
				<?php esc_html_e( 'Registered with ACRA, Singapore', 'wcool-aircon' ); ?>
			</p>
		</div>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'footer',
				'container'      => false,
				'items_wrap'     => '%3$s',
				'fallback_cb'    => false,
				'depth'          => 2,
				'walker'         => new WCOOL_Footer_Walker(),
			)
		);
		?>
		<div class="footer__nap">
			<h3><?php echo esc_html( WCOOL_COMPANY ); ?></h3>
			<p><?php echo esc_html( WCOOL_ADDR ); ?></p>
			<p>
				<a href="tel:<?php echo esc_attr( WCOOL_TEL ); ?>"><?php echo esc_html( WCOOL_PHONE ); ?></a>
				·
				<a href="mailto:<?php echo esc_attr( WCOOL_EMAIL ); ?>"><?php echo esc_html( WCOOL_EMAIL ); ?></a>
				·
				<?php
				/* translators: %s: UEN number */
				printf( esc_html__( 'UEN %s', 'wcool-aircon' ), esc_html( WCOOL_UEN ) );
				?>
			</p>
			<p class="footer__gst"><?php echo esc_html( WCOOL_GST_NOTE ); ?></p>
		</div>
	</div>
	<div class="container footer__bottom">
		<p>
			©
			<span id="year"><?php echo esc_html( gmdate( 'Y' ) ); ?></span>
			<?php echo esc_html( WCOOL_COMPANY ); ?>.
			<?php esc_html_e( 'All rights reserved.', 'wcool-aircon' ); ?>
		</p>
		<p><?php esc_html_e( 'Repair · Service · Engineering — Singapore', 'wcool-aircon' ); ?></p>
	</div>
</footer>

<div class="dock" aria-label="Quick contact">
	<a class="dock__btn dock__btn--wa" href="<?php echo esc_url( WCOOL_WA_URL ); ?>" rel="noopener" target="_blank" aria-label="Chat on WhatsApp">
		<?php echo wcool_icon( 'wa' ); ?>
		<span><?php esc_html_e( 'WhatsApp', 'wcool-aircon' ); ?></span>
	</a>
	<a class="dock__btn dock__btn--book" href="<?php echo esc_url( WCOOL_BOOKING_URL ); ?>">
		<?php echo wcool_icon( 'cal' ); ?>
		<span><?php esc_html_e( 'Book Now', 'wcool-aircon' ); ?></span>
	</a>
</div>

<?php wp_footer(); ?>
</body>
</html>

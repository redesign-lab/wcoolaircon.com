<?php
/**
 * CTA band with 4-field enquiry form — on every page (static parity).
 * The form slot renders Fluent Forms when the plugin is active,
 * otherwise the theme's own fallback handler (inc/forms.php).
 *
 * @package wcool_aircon
 */
?>
<section class="talk" id="contact">
	<div class="talk__media" aria-hidden="true">
		<img src="<?php echo esc_url( WCOOL_URI . '/assets/images/cta.jpg' ); ?>" alt="" width="1376" height="768" loading="lazy" />
	</div>
	<div class="talk__scrim" aria-hidden="true"></div>
	<div class="container talk__grid">
		<div class="talk__intro" data-reveal>
			<p class="kicker kicker--light"><span class="kicker__line"></span><?php esc_html_e( 'Talk to us', 'wcool-aircon' ); ?></p>
			<h2 class="talk__title"><?php esc_html_e( 'Get your aircon sorted today.', 'wcool-aircon' ); ?></h2>
			<p class="talk__sub"><?php esc_html_e( 'Send your details and we will follow up — or reach us directly:', 'wcool-aircon' ); ?></p>
			<ul class="talk__channels">
				<li>
					<a href="tel:<?php echo esc_attr( WCOOL_TEL ); ?>">
						<?php echo wcool_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon markup. ?>
						<span><strong><?php esc_html_e( 'Call', 'wcool-aircon' ); ?></strong><?php echo esc_html( WCOOL_PHONE ); ?></span>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( WCOOL_WA_URL ); ?>" rel="noopener" target="_blank">
						<?php echo wcool_icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon markup. ?>
						<span><strong><?php esc_html_e( 'WhatsApp', 'wcool-aircon' ); ?></strong><?php esc_html_e( 'Fastest reply', 'wcool-aircon' ); ?></span>
					</a>
				</li>
				<li>
					<a href="mailto:<?php echo esc_attr( WCOOL_EMAIL ); ?>">
						<?php echo wcool_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput -- icon markup. ?>
						<span><strong><?php esc_html_e( 'Email', 'wcool-aircon' ); ?></strong><?php echo esc_html( WCOOL_EMAIL ); ?></span>
					</a>
				</li>
			</ul>
			<p class="talk__note">
				<?php
				/* translators: %s: registered office address */
				printf( esc_html__( 'Registered office: %s', 'wcool-aircon' ), esc_html( WCOOL_ADDR ) );
				?>
			</p>
		</div>
		<?php wcool_form_slot(); ?>
	</div>
</section>

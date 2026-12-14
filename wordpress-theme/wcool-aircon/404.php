<?php
/**
 * 404 template — the static site has no dedicated 404 page, so this keeps the
 * same chrome (header/talk/footer) with an honest minimal message.
 *
 * @package wcool_aircon
 */

get_header();
?>
<main id="main">
	<div class="pg pg--info">
		<div class="container">
			<h1 class="pg-hero__title"><?php esc_html_e( 'Page not found', 'wcool-aircon' ); ?></h1>
			<p class="lede"><?php esc_html_e( 'Sorry, the page you were looking for does not exist or has moved.', 'wcool-aircon' ); ?></p>
			<p><a class="btn btn--teal" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'wcool-aircon' ); ?></a></p>
			<?php get_search_form(); ?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/talk' ); ?>
</main>
<?php
get_footer();

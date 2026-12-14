<?php
/**
 * Fallback template (blog index if a posts page is used, and any unknown type).
 *
 * @package wcool_aircon
 */

get_header();
?>
<main id="main">
	<div class="pg pg--info">
		<div class="container">
			<?php
			if ( have_posts() ) :
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'prose' ); ?>>
						<h1 class="pg-hero__title"><?php the_title(); ?></h1>
						<?php the_content(); ?>
					</article>
					<?php
				endwhile;
			else :
				?>
				<h1 class="pg-hero__title"><?php esc_html_e( 'Nothing found', 'wcool-aircon' ); ?></h1>
				<?php
			endif;
			?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/talk' ); ?>
</main>
<?php
get_footer();

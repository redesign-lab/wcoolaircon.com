<?php
/**
 * Search results.
 *
 * @package wcool_aircon
 */

get_header();
?>
<main id="main">
	<div class="pg pg--info">
		<div class="container">
			<h1 class="pg-hero__title">
				<?php
				/* translators: %s: search query */
				printf( esc_html__( 'Search results for: %s', 'wcool-aircon' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
				?>
			</h1>
			<?php if ( have_posts() ) : ?>
				<ul class="prose">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<li>
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</li>
						<?php
					endwhile;
					?>
				</ul>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<p class="lede"><?php esc_html_e( 'No pages matched your search.', 'wcool-aircon' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/talk' ); ?>
</main>
<?php
get_footer();

<?php
/**
 * Page shell — the structure every page uses: header, main, talk band, footer
 * (guide: template-parts/page-shell.php).
 *
 * @package wcool_aircon
 *
 * @param array $args {
 *     @type string|false $pg_class Wrapper class, e.g. 'pg pg--service'. False for the front page.
 * }
 */

$args = wp_parse_args(
	$args ?? array(),
	array(
		'pg_class' => false,
	)
);
get_header();
?>
<main id="main">
<?php if ( $args['pg_class'] ) : ?>
	<div class="<?php echo esc_attr( $args['pg_class'] ); ?>">
<?php endif; ?>

<?php the_content(); ?>

<?php if ( $args['pg_class'] ) : ?>
	</div>
<?php endif; ?>

<?php get_template_part( 'template-parts/talk' ); ?>
</main>
<?php get_footer(); ?>

<?php
/**
 * Singular page template (all interior pages).
 *
 * @package wcool_aircon
 */

get_template_part(
	'template-parts/page-shell',
	null,
	array(
		'pg_class' => wcool_pg_class(),
	)
);

<?php
/**
 * Enquiry form: Fluent Forms when active, core fallback otherwise.
 *
 * The fallback posts to admin-post.php, stores a wcool_enquiry entry and
 * emails the sales address (see DECISIONS §E).
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 20 service select options (static site talk form order).
 *
 * @return array<string,string> Label => value.
 */
function wcool_service_options() {
	$labels = array(
		'Aircon Servicing',
		'Chemical Wash',
		'Chemical Overhaul',
		'Gas Top-Up',
		'Gas Leak Repair',
		'Aircon Repair',
		'Water Leakage Repair',
		'Aircon Installation',
		'Aircon Piping Installation',
		'Aircon Replacement',
		'Aircon Parts Replacement',
		'Aircon Troubleshooting',
		'Ducted Aircon Services',
		'Cassette Aircon Servicing',
		'Aircon Condenser Cleaning',
		'Aircon Maintenance',
		'Commercial Aircon Maintenance',
		'Installation Cost Check',
		'Servicing Price Quote',
		'Other',
	);
	$out = array();
	foreach ( $labels as $l ) {
		$out[ $l ] = $l;
	}
	return $out;
}

/**
 * Print the talk-form slot: Fluent shortcode or fallback markup.
 *
 * @param array $attrs Unused (block attrs hook).
 */
function wcool_form_slot( $attrs = array() ) {
	$form_id = (int) get_option( 'wcool_fluent_form_id', 0 );
	if ( $form_id && function_exists( 'fluentform' ) ) {
		echo '<div class="form-card">';
		echo do_shortcode( '[fluentform id="' . $form_id . '"]' );
		echo '</div>';
		return;
	}
	wcool_fallback_form();
}

/**
 * Core fallback form (works with no plugins).
 */
function wcool_fallback_form() {
	$logged = is_user_logged_in();
	?>
	<form class="talkform" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wcool_enquiry">
		<?php if ( $logged ) { wp_nonce_field( 'wcool_enquiry', 'wcool_nonce' ); } ?>
		<p class="talkform__row">
			<label class="field field--sm">
				<span class="field__label">Name</span>
				<input type="text" name="wcool_name" placeholder="Your name" required>
			</label>
			<label class="field field--sm">
				<span class="field__label">Phone number</span>
				<input type="tel" name="wcool_phone" placeholder="+65 8xxx xxxx" required>
			</label>
		</p>
		<label class="field field--sm">
			<span class="field__label">Service</span>
			<select name="wcool_service">
				<option value="">Select a service</option>
				<?php foreach ( wcool_service_options() as $label ) : ?>
					<option value="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="field field--sm">
			<span class="field__label">Description</span>
			<textarea name="wcool_desc" rows="3" placeholder="Unit type, the problem, your address, preferred timing…"></textarea>
		</label>
		<p class="talkform__hp" aria-hidden="true">
			<label>Leave this field empty<input type="text" name="wcool_hp" tabindex="-1" autocomplete="off"></label>
		</p>
		<p class="talkform__actions">
			<button type="submit" class="btn btn--teal btn--lg talkform__submit">Send</button>
		</p>
		<p class="talkform__note">Your details are emailed to our sales team.</p>
	</form>
	<?php
}

/**
 * Register the private enquiry entry store.
 */
function wcool_register_enquiry_cpt() {
	register_post_type(
		'wcool_enquiry',
		array(
			'labels'       => array(
				'name'          => __( 'Enquiries', 'wcool-aircon' ),
				'singular_name' => __( 'Enquiry', 'wcool-aircon' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-email-alt',
			'supports'     => array( 'title' ),
			'capabilities' => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', 'wcool_register_enquiry_cpt' );

/**
 * Handle fallback form submissions (admin_post_wcool_enquiry).
 */
function wcool_handle_enquiry() {
	// Honeypot: real users never fill the hidden field.
	if ( ! empty( $_POST['wcool_hp'] ) ) {
		wp_safe_redirect( home_url( '/thank-you/' ) );
		exit;
	}
	// Nonce only when logged in — keeps cached pages valid for visitors.
	if ( is_user_logged_in() ) {
		if ( ! isset( $_POST['wcool_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wcool_nonce'] ), 'wcool_enquiry' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wcool-aircon' ), 403 );
		}
	}

	$name    = isset( $_POST['wcool_name'] ) ? sanitize_text_field( wp_unslash( $_POST['wcool_name'] ) ) : '';
	$phone   = isset( $_POST['wcool_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['wcool_phone'] ) ) : '';
	$service = isset( $_POST['wcool_service'] ) ? sanitize_text_field( wp_unslash( $_POST['wcool_service'] ) ) : '';
	$desc    = isset( $_POST['wcool_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcool_desc'] ) ) : '';

	if ( '' === $name || '' === $phone ) {
		wp_safe_redirect( home_url( '/thank-you/' ) . '?missing=1' );
		exit;
	}

	$entry_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'wcool_enquiry',
				'post_status' => 'publish',
				'post_title'  => $name . ( $service ? ' — ' . $service : '' ),
			)
		),
		true
	);
	if ( ! is_wp_error( $entry_id ) ) {
		update_post_meta( $entry_id, '_wcool_name', $name );
		update_post_meta( $entry_id, '_wcool_phone', $phone );
		update_post_meta( $entry_id, '_wcool_service', $service );
		update_post_meta( $entry_id, '_wcool_desc', $desc );
	}

	$body  = "Name: {$name}\nPhone: {$phone}\nService: {$service}\n\n{$desc}\n";
	$body .= 'Submitted: ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n";
	$body .= 'Source: ' . home_url( '/' ) . "\n";

	wp_mail(
		WCOOL_EMAIL,
		'Website enquiry' . ( $service ? ' — ' . $service : '' ),
		$body,
		array( 'Reply-To: ' . $name . ' <' . WCOOL_EMAIL . '>' )
	);

	wp_safe_redirect( home_url( '/thank-you/' ) );
	exit;
}
add_action( 'admin_post_wcool_enquiry', 'wcool_handle_enquiry' );
add_action( 'admin_post_nopriv_wcool_enquiry', 'wcool_handle_enquiry' );

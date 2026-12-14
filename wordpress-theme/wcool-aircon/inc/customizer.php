<?php
/**
 * Customizer: contact/company overrides (values default to the constants in functions.php).
 *
 * @package wcool_aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register settings.
 */
function wcool_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'wcool_contact',
		array(
			'title'       => __( 'W COOL AIRCON contact', 'wcool-aircon' ),
			'description' => __( 'Phone, WhatsApp, email and company details used in the header, footer and forms.', 'wcool-aircon' ),
			'priority'    => 30,
		)
	);

	$fields = array(
		'wcool_brand'    => array( __( 'Brand text', 'wcool-aircon' ), 'W COOL AIRCON' ),
		'wcool_company'  => array( __( 'Full company name', 'wcool-aircon' ), 'W Cool Aircon Engineering Pte. Ltd.' ),
		'wcool_phone'    => array( __( 'Phone (display)', 'wcool-aircon' ), '+65 8627 8810' ),
		'wcool_tel'      => array( __( 'Phone (tel: link)', 'wcool-aircon' ), '+6586278810' ),
		'wcool_wa'       => array( __( 'WhatsApp number (digits only)', 'wcool-aircon' ), '6586278810' ),
		'wcool_email'    => array( __( 'Email', 'wcool-aircon' ), 'sales@wcoolaircon.com' ),
		'wcool_addr'     => array( __( 'Address', 'wcool-aircon' ), '50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874' ),
		'wcool_uen'      => array( __( 'UEN', 'wcool-aircon' ), '202655024M' ),
		'wcool_gst_note' => array( __( 'GST note', 'wcool-aircon' ), 'All prices quoted on this site are inclusive of GST (9%) unless stated otherwise.' ),
	);

	foreach ( $fields as $id => $row ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $row[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $row[0],
				'section' => 'wcool_contact',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'wcool_customize_register' );

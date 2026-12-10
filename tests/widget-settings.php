<?php
define( 'ABSPATH', __DIR__ );

class WP_Widget {
	public function __construct( $id_base, $name, $widget_options = array(), $control_options = array() ) {}
}

function get_option( $name ) {
	if ( 'wdf_settings' === $name ) {
		return array(
			'funder_labels' => array(
				'singular_name' => 'Spendenaktion',
				'plural_name' => 'Spendenaktionen',
			),
			'donation_labels' => array(
				'singular_name' => 'Unterstützung',
				'plural_name' => 'Unterstützungen',
			),
		);
	}
	return false;
}

function __( $text, $domain = '' ) { return $text; }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
function is_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ) ? $value : false; }

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

require_once __DIR__ . '/../lib/widgets/widget.pledges_panel.php';
require_once __DIR__ . '/../lib/widgets/widget.fundraiser_panel.php';
require_once __DIR__ . '/../lib/widgets/widget.fundraisers_list.php';
require_once __DIR__ . '/../lib/widgets/widget.recent_fundraisers.php';
require_once __DIR__ . '/../lib/widgets/widget.simple_donation.php';

$pledges = new WDF_Pledges_Panel();
$updated_pledges = $pledges->update(
	array(
		'title' => 'Neueste Unterstützungen',
		'sort_type' => 'last',
		'style' => 'wdf-modern',
		'number_pledges' => '',
		'single_fundraiser' => '0',
		'funder' => '0',
	),
	array()
);
assert_same( 7, $updated_pledges['number_pledges'], 'An empty support count uses the stated default of seven' );

$recent = new WDF_Recent_Fundraisers();
$updated_recent = $recent->update(
	array( 'title' => 'Neueste Spendenaktionen', 'numberposts' => '' ),
	array()
);
assert_same( 5, $updated_recent['numberposts'], 'An empty campaign count uses the stated default of five' );

$fundraiser = new WDF_Fundraiser_Panel();
$updated_fundraiser = $fundraiser->update(
	array( 'title' => '', 'description' => '', 'style' => '', 'single_fundraiser' => '0', 'funder' => '0' ),
	array( 'show_thumb' => '1' )
);
assert_same( '0', $updated_fundraiser['show_thumb'], 'An unchecked featured-image option is saved as disabled' );

$list = new WDF_Fundraisers_List();
$updated_list = $list->update(
	array( 'title' => '', 'description' => '', 'limit' => '' ),
	array( 'funders' => array( 42 => 42 ) )
);
assert_same( array(), $updated_list['funders'], 'Clearing all campaign checkboxes clears the selection' );

$simple = new WDF_Simple_Donation();
$updated_simple = $simple->update(
	array(
		'title' => '',
		'description' => '',
		'style' => 'wdf-modern',
		'button_type' => 'default',
		'button_text' => '',
		'ref_label' => '',
		'donation_amount' => '',
		'paypal_email' => '',
	),
	array( 'thankyou_msg' => 'Keep legacy data', 'allow_note' => 'yes' )
);
assert_same( 'Keep legacy data', $updated_simple['thankyou_msg'], 'Hidden legacy data is preserved when the widget is saved' );
assert_same( 'yes', $updated_simple['allow_note'], 'Hidden legacy options are preserved when the widget is saved' );

echo "Widget settings compatibility tests passed.\n";

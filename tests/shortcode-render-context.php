<?php
function add_shortcode( $name, $callback ) {}
function __( $text, $domain = '' ) { return $text; }
function get_option( $name ) {
	return array( 'paypal_email' => 'test@example.test', 'paypal_sb' => 'yes', 'currency' => 'EUR' );
}
function is_email( $value ) { return $value; }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function apply_filters( $name, $value, ...$args ) { return $value; }
function wdf_normalize_style( $value ) { return $value; }
function get_post( $id ) { return false; }
function get_post_custom( $id ) { throw new RuntimeException( 'A simple donation must not require post metadata.' ); }

class Shortcode_Render_Test_Plugin {
	function get_pledge_list( $id ) {
		return array( (object) array( 'ID' => 7, 'post_status' => 'wdf_complete' ) );
	}
	function get_transaction( $id ) {
		return array( 'first_name' => 'Alex', 'last_name' => 'Example', 'gross' => 10 );
	}
	function format_currency( $currency = '', $amount = 0 ) { return (string) $amount; }
}
$wdf = new Shortcode_Render_Test_Plugin();
$post = null;
require dirname( __DIR__ ) . '/lib/template-functions.php';

$donate = donate_button_shortcode( array() );
if ( strpos( $donate, '<form' ) === false ) {
	throw new RuntimeException( 'The donation button must render without a global post.' );
}
$donate = donate_button_shortcode( array( 'title' => '<script>test</script>' ) );
if ( strpos( $donate, '<script>' ) !== false || strpos( $donate, '&lt;script&gt;' ) === false ) {
	throw new RuntimeException( 'The donation title must be escaped in the generated output.' );
}
$pledges = fundraiser_pledges_shortcode( array( 'id' => '0' ) );
if ( strpos( $pledges, 'Alex' ) === false ) {
	throw new RuntimeException( 'The all-campaign support list must render without a global post.' );
}
$pledges = fundraiser_pledges_shortcode( array( 'id' => '0', 'number_pledges' => '0' ) );
if ( strpos( $pledges, 'Alex' ) === false ) {
	throw new RuntimeException( 'An invalid support count must use the default.' );
}
echo "Shortcode widget-context tests passed.\n";

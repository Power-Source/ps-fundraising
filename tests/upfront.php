<?php
// Run with: php tests/upfront.php
define( 'ABSPATH', __DIR__ );
function __( $value, $domain = '' ) { return $value; }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function plugins_url( $path, $file ) { return 'https://example.test/' . $path; }
function upfront_add_layout_editor_entity( $name, $url ) { $GLOBALS['entity'] = array( $name, $url ); }
function add_action( $hook, $callback, $priority = 10 ) { $GLOBALS['hooks'][ $hook ] = array( $callback, $priority ); }
function add_filter( $hook, $callback ) { $GLOBALS['hooks'][ $hook ] = array( $callback, 10 ); }
function wp_enqueue_style( ...$args ) {}
function get_option( $key ) { return array( 'show_backers' => 'no', 'show_raised' => 'yes' ); }
function get_post( $id ) { return $GLOBALS['posts'][ $id ] ?? null; }
function get_posts( $args ) {
	expect_upfront( $args['post_type'] === 'funder' && $args['post_status'] === 'publish' && $args['has_password'] === false, 'The catalog query must request public campaigns only.' );
	return array_values( $GLOBALS['posts'] );
}
function strip_shortcodes( $value ) { return str_replace( '[payment]', '', $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_trim_words( $value, $number ) { return implode( ' ', array_slice( explode( ' ', $value ), 0, $number ) ); }
function wdf_total_backers( $echo, $id ) { $GLOBALS['read_ids'][] = $id; return 3; }
function wdf_amount_raised( $echo, $id ) { return '<b>15.00 &euro;</b>'; }
function wdf_has_goal( $id ) { return true; }
function wdf_goal( $echo, $id ) { return '100.00 &euro;'; }
function wdf_fundraiser_panel( $echo, $id, $context, $args ) {
	$GLOBALS['renders'][] = array_merge( array( 'id' => $id ), $args );
	return '<form>Native campaign panel</form>';
}
function upfront_get_property_value( $key, $node ) {
	foreach ( $node['properties'] as $property ) {
		if ( $property['name'] === $key ) return $property['value'];
	}
	return false;
}
class Upfront_Object {
	public $properties;
	public function __construct( $properties ) { $this->properties = $properties; }
	protected function _get_property( $name ) { return $this->properties[ $name ] ?? false; }
}
class Upfront_Permissions {
	const BOOT = 'boot';
	public static function current( $permission ) { return true; }
}
class Upfront_Output {
	public static $layout;
	public static function get_layout_data() { return self::$layout; }
}
abstract class Upfront_Plugin_Presets_Server {
	public static function serve() {}
}
class Fundraising_Upfront_Test_Plugin {
	public $assets = array();
	public function front_scripts( $id ) { $this->assets[] = $id; }
}
function expect_upfront( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
require __DIR__ . '/../lib/style-functions.php';
require __DIR__ . '/../lib/integrations/upfront/class-wdf-upfront.php';
WDF_Upfront::register();
expect_upfront( $GLOBALS['entity'][0] === 'wdf-upfront', 'The optional integration must use the public registration API.' );
expect_upfront( $GLOBALS['hooks']['wp_enqueue_scripts'][1] === 20, 'Native assets must be registered before the integration queues them.' );
$GLOBALS['posts'] = array();
foreach ( array(
	1 => array( 'funder', 'publish', '' ),
	2 => array( 'funder', 'publish', 'password' ),
	3 => array( 'funder', 'draft', '' ),
	4 => array( 'funder', 'private', '' ),
	5 => array( 'post', 'publish', '' ),
) as $id => $state ) {
	$GLOBALS['posts'][ $id ] = (object) array(
		'ID' => $id, 'post_type' => $state[0], 'post_status' => $state[1], 'post_password' => $state[2],
		'post_title' => '<Campaign>', 'post_content' => '<p>Help &amp; support [payment]</p>',
	);
}
$GLOBALS['renders'] = $GLOBALS['read_ids'] = array();
$data = WDF_Upfront::add_data( array( 'existing' => true ) );
$item = $data['fundraising_upfront']['items'][0];
expect_upfront( $data['existing'] && count( $data['fundraising_upfront']['items'] ) === 1 && $GLOBALS['read_ids'] === array( 1 ), 'Protected, private, draft and wrong-type content must not enter the preview catalog.' );
expect_upfront( $item['raised'] === '15.00 ' . "\u{20ac}" && strpos( $item['excerpt'], '[payment]' ) === false, 'Previews must contain plain text, decoded currency and no executable shortcodes.' );
$properties = WDF_Upfront::defaults();
$properties['fundraising_id'] = '1';
$properties['fundraising_content'] = array();
$properties['fundraising_backers'] = 'yes';
$wdf = new Fundraising_Upfront_Test_Plugin();
$view = new Upfront_FundraisingView( $properties );
$html = $view->get_markup();
expect_upfront( count( $GLOBALS['renders'] ) === 1 && strpos( $html, '<form>' ) !== false, 'The frontend must reuse the native campaign renderer.' );
$args = $GLOBALS['renders'][0];
expect_upfront( $args['id'] === 1 && $args['show_title'] === 'yes' && $args['show_content'] === 'no' && $args['show_backers'] === 'yes' && ! isset( $args['show_raised'] ), 'Per-element visibility must override only explicit choices and preserve plugin defaults.' );
$_GET['editmode'] = 'true';
$html = $view->get_markup();
expect_upfront( count( $GLOBALS['renders'] ) === 1 && $wdf->assets === array( 1 ) && strpos( $html, '<form' ) === false && strpos( $html, '<button' ) === false && strpos( $html, '<a ' ) === false, 'Editor previews must never invoke payment markup or enqueue payment resources.' );
expect_upfront( strpos( $html, '&lt;Campaign&gt;' ) !== false && strpos( $html, '<Campaign>' ) === false, 'Preview campaign titles must be escaped.' );
unset( $_GET['editmode'] );
foreach ( array( '0', '2', '3', '4', '5', '99', '1"]', array( 1 ) ) as $id ) {
	$properties['fundraising_id'] = $id;
	$html = ( new Upfront_FundraisingView( $properties ) )->get_markup();
	expect_upfront( strpos( $html, 'role="status"' ) !== false && count( $GLOBALS['renders'] ) === 1, 'Invalid or unavailable selections must show a notice instead of rendering another campaign.' );
}
$properties['fundraising_id'] = '1';
$properties['fundraising_backers'] = 'broken';
expect_upfront( strpos( ( new Upfront_FundraisingView( $properties ) )->get_markup(), 'role="status"' ) !== false && count( $GLOBALS['renders'] ) === 1, 'Invalid visibility choices must be reported.' );
$wdf = new Fundraising_Upfront_Test_Plugin();
$node = function( $id ) {
	return array( 'properties' => array(
		array( 'name' => 'type', 'value' => 'FundraisingModel' ),
		array( 'name' => 'fundraising_id', 'value' => $id ),
	) );
};
Upfront_Output::$layout = array( 'regions' => array( array( 'modules' => array( array( 'objects' => array(
	array( 'objects' => array( $node( '1' ), $node( '2' ) ) ),
) ) ) ) ) );
WDF_Upfront::enqueue_assets();
expect_upfront( $wdf->assets === array( 1 ), 'Native assets for available campaigns inside object groups must be queued before wp_head.' );
$_GET['editmode'] = 'true';
WDF_Upfront::enqueue_assets();
expect_upfront( $wdf->assets === array( 1 ), 'The editor must not enqueue interactive payment assets for a new element.' );
echo "Fundraising Upfront tests passed.\n";

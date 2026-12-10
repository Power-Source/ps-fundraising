<?php
// Run both modes separately: php tests/shortcode-blocks.php wordpress|classicpress
define( 'ABSPATH', __DIR__ );
define( 'WDF_PLUGIN_BASE_DIR', dirname( __DIR__ ) );
define( 'WDF_PLUGIN_URL', 'https://example.test/plugin' );
if ( isset( $argv[1] ) && 'classicpress' === $argv[1] ) {
	function classicpress_version() { return '2.7'; }
}
function add_action( $hook, $callback ) {}
function __( $text, $domain = '' ) { return $text; }
function get_posts( $args ) { return array( (object) array( 'ID' => 42 ) ); }
function get_the_title( $id ) { return 'Campaign'; }
function wdf_has_goal( $id ) { return true; }
function wp_register_script( ...$args ) { $GLOBALS['scripts'][] = $args[0]; }
function wp_localize_script( ...$args ) { $GLOBALS['localized'][] = $args; }
function register_block_type( $name, $args ) { $GLOBALS['blocks'][ $name ] = $args; }
function sanitize_text_field( $value ) { return strip_tags( $value ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function fundraiser_panel_shortcode( $atts ) { return $atts; }
function fundraiser_pledges_shortcode( $atts ) { return $atts; }
function wdf_progress_bar_shortcode( $atts ) { return $atts; }
function donate_button_shortcode( $atts ) { return $atts; }
function expect( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
$wdf = new class {
	function get_styles() { return array( 'wdf-modern' => 'Modern' ); }
};
require WDF_PLUGIN_BASE_DIR . '/lib/shortcode-editor.php';
wdf_register_wordpress_blocks();
wdf_enqueue_block_editor_data();
if ( function_exists( 'classicpress_version' ) ) {
	expect( empty( $GLOBALS['blocks'] ) && empty( $GLOBALS['scripts'] ) && empty( $GLOBALS['localized'] ), 'ClassicPress must not register or load block assets.' );
} else {
	expect( count( $GLOBALS['blocks'] ) === 4 && $GLOBALS['scripts'] === array( 'wdf-blocks' ), 'WordPress must register four blocks and their editor asset.' );
	$definitions = wdf_editor_definitions();
	foreach ( $definitions as $type => $definition ) {
		$block = $GLOBALS['blocks'][ 'ps-fundraising/' . str_replace( '_', '-', $type ) ];
		foreach ( $definition['fields'] as $field ) {
			expect( isset( $block['attributes'][ $field['name'] ] ) && $block['attributes'][ $field['name'] ]['default'] === $field['default'], 'Editor and server block attributes must match.' );
		}
	}
	$render = $GLOBALS['blocks']['ps-fundraising/fundraising']['render_callback'];
	expect( '' === $render( array() ), 'A campaign block requires a campaign ID.' );
	expect( array( 'id' => '42' ) === $render( array( 'id' => '42', 'other' => 'ignored' ) ), 'Campaign blocks delegate only supported attributes.' );
	$render = $GLOBALS['blocks']['ps-fundraising/pledges']['render_callback'];
	expect( '0' === $render( array() )['id'], 'A support list can show all campaigns without a global post.' );
}
echo "Shortcode block tests passed.\n";

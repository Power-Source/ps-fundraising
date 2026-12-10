<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Upfront_Plugin_Presets_Server' ) ) {
	require_once Upfront::get_root_dir() . '/library/servers/class_upfront_plugin_presets_server.php';
}

class WDF_Upfront_Presets_Server extends Upfront_Plugin_Presets_Server {
	public function get_element_name() {
		return 'fundraising';
	}

	public function get_model_type() {
		return 'FundraisingModel';
	}

	protected function get_style_template_path() {
		return __DIR__ . '/preset-style.html';
	}

	public static function get_preset_defaults() {
		return array(
			'id' => 'default', 'name' => __( 'Standard', 'wdf' ),
			'bgcolor' => '', 'color' => '', 'title_color' => '', 'card_bgcolor' => '',
			'muted_color' => '', 'accent' => '', 'hover_accent' => '', 'button_color' => '',
			'fontface' => '', 'fontstyle' => '', 'fontstyle_weight' => '', 'fontstyle_style' => '',
			'fontsize' => '', 'lineheight' => '',
			'useborder' => '', 'borderwidth' => 1, 'bordertype' => 'solid', 'bordercolor' => '#dce7e3',
			'useradius' => '', 'borderradiuslock' => true, 'radius' => 8, 'radius_number' => 8,
			'borderradius1' => 8, 'borderradius2' => 8, 'borderradius3' => 8, 'borderradius4' => 8,
			'preset_style' => '',
		);
	}

	protected function get_bundled_presets() {
		return array(
			array( 'id' => 'default', 'name' => __( 'Standard', 'wdf' ) ),
			array(
				'id' => 'light', 'name' => __( 'Hell', 'wdf' ),
				'bgcolor' => '#f3f7f6', 'color' => '#172622', 'title_color' => '#172622',
				'card_bgcolor' => '#ffffff', 'muted_color' => '#5b6d67',
				'accent' => '#176b5b', 'hover_accent' => '#105347', 'button_color' => '#ffffff',
				'useborder' => 'yes', 'useradius' => 'yes',
			),
			array(
				'id' => 'dark', 'name' => __( 'Dunkel', 'wdf' ),
				'bgcolor' => '#172622', 'color' => '#edf8f4', 'title_color' => '#edf8f4',
				'card_bgcolor' => '#233c33', 'muted_color' => '#b7d0c5',
				'accent' => '#73d6b1', 'hover_accent' => '#a1e8cc', 'button_color' => '#10271e',
				'useborder' => 'yes', 'bordercolor' => '#405f52', 'useradius' => 'yes',
			),
		);
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wdf_editor_definitions() {
	$standard = array(
		array( 'value' => '', 'label' => __( 'Standard (Einstellungen)', 'wdf' ) ),
		array( 'value' => 'yes', 'label' => __( 'Ja', 'wdf' ) ),
		array( 'value' => 'no', 'label' => __( 'Nein', 'wdf' ) ),
	);
	$styles = array( array( 'value' => '0', 'label' => __( 'Standard', 'wdf' ) ) );
	global $wdf;
	foreach ( $wdf->get_styles() as $value => $label ) {
		$styles[] = array( 'value' => (string) $value, 'label' => $label );
	}
	$campaigns = array( array( 'value' => '', 'label' => __( 'Bitte auswählen', 'wdf' ) ) );
	$all_campaigns = array( array( 'value' => '0', 'label' => __( 'Alle Spendenaktionen', 'wdf' ) ) );
	$goal_campaigns = $campaigns;
	foreach ( get_posts( array( 'post_type' => 'funder', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $post ) {
		$option = array( 'value' => (string) $post->ID, 'label' => get_the_title( $post->ID ) );
		$campaigns[] = $option;
		$all_campaigns[] = $option;
		if ( wdf_has_goal( $post->ID ) ) {
			$goal_campaigns[] = $option;
		}
	}

	$style = array( 'name' => 'style', 'label' => __( 'Darstellung', 'wdf' ), 'type' => 'select', 'default' => '0', 'options' => $styles );
	$backers = array( 'name' => 'show_backers', 'label' => __( 'Unterstützerzahl anzeigen', 'wdf' ), 'type' => 'select', 'default' => '', 'options' => $standard );
	$raised = array( 'name' => 'show_raised', 'label' => __( 'Erhaltenen Betrag anzeigen', 'wdf' ), 'type' => 'select', 'default' => '', 'options' => $standard );
	return array(
		'donate_button' => array(
			'title' => __( 'Spendenbutton', 'wdf' ),
			'shortcode' => 'donate_button',
			'fields' => array(
				array( 'name' => 'button_type', 'label' => __( 'Button-Variante', 'wdf' ), 'type' => 'select', 'default' => 'default', 'options' => array(
					array( 'value' => 'default', 'label' => __( 'PayPal-Button', 'wdf' ) ),
					array( 'value' => 'custom', 'label' => __( 'Eigener Button', 'wdf' ) ),
				) ),
				array( 'name' => 'title', 'label' => __( 'Überschrift und Zahlungszweck', 'wdf' ), 'type' => 'text', 'default' => '' ),
				array( 'name' => 'donation_amount', 'label' => __( 'Fester Betrag (optional)', 'wdf' ), 'type' => 'text', 'default' => '' ),
				array_merge( $style, array( 'default' => 'wdf-modern', 'when' => 'custom' ) ),
				array( 'name' => 'button_text', 'label' => __( 'Button-Beschriftung', 'wdf' ), 'type' => 'text', 'default' => '', 'when' => 'custom' ),
				array( 'name' => 'show_cc', 'label' => __( 'Kreditkarten anzeigen', 'wdf' ), 'type' => 'checkbox', 'default' => '', 'when' => 'default' ),
				array( 'name' => 'small_button', 'label' => __( 'Kleinen Button verwenden', 'wdf' ), 'type' => 'checkbox', 'default' => '', 'when' => 'default' ),
				array( 'name' => 'paypal_email', 'label' => __( 'PayPal-Empfängeradresse (optional)', 'wdf' ), 'type' => 'email', 'default' => '' ),
			),
		),
		'fundraising' => array(
			'title' => __( 'Spendenaktion', 'wdf' ),
			'shortcode' => 'fundraiser_panel',
			'fields' => array(
				array( 'name' => 'id', 'label' => __( 'Spendenaktion', 'wdf' ), 'type' => 'select', 'default' => '', 'required' => true, 'options' => $campaigns ),
				$style,
				array( 'name' => 'show_title', 'label' => __( 'Titel anzeigen', 'wdf' ), 'type' => 'checkbox', 'default' => '' ),
				array( 'name' => 'show_content', 'label' => __( 'Inhalt anzeigen', 'wdf' ), 'type' => 'checkbox', 'default' => '' ),
				$backers,
				$raised,
			),
		),
		'pledges' => array(
			'title' => __( 'Unterstützungen', 'wdf' ),
			'shortcode' => 'pledges_panel',
			'fields' => array(
				array( 'name' => 'id', 'label' => __( 'Spendenaktion', 'wdf' ), 'type' => 'select', 'default' => '0', 'options' => $all_campaigns ),
				array( 'name' => 'sort_type', 'label' => __( 'Sortierung', 'wdf' ), 'type' => 'select', 'default' => 'last', 'options' => array(
					array( 'value' => 'last', 'label' => __( 'Neueste zuerst', 'wdf' ) ),
					array( 'value' => 'top', 'label' => __( 'Höchste Beträge zuerst', 'wdf' ) ),
				) ),
				array( 'name' => 'number_pledges', 'label' => __( 'Anzahl der Unterstützungen', 'wdf' ), 'type' => 'number', 'default' => '7', 'min' => 1, 'required' => true ),
			),
		),
		'progress_bar' => array(
			'title' => __( 'Fortschrittsanzeige', 'wdf' ),
			'shortcode' => 'progress_bar',
			'fields' => array(
				array( 'name' => 'id', 'label' => __( 'Spendenaktion mit Ziel', 'wdf' ), 'type' => 'select', 'default' => '', 'required' => true, 'options' => $goal_campaigns ),
				$style,
				array( 'name' => 'show_title', 'label' => __( 'Titel anzeigen', 'wdf' ), 'type' => 'checkbox', 'default' => '' ),
				array( 'name' => 'show_totals', 'label' => __( 'Summen anzeigen', 'wdf' ), 'type' => 'checkbox', 'default' => '' ),
			),
		),
	);
}

function wdf_register_wordpress_blocks() {
	if ( function_exists( 'classicpress_version' ) || ! function_exists( 'register_block_type' ) ) {
		return;
	}
	$fields = array(
		'donate_button' => array( 'button_type', 'title', 'donation_amount', 'style', 'button_text', 'show_cc', 'small_button', 'paypal_email' ),
		'fundraising' => array( 'id', 'style', 'show_title', 'show_content', 'show_backers', 'show_raised' ),
		'pledges' => array( 'id', 'sort_type', 'number_pledges' ),
		'progress_bar' => array( 'id', 'style', 'show_title', 'show_totals', 'show_backers', 'show_raised' ),
	);
	wp_register_script( 'wdf-blocks', WDF_PLUGIN_URL . '/js/wdf-blocks.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-i18n' ), filemtime( WDF_PLUGIN_BASE_DIR . '/js/wdf-blocks.js' ), true );
	foreach ( $fields as $type => $names ) {
		$attributes = array();
		$defaults = array(
			'donate_button' => array( 'button_type' => 'default', 'style' => 'wdf-modern' ),
			'fundraising' => array( 'style' => '0' ),
			'pledges' => array( 'id' => '0', 'sort_type' => 'last', 'number_pledges' => '7' ),
			'progress_bar' => array( 'style' => '0' ),
		);
		foreach ( $names as $name ) {
			$attributes[ $name ] = array( 'type' => 'string', 'default' => isset( $defaults[ $type ][ $name ] ) ? $defaults[ $type ][ $name ] : '' );
		}
		register_block_type( 'ps-fundraising/' . str_replace( '_', '-', $type ), array(
			'editor_script' => 'wdf-blocks',
			'attributes' => $attributes,
			'render_callback' => function ( $attributes ) use ( $type, $names ) {
				$atts = array();
				foreach ( $names as $name ) {
					if ( isset( $attributes[ $name ] ) && is_string( $attributes[ $name ] ) && '' !== $attributes[ $name ] ) {
						$atts[ $name ] = sanitize_text_field( $attributes[ $name ] );
					}
				}
				if ( in_array( $type, array( 'fundraising', 'progress_bar' ), true ) && ( empty( $atts['id'] ) || ! ctype_digit( $atts['id'] ) ) ) {
					return '';
				}
				if ( 'pledges' === $type && ( ! isset( $atts['id'] ) || ! ctype_digit( $atts['id'] ) ) ) {
					$atts['id'] = '0';
				}
				switch ( $type ) {
					case 'fundraising':
						return fundraiser_panel_shortcode( $atts );
					case 'pledges':
						return fundraiser_pledges_shortcode( $atts );
					case 'progress_bar':
						$atts += array( 'style' => '' );
						return wdf_progress_bar_shortcode( $atts );
					case 'donate_button':
						$atts += array( 'title' => '', 'button_type' => 'default' );
						return donate_button_shortcode( $atts );
				}
				return '';
			},
		) );
	}
}
add_action( 'init', 'wdf_register_wordpress_blocks' );

function wdf_enqueue_block_editor_data() {
	if ( function_exists( 'classicpress_version' ) || ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_localize_script( 'wdf-blocks', 'wdfBlockData', array( 'definitions' => wdf_editor_definitions() ) );
}
add_action( 'enqueue_block_editor_assets', 'wdf_enqueue_block_editor_data' );

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WDF_Upfront {
	public static function register() {
		require_once __DIR__ . '/class-upfront-fundraising-view.php';
		require_once __DIR__ . '/class-wdf-upfront-presets-server.php';
		WDF_Upfront_Presets_Server::serve();
		upfront_add_layout_editor_entity(
			'wdf-upfront',
			plugins_url( 'element.js', __FILE__ ) . '?ver=' . filemtime( __DIR__ . '/element.js' )
		);
		add_filter( 'upfront_data', array( __CLASS__, 'add_data' ) );
		add_filter( 'upfront_l10n', array( __CLASS__, 'add_l10n' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 20 );
	}

	public static function defaults() {
		return array(
			'id_slug'             => 'fundraising',
			'type'                => 'FundraisingModel',
			'view_class'          => 'FundraisingView',
			'class'               => 'c24 upfront-fundraising-object',
			'has_settings'        => 1,
			'plugin_element'      => 'PS Fundraising',
			'element_label'       => __( 'Spendenaktion', 'wdf' ),
			'preset'              => 'default',
			'usingNewAppearance'  => true,
			'fundraising_id'      => '0',
			'fundraising_title'   => array( '1' ),
			'fundraising_content' => array( '1' ),
			'fundraising_backers' => 'default',
			'fundraising_raised'  => 'default',
		);
	}

	public static function is_available( $post ) {
		return $post && 'funder' === $post->post_type && 'publish' === $post->post_status && empty( $post->post_password );
	}

	public static function selected_post( $id ) {
		if ( ( ! is_string( $id ) && ! is_int( $id ) ) || ! preg_match( '/^[1-9][0-9]*$/D', (string) $id ) ) {
			return false;
		}
		$post = get_post( (int) $id );
		return self::is_available( $post ) ? $post : false;
	}

	public static function item( $post ) {
		return array(
			'id'      => (string) $post->ID,
			'name'    => $post->post_title,
			'excerpt' => wp_trim_words( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), ENT_QUOTES, 'UTF-8' ), 40 ),
			'backers' => (string) wdf_total_backers( false, $post->ID ),
			'raised'  => html_entity_decode( wp_strip_all_tags( wdf_amount_raised( false, $post->ID ) ), ENT_QUOTES, 'UTF-8' ),
			'goal'    => wdf_has_goal( $post->ID ) ? html_entity_decode( wp_strip_all_tags( wdf_goal( false, $post->ID ) ), ENT_QUOTES, 'UTF-8' ) : '',
		);
	}

	public static function add_data( $data ) {
		$items = array();
		$posts = get_posts( array(
			'post_type'      => 'funder',
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => -1,
			'orderby'       => 'title',
			'order'         => 'ASC',
		) );
		foreach ( $posts as $post ) {
			if ( self::is_available( $post ) ) {
				$items[] = self::item( $post );
			}
		}
		$data['fundraising_upfront'] = array(
			'defaults'     => self::defaults(),
			'style_template' => plugins_url( 'preset-style.html', __FILE__ ) . '?ver=' . filemtime( __DIR__ . '/preset-style.html' ),
			'items'        => $items,
			'show_backers' => wdf_show_stat( 'show_backers' ),
			'show_raised'  => wdf_show_stat( 'show_raised' ),
		);
		return $data;
	}

	public static function add_l10n( $strings ) {
		$strings['fundraising_upfront'] = array(
			'label'       => __( 'Spendenaktion', 'wdf' ),
			'choose'      => __( 'Veröffentlichte Spendenaktion auswählen', 'wdf' ),
			'none'        => __( 'Bitte auswählen', 'wdf' ),
			'empty'       => __( 'Wähle eine veröffentlichte Spendenaktion in den Einstellungen aus.', 'wdf' ),
			'unavailable' => __( 'Die ausgewählte Spendenaktion ist nicht verfügbar oder nicht öffentlich.', 'wdf' ),
			'invalid'     => __( 'Die Darstellungseinstellungen sind ungültig. Bitte wähle sie erneut aus.', 'wdf' ),
			'title'       => __( 'Kampagnentitel anzeigen', 'wdf' ),
			'content'     => __( 'Kampagnenbeschreibung anzeigen', 'wdf' ),
			'backers'     => __( 'Unterstützer', 'wdf' ),
			'raised'      => __( 'Spendenbetrag', 'wdf' ),
			'goal'        => __( 'Spendenziel', 'wdf' ),
			'default'     => __( 'Plugin-Einstellung übernehmen', 'wdf' ),
			'yes'         => __( 'Anzeigen', 'wdf' ),
			'no'          => __( 'Ausblenden', 'wdf' ),
			'donate'      => __( 'Unterstützen', 'wdf' ),
			'container'   => __( 'Spendenaktions-Container', 'wdf' ),
			'appearance'  => __( 'Darstellung', 'wdf' ),
			'colors'      => __( 'Farben', 'wdf' ),
			'typography'  => __( 'Schrift', 'wdf' ),
			'panel'       => __( 'Kampagnenbereich', 'wdf' ),
			'heading'     => __( 'Kampagnentitel', 'wdf' ),
			'description' => __( 'Beschreibung', 'wdf' ),
			'stats'       => __( 'Kennzahlen', 'wdf' ),
			'numbers'     => __( 'Zahlenwerte', 'wdf' ),
			'stat_background' => __( 'Kennzahlen-Hintergrund', 'wdf' ),
			'labels'      => __( 'Beschriftungen', 'wdf' ),
			'accent'      => __( 'Akzent und Button', 'wdf' ),
			'hover_accent' => __( 'Akzent bei Mausberührung', 'wdf' ),
			'button_text' => __( 'Button-Text', 'wdf' ),
			'button_hover' => __( 'Button bei Mausberührung', 'wdf' ),
			'progress'    => __( 'Fortschrittsbalken (Website)', 'wdf' ),
			'progress_value' => __( 'Fortschrittsfüllung (Website)', 'wdf' ),
			'payment_fields' => __( 'Zahlungsfelder (Website)', 'wdf' ),
		);
		return $strings;
	}

	public static function enqueue_assets() {
		wp_enqueue_style( 'wdf-upfront', plugins_url( 'element.css', __FILE__ ), array(), filemtime( __DIR__ . '/element.css' ) );
		if ( ! empty( $_GET['editmode'] ) && Upfront_Permissions::current( Upfront_Permissions::BOOT ) ) {
			$root = dirname( __DIR__, 3 );
			wp_enqueue_style( 'wdf-upfront-preview', plugins_url( 'styles/wdf-modern.css', $root . '/fundraiser.php' ), array(), filemtime( $root . '/styles/wdf-modern.css' ) );
			return;
		}
		$layout = Upfront_Output::get_layout_data();
		if ( is_array( $layout ) ) {
			self::enqueue_layout_assets( $layout );
		}
	}

	private static function enqueue_layout_assets( array $node ) {
		if ( isset( $node['properties'] ) && 'FundraisingModel' === upfront_get_property_value( 'type', $node ) ) {
			$post = self::selected_post( upfront_get_property_value( 'fundraising_id', $node ) );
			if ( $post ) {
				global $wdf;
				// Upfront renders objects after wp_head; enqueue the native assets beforehand.
				$wdf->front_scripts( $post->ID );
			}
			return;
		}
		foreach ( array( 'regions', 'modules', 'objects' ) as $key ) {
			if ( ! empty( $node[ $key ] ) ) {
				foreach ( $node[ $key ] as $child ) {
					self::enqueue_layout_assets( $child );
				}
			}
		}
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upfront_FundraisingView extends Upfront_Object {
	public function get_markup() {
		$id = $this->_get_property( 'fundraising_id' );
		$post = WDF_Upfront::selected_post( $id );
		$l10n = WDF_Upfront::add_l10n( array() )['fundraising_upfront'];
		if ( ! $post ) {
			return '<div class="upfront-fundraising-content" role="status">' .
				esc_html( ! $id || '0' === $id ? $l10n['empty'] : $l10n['unavailable'] ) . '</div>';
		}

		$args = array(
			'show_title'   => in_array( '1', (array) $this->_get_property( 'fundraising_title' ), true ) ? 'yes' : 'no',
			'show_content' => in_array( '1', (array) $this->_get_property( 'fundraising_content' ), true ) ? 'yes' : 'no',
		);
		foreach ( array( 'backers', 'raised' ) as $stat ) {
			$value = $this->_get_property( 'fundraising_' . $stat );
			if ( ! in_array( $value, array( 'default', 'yes', 'no' ), true ) ) {
				return '<div class="upfront-fundraising-content" role="status">' . esc_html( $l10n['invalid'] ) . '</div>';
			}
			if ( 'default' !== $value ) {
				$args[ 'show_' . $stat ] = $value;
			}
		}

		if ( ! empty( $_GET['editmode'] ) && Upfront_Permissions::current( Upfront_Permissions::BOOT ) ) {
			$item = WDF_Upfront::item( $post );
			$html = '<div class="upfront-fundraising-content"><div class="wdf_fundraiser_panel wdf-modern upfront-fundraising-preview">';
			if ( 'yes' === $args['show_title'] ) {
				$html .= '<div class="wdf_shortcode_title"><h2>' . esc_html( $item['name'] ) . '</h2></div>';
			}
			if ( 'yes' === $args['show_content'] && '' !== $item['excerpt'] ) {
				$html .= '<div class="wdf_shortcode_content"><p>' . esc_html( $item['excerpt'] ) . '</p></div>';
			}
			$stats = array();
			foreach ( array( 'backers', 'raised' ) as $stat ) {
				if ( wdf_show_stat( 'show_' . $stat, $args ) ) {
					$stats[] = '<div class="wdf_stat_card ' . ( 'backers' === $stat ? 'wdf_total_backers' : 'wdf_amount_raised' ) .
						'"><div class="wdf_big_num">' . esc_html( $item[ $stat ] ) . '</div><p>' . esc_html( $l10n[ $stat ] ) . '</p></div>';
				}
			}
			$html .= '<div class="wdf_campaign_stats' . ( count( $stats ) < 2 ? ' wdf_campaign_stats_single' : '' ) . '">' . implode( '', $stats );
			if ( '' !== $item['goal'] ) {
				$html .= '<div class="wdf_panel_progress_bar"><p>' . esc_html( $l10n['goal'] ) . ': ' . esc_html( $item['goal'] ) . '</p></div>';
			}
			return $html . '</div><div class="wdf_backer_button"><span class="wdf_button">' . esc_html( $l10n['donate'] ) . '</span></div></div></div>';
		}

		global $wdf;
		$wdf->front_scripts( $post->ID );
		// Reuse the panel without the shortcode's same-post recursion guard.
		$args['shortcode'] = true;
		return '<div class="upfront-fundraising-content">' . wdf_fundraiser_panel( false, $post->ID, 'upfront', $args ) . '</div>';
	}
}

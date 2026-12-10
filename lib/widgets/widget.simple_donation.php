<?php
if ( ! defined( 'ABSPATH' ) ) {
	die();
}?>
<?php

class WDF_Simple_Donation extends WP_Widget {
	
	/**
     * @var		string	$translation_domain	Translation domain
     */
	
	function __construct() {
		$title = __('Einfacher Spendenbutton','wdf');
		// Instantiate the parent object
		parent::__construct( false, $title, array(
			'description' => __('Erstellt einen PayPal-Spendenbutton mit wählbarem oder festem Betrag.','wdf')
		) );
	}

	function widget( $args, $instance ) {
		$defaults = array(
			'title' => '',
			'description' => '',
			'style' => 'wdf-modern',
			'button_type' => 'default',
			'button_text' => '',
			'ref_label' => '',
			'donation_amount' => '',
			'paypal_email' => ''
		);
		$instance = wp_parse_args( (array)$instance, $defaults );
		
		$content = $args['before_widget'];
		if(isset($instance['title']) && !empty($instance['title']))
			$content .= $args['before_title'] . esc_attr(apply_filters('widget_title', $instance['title'])) . $args['after_title'];
		$content .= '<div class="wdf-widget wdf-widget--donation">';
		if(!empty($instance['description']))
			$content .= '<p class="wdf_widget_description">' . esc_html($instance['description']) . '</p>';
		$content .= wdf_pledge_button(false,'widget_simple_donate',null,array('widget_args' => $instance));
		$content .= '</div>';
		$content .= $args['after_widget'];
		echo $content;
	}

	function update( $new_instance, $old_instance ) {
		
		$instance = $old_instance;
		$instance['title'] = esc_attr($new_instance['title']);
		$instance['description'] = esc_attr($new_instance['description']);
		$instance['style'] = isset($new_instance['style']) ? sanitize_key($new_instance['style']) : 'wdf-modern';
		$instance['button_type'] = esc_attr($new_instance['button_type']);
		$instance['button_text'] = esc_attr($new_instance['button_text']);
		$instance['ref_label'] = esc_attr($new_instance['ref_label']);
		
		if($new_instance['donation_amount'] == '')
			unset($instance['donation_amount']);
		else
			$instance['donation_amount'] = round(preg_replace("/[^0-9.]/", "", $new_instance['donation_amount']), 2);
			
		if($new_instance['paypal_email'] == '')
			unset($instance['paypal_email']);
		else
			$instance['paypal_email'] = is_email($new_instance['paypal_email']);
		
		return $instance;
	}

	function form( $instance ) {
		if ( !is_array($instance) ) {
			$instance = array();
		}
		$defaults = array(
			'title' => '',
			'description' => '',
			'style' => 'wdf-modern',
			'button_type' => 'default',
			'button_text' => '',
			'ref_label' => '',
			'donation_amount' => '',
			'paypal_email' => ''
		);
		$instance = wp_parse_args( (array)$instance, $defaults );
		$settings = get_option('wdf_settings');
		global $wdf;
		?>
		<p>
			<span><?php _e('Button auf der Website','wdf'); ?></span><br/>
			<label for="<?php echo $this->get_field_id( 'button_type_a' ); ?>">
			<input id="<?php echo $this->get_field_id( 'button_type_a' ); ?>" class="autosave_widget" type="radio" name="<?php echo $this->get_field_name('button_type'); ?>" value="default" <?php if(isset($instance['button_type'])) checked($instance['button_type'],'default'); ?> /><?php _e('Standard-PayPal-Button','wdf'); ?></label> <br />
			<label for="<?php echo $this->get_field_id( 'button_type_b' ); ?>">
			<input id="<?php echo $this->get_field_id( 'button_type_b' ); ?>" class="autosave_widget" type="radio" name="<?php echo $this->get_field_name('button_type'); ?>" value="custom" <?php if(isset($instance['button_type'])) checked($instance['button_type'],'custom'); ?> /><?php _e('Eigener Button im Plugin-Design','wdf'); ?></label>
			<span class="description"><?php _e('Beide Varianten führen zur PayPal-Zahlung.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php _e('Überschrift und Zahlungszweck','wdf') ?></label>
			<input id="<?php echo $this->get_field_id( 'title' ); ?>" type="text" class="widefat" name="<?php echo $this->get_field_name('title'); ?>" value="<?php if(isset($instance['title'])) echo esc_attr($instance['title']); ?>" />
			<span class="description"><?php _e('Wird über dem Button angezeigt und als Zahlungszweck an PayPal übermittelt.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'description' ); ?>"><?php _e('Einleitung (optional)','wdf') ?></label>
			<textarea id="<?php echo $this->get_field_id( 'description' ); ?>" class="widefat" name="<?php echo $this->get_field_name('description'); ?>"><?php if(isset($instance['description'])) echo esc_textarea($instance['description']); ?></textarea>
			<span class="description"><?php _e('Wird oberhalb des Buttons angezeigt.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'donation_amount' ); ?>"><?php _e('Fester Spendenbetrag (optional)','wdf') ?></label><br/>
			<input id="<?php echo $this->get_field_id( 'donation_amount' ); ?>" type="text" name="<?php echo $this->get_field_name('donation_amount'); ?>" value="<?php echo ($instance['donation_amount'] == '' ? '' : $wdf->filter_price($instance['donation_amount'])); ?>" />
			<span class="description"><?php _e('Leer lassen: Der Betrag wird bei PayPal eingegeben.','wdf'); ?></span>
		</p>
		
			<p>
				<label for="<?php echo $this->get_field_id( 'style' ); ?>"><?php _e('Button-Design (nur für den eigenen Button)','wdf'); ?></label>
				<select id="<?php echo $this->get_field_id( 'style' ); ?>" name="<?php echo $this->get_field_name('style'); ?>">
					<?php
					$styles = method_exists($wdf, 'get_styles') ? $wdf->get_styles() : array();
					if(is_array($styles)) :
						foreach($styles as $style_key => $style_label) : ?>
							<option value="<?php echo esc_attr($style_key); ?>" <?php selected(wdf_normalize_style($instance['style']), $style_key); ?>><?php echo esc_html($style_label); ?></option>
						<?php endforeach;
					endif; ?>
				</select>
				<span class="description"><?php _e('Der Standard-PayPal-Button verwendet stattdessen die PayPal-Grafik.','wdf'); ?></span>
			</p>
			<p>
				<label for="<?php echo $this->get_field_id( 'button_text' ); ?>"><?php _e('Beschriftung des eigenen Buttons','wdf'); ?></label>
				<input id="<?php echo $this->get_field_id( 'button_text' ); ?>" type="text" class="widefat" name="<?php echo $this->get_field_name('button_text'); ?>" value="<?php if(isset($instance['button_text'])) echo esc_attr($instance['button_text']); ?>" />
				<span class="description"><?php _e('Leer lassen, um den Standardtext zu verwenden.','wdf'); ?></span>
			</p>
		
		<p>
			<label for="<?php echo $this->get_field_id( 'ref_label' ); ?>"><?php _e('Interne PayPal-Referenz (optional)','wdf') ?></label><br />
			<input id="<?php echo $this->get_field_id( 'ref_label' ); ?>" class="widefat" type="text" name="<?php echo $this->get_field_name( 'ref_label' ); ?>" value="<?php if(isset($instance['ref_label'])) echo esc_attr($instance['ref_label']); ?>" />
			<span class="description"><?php _e('Wird als Zahlungsreferenz übermittelt, aber nicht auf der Website angezeigt.','wdf'); ?></span>
		</p>
		
		<p>
			<label for="<?php echo $this->get_field_id( 'paypal_email' ); ?>"><?php _e('PayPal-Empfängeradresse (optional)','wdf') ?></label><br />
			<span class="description"><?php _e('Leer lassen, um die Standardadresse aus den Fundraising-Einstellungen zu verwenden:','wdf'); ?> <span class="code"><?php echo esc_html($settings['paypal_email']); ?></span></span><br />
			<input id="<?php echo $this->get_field_id( 'paypal_email' ); ?>" class="widefat" type="text" name="<?php echo $this->get_field_name( 'paypal_email' ); ?>" value="<?php if(isset($instance['paypal_email'])) echo is_email($instance['paypal_email']); ?>" />
		</p>
		<?php
	}
}
?>
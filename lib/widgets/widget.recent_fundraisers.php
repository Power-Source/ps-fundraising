<?php
if ( ! defined( 'ABSPATH' ) ) {
	die();
}?>
<?php

class WDF_Recent_Fundraisers extends WP_Widget {
	
	/**
     * @var		string	$translation_domain	Translation domain
     */
	
	function __construct() {
		// Instantiate the parent object
		$settings = get_option('wdf_settings');
		parent::__construct( false, sprintf(__('Neueste %s','wdf'),esc_attr($settings['funder_labels']['plural_name'])), array(
			'description' => __('Zeigt die zuletzt veröffentlichten Spendenaktionen in einer Liste.','wdf')
		) );
	}

	function widget( $args, $instance ) {
		// Standardwerte setzen
		$defaults = array(
			'title' => __('Neueste Spendenaktionen','wdf'),
			'numberposts' => 5
		);
		$instance = wp_parse_args( $instance, $defaults );
		$instance['numberposts'] = absint($instance['numberposts']);
		if ( 0 === $instance['numberposts'] ) {
			$instance['numberposts'] = 5;
		}

		$content = $args['before_widget'];
		if(!empty($instance['title']))
			$content .= $args['before_title'] . esc_attr(apply_filters('widget_title', $instance['title'])) . $args['after_title'];
		$query = array(
			'numberposts' => $instance['numberposts'],
			'post_type' => 'funder',
			'post_status' => 'publish'
		);
		$query = get_posts($query);
		$content .= '<div class="wdf-widget wdf-widget--fundraisers"><ul class="wdf_recent_fundraisers wdf-widget__list">';
		foreach($query as $funder) {
			$content .= '<li><a href="'.esc_url(get_post_permalink($funder->ID)).'">'.esc_html($funder->post_title).'</a></li>';
		}
		$content .= '</ul></div>';
		$content .= $args['after_widget'];
		echo $content;
	}

	function update( $new_instance, $old_instance ) {
		
		$instance = $old_instance;
		$instance['title'] = esc_attr($new_instance['title']);
		$instance['numberposts'] = absint($new_instance['numberposts']);
		if ( 0 === $instance['numberposts'] ) {
			$instance['numberposts'] = 5;
		}
		
		return $instance;
	}

	function form( $instance ) {
		$instance = wp_parse_args((array)$instance, array(
			'title' => __('Neueste Spendenaktionen','wdf'),
			'numberposts' => 5,
		));
		$instance['numberposts'] = absint($instance['numberposts']);
		if ( 0 === $instance['numberposts'] ) {
			$instance['numberposts'] = 5;
		}
		?>
		<p>
			<label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php _e('Überschrift (optional)','wdf'); ?></label>
			<input type="text" id="<?php echo $this->get_field_id( 'title' ); ?>" name="<?php echo $this->get_field_name('title'); ?>" class="widefat" value="<?php echo esc_attr($instance['title']); ?>" />
			<span class="description"><?php _e('Leer lassen, um keine Überschrift auszugeben.','wdf'); ?></span>
		</p>
		<p>
		<label for="<?php echo $this->get_field_id( 'numberposts' ); ?>"><?php _e('Anzahl der Spendenaktionen','wdf'); ?></label>
			<input id="<?php echo $this->get_field_id( 'numberposts' ); ?>" type="number" min="1" class="small-text" name="<?php echo $this->get_field_name('numberposts'); ?>" value="<?php echo esc_attr($instance['numberposts']); ?>" />
			<span class="description"><?php _e('Wie viele zuletzt veröffentlichte Spendenaktionen sollen erscheinen? Standard: 5.','wdf'); ?></span>
		</p>
		<?php
	}
}
?>
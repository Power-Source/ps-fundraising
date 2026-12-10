<?php
if ( ! defined( 'ABSPATH' ) ) {
	die();
}?>
<?php

class WDF_Fundraisers_List extends WP_Widget {

	/**
     * @var		string	$translation_domain	Translation domain
     */

	function __construct() {
		// Instantiate the parent object
		parent::__construct( false, __('Spendenaktionen als Liste','wdf'), array(
			'description' => __('Zeigt veröffentlichte Spendenaktionen als Linkliste. Du kannst alle oder nur ausgewählte Kampagnen anzeigen.','wdf')
		) );
	}

	function widget( $args, $instance ) {
		// Standardwerte setzen
		$defaults = array(
			'title' => __('Empfohlene Spendenaktionen','wdf'),
			'description' => '',
			'limit' => '',
			'funders' => array()
		);
		$instance = wp_parse_args( $instance, $defaults );

		$limit = (isset($instance['limit']) && $instance['limit'] && is_numeric($instance['limit'])) ? $instance['limit'] : -1;
		// Widget output
		$content = $args['before_widget'];
		if(!empty($instance['title']))
			$content .= $args['before_title'] . esc_attr(apply_filters('widget_title', $instance['title'])) . $args['after_title'];
		$content .= '<div class="wdf-widget wdf-widget--fundraisers">';
		if(!empty($instance['description']))
			$content .= '<p class="wdf_widget_description">' . esc_html($instance['description']) . '</p>';
		$query = array(
			'post_type' => 'funder',
			'post_status' => 'publish',
			'posts_per_page' => $limit
		);
		if(isset($instance['funders']) && is_array($instance['funders']) && count($instance['funders']) > 0) {
			$selected_funders = array();
			foreach ($instance['funders'] as $funder_id => $true)
				$selected_funders[] = $funder_id;
			$query['post__in'] = $selected_funders;
		}
		$query = get_posts($query);
		$content .= '<ul class="wdf_featured_fundraisers wdf-widget__list">';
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
		$instance['description'] = esc_textarea($new_instance['description']);
		$instance['limit'] = esc_attr($new_instance['limit']);
		$instance['funders'] = isset($new_instance['funders']) && is_array($new_instance['funders']) ? $new_instance['funders'] : array();
		return $instance;
	}

	function form( $instance ) {
		$defaults = array(
			'title' => __('Empfohlene Spendenaktionen','wdf'),
			'description' => '',
			'limit' => '',
			'funders' => array()
		);
		$instance = wp_parse_args( $instance, $defaults );
		?>
		<p>
			<label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php _e('Überschrift (optional)','wdf'); ?></label><br />
			<input id="<?php echo $this->get_field_id( 'title' ); ?>" type="text" name="<?php echo $this->get_field_name('title'); ?>" class="widefat" value="<?php echo esc_attr($instance['title']); ?>" />
			<span class="description"><?php _e('Wird oberhalb der Liste angezeigt. Leer lassen, um keine Überschrift auszugeben.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'description' ); ?>"><?php _e('Einleitung (optional)','wdf'); ?></label><br />
			<textarea id="<?php echo $this->get_field_id( 'description' ); ?>" class="widefat" name="<?php echo $this->get_field_name('description'); ?>"><?php echo (isset($instance['description']) ? esc_textarea($instance['description']) : ''); ?></textarea>
			<span class="description"><?php _e('Wird zwischen Überschrift und Liste angezeigt.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'limit' ); ?>"><?php _e('Maximale Anzahl','wdf'); ?></label><br />
			<input id="<?php echo $this->get_field_id( 'limit' ); ?>" type="number" min="1" name="<?php echo $this->get_field_name('limit'); ?>" class="small-text" value="<?php echo esc_attr($instance['limit']); ?>" />
			<span class="description"><?php _e('Leer lassen, um alle veröffentlichten Spendenaktionen anzuzeigen.','wdf'); ?></span>
		</p>
		<?php
		$query = array( 'numberposts' => -1, 'post_type' => 'funder', 'post_status' => 'publish');
		$query = get_posts($query);
		if(count($query) > 0) {
			echo '<p><strong>'.__('Nur diese Spendenaktionen anzeigen (optional)','wdf').'</strong><br/><span class="description">'.__('Wenn du nichts auswählst, werden alle veröffentlichten Spendenaktionen angezeigt.','wdf').'</span><br/>';
			foreach($query as $funder) : ?>
				<label for="<?php echo $this->get_field_id('funders_'.$funder->ID); ?>">
					<input <?php echo checked(isset($instance['funders'][$funder->ID]),true); ?> type="checkbox" id="<?php echo $this->get_field_id('funders_'.$funder->ID); ?>" name="<?php echo $this->get_field_name('funders'); ?>[<?php echo $funder->ID; ?>]" value="<?php echo $funder->ID; ?>" />
					<?php echo esc_html($funder->post_title); ?>
				</label><br />
			<?php
			endforeach;
			echo '</p>';
		}
	}
}
?>
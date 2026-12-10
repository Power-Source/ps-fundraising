<?php
if ( ! defined( 'ABSPATH' ) ) {
	die();
}?>
<?php

class WDF_Pledges_Panel extends WP_Widget {
	
	/**
     * @var		string	$translation_domain	Translation domain
     */
	
	function __construct() {
		// Instantiate the parent object
		$settings = get_option('wdf_settings');
		parent::__construct( 'wdf_pledges_panel', sprintf(__('Neueste %s','wdf'),esc_attr($settings['donation_labels']['plural_name'])), array(
			'description' => sprintf(__('Zeigt abgeschlossene %2$s einer einzelnen %1$s oder mehrerer Spendenaktionen an.','wdf'),esc_attr($settings['funder_labels']['singular_name']),esc_attr($settings['donation_labels']['plural_name']))
		) );
	}

	function widget( $args, $instance ) {
		// Widget output
		global $wp_query, $wdf;

	    // Standardwerte setzen
		$defaults = array(
			'title' => __('Neueste Unterstützungen','wdf'),
			'number_pledges' => 7,
			'style' => 'wdf-modern',
			'single_fundraiser' => '0',
			'funder' => '0',
			'sort_type' => 'last'
		);
		$instance = wp_parse_args( $instance, $defaults );
		$instance['number_pledges'] = absint($instance['number_pledges']);
		if ( 0 === $instance['number_pledges'] ) {
			$instance['number_pledges'] = 7;
		}

		if($instance['single_fundraiser'] == '1') {
			$donations = $wdf->get_pledge_list($instance['funder']);
			if($donations) {
				// Specific Single Fundraiser
				$content = $args['before_widget'];

				if(isset($instance['title']) && !empty($instance['title']))
					$content .= $args['before_title'] . esc_attr(apply_filters('widget_title', $instance['title'])) . $args['after_title'];

				$content .= '<div class="wdf-widget wdf-widget--pledges '.esc_attr(wdf_normalize_style($instance['style'])).'">';
				$content .= wdf_pledges_panel( false, $instance['funder'], 'widget', $instance );
				$content .= '</div>';
				$content .= $args['after_widget'];
				echo $content;
			}
		} else {
			if(
				isset($wp_query->query_vars['post_type']) && $wp_query->query_vars['post_type'] == 'funder'
				&& $wp_query->is_single
				&& (!isset($wp_query->query_vars['funder_checkout']) || $wp_query->query_vars['funder_checkout'] != '1')
				&& (!isset($wp_query->query_vars['funder_confirm']) || $wp_query->query_vars['funder_confirm'] != '1')
			) {
				$donations = $wdf->get_pledge_list($wp_query->posts[0]->ID);
				if($donations) {
					// Single Fundraiser Page
					$content = $args['before_widget'];

					if(isset($instance['title']) && !empty($instance['title']))
						$content .= $args['before_title'] . esc_attr(apply_filters('widget_title', $instance['title'])) . $args['after_title'];

					$content .= '<div class="wdf-widget wdf-widget--pledges '.esc_attr(wdf_normalize_style($instance['style'])).'">';
					$content .= wdf_pledges_panel( false, $wp_query->posts[0]->ID, 'widget', $instance );
					$content .= '</div>';
					$content .= $args['after_widget'];
					echo $content;
				}
			}
		}
	}

	function update( $new_instance, $old_instance ) {
		
		$instance = $old_instance;
		$instance['title'] = esc_attr($new_instance['title']);
		$instance['sort_type'] = esc_attr($new_instance['sort_type']);
		$instance['style'] = isset($new_instance['style']) ? sanitize_key($new_instance['style']) : 'wdf-modern';
		$instance['number_pledges'] = absint($new_instance['number_pledges']);
		if ( 0 === $instance['number_pledges'] ) {
			$instance['number_pledges'] = 7;
		}
		$instance['single_fundraiser'] = esc_attr($new_instance['single_fundraiser']);
		$instance['funder'] = esc_attr( absint($new_instance['funder']) );
		
		return $instance;
	}

	function form( $instance ) {		
		global $wdf;

		$instance_defaults = array(
			'title' => __('Neueste Unterstützungen','wdf'),
			'number_pledges' => 7,
			'style' => 'wdf-modern',
			'single_fundraiser' => '0',
			'funder' => '0',
			'sort_type' => 'last',
		);
		$instance = wp_parse_args($instance, $instance_defaults);
		$instance['number_pledges'] = absint($instance['number_pledges']);
		if ( 0 === $instance['number_pledges'] ) {
			$instance['number_pledges'] = 7;
		}
		?>
		<p>
			<label for="<?php echo $this->get_field_id( 'title' ); ?>"><?php _e('Überschrift (optional)','wdf'); ?></label><br />
			<input id="<?php echo $this->get_field_id( 'title' ); ?>" type="text" name="<?php echo $this->get_field_name('title'); ?>" class="widefat" value="<?php echo esc_attr($instance['title']); ?>" />
			<span class="description"><?php _e('Wird oberhalb der Liste angezeigt. Leer lassen, um keine Überschrift auszugeben.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'style' ); ?>"><?php _e('Darstellung','wdf'); ?></label><br />
			<select id="<?php echo $this->get_field_id( 'style' ); ?>" name="<?php echo $this->get_field_name('style'); ?>">
				<?php
				$styles = method_exists($wdf, 'get_styles') ? $wdf->get_styles() : array();
				if(is_array($styles)) :
					foreach($styles as $style_key => $style_label) : ?>
						<option value="<?php echo esc_attr($style_key); ?>" <?php selected(wdf_normalize_style($instance['style']), $style_key); ?>><?php echo esc_html($style_label); ?></option>
					<?php endforeach;
				endif; ?>
			</select>
			<span class="description"><?php _e('Legt das Farbschema und Aussehen dieser Liste fest.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'number_pledges' ); ?>"><?php _e('Anzahl der Unterstützungen','wdf'); ?></label>
			<input id="<?php echo $this->get_field_id( 'number_pledges' ); ?>" type="number" min="1" name="<?php echo $this->get_field_name('number_pledges'); ?>" value="<?php echo esc_attr($instance['number_pledges']); ?>" />
			<span class="description"><?php _e('Wie viele abgeschlossene Unterstützungen sollen angezeigt werden? Standard: 7.','wdf'); ?></span>
		</p>
		<p>
			<label for="<?php echo $this->get_field_id( 'sort_type' ); ?>"><?php _e('Sortierung','wdf'); ?></label>
			<select id="<?php echo $this->get_field_id( 'sort_type' ); ?>" name="<?php echo $this->get_field_name('sort_type'); ?>">
				<option value="last" <?php echo selected($instance['sort_type'],'last'); ?>><?php _e('Neueste zuerst','wdf'); ?></option>
				<option value="top" <?php echo selected($instance['sort_type'],'top'); ?>><?php _e('Höchste Beträge zuerst','wdf'); ?></option>
			</select>
		</p>

		<p>
			<label for="<?php echo $this->get_field_id( 'single_fundraiser' ); ?>"><?php _e('Spendenaktionen auswählen','wdf'); ?></label>
			<select id="<?php echo $this->get_field_id( 'single_fundraiser' ); ?>" class="wdf_toggle" rel="wdf_panel_single_pledges" name="<?php echo $this->get_field_name('single_fundraiser'); ?>">
				<option value="0" <?php echo selected($instance['single_fundraiser'],'0'); ?>><?php _e('Aktuelle Spendenaktion (nur auf ihrer Detailseite)','wdf'); ?></option>
				<option value="1" <?php echo selected($instance['single_fundraiser'],'1'); ?>><?php _e('Unten festlegen: alle oder eine bestimmte','wdf'); ?></option>
			</select>
			<span class="description"><?php _e('Die feste Auswahl funktioniert auch auf anderen Seiten.','wdf'); ?></span>
		</p>

		<div rel="wdf_panel_single_pledges" <?php echo ((int)$instance['single_fundraiser'] != 1 ? 'style="display: none;"' : ''); ?>>

			<?php $query = array( 'numberposts' => -1, 'post_type' => 'funder', 'post_status' => 'publish'); ?>

				<?php if($query = get_posts($query) ) : ?>
				<p>
					<label for="<?php echo $this->get_field_id( 'funder_a' ); ?>">
						<input id="<?php echo $this->get_field_id( 'funder_a' ); ?>" <?php echo checked($instance['funder'],'0'); ?> type="radio" name="<?php echo $this->get_field_name('funder'); ?>" value="0" />
						<?php _e('Alle Spendenaktionen','wdf'); ?>
					</label><br />
					<?php foreach($query as $funder) : ?>
						<label for="<?php echo $this->get_field_id( 'funder_' . $funder->ID ); ?>">
							<input id="<?php echo $this->get_field_id( 'funder_' . $funder->ID ); ?>" <?php echo checked($instance['funder'],$funder->ID); ?> type="radio" name="<?php echo $this->get_field_name('funder'); ?>" value="<?php echo $funder->ID; ?>" />
							<?php echo esc_html($funder->post_title); ?>
						</label><br />
					<?php endforeach; ?>
				</p>
				<?php else : ?>
				<div class="error below-h2"><p><?php _e('Du hast noch keine Spendenaktionen erstellt','wdf'); ?></p></div>
				<?php endif; ?>
		</div>
		<?php
	}
}
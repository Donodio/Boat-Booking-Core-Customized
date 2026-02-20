<?php

namespace BoatBookingCore\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

/**
 * Single Boat Info Widget
 */
class SingleBoatInfo extends Widget_Base
{

	public function get_name()
	{
		return 'single-boat-info';
	}

	public function get_title()
	{
		return __('Boat Info', 'boat-booking-core');
	}

	public function get_icon()
	{
		return 'eicon-info-circle';
	}

	public function get_categories()
	{
		return ['boat-booking'];
	}

	/**
	 * Register style dependencies
	 * FAULT TOLERANCE: Ensure styles always load when widget is used
	 */
	public function get_style_depends()
	{
		return array('boat-booking-public');
	}

	protected function register_controls()
	{
		$this->start_controls_section(
			'section_content',
			[
				'label' => __('Content', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'boat_id',
			[
				'label' => __('Select Boat', 'boat-booking-core'),
				'type' => Controls_Manager::SELECT,
				'options' => $this->get_boats_options(),
				'default' => '',
				'description' => __('Leave empty to use current boat', 'boat-booking-core'),
			]
		);

		$this->add_control(
			'show_specs',
			[
				'label' => __('Show Specifications', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_amenities',
			[
				'label' => __('Show Amenities', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_location',
			[
				'label' => __('Show Location', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->add_control(
			'show_price',
			[
				'label' => __('Show Price', 'boat-booking-core'),
				'type' => Controls_Manager::SWITCHER,
				'label_on' => __('Yes', 'boat-booking-core'),
				'label_off' => __('No', 'boat-booking-core'),
				'return_value' => 'yes',
				'default' => 'yes',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => __('Style', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'label' => __('Title Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-title',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_container_style',
			[
				'label' => __('Container', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'container_background',
			[
				'label' => __('Background Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-single-boat-info' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'container_padding',
			[
				'label' => __('Padding', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-single-boat-info' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'container_border',
				'selector' => '{{WRAPPER}} .bbc-single-boat-info',
			]
		);

		$this->add_responsive_control(
			'container_border_radius',
			[
				'label' => __('Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-single-boat-info' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'container_box_shadow',
				'selector' => '{{WRAPPER}} .bbc-single-boat-info',
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_title_style',
			[
				'label' => __('Title', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'title_typography',
				'selector' => '{{WRAPPER}} .bbc-boat-title',
			]
		);

		$this->add_control(
			'title_color',
			[
				'label' => __('Title Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'title_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', 'em'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_location_style',
			[
				'label' => __('Location', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'location_typography',
				'selector' => '{{WRAPPER}} .bbc-boat-location',
			]
		);

		$this->add_control(
			'location_color',
			[
				'label' => __('Location Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-location' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'location_margin_bottom',
			[
				'label' => __('Margin Bottom', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', 'em'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 30,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-location' => 'margin-bottom: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_specs_style',
			[
				'label' => __('Specifications', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'specs_container_background',
			[
				'label' => __('Card Background', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs > div > div' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'specs_label_color',
			[
				'label' => __('Label Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs > div > div > div:first-child' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'specs_label_typography',
				'label' => __('Label Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-specs > div > div > div:first-child',
			]
		);

		$this->add_control(
			'specs_value_color',
			[
				'label' => __('Value Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs > div > div > div:last-child' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'specs_value_typography',
				'label' => __('Value Typography', 'boat-booking-core'),
				'selector' => '{{WRAPPER}} .bbc-boat-specs > div > div > div:last-child',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'specs_card_border',
				'selector' => '{{WRAPPER}} .bbc-boat-specs > div > div',
			]
		);

		$this->add_responsive_control(
			'specs_card_border_radius',
			[
				'label' => __('Card Border Radius', 'boat-booking-core'),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => ['px', 'em', '%'],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs > div > div' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'specs_container_margin_top',
			[
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', 'em'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-specs' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_price_style',
			[
				'label' => __('Price', 'boat-booking-core'),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'price_typography',
				'selector' => '{{WRAPPER}} .bbc-boat-price',
			]
		);

		$this->add_control(
			'price_color',
			[
				'label' => __('Price Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-price' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'price_unit_color',
			[
				'label' => __('Unit Color', 'boat-booking-core'),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-price small' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_responsive_control(
			'price_margin_top',
			[
				'label' => __('Margin Top', 'boat-booking-core'),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px', 'em'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 40,
					],
				],
				'selectors' => [
					'{{WRAPPER}} .bbc-boat-price' => 'margin-top: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	private function get_boats_options()
	{
		$boats = get_posts(array(
			'post_type' => 'boat',
			'posts_per_page' => -1,
		));

		$options = array('' => __('Current Boat', 'boat-booking-core'));
		foreach ($boats as $boat) {
			$options[$boat->ID] = $boat->post_title;
		}

		return $options;
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();

		$boat_id = !empty($settings['boat_id']) ? intval($settings['boat_id']) : get_the_ID();

		if (get_post_type($boat_id) !== 'boat') {
			echo '<p>' . __('Please select a boat or use this widget on a boat page.', 'boat-booking-core') . '</p>';
			return;
		}

		$boat = get_post($boat_id);
		?>
		<div class="bbc-single-boat-info">
			<h2 class="bbc-boat-title"><?php echo esc_html($boat->post_title); ?></h2>

			<?php if ($settings['show_location'] === 'yes'): ?>
				<?php $location = get_post_meta($boat_id, '_bbc_location', true); ?>
				<?php if ($location): ?>
					<div class="bbc-boat-location">
						<strong><?php _e('Location:', 'boat-booking-core'); ?></strong> <?php echo esc_html($location); ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ($settings['show_specs'] === 'yes'): ?>
				<div class="bbc-boat-specs" style="margin-top: 20px;">
					<?php
					$specs = array(
						'Length' => get_post_meta($boat_id, '_bbc_length', true) . ' ' . get_post_meta($boat_id, '_bbc_length_unit', true),
						'Guests' => get_post_meta($boat_id, '_bbc_max_guests', true),
						'Cabins' => get_post_meta($boat_id, '_bbc_cabins', true),
						'Bathrooms' => get_post_meta($boat_id, '_bbc_bathrooms', true),
						'Year' => get_post_meta($boat_id, '_bbc_year_built', true),
					);
					$specs_id = 'bbc-specs-' . uniqid();
					?>
					<div id="<?php echo esc_attr($specs_id); ?>" class="bbc-specs-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
						<style>
						@media (max-width: 768px) {
							#<?php echo esc_attr($specs_id); ?> {
								grid-template-columns: repeat(2, 1fr) !important;
							}
						}
						@media (max-width: 480px) {
							#<?php echo esc_attr($specs_id); ?> {
								grid-template-columns: 1fr !important;
							}
						}
						</style>
						<?php foreach ($specs as $label => $value): ?>
							<?php if ($value): ?>
								<div class="bbc-spec-card" style="text-align: center; padding: 15px; background: #f9f9f9; border-radius: 8px;">
									<div class="bbc-spec-label" style="font-size: 12px; color: #666; text-transform: uppercase;"><?php echo esc_html($label); ?>
									</div>
									<div class="bbc-spec-value" style="font-size: 18px; font-weight: bold; margin-top: 5px;"><?php echo esc_html($value); ?>
									</div>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ($settings['show_price'] === 'yes'): ?>
				<?php
				$price_data = $this->get_display_price($boat_id);
				$price_val = $price_data['price'];
				$price_unit = $price_data['unit'];
				?>
				<?php if ($price_val > 0): ?>
					<div class="bbc-boat-price" style="margin-top: 20px; font-size: 24px; font-weight: bold;">
						$<?php echo number_format($price_val, 2); ?> <small
							style="font-size: 14px; font-weight: normal;"><?php echo esc_html($price_unit); ?></small>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}


	private function get_display_price($boat_id)
	{
		$hourly_pricing = get_post_meta($boat_id, '_bbc_hourly_pricing', true);
		$daily_pricing = get_post_meta($boat_id, '_bbc_daily_pricing', true);
		$weekly_pricing = get_post_meta($boat_id, '_bbc_weekly_pricing', true);

		$lowest_price = 0;
		$unit = '';

		// Check Hourly
		if (is_array($hourly_pricing)) {
			foreach ($hourly_pricing as $month => $days) {
				if (is_array($days)) {
					foreach ($days as $day) {
						if (!empty($day['slots']) && is_array($day['slots'])) {
							foreach ($day['slots'] as $slot) {
								if (!empty($slot['price'])) {
									$p = floatval($slot['price']);
									if ($p > 0 && ($lowest_price === 0 || $p < $lowest_price)) {
										$lowest_price = $p;
										$unit = __('/ Hour', 'boat-booking-core');
									}
								}
							}
						}
					}
				}
			}
		}

		// Check Daily
		if (is_array($daily_pricing)) {
			foreach ($daily_pricing as $month => $days) {
				if (is_array($days)) {
					foreach ($days as $day_price) {
						$p = floatval($day_price);
						if ($p > 0 && ($lowest_price === 0 || $p < $lowest_price)) {
							$lowest_price = $p;
							$unit = __('/ Day', 'boat-booking-core');
						}
					}
				}
			}
		}

		// Check Weekly
		if (is_array($weekly_pricing)) {
			foreach ($weekly_pricing as $month => $vals) {
				if (is_numeric($vals)) {
					$vals = array(1 => $vals);
				}
				if (is_array($vals)) {
					foreach ($vals as $wk => $p) {
						$p = floatval($p);
						if ($p > 0 && ($lowest_price === 0 || $p < $lowest_price)) {
							$lowest_price = $p;
							$unit = __('/ Week', 'boat-booking-core');
						}
					}
				}
			}
		}

		return array('price' => $lowest_price, 'unit' => $unit);
	}
}

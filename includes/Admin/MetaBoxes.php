<?php

namespace BoatBookingCore\Admin;

class MetaBoxes
{

	public function __construct()
	{
		add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
		add_action('save_post', array($this, 'save_meta_boxes'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
	}

	public function enqueue_admin_assets($hook)
	{
		if ('post.php' !== $hook && 'post-new.php' !== $hook) {
			return;
		}

		$screen = get_current_screen();
		if ($screen && 'boat' === $screen->post_type) {
			wp_enqueue_media();
			// Enqueue Google Font - Inter
			wp_enqueue_style('google-fonts-inter', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap', array(), null);
		}
	}

	public function add_meta_boxes()
	{
		add_meta_box('bbc_boat_settings', __('Features & Configuration', 'boat-booking-core'), array($this, 'render_settings_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_basic_info', __('Basic Information', 'boat-booking-core'), array($this, 'render_basic_info_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_specifications', __('Specifications', 'boat-booking-core'), array($this, 'render_specifications_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_amenities', __('Features & Amenities', 'boat-booking-core'), array($this, 'render_amenities_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_location', __('Location & Operations', 'boat-booking-core'), array($this, 'render_location_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_media', __('Photo Gallery', 'boat-booking-core'), array($this, 'render_media_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_policies', __('Policies & Additional Info', 'boat-booking-core'), array($this, 'render_policies_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_addons', __('Booking Add-Ons', 'boat-booking-core'), array($this, 'render_addons_box'), 'boat', 'normal', 'high');
		add_meta_box('bbc_boat_pricing', __('Pricing & Availability', 'boat-booking-core'), array($this, 'render_pricing_box'), 'boat', 'normal', 'high');
	}

	public function render_settings_box($post)
	{
		wp_nonce_field('bbc_save_boat_meta', 'bbc_boat_meta_nonce');

		$security_deposit = get_post_meta($post->ID, '_bbc_security_deposit', true);
		$captain_included = get_post_meta($post->ID, '_bbc_captain_included', true);
		$fuel_included = get_post_meta($post->ID, '_bbc_fuel_included', true);

		?>
		<div class="bbc-admin-grid">
			<div class="bbc-field">
				<label for="bbc_security_deposit"><?php _e('Security Deposit ($)', 'boat-booking-core'); ?></label>
				<input type="number" step="0.01" name="bbc_security_deposit" id="bbc_security_deposit"
					value="<?php echo esc_attr($security_deposit); ?>">
			</div>

			<div class="bbc-field">
				<label>Captain</label>
				<select name="bbc_captain_included" id="bbc_captain_included">
					<option value="yes" <?php selected($captain_included, 'yes'); ?>>Yes</option>
					<option value="no" <?php selected($captain_included, 'no'); ?>>No</option>
					<option value="optional" <?php selected($captain_included, 'optional'); ?>>Optional</option>
				</select>
			</div>

			<div class="bbc-field">
				<label>Fuel</label>
				<select name="bbc_fuel_included" id="bbc_fuel_included">
					<option value="yes" <?php selected($fuel_included, 'yes'); ?>>Yes</option>
					<option value="no" <?php selected($fuel_included, 'no'); ?>>No</option>
				</select>
			</div>
			<!-- Empty slots for 5-col alignment if needed -->
			<div class="bbc-field"></div>
			<div class="bbc-field"></div>
		</div>
		<style>
			/* Global Admin Styles for Boat Booking */
			.post-type-boat #poststuff {
				font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			}

			.bbc-admin-grid {
				display: grid;
				grid-template-columns: repeat(5, 1fr);
				gap: 20px;
				margin-bottom: 15px;
			}

			.bbc-field label {
				display: block;
				font-weight: 700;
				margin-bottom: 8px;
				font-size: 13px;
				color: #1d2327;
			}

			.bbc-field input[type="text"],
			.bbc-field input[type="number"],
			.bbc-field input[type="url"],
			.bbc-field input[type="time"],
			.bbc-field select,
			.bbc-field textarea {
				width: 100%;
				font-size: 14px;
				padding: 8px 12px;
				border-radius: 4px;
				border: 1px solid #8c8f94;
				box-shadow: none;
				transition: border-color 0.1s ease-in-out;
			}

			.bbc-field input:focus,
			.bbc-field select:focus {
				border-color: #2271b1;
				box-shadow: 0 0 0 1px #2271b1;
				outline: none;
			}
		</style>
		<?php
	}

	public function render_basic_info_box($post)
	{
		$boat_type = get_post_meta($post->ID, '_bbc_boat_type', true);
		$year_built = get_post_meta($post->ID, '_bbc_year_built', true);
		$builder = get_post_meta($post->ID, '_bbc_builder', true);
		$model = get_post_meta($post->ID, '_bbc_model', true);
		$condition = get_post_meta($post->ID, '_bbc_condition', true);
		$video_url = get_post_meta($post->ID, '_bbc_video_url', true);
		?>
		<div class="bbc-admin-grid">
			<div class="bbc-field">
				<label for="bbc_boat_type">Boat Type</label>
				<select name="bbc_boat_type" id="bbc_boat_type">
					<option value=""><?php _e('Select Type', 'boat-booking-core'); ?></option>
					<?php foreach (bbc_get_boat_types() as $bt): ?>
					<option value="<?php echo esc_attr($bt['value']); ?>" <?php selected($boat_type, $bt['value']); ?>><?php echo esc_html($bt['label']); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="bbc-field">
				<label for="bbc_year_built">Year Built</label>
				<input type="number" name="bbc_year_built" id="bbc_year_built" value="<?php echo esc_attr($year_built); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_builder">Builder</label>
				<input type="text" name="bbc_builder" id="bbc_builder" value="<?php echo esc_attr($builder); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_model">Model</label>
				<input type="text" name="bbc_model" id="bbc_model" value="<?php echo esc_attr($model); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_condition">Condition</label>
				<select name="bbc_condition" id="bbc_condition">
					<option value="">Select</option>
					<option value="new" <?php selected($condition, 'new'); ?>>New</option>
					<option value="like_new" <?php selected($condition, 'like_new'); ?>>Like New</option>
					<option value="excellent" <?php selected($condition, 'excellent'); ?>>Excellent</option>
					<option value="good" <?php selected($condition, 'good'); ?>>Good</option>
				</select>
			</div>
			<div class="bbc-field">
				<label for="bbc_video_url">Video URL</label>
				<input type="url" name="bbc_video_url" id="bbc_video_url" value="<?php echo esc_url($video_url); ?>">
			</div>
		</div>
		<style>
			.bbc-basic-grid .bbc-field label,
			.bbc-basic-grid .bbc-field input,
			.bbc-basic-grid .bbc-field select {
				display: none;
				/* Removed as we use global */
			}
		</style>
		<?php
	}

	public function render_specifications_box($post)
	{
		$length = get_post_meta($post->ID, '_bbc_length', true);
		$beam = get_post_meta($post->ID, '_bbc_beam', true);
		$draft = get_post_meta($post->ID, '_bbc_draft', true);
		$max_guests = get_post_meta($post->ID, '_bbc_max_guests', true);
		$cabins = get_post_meta($post->ID, '_bbc_cabins', true);
		$bathrooms = get_post_meta($post->ID, '_bbc_bathrooms', true);
		$crew = get_post_meta($post->ID, '_bbc_crew', true);
		$berths = get_post_meta($post->ID, '_bbc_berths', true);
		$length_unit = get_post_meta($post->ID, '_bbc_length_unit', true) ?: 'ft';
		?>
		<div class="bbc-admin-grid">
			<div class="bbc-field">
				<label for="bbc_length">Length (<?php echo esc_html($length_unit); ?>)</label>
				<input type="text" name="bbc_length" id="bbc_length" value="<?php echo esc_attr($length); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_beam">Beam</label>
				<input type="text" name="bbc_beam" id="bbc_beam" value="<?php echo esc_attr($beam); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_draft">Draft</label>
				<input type="text" name="bbc_draft" id="bbc_draft" value="<?php echo esc_attr($draft); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_max_guests">Max Guests</label>
				<input type="number" name="bbc_max_guests" id="bbc_max_guests" value="<?php echo esc_attr($max_guests); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_cabins">Cabins</label>
				<input type="number" name="bbc_cabins" id="bbc_cabins" value="<?php echo esc_attr($cabins); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_berths">Berths</label>
				<input type="number" name="bbc_berths" id="bbc_berths" value="<?php echo esc_attr($berths); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_bathrooms">Bathrooms</label>
				<input type="number" name="bbc_bathrooms" id="bbc_bathrooms" value="<?php echo esc_attr($bathrooms); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_crew">Crew</label>
				<input type="number" name="bbc_crew" id="bbc_crew" value="<?php echo esc_attr($crew); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_length_unit">Length Unit</label>
				<select name="bbc_length_unit" id="bbc_length_unit">
					<option value="ft" <?php selected($length_unit, 'ft'); ?>>Feet (ft)</option>
					<option value="m" <?php selected($length_unit, 'm'); ?>>Meters (m)</option>
				</select>
			</div>
		</div>
		<?php
	}

	public function render_amenities_box($post)
	{
		$amenities = get_post_meta($post->ID, '_bbc_amenities', true);
		if (!is_array($amenities)) {
			$amenities = array();
		}
		?>
		<div class="bbc-amenities-admin">
			<h4>Navigation & Electronics</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="gps" <?php checked(in_array('gps', $amenities)); ?>>
					GPS/Chart Plotter</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="radar" <?php checked(in_array('radar', $amenities)); ?>> Radar</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="autopilot" <?php checked(in_array('autopilot', $amenities)); ?>> Autopilot</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="vhf_radio" <?php checked(in_array('vhf_radio', $amenities)); ?>> VHF Radio</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="depth_sounder" <?php checked(in_array('depth_sounder', $amenities)); ?>> Depth Sounder</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="wind_instrument" <?php checked(in_array('wind_instrument', $amenities)); ?>> Wind Instrument</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="compass" <?php checked(in_array('compass', $amenities)); ?>> Compass</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="satnav" <?php checked(in_array('satnav', $amenities)); ?>> Satellite Navigation</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bow_thruster" <?php checked(in_array('bow_thruster', $amenities)); ?>> Bow Thruster</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="stern_thruster" <?php checked(in_array('stern_thruster', $amenities)); ?>> Stern Thruster</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="chartplotter" <?php checked(in_array('chartplotter', $amenities)); ?>> Chart Plotter</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="gps_plotter" <?php checked(in_array('gps_plotter', $amenities)); ?>> GPS Plotter</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="satellite_phone" <?php checked(in_array('satellite_phone', $amenities)); ?>> Satellite Phone</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="fish_finder" <?php checked(in_array('fish_finder', $amenities)); ?>> Fish Finder</label>
			</div>

			<h4>Comfort & Climate</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="ac" <?php checked(in_array('ac', $amenities)); ?>>
					Air Conditioning</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="airconditioning" <?php checked(in_array('airconditioning', $amenities)); ?>> Air Conditioning (Full)</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="aircon" <?php checked(in_array('aircon', $amenities)); ?>> Air Con</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="heating" <?php checked(in_array('heating', $amenities)); ?>> Heating</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="generator" <?php checked(in_array('generator', $amenities)); ?>> Generator</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="hot_water" <?php checked(in_array('hot_water', $amenities)); ?>> Hot Water</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="jacuzzi" <?php checked(in_array('jacuzzi', $amenities)); ?>> Jacuzzi</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="shower" <?php checked(in_array('shower', $amenities)); ?>> Outdoor Shower</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="outsideshower" <?php checked(in_array('outsideshower', $amenities)); ?>> Outside Shower</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="transom_shower" <?php checked(in_array('transom_shower', $amenities)); ?>> Transom Shower</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="sun_bed" <?php checked(in_array('sun_bed', $amenities)); ?>> Sun Bed</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bimini" <?php checked(in_array('bimini', $amenities)); ?>> Bimini Top</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="flybridge" <?php checked(in_array('flybridge', $amenities)); ?>> Flybridge</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="cushion" <?php checked(in_array('cushion', $amenities)); ?>> Cushions</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="hair_dryer" <?php checked(in_array('hair_dryer', $amenities)); ?>> Hair Dryer</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bath" <?php checked(in_array('bath', $amenities)); ?>> Bath</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="toilet" <?php checked(in_array('toilet', $amenities)); ?>> Toilet</label>
			</div>

			<h4>Entertainment</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="tv" <?php checked(in_array('tv', $amenities)); ?>>
					TV/DVD</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="samsungtv" <?php checked(in_array('samsungtv', $amenities)); ?>> Smart TV</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="wifi" <?php checked(in_array('wifi', $amenities)); ?>> WiFi</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="sound_system" <?php checked(in_array('sound_system', $amenities)); ?>> Sound System</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="speakers" <?php checked(in_array('speakers', $amenities)); ?>> Exterior Speakers</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="mp3" <?php checked(in_array('mp3', $amenities)); ?>>
					MP3 Player</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="cdplayer" <?php checked(in_array('cdplayer', $amenities)); ?>> CD Player</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="cd" <?php checked(in_array('cd', $amenities)); ?>>
					CD Player (Alt)</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bluetooth" <?php checked(in_array('bluetooth', $amenities)); ?>> Bluetooth</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="usb" <?php checked(in_array('usb', $amenities)); ?>>
					USB Ports</label>
			</div>

			<h4>Water Toys & Activities</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="kayak" <?php checked(in_array('kayak', $amenities)); ?>> Kayak</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="paddleboard" <?php checked(in_array('paddleboard', $amenities)); ?>> Paddleboard</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="snorkel_gear" <?php checked(in_array('snorkel_gear', $amenities)); ?>> Snorkeling Gear</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="diving_mask" <?php checked(in_array('diving_mask', $amenities)); ?>> Diving Mask</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="fishing_gear" <?php checked(in_array('fishing_gear', $amenities)); ?>> Fishing Gear</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="tender" <?php checked(in_array('tender', $amenities)); ?>> Dinghy</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="dinghy_engine" <?php checked(in_array('dinghy_engine', $amenities)); ?>> Dinghy with Engine</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="outboard" <?php checked(in_array('outboard', $amenities)); ?>> Outboard Engine</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="jet_ski" <?php checked(in_array('jet_ski', $amenities)); ?>> Jet Ski</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="water_ski" <?php checked(in_array('water_ski', $amenities)); ?>> Water Skis</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="tube" <?php checked(in_array('tube', $amenities)); ?>> Tube</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="seabob" <?php checked(in_array('seabob', $amenities)); ?>> Sea Bob</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="gennaker" <?php checked(in_array('gennaker', $amenities)); ?>> Gennaker</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="spinnaker" <?php checked(in_array('spinnaker', $amenities)); ?>> Spinnaker</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="canon" <?php checked(in_array('canon', $amenities)); ?>> Cannon</label>
			</div>

			<h4>Kitchen & Galley</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="kitchen" <?php checked(in_array('kitchen', $amenities)); ?>> Kitchen/Galley</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="refrigerator" <?php checked(in_array('refrigerator', $amenities)); ?>> Refrigerator</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="freezer" <?php checked(in_array('freezer', $amenities)); ?>> Freezer</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="microwave" <?php checked(in_array('microwave', $amenities)); ?>> Microwave</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="coffee_maker" <?php checked(in_array('coffee_maker', $amenities)); ?>> Coffee Maker</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="stove" <?php checked(in_array('stove', $amenities)); ?>> Stove</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="ice_maker" <?php checked(in_array('ice_maker', $amenities)); ?>> Ice Maker</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="grill" <?php checked(in_array('grill', $amenities)); ?>> BBQ/Grill</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bbq" <?php checked(in_array('bbq', $amenities)); ?>>
					BBQ (Alt)</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="dishwasher" <?php checked(in_array('dishwasher', $amenities)); ?>> Dishwasher</label>
			</div>

			<h4>Other Features</h4>
			<div class="bbc-amenities-grid">
				<label><input type="checkbox" name="bbc_amenities[]" value="swim_platform" <?php checked(in_array('swim_platform', $amenities)); ?>> Swim Platform</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="swim_ladder" <?php checked(in_array('swim_ladder', $amenities)); ?>> Swim Ladder</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="hydraulic" <?php checked(in_array('hydraulic', $amenities)); ?>> Hydraulic Bathing Platform</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="anchor" <?php checked(in_array('anchor', $amenities)); ?>> Anchor</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="electric_anchor" <?php checked(in_array('electric_anchor', $amenities)); ?>> Electric Anchor</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="spare_anchor" <?php checked(in_array('spare_anchor', $amenities)); ?>> Spare Anchor</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="anchor_chain" <?php checked(in_array('anchor_chain', $amenities)); ?>> Anchor Chain</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="electric_winch" <?php checked(in_array('electric_winch', $amenities)); ?>> Electric Winch</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="safety_equipment" <?php checked(in_array('safety_equipment', $amenities)); ?>> Safety Equipment</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="life_jackets" <?php checked(in_array('life_jackets', $amenities)); ?>> Life Jackets</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="first_aid" <?php checked(in_array('first_aid', $amenities)); ?>> First Aid Kit</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="holdingtank" <?php checked(in_array('holdingtank', $amenities)); ?>> Holding Tank</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="watermaker" <?php checked(in_array('watermaker', $amenities)); ?>> Water Maker</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="inverter" <?php checked(in_array('inverter', $amenities)); ?>> Inverter</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="solarpanel" <?php checked(in_array('solarpanel', $amenities)); ?>> Solar Panels</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="radararch" <?php checked(in_array('radararch', $amenities)); ?>> Radar Arch</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="teak" <?php checked(in_array('teak', $amenities)); ?>> Teak Deck</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="cockpittable" <?php checked(in_array('cockpittable', $amenities)); ?>> Cockpit Table</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="dining_table" <?php checked(in_array('dining_table', $amenities)); ?>> Dining Table</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bath_towels" <?php checked(in_array('bath_towels', $amenities)); ?>> Bath Towels</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bed_linen" <?php checked(in_array('bed_linen', $amenities)); ?>> Bed Linen</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="soft_drinks" <?php checked(in_array('soft_drinks', $amenities)); ?>> Soft Drinks</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="ice" <?php checked(in_array('ice', $amenities)); ?>>
					Ice</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="spare_fuel" <?php checked(in_array('spare_fuel', $amenities)); ?>> Spare Fuel</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="bin" <?php checked(in_array('bin', $amenities)); ?>>
					Bin</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="crew" <?php checked(in_array('crew', $amenities)); ?>> Crew Available</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="skipper" <?php checked(in_array('skipper', $amenities)); ?>> Skipper Included</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="fuel_included" <?php checked(in_array('fuel_included', $amenities)); ?>> Fuel Included</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="washing_machine" <?php checked(in_array('washing_machine', $amenities)); ?>> Washing Machine</label>
				<label><input type="checkbox" name="bbc_amenities[]" value="dryer" <?php checked(in_array('dryer', $amenities)); ?>> Dryer</label>
			</div>
		</div>
		<style>
			.bbc-amenities-admin h4 {
				margin: 15px 0 8px 0;
				font-size: 14px;
				color: #1d2327;
				border-bottom: 1px solid #ddd;
				padding-bottom: 5px;
				font-weight: 600;
			}

			.bbc-amenities-admin h4:first-child {
				margin-top: 0;
			}

			.bbc-amenities-grid {
				display: grid;
				grid-template-columns: repeat(5, 1fr);
				gap: 8px;
			}

			.bbc-amenities-grid label {
				font-size: 13px;
				padding: 4px 8px;
				background: #f6f6f6;
				border-radius: 3px;
				cursor: pointer;
				display: block;
			}

			.bbc-amenities-grid label:hover {
				background: #e8e8e8;
			}

			.bbc-amenities-grid input {
				margin-right: 6px;
			}
		</style>
		<?php
	}

	public function render_location_box($post)
	{
		$location = get_post_meta($post->ID, '_bbc_location', true);
		$marina_name = get_post_meta($post->ID, '_bbc_marina_name', true);
		$latitude = get_post_meta($post->ID, '_bbc_latitude', true);
		$longitude = get_post_meta($post->ID, '_bbc_longitude', true);
		?>
		<div class="bbc-admin-grid">
			<div class="bbc-field">
				<label for="bbc_location">Location</label>
				<input type="text" name="bbc_location" id="bbc_location" value="<?php echo esc_attr($location); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_marina_name">Marina</label>
				<input type="text" name="bbc_marina_name" id="bbc_marina_name" value="<?php echo esc_attr($marina_name); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_latitude">Latitude</label>
				<input type="text" name="bbc_latitude" id="bbc_latitude" value="<?php echo esc_attr($latitude); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_longitude">Longitude</label>
				<input type="text" name="bbc_longitude" id="bbc_longitude" value="<?php echo esc_attr($longitude); ?>">
			</div>
		</div>
		<?php
	}

	public function render_media_box($post)
	{
		$gallery = get_post_meta($post->ID, '_bbc_gallery', true);
		if (!is_array($gallery)) {
			$gallery = array();
		}
		?>
		<div class="bbc-gallery-admin">
			<div id="bbc-gallery-preview" class="bbc-gallery-grid">
				<?php if (empty($gallery)): ?>
					<p class="bbc-gallery-empty">No images added yet. Click "Add Images" to upload.</p>
				<?php else: ?>
					<?php foreach ($gallery as $image_id):
						$image_url = wp_get_attachment_image_url($image_id, 'medium');
						if ($image_url): ?>
							<div class="bbc-gallery-item" data-id="<?php echo esc_attr($image_id); ?>">
								<img src="<?php echo esc_url($image_url); ?>" alt="">
								<button type="button" class="bbc-remove-image button-link">Remove</button>
								<input type="hidden" name="bbc_gallery[]" value="<?php echo esc_attr($image_id); ?>">
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<button type="button" id="bbc-add-gallery-images" class="button button-primary">Add Gallery Images</button>
		</div>
		<style>
			.bbc-gallery-admin {
				padding: 10px 0;
			}

			.bbc-gallery-grid {
				display: flex;
				flex-wrap: wrap;
				gap: 10px;
				margin-bottom: 15px;
				min-height: 80px;
				padding: 15px;
				background: #f6f6f6;
				border: 2px dashed #c3c4c7;
				border-radius: 4px;
			}

			.bbc-gallery-empty {
				width: 100%;
				text-align: center;
				color: #646970;
				margin: 20px 0;
			}

			.bbc-gallery-item {
				position: relative;
				width: 120px;
				height: 90px;
				overflow: hidden;
				border-radius: 4px;
				border: 1px solid #ddd;
			}

			.bbc-gallery-item img {
				width: 100%;
				height: 100%;
				object-fit: cover;
			}

			.bbc-gallery-item .bbc-remove-image {
				position: absolute;
				bottom: 2px;
				left: 2px;
				right: 2px;
				background: rgba(220, 50, 50, 0.9);
				color: #fff;
				border: none;
				padding: 3px;
				font-size: 11px;
				cursor: pointer;
				border-radius: 3px;
			}

			.bbc-gallery-item .bbc-remove-image:hover {
				background: #b91c1c;
			}
		</style>
		<script>
			jQuery(document).ready(function ($) {
				$('#bbc-add-gallery-images').on('click', function (e) {
					e.preventDefault();
					var frame = wp.media({ title: 'Select Images', multiple: true, library: { type: 'image' } });
					frame.on('select', function () {
						var attachments = frame.state().get('selection').map(function (att) {
							return att.toJSON();
						});
						$('.bbc-gallery-empty').remove();
						attachments.forEach(function (att) {
							var thumb = (att.sizes && att.sizes.thumbnail) ? att.sizes.thumbnail.url : att.url;
							var html = '<div class="bbc-gallery-item" data-id="' + att.id + '">' +
								'<img src="' + thumb + '">' +
								'<button type="button" class="bbc-remove-image button-link">Remove</button>' +
								'<input type="hidden" name="bbc_gallery[]" value="' + att.id + '">' +
								'</div>';
							$('#bbc-gallery-preview').append(html);
						});
					});
					frame.open();
				});
				$(document).on('click', '.bbc-remove-image', function () {
					$(this).parent().remove();
				});
			});
		</script>
		<?php
	}

	public function render_policies_box($post)
	{
		$cancellation_policy = get_post_meta($post->ID, '_bbc_cancellation_policy', true);
		$check_in_time = get_post_meta($post->ID, '_bbc_check_in_time', true);
		$check_out_time = get_post_meta($post->ID, '_bbc_check_out_time', true);
		$smoking_allowed = get_post_meta($post->ID, '_bbc_smoking_allowed', true);
		$pets_allowed = get_post_meta($post->ID, '_bbc_pets_allowed', true);
		$children_allowed = get_post_meta($post->ID, '_bbc_children_allowed', true);
		$rules = get_post_meta($post->ID, '_bbc_rules', true);
		?>
		<div class="bbc-admin-grid">
			<div class="bbc-field">
				<label for="bbc_cancellation_policy">Cancellation</label>
				<select name="bbc_cancellation_policy" id="bbc_cancellation_policy">
					<option value="flexible" <?php selected($cancellation_policy, 'flexible'); ?>>Flexible</option>
					<option value="moderate" <?php selected($cancellation_policy, 'moderate'); ?>>Moderate</option>
					<option value="strict" <?php selected($cancellation_policy, 'strict'); ?>>Strict</option>
				</select>
			</div>
			<div class="bbc-field">
				<label for="bbc_check_in_time">Check-in</label>
				<input type="time" name="bbc_check_in_time" id="bbc_check_in_time"
					value="<?php echo esc_attr($check_in_time); ?>">
			</div>
			<div class="bbc-field">
				<label for="bbc_check_out_time">Check-out</label>
				<input type="time" name="bbc_check_out_time" id="bbc_check_out_time"
					value="<?php echo esc_attr($check_out_time); ?>">
			</div>
			<div class="bbc-field">
				<label>Smoking</label>
				<select name="bbc_smoking_allowed" id="bbc_smoking_allowed">
					<option value="no" <?php selected($smoking_allowed, 'no'); ?>>No</option>
					<option value="yes" <?php selected($smoking_allowed, 'yes'); ?>>Yes</option>
					<option value="outside_only" <?php selected($smoking_allowed, 'outside_only'); ?>>Outside Only</option>
				</select>
			</div>
			<div class="bbc-field">
				<label>Pets</label>
				<select name="bbc_pets_allowed" id="bbc_pets_allowed">
					<option value="no" <?php selected($pets_allowed, 'no'); ?>>No</option>
					<option value="yes" <?php selected($pets_allowed, 'yes'); ?>>Yes</option>
				</select>
			</div>
			<div class="bbc-field">
				<label>Children</label>
				<select name="bbc_children_allowed" id="bbc_children_allowed">
					<option value="yes" <?php selected($children_allowed, 'yes'); ?>>Yes</option>
					<option value="no" <?php selected($children_allowed, 'no'); ?>>No</option>
				</select>
			</div>
		</div>
		<div class="bbc-field" style="margin-top:15px;">
			<label for="bbc_rules">House Rules</label>
			<textarea name="bbc_rules" id="bbc_rules" rows="3" class="large-text"><?php echo esc_textarea($rules); ?></textarea>
		</div>
		<style>
			.bbc-policies-grid {
				display: grid;
				grid-template-columns: repeat(5, 1fr);
				gap: 15px;
			}

			.bbc-policies-grid .bbc-field label {
				display: block;
				font-weight: 600;
				margin-bottom: 4px;
				font-size: 13px;
			}

			.bbc-policies-grid .bbc-field input,
			.bbc-policies-grid .bbc-field select {
				width: 100%;
				font-size: 14px;
				padding: 6px 8px;
			}

			.bbc-field label {
				display: block;
				font-weight: 600;
				margin-bottom: 4px;
				font-size: 13px;
			}

			.bbc-field input,
			.bbc-field select,
			.bbc-field textarea {
				width: 100%;
				font-size: 14px;
				padding: 6px 8px;
			}
		</style>
		<?php
	}

	public function render_addons_box($post)
	{
		$global_addons   = get_option( 'bbc_global_addons', array() );
		$enabled_ids     = get_post_meta( $post->ID, '_bbc_enabled_addon_ids', true );
		if ( ! is_array( $enabled_ids ) ) $enabled_ids = array();

		// Panel A — assign from global add-ons
		if ( ! empty( $global_addons ) ) {
			echo '<div class="bbc-global-addon-selector">';
			echo '<p class="description">' . esc_html__( 'Tick the add-ons that apply to this boat. Manage all add-ons in Bookings → Add-ons.', 'boat-booking-core' ) . '</p>';
			foreach ( $global_addons as $cat ) {
				if ( empty( $cat['items'] ) ) continue;
				echo '<div class="bbc-gcat-block">';
				echo '<button type="button" class="bbc-gcat-toggle">';
				echo '<span>' . esc_html( $cat['category'] ) . '</span>';
				echo '<span class="bbc-gcat-chevron">&#9660;</span>';
				echo '</button>';
				echo '<div class="bbc-gcat-items">';
				foreach ( $cat['items'] as $item ) {
					$item_id    = isset( $item['id'] ) ? $item['id'] : '';
					$checked    = in_array( $item_id, $enabled_ids, true ) ? 'checked' : '';
					$price_type = isset( $item['price_type'] ) ? $item['price_type'] : 'fixed';
					$price_lbl  = array( 'fixed' => 'per booking', 'per_person' => 'per person', 'per_hour' => 'per hour', 'per_day' => 'per day' );
					$lbl        = isset( $price_lbl[ $price_type ] ) ? $price_lbl[ $price_type ] : 'per booking';
					echo '<label class="bbc-gitem-row">';
					echo '<input type="checkbox" name="bbc_enabled_addon_ids[]" value="' . esc_attr( $item_id ) . '" ' . $checked . '>';
					echo '<span class="bbc-gitem-name">' . esc_html( $item['name'] ) . '</span>';
					if ( ! empty( $item['description'] ) ) {
						echo '<span class="bbc-gitem-desc">' . esc_html( $item['description'] ) . '</span>';
					}
					echo '<span class="bbc-gitem-price">$' . number_format( floatval( $item['price'] ), 2 ) . ' <small>' . esc_html( $lbl ) . '</small></span>';
					echo '</label>';
				}
				echo '</div></div>';
			}
			echo '</div>';
			echo '<hr style="margin:20px 0;">';
		}

		// Panel B — legacy / custom per-boat add-ons (collapsible)
		$addons = get_post_meta($post->ID, '_bbc_addons', true);
		if (!is_array($addons))
			$addons = array();

		echo '<details class="bbc-legacy-addons-details">';
		echo '<summary style="cursor:pointer;font-weight:600;margin-bottom:12px;">' . esc_html__( 'Custom Add-ons (boat-specific)', 'boat-booking-core' ) . '</summary>';
		echo '<p class="description">' . esc_html__( 'These add-ons apply only to this boat and are not shared globally.', 'boat-booking-core' ) . '</p>';
		?>
				<div class="bbc-addons-manager" id="bbc-addons-manager">
					<p class="description"><?php _e('Create categorized add-ons (e.g. Catering, Wellness, Leisure) that guests can select during booking.', 'boat-booking-core'); ?></p>

					<div id="bbc-addon-categories">
						<?php if (!empty($addons)): ?>
								<?php foreach ($addons as $cat_idx => $category): ?>
										<div class="bbc-addon-category-block" data-cat-idx="<?php echo $cat_idx; ?>">
											<div class="bbc-addon-cat-header">
												<input type="text" name="bbc_addons[<?php echo $cat_idx; ?>][category]"
													value="<?php echo esc_attr($category['category'] ?? ''); ?>"
													placeholder="<?php _e('Category Name (e.g. Catering)', 'boat-booking-core'); ?>"
													class="bbc-addon-cat-name">
												<button type="button" class="button bbc-remove-category">&times; <?php _e('Remove', 'boat-booking-core'); ?></button>
											</div>
											<div class="bbc-addon-items">
												<?php if (!empty($category['items'])): ?>
														<?php foreach ($category['items'] as $item_idx => $item): ?>
																<div class="bbc-addon-item-row" data-item-idx="<?php echo $item_idx; ?>">
																	<div class="bbc-addon-item-fields">
																		<input type="text" name="bbc_addons[<?php echo $cat_idx; ?>][items][<?php echo $item_idx; ?>][name]"
																			value="<?php echo esc_attr($item['name'] ?? ''); ?>" placeholder="<?php _e('Item Name', 'boat-booking-core'); ?>" class="bbc-addon-name">
																		<input type="text" name="bbc_addons[<?php echo $cat_idx; ?>][items][<?php echo $item_idx; ?>][description]"
																			value="<?php echo esc_attr($item['description'] ?? ''); ?>" placeholder="<?php _e('Description (optional)', 'boat-booking-core'); ?>" class="bbc-addon-desc">
																		<input type="number" step="0.01" name="bbc_addons[<?php echo $cat_idx; ?>][items][<?php echo $item_idx; ?>][price]"
																			value="<?php echo esc_attr($item['price'] ?? ''); ?>" placeholder="<?php _e('Price', 'boat-booking-core'); ?>" class="bbc-addon-price">
																		<select name="bbc_addons[<?php echo $cat_idx; ?>][items][<?php echo $item_idx; ?>][price_type]" class="bbc-addon-price-type">
																			<option value="fixed" <?php selected($item['price_type'] ?? '', 'fixed'); ?>><?php _e('Fixed', 'boat-booking-core'); ?></option>
																			<option value="per_person" <?php selected($item['price_type'] ?? '', 'per_person'); ?>><?php _e('Per Person', 'boat-booking-core'); ?></option>
																			<option value="per_hour" <?php selected($item['price_type'] ?? '', 'per_hour'); ?>><?php _e('Per Hour', 'boat-booking-core'); ?></option>
																			<option value="per_day" <?php selected($item['price_type'] ?? '', 'per_day'); ?>><?php _e('Per Day', 'boat-booking-core'); ?></option>
																		</select>
																		<select name="bbc_addons[<?php echo $cat_idx; ?>][items][<?php echo $item_idx; ?>][payment_mode]" class="bbc-addon-payment-mode">
																			<option value="with_booking" <?php selected($item['payment_mode'] ?? '', 'with_booking'); ?>><?php _e('Pay with Booking', 'boat-booking-core'); ?></option>
																			<option value="before_booking" <?php selected($item['payment_mode'] ?? '', 'before_booking'); ?>><?php _e('Show Before Payment', 'boat-booking-core'); ?></option>
																			<option value="after_booking" <?php selected($item['payment_mode'] ?? '', 'after_booking'); ?>><?php _e('Pay After Booking', 'boat-booking-core'); ?></option>
																		</select>
																		<button type="button" class="button bbc-remove-item">&times;</button>
																	</div>
																</div>
														<?php endforeach; ?>
												<?php endif; ?>
											</div>
											<button type="button" class="button bbc-add-item" data-cat-idx="<?php echo $cat_idx; ?>"><?php _e('+ Add Item', 'boat-booking-core'); ?></button>
										</div>
								<?php endforeach; ?>
						<?php endif; ?>
					</div>

					<button type="button" class="button button-primary" id="bbc-add-category"><?php _e('+ Add Category', 'boat-booking-core'); ?></button>
				</div>

				<style>
					.bbc-addons-manager { margin-top: 10px; }
					.bbc-addon-category-block { background: #f9f9f9; border: 1px solid #ddd; border-radius: 6px; padding: 14px; margin-bottom: 14px; }
					.bbc-addon-cat-header { display: flex; gap: 10px; align-items: center; margin-bottom: 12px; }
					.bbc-addon-cat-name { flex: 1; font-size: 14px; font-weight: 600; padding: 6px 10px; }
					.bbc-addon-item-row { margin-bottom: 8px; }
					.bbc-addon-item-fields { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
					.bbc-addon-item-fields input[type="text"] { flex: 2; min-width: 120px; }
					.bbc-addon-item-fields input[type="number"] { width: 80px; }
					.bbc-addon-item-fields select { width: 130px; }
					.bbc-addon-item-fields .bbc-addon-desc { flex: 3; }
					.bbc-addon-item-fields .bbc-addon-name { flex: 2; }
					.bbc-addon-item-fields .bbc-remove-item { color: #b32d2e; border-color: #b32d2e; padding: 2px 8px; }
					.bbc-remove-category { color: #b32d2e !important; border-color: #b32d2e !important; }
					.bbc-add-item { margin-top: 6px; }
					#bbc-add-category { margin-top: 10px; }
				</style>

				<script>
				jQuery(function($) {
					var catCounter = <?php echo !empty($addons) ? max(array_keys($addons)) + 1 : 0; ?>;

					$('#bbc-add-category').on('click', function() {
						var idx = catCounter++;
						var html = '<div class="bbc-addon-category-block" data-cat-idx="' + idx + '">' +
							'<div class="bbc-addon-cat-header">' +
								'<input type="text" name="bbc_addons[' + idx + '][category]" placeholder="<?php _e('Category Name (e.g. Catering)', 'boat-booking-core'); ?>" class="bbc-addon-cat-name">' +
								'<button type="button" class="button bbc-remove-category">&times; <?php _e('Remove', 'boat-booking-core'); ?></button>' +
							'</div>' +
							'<div class="bbc-addon-items"></div>' +
							'<button type="button" class="button bbc-add-item" data-cat-idx="' + idx + '"><?php _e('+ Add Item', 'boat-booking-core'); ?></button>' +
						'</div>';
						$('#bbc-addon-categories').append(html);
					});

					$(document).on('click', '.bbc-add-item', function() {
						var catIdx = $(this).data('cat-idx');
						var container = $(this).siblings('.bbc-addon-items');
						var itemIdx = container.children().length;
						var prefix = 'bbc_addons[' + catIdx + '][items][' + itemIdx + ']';
						var html = '<div class="bbc-addon-item-row" data-item-idx="' + itemIdx + '">' +
							'<div class="bbc-addon-item-fields">' +
								'<input type="text" name="' + prefix + '[name]" placeholder="<?php _e('Item Name', 'boat-booking-core'); ?>" class="bbc-addon-name">' +
								'<input type="text" name="' + prefix + '[description]" placeholder="<?php _e('Description', 'boat-booking-core'); ?>" class="bbc-addon-desc">' +
								'<input type="number" step="0.01" name="' + prefix + '[price]" placeholder="<?php _e('Price', 'boat-booking-core'); ?>" class="bbc-addon-price">' +
								'<select name="' + prefix + '[price_type]" class="bbc-addon-price-type">' +
									'<option value="fixed"><?php _e('Fixed', 'boat-booking-core'); ?></option>' +
									'<option value="per_person"><?php _e('Per Person', 'boat-booking-core'); ?></option>' +
									'<option value="per_hour"><?php _e('Per Hour', 'boat-booking-core'); ?></option>' +
									'<option value="per_day"><?php _e('Per Day', 'boat-booking-core'); ?></option>' +
								'</select>' +
								'<select name="' + prefix + '[payment_mode]" class="bbc-addon-payment-mode">' +
									'<option value="with_booking"><?php _e('Pay with Booking', 'boat-booking-core'); ?></option>' +
									'<option value="before_booking"><?php _e('Show Before Payment', 'boat-booking-core'); ?></option>' +
									'<option value="after_booking"><?php _e('Pay After Booking', 'boat-booking-core'); ?></option>' +
								'</select>' +
								'<button type="button" class="button bbc-remove-item">&times;</button>' +
							'</div>' +
						'</div>';
						container.append(html);
					});

					$(document).on('click', '.bbc-remove-category', function() {
						$(this).closest('.bbc-addon-category-block').remove();
					});

					$(document).on('click', '.bbc-remove-item', function() {
						$(this).closest('.bbc-addon-item-row').remove();
					});
				});
				</script>
				</details><!-- .bbc-legacy-addons-details -->

				<style>
				.bbc-global-addon-selector { margin-bottom: 10px; }
				.bbc-gcat-block { border: 1px solid #ddd; border-radius: 6px; margin-bottom: 10px; overflow: hidden; }
				.bbc-gcat-toggle { display: flex; justify-content: space-between; align-items: center; width: 100%; padding: 10px 14px; background: #f5f7fa; border: none; font-size: 13px; font-weight: 600; text-transform: uppercase; color: #333; cursor: pointer; }
				.bbc-gcat-toggle:hover { background: #eaf0f8; }
				.bbc-gcat-items { padding: 4px 14px 10px; display: none; }
				.bbc-gcat-items.open { display: block; }
				.bbc-gitem-row { display: flex; align-items: center; gap: 10px; padding: 7px 0; border-bottom: 1px solid #f0f0f0; cursor: pointer; }
				.bbc-gitem-row:last-child { border-bottom: none; }
				.bbc-gitem-name { flex: 1; font-size: 13px; font-weight: 500; }
				.bbc-gitem-desc { color: #888; font-size: 12px; }
				.bbc-gitem-price { margin-left: auto; font-size: 13px; font-weight: 600; color: #0052a3; white-space: nowrap; }
				.bbc-gitem-price small { font-weight: 400; color: #888; font-size: 11px; }
				.bbc-legacy-addons-details { margin-top: 6px; }
				</style>
				<script>
				jQuery(function($) {
					$(document).on('click', '.bbc-gcat-toggle', function() {
						$(this).next('.bbc-gcat-items').toggleClass('open');
					});
					$('.bbc-gcat-items').each(function() {
						if ($(this).find('input:checked').length > 0) $(this).addClass('open');
					});
				});
				</script>
				<?php
	}

	public function render_pricing_box($post)
	{
		// Get current viewing month from URL or default to current
		$current_month = isset($_GET['bbc_month']) ? sanitize_text_field($_GET['bbc_month']) : date('Y-m');
		if (!preg_match('/^\d{4}-\d{2}$/', $current_month)) {
			$current_month = date('Y-m');
		}

		$month_ts = strtotime($current_month . '-01');
		$month_label = date('F Y', $month_ts);

		// Generate next 12 months
		$months = array();
		for ($i = 0; $i < 12; $i++) {
			$m_ts = strtotime("first day of +$i months");
			$months[date('Y-m', $m_ts)] = date('F Y', $m_ts);
		}
		if (!array_key_exists($current_month, $months)) {
			$months[$current_month] = $month_label;
			ksort($months);
		}

		// FETCH DATA
		$hourly_pricing = get_post_meta($post->ID, '_bbc_hourly_pricing', true);
		if (!is_array($hourly_pricing))
			$hourly_pricing = array();

		$daily_pricing = get_post_meta($post->ID, '_bbc_daily_pricing', true);
		if (!is_array($daily_pricing))
			$daily_pricing = array();

		$weekly_pricing = get_post_meta($post->ID, '_bbc_weekly_pricing', true);
		if (!is_array($weekly_pricing))
			$weekly_pricing = array();

		$opening_hours = get_post_meta($post->ID, '_bbc_opening_hours', true);
		if (!is_array($opening_hours))
			$opening_hours = array();

		// Get data for CURRENT VIEWING MONTH
		$current_hourly = isset($hourly_pricing[$current_month]) ? $hourly_pricing[$current_month] : array();
		$current_daily = isset($daily_pricing[$current_month]) ? $daily_pricing[$current_month] : array();
		$current_weekly = isset($weekly_pricing[$current_month]) ? $weekly_pricing[$current_month] : '';

		$days = array('monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday');

		?>
				<div class="bbc-pricing-manager">
					<div class="bbc-month-selector-bar">
						<label>Configuring Month:</label>
						<select
							onchange="window.location.href = window.location.pathname + window.location.search.replace(/&bbc_month=[^&]+/, '') + '&bbc_month=' + this.value;">
							<?php foreach ($months as $m_key => $m_label): ?>
									<option value="<?php echo esc_attr($m_key); ?>" <?php selected($current_month, $m_key); ?>>
										<?php echo esc_html($m_label); ?>
									</option>
							<?php endforeach; ?>
						</select>
						<span class="description">Select a month to configure pricing.</span>
					</div>

					<input type="hidden" name="bbc_editing_month" value="<?php echo esc_attr($current_month); ?>">

					<div class="bbc-pricing-tabs">
						<a href="#tab-hourly" class="bbc-tab-link active">Hourly Pricing</a>
						<a href="#tab-daily" class="bbc-tab-link">Daily Pricing</a>
						<a href="#tab-weekly" class="bbc-tab-link">Weekly Pricing</a>
						<a href="#tab-hours" class="bbc-tab-link">Operating Hours</a>
					</div>

					<!-- HOURLY TAB -->
					<div id="tab-hourly" class="bbc-tab-content active">
						<h3 class="bbc-section-header">Hourly Rates Configuration</h3>
						<p class="description">Configure the standard weekday rates for
							<strong><?php echo esc_html($month_label); ?></strong>. These recur every week for this month.
						</p>

						<div class="bbc-days-grid">
							<?php foreach ($days as $day_key => $day_label):
								$day_data = isset($current_hourly[$day_key]) && is_array($current_hourly[$day_key]) ? $current_hourly[$day_key] : array('enabled' => true, 'slots' => array(0 => array('duration' => '4', 'price' => '')));
								$slots = isset($day_data['slots']) && is_array($day_data['slots']) ? $day_data['slots'] : array(0 => array('duration' => '4', 'price' => ''));
								?>
									<div class="bbc-day-card" data-day="<?php echo esc_attr($day_key); ?>">
										<h5><input type="checkbox" name="bbc_hourly_pricing[<?php echo esc_attr($day_key); ?>][enabled]"
												value="1" <?php checked(!empty($day_data['enabled'])); ?>> <?php echo esc_html($day_label); ?>
										</h5>
										<div class="bbc-slots-container">
											<?php foreach ($slots as $slot_index => $slot): ?>
													<div class="bbc-slot-row">
														<select
															name="bbc_hourly_pricing[<?php echo esc_attr($day_key); ?>][slots][<?php echo intval($slot_index); ?>][duration]">
															<option value="2" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '2'); ?>>2 Hours</option>
															<option value="3" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '3'); ?>>3 Hours</option>
															<option value="4" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '4'); ?>>4 Hours</option>
															<option value="5" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '5'); ?>>5 Hours</option>
															<option value="6" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '6'); ?>>6 Hours</option>
															<option value="7" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '7'); ?>>7 Hours</option>
															<option value="8" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', '8'); ?>>8 Hours</option>
															<option value="morning_half" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', 'morning_half'); ?>>Morning Half Day</option>
															<option value="evening_half" <?php selected(isset($slot['duration']) ? $slot['duration'] : '4', 'evening_half'); ?>>Evening Half Day</option>
														</select>
														<input type="number"
															name="bbc_hourly_pricing[<?php echo esc_attr($day_key); ?>][slots][<?php echo intval($slot_index); ?>][price]"
															value="<?php echo esc_attr(isset($slot['price']) ? $slot['price'] : ''); ?>"
															placeholder="Price ($)">
														<button type="button" class="bbc-remove-slot" onclick="bbcRemoveSlot(this)">x</button>
													</div>
											<?php endforeach; ?>
										</div>
										<button type="button" class="bbc-add-slot-btn"
											onclick="bbcAddSlot('<?php echo esc_attr($day_key); ?>')">+ Add Slot</button>
									</div>
							<?php endforeach; ?>
						</div>
					</div>

					<!-- WEEKLY TAB -->
					<div id="tab-weekly" class="bbc-tab-content">
						<h3 class="bbc-section-header">Weekly Rates Configuration</h3>
						<p class="description">Set multi-week discounts for <strong><?php echo esc_html($month_label); ?></strong>.
						</p>
						<div class="bbc-admin-grid">
							<?php
							$w_vals = is_array($current_weekly) ? $current_weekly : array('1' => $current_weekly);
							?>
							<div class="bbc-field">
								<label>1 Week</label>
								<input type="number" step="0.01" name="bbc_weekly_pricing[1]"
									value="<?php echo esc_attr(isset($w_vals[1]) ? $w_vals[1] : (isset($w_vals['1']) ? $w_vals['1'] : '')); ?>"
									placeholder="Price ($)">
							</div>
							<div class="bbc-field">
								<label>2 Weeks</label>
								<input type="number" step="0.01" name="bbc_weekly_pricing[2]"
									value="<?php echo esc_attr(isset($w_vals[2]) ? $w_vals[2] : ''); ?>" placeholder="Price ($)">
							</div>
							<div class="bbc-field">
								<label>3 Weeks</label>
								<input type="number" step="0.01" name="bbc_weekly_pricing[3]"
									value="<?php echo esc_attr(isset($w_vals[3]) ? $w_vals[3] : ''); ?>" placeholder="Price ($)">
							</div>
							<div class="bbc-field">
								<label>4 Weeks</label>
								<input type="number" step="0.01" name="bbc_weekly_pricing[4]"
									value="<?php echo esc_attr(isset($w_vals[4]) ? $w_vals[4] : ''); ?>" placeholder="Price ($)">
							</div>
							<div class="bbc-field"></div>
						</div>
					</div>

					<!-- DAILY TAB -->
					<div id="tab-daily" class="bbc-tab-content">
						<p class="description">Set specific daily rates for <strong><?php echo esc_html($month_label); ?></strong>.</p>
						<div class="bbc-calendar-grid">
							<?php
							$days_in_month = date('t', $month_ts);
							$start_dow = date('w', strtotime($current_month . '-01'));
							$day_names = array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat');
							?>
							<div class="bbc-cal-header-row">
								<?php foreach ($day_names as $dn)
									echo "<div>$dn</div>"; ?>
							</div>
							<div class="bbc-cal-body">
								<?php
								for ($i = 0; $i < $start_dow; $i++)
									echo '<div class="bbc-cal-cell empty"></div>';
								for ($d = 1; $d <= $days_in_month; $d++) {
									$date_str = $current_month . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
									$day_val = isset($current_daily[$date_str]) ? $current_daily[$date_str] : '';
									echo '<div class="bbc-cal-cell">';
									echo '<span class="day-num">' . $d . '</span>';
									echo '<input type="number" name="bbc_daily_pricing[' . $date_str . ']" value="' . esc_attr($day_val) . '" placeholder="Price">';
									echo '</div>';
								}
								?>
							</div>
						</div>
					</div>

					<!-- OPERATING HOURS TAB -->
					<div id="tab-hours" class="bbc-tab-content">
						<h3 style="margin-top:0; font-size:16px;">Operating Hours Configuration</h3>
						<p class="description">Set operating hours (global).</p>
						<div class="bbc-days-grid">
							<?php foreach ($days as $day_key => $day_label):
								$day_hours = isset($opening_hours[$day_key]) && is_array($opening_hours[$day_key]) ? $opening_hours[$day_key] : array('enabled' => true, 'open' => '07:00', 'close' => '20:00');
								?>
									<div class="bbc-day-card">
										<h5><input type="checkbox" name="bbc_opening_hours[<?php echo esc_attr($day_key); ?>][enabled]"
												value="1" <?php checked(!empty($day_hours['enabled'])); ?>> <?php echo esc_html($day_label); ?>
										</h5>
										<div class="bbc-hours-row">
											<input type="time" name="bbc_opening_hours[<?php echo esc_attr($day_key); ?>][open]"
												value="<?php echo esc_attr($day_hours['open']); ?>">
											<span>to</span>
											<input type="time" name="bbc_opening_hours[<?php echo esc_attr($day_key); ?>][close]"
												value="<?php echo esc_attr($day_hours['close']); ?>">
										</div>
									</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<script>
					jQuery(document).ready(function ($) {
						$('.bbc-tab-link').on('click', function (e) {
							e.preventDefault();
							$('.bbc-tab-link').removeClass('active');
							$(this).addClass('active');
							$('.bbc-tab-content').removeClass('active');
							$($(this).attr('href')).addClass('active');
						});
					});

					function bbcAddSlot(dayKey) {
						var container = document.querySelector('[data-day="' + dayKey + '"] .bbc-slots-container');
						if (!container) return;
						var slotCount = container.querySelectorAll('.bbc-slot-row').length;
						var html = '<div class="bbc-slot-row">' +
							'<select name="bbc_hourly_pricing[' + dayKey + '][slots][' + slotCount + '][duration]">' +
							'<option value="2">2 Hours</option>' +
							'<option value="3">3 Hours</option>' +
							'<option value="4" selected>4 Hours</option>' +
							'<option value="5">5 Hours</option>' +
							'<option value="6">6 Hours</option>' +
							'<option value="7">7 Hours</option>' +
							'<option value="8">8 Hours</option>' +
							'<option value="morning_half">Morning Half Day</option>' +
							'<option value="evening_half">Evening Half Day</option>' +
							'</select>' +
							'<input type="number" name="bbc_hourly_pricing[' + dayKey + '][slots][' + slotCount + '][price]" value="" placeholder="Price ($)">' +
							'<button type="button" class="bbc-remove-slot" onclick="bbcRemoveSlot(this)">x</button>' +
							'</div>';
						container.insertAdjacentHTML('beforeend', html);
					}
					function bbcRemoveSlot(btn) {
						btn.parentElement.remove();
					}
				</script>
				<style>
					/* Main Container - "Less Gutenberg" */
					.bbc-pricing-manager {
						background: #fff;
						border: 1px solid #c3c4c7;
						border-radius: 4px;
						padding: 20px;
						box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
						max-width: 100%;
						box-sizing: border-box;
					}

					/* Month Selector - More Visible */
					.bbc-month-selector-bar {
						background: #f0f0f1;
						padding: 20px;
						border-radius: 6px;
						margin-bottom: 25px;
						border: 1px solid #dcdcde;
						display: flex;
						align-items: center;
						gap: 15px;
					}

					.bbc-month-selector-bar label {
						font-weight: 700;
						font-size: 15px;
						color: #1d2327;
					}

					.bbc-month-selector-bar select {
						font-size: 15px;
						padding: 6px 30px 6px 12px;
						min-width: 220px;
						border: 1px solid #8c8f94;
						border-radius: 4px;
						height: auto;
						line-height: 1.5;
					}

					.bbc-month-selector-bar .description {
						font-style: italic;
						color: #646970;
					}

					/* Tabs - Button Style */
					.bbc-pricing-tabs {
						display: flex;
						gap: 10px;
						margin-bottom: 20px;
						border-bottom: 1px solid #c3c4c7;
						padding-bottom: 0;
					}

					.bbc-tab-link {
						display: inline-block;
						text-decoration: none;
						padding: 12px 24px;
						border: 1px solid transparent;
						border-bottom: none;
						background: #f6f7f7;
						color: #50575e;
						font-weight: 600;
						font-size: 14px;
						border-radius: 4px 4px 0 0;
						transition: all 0.2s ease;
						margin-bottom: -1px;
					}

					.bbc-tab-link:hover {
						background: #fff;
						color: #2271b1;
						border-color: #dcdcde;
						border-bottom-color: #fff;
					}

					.bbc-tab-link {
						display: inline-block;
						text-decoration: none;
						padding: 12px 20px;
						margin-right: 5px;
						border: 1px solid #c3c4c7;
						background: #f6f7f7;
						color: #2271b1;
						font-weight: 700;
						font-size: 13px;
						border-radius: 6px;
						transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
						box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
					}

					.bbc-tab-link:hover {
						background: #fff;
						border-color: #2271b1;
						transform: translateY(-1px);
						box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
					}

					.bbc-tab-link.active {
						background: #2271b1;
						border-color: #2271b1;
						color: #fff;
						box-shadow: 0 4px 12px rgba(34, 113, 177, 0.3);
					}

					/* Common Grids */
					.bbc-days-grid {
						display: grid;
						grid-template-columns: repeat(5, 1fr);
						gap: 12px;
						max-width: 100%;
					}

					.bbc-day-card {
						background: #fff;
						border: 1px solid #dcdcde;
						border-radius: 8px;
						padding: 12px;
						box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
						min-width: 0;
						/* Prevent stretching */
					}

					.bbc-day-card h5 {
						margin: 0 0 10px 0;
						padding-bottom: 6px;
						border-bottom: 1px solid #f0f0f1;
						font-size: 13px;
						color: #1d2327;
						font-weight: 700;
						display: flex;
						align-items: center;
						gap: 6px;
					}

					/* Hourly Slots - Very Compact */
					.bbc-slot-row {
						display: flex;
						align-items: center;
						gap: 5px;
						margin-bottom: 8px;
						background: #f9f9f9;
						padding: 4px 6px;
						border-radius: 4px;
						border: 1px solid #f0f0f1;
					}

					.bbc-slot-row select {
						flex: 1.5;
						min-width: 0;
						font-size: 12px;
						padding: 2px 4px !important;
						height: 28px !important;
					}

					.bbc-slot-row input {
						flex: 1;
						min-width: 0;
						font-size: 12px;
						padding: 2px 4px !important;
						height: 28px !important;
						text-align: right;
					}

					.bbc-remove-slot {
						flex-shrink: 0;
						background: #d63638;
						color: #fff;
						border: none;
						border-radius: 3px;
						width: 24px;
						height: 24px;
						cursor: pointer;
						font-size: 16px;
						line-height: 1;
						display: flex;
						align-items: center;
						justify-content: center;
					}

					.bbc-remove-slot:hover {
						background: #b32d2e;
					}

					.bbc-add-slot-btn {
						width: 100%;
						padding: 8px;
						margin-top: 5px;
						background: #f0f0f1;
						border: 1px solid #8c8f94;
						color: #2271b1;
						border-radius: 4px;
						cursor: pointer;
						font-size: 13px;
						font-weight: 500;
					}

					.bbc-add-slot-btn:hover {
						background: #f6f7f7;
						border-color: #2271b1;
					}

					/* Weekly Grid - Highlighted Section */
					.bbc-weekly-section {
						margin-top: 30px !important;
						background: #f0f6fc !important;
						border: 1px solid #cce5ff !important;
						border-radius: 6px;
						padding: 20px !important;
					}

					.bbc-weekly-section h4 {
						margin-top: 0;
						color: #1d2327;
						font-size: 16px;
						border-bottom: 1px solid #dcebf7;
						padding-bottom: 10px;
						margin-bottom: 15px;
					}

					.bbc-weekly-grid {
						display: grid;
						grid-template-columns: repeat(5, 1fr);
						/* 5 columns as requested */
						gap: 20px;
					}

					#tab-weekly {
						background: #f8fafc;
						padding: 20px;
						border-radius: 8px;
						border: 1px solid #e2e8f0;
					}

					.bbc-weekly-grid .bbc-field {
						background: #fff;
						padding: 12px;
						border: 1px solid #dcdcde;
						border-radius: 6px;
						box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
					}

					.bbc-weekly-grid label {
						font-weight: 700;
						margin-bottom: 8px;
						display: block;
						color: #1e293b;
						font-size: 13px;
					}

					/* Daily Calendar - Distinct Section */
					.bbc-calendar-grid {
						margin-top: 20px;
						border: 1px solid #c3c4c7;
						border-radius: 4px;
						overflow: hidden;
					}

					.bbc-cal-header-row {
						display: grid;
						grid-template-columns: repeat(7, 1fr);
						background: #f0f0f1;
						border-bottom: 1px solid #c3c4c7;
					}

					.bbc-cal-header-row div {
						padding: 12px;
						text-align: center;
						font-weight: 700;
						border-right: 1px solid #dcdcde;
						color: #1d2327;
					}

					.bbc-cal-header-row div:last-child {
						border-right: none;
					}

					.bbc-cal-body {
						display: grid;
						grid-template-columns: repeat(7, 1fr);
						background: #fff;
					}

					.bbc-cal-cell {
						border-right: 1px solid #eee;
						border-bottom: 1px solid #eee;
						padding: 12px;
						min-height: 80px;
						display: flex;
						flex-direction: row;
						/* Date and Price on same line */
						align-items: center;
						justify-content: space-between;
						gap: 10px;
					}

					.bbc-cal-cell.empty {
						background: #f9f9f9;
					}

					.bbc-cal-cell .day-num {
						font-size: 16px;
						font-weight: 700;
						color: #1d2327;
					}

					.bbc-cal-cell input {
						flex: 1;
						max-width: 90px;
						text-align: right;
						border-color: #dcdcde;
					}

					/* Operating Hours - Distinct Header */
					.bbc-section-header {
						font-size: 16px;
						font-weight: 700;
						color: #1d2327;
						margin: 0 0 15px 0;
						padding-bottom: 10px;
						border-bottom: 2px solid #2271b1;
					}

					.bbc-tab-content {
						display: none;
						padding: 20px 0;
					}

					.bbc-tab-content.active {
						display: block;
					}

					/* Modern Calendar Aesthetics */
					.bbc-calendar-grid {
						margin-top: 20px;
						border: 1px solid #8c8f94;
						/* Darker border */
						border-radius: 4px;
						overflow: hidden;
					}

					.bbc-cal-header-row {
						display: grid;
						grid-template-columns: repeat(7, 1fr);
						background: #f0f0f1;
						border-bottom: 1px solid #8c8f94;
					}

					.bbc-cal-header-row div {
						padding: 12px;
						text-align: center;
						font-weight: 700;
						border-right: 1px solid #8c8f94;
						color: #1d2327;
					}

					.bbc-cal-body .bbc-cal-cell {
						border-right: 1px solid #e2e8f0;
						border-bottom: 1px solid #e2e8f0;
						padding: 8px 10px;
						/* Reduced padding */
						min-height: 60px;
						/* Reduced height */
						display: flex;
						flex-direction: row;
						align-items: center;
						justify-content: space-between;
						gap: 8px;
						background: #fff;
						transition: background 0.2s ease;
					}

					.bbc-cal-body .bbc-cal-cell:hover {
						background: #f8fafc;
					}

					.bbc-cal-cell .day-num {
						font-size: 14px;
						font-weight: 700;
						color: #64748b;
						min-width: 20px;
					}

					.bbc-cal-cell input {
						flex: 1;
						max-width: 80px;
						text-align: right;
						padding: 4px 8px;
						border: 1px solid #cbd5e1;
						border-radius: 4px;
						font-size: 13px;
						font-weight: 600;
						color: #1e293b;
						background: #f1f5f9;
					}

					.bbc-cal-cell input:focus {
						background: #fff;
						border-color: #3b82f6;
						box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
						outline: none;
					}

					.bbc-hours-row {
						display: flex;
						align-items: center;
						justify-content: space-between;
						gap: 8px;
						margin-top: 10px;
						background: #f1f5f9;
						padding: 8px 12px;
						border-radius: 6px;
						border: 1px solid #e2e8f0;
					}

					.bbc-hours-row input[type="time"] {
						flex: 1;
						width: auto !important;
						min-width: 0;
						max-width: 90px;
						height: 32px !important;
						padding: 2px 6px !important;
						border: 1px solid #cbd5e1 !important;
						border-radius: 4px !important;
						font-size: 12px !important;
					}

					.bbc-hours-row span {
						font-size: 11px;
						font-weight: 700;
						color: #64748b;
						text-transform: uppercase;
					}
				</style>
				<?php
	}

	public function save_meta_boxes($post_id)
	{
		if (!isset($_POST['bbc_boat_meta_nonce'])) {
			return;
		}
		if (!wp_verify_nonce($_POST['bbc_boat_meta_nonce'], 'bbc_save_boat_meta')) {
			return;
		}
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
		if (isset($_POST['post_type']) && 'boat' === $_POST['post_type']) {
			if (!current_user_can('edit_post', $post_id)) {
				return;
			}
		}

		// Cleaned up text fields - removed deprecated pricing/min-max fields
		$text_fields = array('bbc_security_deposit', 'bbc_year_built', 'bbc_builder', 'bbc_model', 'bbc_length', 'bbc_beam', 'bbc_draft', 'bbc_max_guests', 'bbc_cabins', 'bbc_bathrooms', 'bbc_crew', 'bbc_berths', 'bbc_location', 'bbc_marina_name', 'bbc_latitude', 'bbc_longitude', 'bbc_check_in_time', 'bbc_check_out_time');
		foreach ($text_fields as $field) {
			if (isset($_POST[$field])) {
				update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
			}
		}

		// Cleaned up select fields - removed deprecated booking_mode
		$select_fields = array('bbc_captain_included', 'bbc_fuel_included', 'bbc_boat_type', 'bbc_condition', 'bbc_cancellation_policy', 'bbc_smoking_allowed', 'bbc_pets_allowed', 'bbc_children_allowed', 'bbc_booking_mode_type', 'bbc_length_unit');
		foreach ($select_fields as $field) {
			if (isset($_POST[$field])) {
				update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
			}
		}

		if (isset($_POST['bbc_video_url'])) {
			update_post_meta($post_id, '_bbc_video_url', esc_url_raw($_POST['bbc_video_url']));
		}

		if (isset($_POST['bbc_rules'])) {
			update_post_meta($post_id, '_bbc_rules', sanitize_textarea_field($_POST['bbc_rules']));
		}

		if (isset($_POST['bbc_amenities']) && is_array($_POST['bbc_amenities'])) {
			update_post_meta($post_id, '_bbc_amenities', array_map('sanitize_text_field', $_POST['bbc_amenities']));
		} else {
			update_post_meta($post_id, '_bbc_amenities', array());
		}

		if (isset($_POST['bbc_gallery']) && is_array($_POST['bbc_gallery'])) {
			update_post_meta($post_id, '_bbc_gallery', array_map('intval', $_POST['bbc_gallery']));
		} else {
			update_post_meta($post_id, '_bbc_gallery', array());
		}

		if (isset($_POST['bbc_opening_hours']) && is_array($_POST['bbc_opening_hours'])) {
			$opening_hours = array();
			foreach ($_POST['bbc_opening_hours'] as $day => $hours) {
				$opening_hours[$day] = array(
					'enabled' => !empty($hours['enabled']) ? true : false,
					'open' => isset($hours['open']) ? sanitize_text_field($hours['open']) : '07:00',
					'close' => isset($hours['close']) ? sanitize_text_field($hours['close']) : '20:00',
				);
			}
			update_post_meta($post_id, '_bbc_opening_hours', $opening_hours);
		}

		// MONTHLY PRICING SAVING LOGIC
		if (isset($_POST['bbc_editing_month'])) {
			$month = sanitize_text_field($_POST['bbc_editing_month']);

			// 1. Hourly Pricing
			$all_hourly = get_post_meta($post_id, '_bbc_hourly_pricing', true);
			if (!is_array($all_hourly))
				$all_hourly = array();

			if (isset($_POST['bbc_hourly_pricing']) && is_array($_POST['bbc_hourly_pricing'])) {
				$hourly_month_data = array();
				foreach ($_POST['bbc_hourly_pricing'] as $day_key => $day_data) {
					$slots = array();
					if (isset($day_data['slots']) && is_array($day_data['slots'])) {
						foreach ($day_data['slots'] as $slot) {
							if (!empty($slot['price']) || !empty($slot['duration'])) {
								$slots[] = array(
									'duration' => isset($slot['duration']) ? sanitize_text_field($slot['duration']) : '4',
									'price' => isset($slot['price']) ? floatval($slot['price']) : '',
								);
							}
						}
					}
					$hourly_month_data[$day_key] = array(
						'enabled' => !empty($day_data['enabled']) ? true : false,
						'slots' => $slots,
					);
				}
				$all_hourly[$month] = $hourly_month_data;
			} else {
				// If empty submission for this month (but valid month), maybe clear it?
				// But checkboxes usually send nothing if unchecked? No, the 'slots' array would be empty but 'bbc_hourly_pricing' might be missing?
				// Actually, if individual checkboxes are unchecked, the key 'enabled' is missing.
				// If the whole array is missing, it means no data sent. 
				// We'll update only if set.
			}
			update_post_meta($post_id, '_bbc_hourly_pricing', $all_hourly);

			// 2. Daily Pricing
			$all_daily = get_post_meta($post_id, '_bbc_daily_pricing', true);
			if (!is_array($all_daily))
				$all_daily = array();

			if (isset($_POST['bbc_daily_pricing']) && is_array($_POST['bbc_daily_pricing'])) {
				// Merge new data. Since inputs are like [2026-03-01] => price
				// We can just overlay them onto the month array?
				// Wait, the structure is $all_daily['2026-03']['2026-03-01'] = price?
				// Or $all_daily['2026-03'] = [ '2026-03-01' => price, ... ]
				// Yes, the latter.

				$daily_month_data = array_map('floatval', $_POST['bbc_daily_pricing']);
				// Remove empty values to save space? Or keep 0? Keep floats.
				$daily_month_data = array_filter($daily_month_data, function ($v) {
					return $v !== '';
				});

				$all_daily[$month] = $daily_month_data;
			}
			update_post_meta($post_id, '_bbc_daily_pricing', $all_daily);

			// 3. Weekly Pricing
			$all_weekly = get_post_meta($post_id, '_bbc_weekly_pricing', true);
			if (!is_array($all_weekly))
				$all_weekly = array();

			if (isset($_POST['bbc_weekly_pricing']) && is_array($_POST['bbc_weekly_pricing'])) {
				$clean_weeks = array();
				foreach ($_POST['bbc_weekly_pricing'] as $k => $v) {
					if ($v !== '')
						$clean_weeks[intval($k)] = floatval($v);
				}
				$all_weekly[$month] = $clean_weeks;
			} else {
				// Remove key if cleared
				if (isset($all_weekly[$month]))
					unset($all_weekly[$month]);
			}
			update_post_meta($post_id, '_bbc_weekly_pricing', $all_weekly);
		}

		// Save global add-on selections (checkboxes from Panel A)
		$enabled_ids = isset( $_POST['bbc_enabled_addon_ids'] ) && is_array( $_POST['bbc_enabled_addon_ids'] )
			? array_map( 'sanitize_key', $_POST['bbc_enabled_addon_ids'] )
			: array();
		update_post_meta( $post_id, '_bbc_enabled_addon_ids', $enabled_ids );

		// Save add-ons
		if ( isset( $_POST['bbc_addons'] ) && is_array( $_POST['bbc_addons'] ) ) {
			$clean_addons = array();
			foreach ( $_POST['bbc_addons'] as $cat ) {
				$category_name = sanitize_text_field( $cat['category'] ?? '' );
				if ( $category_name === '' ) continue;
				$clean_items = array();
				if ( ! empty( $cat['items'] ) && is_array( $cat['items'] ) ) {
					foreach ( $cat['items'] as $item ) {
						$name = sanitize_text_field( $item['name'] ?? '' );
						if ( $name === '' ) continue;
						$clean_items[] = array(
							'name'         => $name,
							'description'  => sanitize_text_field( $item['description'] ?? '' ),
							'price'        => floatval( $item['price'] ?? 0 ),
							'price_type'   => sanitize_key( $item['price_type'] ?? 'fixed' ),
							'payment_mode' => sanitize_key( $item['payment_mode'] ?? 'with_booking' ),
						);
					}
				}
				$clean_addons[] = array(
					'category' => $category_name,
					'items'    => $clean_items,
				);
			}
			update_post_meta( $post_id, '_bbc_addons', $clean_addons );
		} else {
			update_post_meta( $post_id, '_bbc_addons', array() );
		}

		// Clear pricing cache
		if (function_exists('bbc_clear_boat_cache')) {
			bbc_clear_boat_cache($post_id);
		}
	}
}

<?php

namespace BoatBookingCore\Admin;

class Admin
{

	public function __construct()
	{
		add_action('admin_menu', array($this, 'add_admin_menu'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
		add_action('admin_post_bbc_add_booking_admin', array($this, 'handle_add_booking'));
		add_action('admin_notices', array($this, 'show_rewrite_notice'));

		// Initialize MetaBoxes
		new MetaBoxes();

		// Initialize Calendar Handler
		new CalendarHandler();

		// Initialize Settings
		new Settings();

		// Initialize Booking Dashboard
		new BookingDashboard();

		// Initialize Availability Blocker
		new AvailabilityBlocker();

		// Initialize Maintenance
		new Maintenance();
	}

	/**
	 * Show notice about rewrite rules if needed
	 */
	public function show_rewrite_notice()
	{
		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== 'boat') {
			return;
		}

		$version = get_option('bbc_rewrite_version', '0');
		if (version_compare($version, '1.0') < 0) {
			?>
			<div class="notice notice-warning">
				<p>
					<strong><?php _e('Boat Booking Core:', 'boat-booking-core'); ?></strong>
					<?php _e('Permalink structure needs to be refreshed.', 'boat-booking-core'); ?>
					<a href="<?php echo admin_url('options-permalink.php'); ?>" class="button button-small"
						style="margin-left: 10px;">
						<?php _e('Go to Permalinks', 'boat-booking-core'); ?>
					</a>
					<a href="<?php echo plugin_dir_url(dirname(dirname(__FILE__))) . 'flush-rewrites.php'; ?>"
						class="button button-small button-primary" style="margin-left: 10px;">
						<?php _e('Fix Automatically', 'boat-booking-core'); ?>
					</a>
				</p>
			</div>
			<?php
		}
	}

	public function handle_add_booking()
	{
		if (!isset($_POST['bbc_booking_nonce']) || !wp_verify_nonce($_POST['bbc_booking_nonce'], 'bbc_add_booking')) {
			wp_die(__('Security check failed', 'boat-booking-core'));
		}

		if (!current_user_can('manage_options')) {
			wp_die(__('Permission denied', 'boat-booking-core'));
		}

		$boat_id = isset($_POST['boat_id']) ? intval($_POST['boat_id']) : 0;
		$start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
		$end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';

		if (!$boat_id || !$start_date || !$end_date) {
			wp_redirect(admin_url('admin.php?page=boat-booking-add&error=missing_fields'));
			exit;
		}

		$data = array(
			'boat_id' => $boat_id,
			'guest_name' => sanitize_text_field($_POST['guest_name']),
			'guest_email' => sanitize_email($_POST['guest_email']),
			'guest_phone' => isset($_POST['guest_phone']) ? sanitize_text_field($_POST['guest_phone']) : '',
			'start_date' => $start_date,
			'end_date' => $end_date,
			'total_price' => floatval($_POST['total_price']),
			'status' => sanitize_text_field($_POST['status']),
			'payment_status' => 'pending',
			'notes' => isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '',
		);

		$booking_id = \BoatBookingCore\Models\BookingEngine::create_booking($data);

		if (is_wp_error($booking_id)) {
			wp_redirect(admin_url('admin.php?page=boat-booking-add&error=' . $booking_id->get_error_code()));
		} else {
			// Send email notification
			do_action('bbc_booking_created', $booking_id, $data);

			wp_redirect(admin_url('admin.php?page=boat-booking-list&success=booking_created&id=' . $booking_id));
		}
		exit;
	}

	public function add_admin_menu()
	{
		// Main bookings menu
		add_menu_page(
			__('Boat Bookings', 'boat-booking-core'),
			__('Bookings', 'boat-booking-core'),
			'manage_options',
			'boat-booking-core',
			array($this, 'render_dashboard'),
			'dashicons-calendar-alt',
			6
		);

		add_submenu_page(
			'boat-booking-core',
			__('Calendar', 'boat-booking-core'),
			__('Calendar', 'boat-booking-core'),
			'manage_options',
			'boat-booking-calendar',
			array($this, 'render_calendar')
		);

		add_submenu_page(
			'boat-booking-core',
			__('Settings', 'boat-booking-core'),
			__('Settings', 'boat-booking-core'),
			'manage_options',
			'boat-booking-settings',
			array($this, 'render_settings')
		);

		// Add settings under Boats post type menu
		add_submenu_page(
			'edit.php?post_type=boat',
			__('Boat Booking Settings', 'boat-booking-core'),
			__('Settings', 'boat-booking-core'),
			'manage_options',
			'boat-booking-settings',
			array($this, 'render_settings')
		);
	}

	public function enqueue_admin_assets($hook)
	{
		// Only enqueue on our plugin pages
		if (strpos($hook, 'boat-booking') === false && $hook !== 'boat_page_boat-booking-settings') {
			return;
		}

		// Enqueue FullCalendar (using CDN for simplicity in Stage 1, or local asset)
		wp_enqueue_script('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js', array(), '6.1.8', true);

		// Local Admin JS
		wp_enqueue_script('bbc-admin-js', BOAT_BOOKING_CORE_URL . 'assets/js/admin.js', array('jquery', 'fullcalendar'), BOAT_BOOKING_CORE_VERSION, true);

		wp_localize_script('bbc-admin-js', 'bbc_admin', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('bbc_admin_nonce'),
		));

		// Settings page CSS
		if ($hook === 'toplevel_page_boat-booking-settings' || $hook === 'boat_page_boat-booking-settings') {
			wp_enqueue_style('bbc-admin-settings', BOAT_BOOKING_CORE_URL . 'admin/css/admin-settings.css', array(), BOAT_BOOKING_CORE_VERSION);
		}
	}

	public function render_dashboard()
	{
		global $wpdb;
		$table_bookings = $wpdb->prefix . 'bbc_bookings';

		echo '<div class="wrap"><h1>' . esc_html__('Boat Bookings Dashboard', 'boat-booking-core') . '</h1>';

		// Check if table exists (MySQL and SQLite compatible)
		$is_sqlite = ($wpdb->dbh && get_class($wpdb->dbh) === 'SQLite3') ||
			(defined('DB_ENGINE') && DB_ENGINE === 'sqlite') ||
			strpos(strtolower(get_class($wpdb)), 'sqlite') !== false;

		if ($is_sqlite) {
			$table_exists = $wpdb->get_var($wpdb->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $table_bookings));
		} else {
			$table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_bookings));
		}

		if (!$table_exists) {
			echo '<div class="notice notice-error"><p>' . __('Database tables not found. Please deactivate and reactivate the plugin.', 'boat-booking-core') . '</p></div>';
			echo '</div>';
			return;
		}

		// Simple query to get recent bookings
		$bookings = $wpdb->get_results("SELECT * FROM $table_bookings ORDER BY created_at DESC LIMIT 20");

		echo '<table class="widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th>ID</th>';
		echo '<th>Boat ID</th>';
		echo '<th>Guest</th>';
		echo '<th>Dates</th>';
		echo '<th>Status</th>';
		echo '<th>Payment</th>';
		echo '<th>Created</th>';
		echo '</tr></thead>';
		echo '<tbody>';

		if (!empty($bookings)) {
			foreach ($bookings as $booking) {
				$boat = get_post($booking->boat_id);
				$boat_title = $boat ? $boat->post_title : 'Unknown Boat';

				echo '<tr>';
				echo '<td>' . esc_html($booking->id) . '</td>';
				echo '<td>' . esc_html($boat_title) . ' (#' . $booking->boat_id . ')</td>';
				echo '<td>' . esc_html($booking->guest_name) . '<br><small>' . esc_html($booking->guest_email) . '</small></td>';
				echo '<td>' . esc_html($booking->start_date) . ' <br>to<br> ' . esc_html($booking->end_date) . '</td>';
				echo '<td>' . esc_html(ucfirst($booking->status)) . '</td>';
				echo '<td>' . esc_html(ucfirst($booking->payment_status)) . '</td>';
				echo '<td>' . esc_html($booking->created_at) . '</td>';
				echo '</tr>';
			}
		} else {
			echo '<tr><td colspan="7">' . __('No bookings found.', 'boat-booking-core') . '</td></tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
	}

	public function render_calendar()
	{
		// Calendar view
		echo '<div class="wrap"><h1>' . esc_html__('Availability Calendar', 'boat-booking-core') . '</h1>';
		echo '<div id="boat-booking-calendar-view"></div>'; // Placeholder for JS calendar
		echo '</div>';
	}

	public function render_settings()
	{
		$active_tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'pages';

		echo '<div class="wrap bbc-settings-wrap">';
		echo '<h1>' . esc_html__('Boat Booking Settings', 'boat-booking-core') . '</h1>';

		// Show messages
		if (isset($_GET['message'])) {
			$message = sanitize_key($_GET['message']);
			if ($message === 'page_created') {
				echo '<div class="notice notice-success is-dismissible"><p>' . __('Page created successfully.', 'boat-booking-core') . '</p></div>';
			} elseif ($message === 'page_error') {
				echo '<div class="notice notice-error is-dismissible"><p>' . __('Error creating page.', 'boat-booking-core') . '</p></div>';
			} elseif ($message === 'settings_saved') {
				echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings saved.', 'boat-booking-core') . '</p></div>';
			}
		}

		// Tabs
		echo '<h2 class="nav-tab-wrapper">';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=pages') . '" class="nav-tab ' . ($active_tab === 'pages' ? 'nav-tab-active' : '') . '">' . __('Pages', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=styling') . '" class="nav-tab ' . ($active_tab === 'styling' ? 'nav-tab-active' : '') . '">' . __('Styling', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=payments') . '" class="nav-tab ' . ($active_tab === 'payments' ? 'nav-tab-active' : '') . '">' . __('Payments', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=emails') . '" class="nav-tab ' . ($active_tab === 'emails' ? 'nav-tab-active' : '') . '">' . __('Emails', 'boat-booking-core') . '</a>';
		echo '</h2>';

		echo '<form method="post" action="options.php">';

		switch ($active_tab) {
			case 'pages':
				settings_fields('bbc_page_settings');
				do_settings_sections('boat-booking-settings-pages');
				submit_button(__('Save Page Settings', 'boat-booking-core'));
				break;

			case 'styling':
				wp_enqueue_script('wp-color-picker');
				wp_enqueue_style('wp-color-picker');
				settings_fields('bbc_styling_settings');
				do_settings_sections('boat-booking-settings-styling');
				submit_button(__('Save Styling Settings', 'boat-booking-core'));
				?>
				<script>
					jQuery(document).ready(function ($) {
						$('.bbc-color-picker').wpColorPicker();
					});
				</script>
				<?php
				break;

			case 'payments':
				settings_fields('bbc_stripe_settings');
				do_settings_sections('boat-booking-settings-payments');

				echo '<hr>';

				settings_fields('bbc_paypal_settings');
				// Note: PayPal section is already part of the same page
				do_settings_sections('boat-booking-settings-payments');

				submit_button(__('Save Payment Settings', 'boat-booking-core'));
				break;

			case 'emails':
				settings_fields('bbc_email_settings');
				do_settings_sections('boat-booking-settings-emails');
				submit_button(__('Save Email Settings', 'boat-booking-core'));
				break;
		}

		echo '</form>';
		echo '</div>';
	}
}

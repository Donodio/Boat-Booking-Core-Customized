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
					<a href="<?php echo admin_url('options-permalink.php'); ?>" class="button button-small button-primary"
						style="margin-left: 10px;">
						<?php _e('Go to Permalinks', 'boat-booking-core'); ?>
					</a>
				</p>
			</div>
			<?php
		}
	}

	public function handle_add_booking()
	{
		if ( ! isset( $_POST['bbc_booking_nonce'] ) || ! wp_verify_nonce( $_POST['bbc_booking_nonce'], 'bbc_add_booking' ) ) {
			wp_die( __( 'Security check failed', 'boat-booking-core' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Permission denied', 'boat-booking-core' ) );
		}

		// Parse item_select value: "boat_123" or "package_456"
		$item_select = isset( $_POST['item_select'] ) ? sanitize_text_field( $_POST['item_select'] ) : '';
		$start_date  = isset( $_POST['start_date'] )  ? sanitize_text_field( $_POST['start_date'] )  : '';
		$end_date    = isset( $_POST['end_date'] )    ? sanitize_text_field( $_POST['end_date'] )    : '';

		if ( ! $item_select || ! $start_date || ! $end_date ) {
			wp_redirect( admin_url( 'admin.php?page=boat-booking-add&error=' . urlencode( 'Please select a boat or package and provide dates.' ) ) );
			exit;
		}

		// Determine item type and ID from the encoded value
		if ( strpos( $item_select, 'package_' ) === 0 ) {
			$item_type = 'package';
			$item_id   = intval( substr( $item_select, strlen( 'package_' ) ) );
			$boat_id   = 0;
		} else {
			$item_type = 'boat';
			$item_id   = 0;
			$boat_id   = intval( substr( $item_select, strlen( 'boat_' ) ) );
		}

		if ( ! $boat_id && ! $item_id ) {
			wp_redirect( admin_url( 'admin.php?page=boat-booking-add&error=' . urlencode( 'Invalid selection.' ) ) );
			exit;
		}

		$guest_name  = sanitize_text_field( isset( $_POST['guest_name'] )  ? $_POST['guest_name']  : '' );
		$guest_email = sanitize_email( isset( $_POST['guest_email'] )       ? $_POST['guest_email'] : '' );
		$guest_phone = sanitize_text_field( isset( $_POST['guest_phone'] )  ? $_POST['guest_phone'] : '' );
		$total_price = floatval( isset( $_POST['total_price'] )             ? $_POST['total_price'] : 0 );
		$status      = sanitize_text_field( isset( $_POST['status'] )       ? $_POST['status']      : 'confirmed' );
		$notes       = sanitize_textarea_field( isset( $_POST['notes'] )    ? $_POST['notes']       : '' );

		// Check availability before creating the booking
		if ( $item_type === 'boat' ) {
			if ( ! \BoatBookingCore\Models\BookingEngine::is_available( $boat_id, $start_date, $end_date ) ) {
				wp_redirect( admin_url( 'admin.php?page=boat-booking-add&error=' . urlencode( 'This boat is not available for the selected dates.' ) ) );
				exit;
			}
		} else {
			// Package: verify every included boat is free
			$pkg_boats_check = get_post_meta( $item_id, '_bbc_pkg_boats', true );
			if ( is_array( $pkg_boats_check ) ) {
				foreach ( $pkg_boats_check as $chk_id ) {
					$chk_id = intval( $chk_id );
					if ( $chk_id && ! \BoatBookingCore\Models\BookingEngine::is_available( $chk_id, $start_date, $end_date ) ) {
						wp_redirect( admin_url( 'admin.php?page=boat-booking-add&error=' . urlencode( 'One or more boats in this package are not available for the selected dates.' ) ) );
						exit;
					}
				}
			}
		}

		$data = array(
			'boat_id'        => $boat_id,
			'item_type'      => $item_type,
			'item_id'        => $item_id,
			'guest_name'     => $guest_name,
			'guest_email'    => $guest_email,
			'guest_phone'    => $guest_phone,
			'start_date'     => $start_date,
			'end_date'       => $end_date,
			'total_price'    => $total_price,
			'status'         => $status,
			'payment_status' => 'unpaid',
			'notes'          => $notes,
		);

		if ( is_user_logged_in() ) {
			$data['user_id'] = get_current_user_id();
		}

		$booking_id = \BoatBookingCore\Models\BookingEngine::create_booking( $data );

		if ( is_wp_error( $booking_id ) ) {
			wp_redirect( admin_url( 'admin.php?page=boat-booking-add&error=' . urlencode( $booking_id->get_error_message() ) ) );
			exit;
		}

		// Generate and store booking reference
		$ref_seed  = $item_type . $item_id . $boat_id . $start_date . time();
		$reference = ( $item_type === 'package' ? 'PKG-' : 'BBK-' ) . strtoupper( substr( md5( $ref_seed ), 0, 8 ) );

		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'bbc_bookings',
			array( 'booking_reference' => $reference ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);
		update_post_meta( $booking_id, '_bbc_booking_reference', $reference );

		// If package: block each included boat's calendar so they cannot be double-booked
		if ( $item_type === 'package' ) {
			$pkg_boats = get_post_meta( $item_id, '_bbc_pkg_boats', true );
			if ( is_array( $pkg_boats ) && ! empty( $pkg_boats ) ) {
				$avail_table = $wpdb->prefix . 'bbc_availability';
				foreach ( $pkg_boats as $pkg_boat_id ) {
					$pkg_boat_id = intval( $pkg_boat_id );
					if ( ! $pkg_boat_id ) continue;
					$wpdb->insert( $avail_table, array(
						'boat_id'    => $pkg_boat_id,
						'start_date' => $start_date,
						'end_date'   => $end_date,
						'type'       => 'package',
						'booking_id' => $booking_id,
						'reason'     => 'Package Booking #' . $reference,
					), array( '%d', '%s', '%s', '%s', '%d', '%s' ) );
					\BoatBookingCore\Models\BookingEngine::invalidate_blocked_dates_cache( $pkg_boat_id );
				}
			}
		}

		// Send email notification
		$data['reference'] = $reference;
		do_action( 'bbc_booking_created', $booking_id, $data );

		wp_redirect( admin_url( 'admin.php?page=boat-booking-list&success=booking_created&id=' . $booking_id ) );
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
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=general') . '" class="nav-tab ' . ($active_tab === 'general' ? 'nav-tab-active' : '') . '">' . __('General', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=pages') . '" class="nav-tab ' . ($active_tab === 'pages' ? 'nav-tab-active' : '') . '">' . __('Pages', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=styling') . '" class="nav-tab ' . ($active_tab === 'styling' ? 'nav-tab-active' : '') . '">' . __('Styling', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=payments') . '" class="nav-tab ' . ($active_tab === 'payments' ? 'nav-tab-active' : '') . '">' . __('Payments', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=emails') . '" class="nav-tab ' . ($active_tab === 'emails' ? 'nav-tab-active' : '') . '">' . __('Emails', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=boat-detail') . '" class="nav-tab ' . ($active_tab === 'boat-detail' ? 'nav-tab-active' : '') . '">' . __('Boat Details', 'boat-booking-core') . '</a>';
		echo '<a href="' . admin_url('admin.php?page=boat-booking-settings&tab=search-form') . '" class="nav-tab ' . ($active_tab === 'search-form' ? 'nav-tab-active' : '') . '">' . __('Search Form', 'boat-booking-core') . '</a>';
		echo '</h2>';

		switch ($active_tab) {
			case 'general':
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_general_settings');
				do_settings_sections('boat-booking-settings-general');
				submit_button(__('Save General Settings', 'boat-booking-core'));
				echo '</form>';
				?>
				<script>
				jQuery(document).ready(function ($) {
					$(document).on('click', '.bbc-boat-type-add', function () {
						var idx = $('.bbc-boat-type-row').length;
						var row = '<tr class="bbc-boat-type-row">' +
							'<td><input type="text" name="bbc_general_settings[boat_types][' + idx + '][value]" value="" placeholder="e.g. pontoon" class="regular-text"></td>' +
							'<td><input type="text" name="bbc_general_settings[boat_types][' + idx + '][label]" value="" placeholder="e.g. Pontoon" class="regular-text"></td>' +
							'<td><button type="button" class="button bbc-boat-type-remove">Remove</button></td>' +
							'</tr>';
						$('#bbc-boat-types-body').append(row);
					});
					$(document).on('click', '.bbc-boat-type-remove', function () {
						$(this).closest('tr').remove();
						$('.bbc-boat-type-row').each(function (i) {
							$(this).find('input').each(function () {
								var name = $(this).attr('name');
								$(this).attr('name', name.replace(/\[\d+\]/, '[' + i + ']'));
							});
						});
					});
				});
				</script>
				<?php
				break;

			case 'pages':
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_page_settings');
				do_settings_sections('boat-booking-settings-pages');
				submit_button(__('Save Page Settings', 'boat-booking-core'));
				echo '</form>';
				break;

			case 'styling':
				wp_enqueue_script('wp-color-picker');
				wp_enqueue_style('wp-color-picker');
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_styling_settings');
				do_settings_sections('boat-booking-settings-styling');
				submit_button(__('Save Styling Settings', 'boat-booking-core'));
				echo '</form>';
				?>
				<script>
					jQuery(document).ready(function ($) {
						$('.bbc-color-picker').wpColorPicker();
					});
				</script>
				<?php
				break;

			case 'payments':
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				echo '<input type="hidden" name="action" value="bbc_save_payment_settings">';
				wp_nonce_field( 'bbc_save_payment_settings', 'bbc_payment_nonce' );
				do_settings_sections( 'boat-booking-settings-payments' );
				submit_button( __( 'Save Payment Settings', 'boat-booking-core' ) );
				echo '</form>';
				?>
				<script>
				jQuery(document).ready(function ($) {
					// Stripe: toggle test vs live key rows based on mode
					function toggleStripeFields() {
						var mode = $('select[name="bbc_stripe_settings[mode]"]').val();
						var $testPub = $('input[name="bbc_stripe_settings[test_publishable_key]"]').closest('tr');
						var $testSec = $('input[name="bbc_stripe_settings[test_secret_key]"]').closest('tr');
						var $livePub = $('input[name="bbc_stripe_settings[live_publishable_key]"]').closest('tr');
						var $liveSec = $('input[name="bbc_stripe_settings[live_secret_key]"]').closest('tr');
						if (mode === 'test') {
							$testPub.show(); $testSec.show();
							$livePub.hide(); $liveSec.hide();
						} else {
							$testPub.hide(); $testSec.hide();
							$livePub.show(); $liveSec.show();
						}
					}
					toggleStripeFields();
					$('select[name="bbc_stripe_settings[mode]"]').on('change', toggleStripeFields);

					// PayPal: toggle sub-fields based on enabled + sandbox state
					function togglePayPalFields() {
						var enabled = $('input[name="bbc_paypal_settings[enabled]"]').is(':checked');
						var sandbox = $('input[name="bbc_paypal_settings[sandbox]"]').is(':checked');
						var $sandboxRow      = $('input[name="bbc_paypal_settings[sandbox]"]').closest('tr');
						var $sandboxEmailRow = $('input[name="bbc_paypal_settings[sandbox_email]"]').closest('tr');
						var $liveEmailRow    = $('input[name="bbc_paypal_settings[live_email]"]').closest('tr');
						if (!enabled) {
							$sandboxRow.hide(); $sandboxEmailRow.hide(); $liveEmailRow.hide();
						} else {
							$sandboxRow.show();
							if (sandbox) {
								$sandboxEmailRow.show(); $liveEmailRow.hide();
							} else {
								$sandboxEmailRow.hide(); $liveEmailRow.show();
							}
						}
					}
					togglePayPalFields();
					$('input[name="bbc_paypal_settings[enabled]"]').on('change', togglePayPalFields);
					$('input[name="bbc_paypal_settings[sandbox]"]').on('change', togglePayPalFields);
				});
				</script>
				<?php
				break;

			case 'emails':
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_email_settings');
				do_settings_sections('boat-booking-settings-emails');
				submit_button(__('Save Email Settings', 'boat-booking-core'));
				echo '</form>';
				break;

			case 'boat-detail':
				wp_enqueue_script( 'jquery-ui-sortable' );
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_boat_detail_settings');
				do_settings_sections('boat-booking-settings-boat-detail');
				submit_button(__('Save Layout Settings', 'boat-booking-core'));
				echo '</form>';
				break;

			case 'search-form':
				echo '<form method="post" action="options.php">';
				settings_fields('bbc_search_form_settings');
				do_settings_sections('boat-booking-settings-search-form');
				submit_button(__('Save Search Form Settings', 'boat-booking-core'));
				echo '</form>';
				?>
				<script>
				(function($){
					$(function(){
						var $tbody = $('#bbc-search-fields-repeater .bbc-fields-rows');
						var tpl    = $('#bbc-search-field-row-tpl').html();

						function reindex(){
							$tbody.find('tr.bbc-field-row-admin').each(function(idx){
								var $row = $(this);
								$row.attr('data-index', idx);
								$row.find('input, select').each(function(){
									var name = $(this).attr('name');
									if (!name) return;
									$(this).attr('name', name.replace(/\[fields\]\[[^\]]+\]/, '[fields][' + idx + ']'));
								});
							});
						}

						$('#bbc-add-search-field').on('click', function(){
							var idx = $tbody.find('tr.bbc-field-row-admin').length;
							var html = tpl.replace(/__INDEX__/g, idx);
							$tbody.append(html);
						});

						$tbody.on('click', '.bbc-remove-field', function(){
							$(this).closest('tr.bbc-field-row-admin').remove();
							reindex();
						});

						// Simple drag-to-reorder using jQuery UI sortable if available
						if ($.fn.sortable) {
							$tbody.sortable({
								handle: 'td:first-child',
								axis: 'y',
								update: reindex,
							});
						}
					});
				})(jQuery);
				</script>
				<?php
				break;
		}

		echo '</div>';
	}
}

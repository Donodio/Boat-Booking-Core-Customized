<?php
/**
 * Channel Manager — Top-level admin menu + page router.
 *
 * Registers the "Channel Manager" menu and dispatches each sub-page to its
 * dedicated renderer class. When the premium licence isn't active the
 * Dashboard page still renders, but every other page falls through to the
 * shared upsell card from {@see FeatureGate::render_upgrade_card()}.
 *
 * @package BoatBookingCore\ChannelManager\Admin
 */

namespace BoatBookingCore\ChannelManager\Admin;

use BoatBookingCore\ChannelManager\FeatureGate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Menu {

	const SLUG_DASHBOARD = 'bbc-channel-manager';
	const SLUG_CHANNELS  = 'bbc-channel-manager-channels';
	const SLUG_LOGS      = 'bbc-channel-manager-logs';
	const SLUG_SETTINGS  = 'bbc-channel-manager-settings';

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 12 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_bbc_cm_save_settings',  array( SettingsPage::class, 'handle_save' ) );
		add_action( 'admin_post_bbc_cm_force_sync',     array( ChannelsPage::class, 'handle_force_sync' ) );
		add_action( 'admin_post_bbc_cm_reconcile',      array( ChannelsPage::class, 'handle_reconcile' ) );
		add_action( 'admin_post_bbc_cm_reset_circuit',  array( ChannelsPage::class, 'handle_reset_circuit' ) );
	}

	public static function add_menu() {
		$cap = 'manage_options';

		add_menu_page(
			__( 'Channel Manager', 'boat-booking-core' ),
			__( 'Channel Manager', 'boat-booking-core' ),
			$cap,
			self::SLUG_DASHBOARD,
			array( DashboardPage::class, 'render' ),
			'dashicons-networking',
			7
		);

		add_submenu_page( self::SLUG_DASHBOARD, __( 'Dashboard', 'boat-booking-core' ),         __( 'Dashboard', 'boat-booking-core' ),        $cap, self::SLUG_DASHBOARD, array( DashboardPage::class, 'render' ) );
		add_submenu_page( self::SLUG_DASHBOARD, __( 'Connected Channels', 'boat-booking-core' ), __( 'Connected Channels', 'boat-booking-core' ), $cap, self::SLUG_CHANNELS,  array( ChannelsPage::class,  'render' ) );
		add_submenu_page( self::SLUG_DASHBOARD, __( 'Sync Logs', 'boat-booking-core' ),         __( 'Sync Logs', 'boat-booking-core' ),        $cap, self::SLUG_LOGS,      array( LogsPage::class,      'render' ) );
		add_submenu_page( self::SLUG_DASHBOARD, __( 'Settings', 'boat-booking-core' ),         __( 'Settings', 'boat-booking-core' ),         $cap, self::SLUG_SETTINGS,  array( SettingsPage::class,  'render' ) );
	}

	public static function enqueue_assets( $hook ) {
		if ( strpos( (string) $hook, self::SLUG_DASHBOARD ) === false ) {
			// Also enqueue on the boat edit screen (for the per-boat metabox).
			$screen = get_current_screen();
			if ( ! $screen || $screen->post_type !== 'boat' ) {
				return;
			}
		}
		// Inter — the plugin's admin typeface (same family loaded on the boat
		// editor). Loaded as a dependency so the stylesheet can rely on it.
		wp_enqueue_style(
			'bbc-cm-inter',
			'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);
		wp_enqueue_style(
			'bbc-cm-admin',
			BOAT_BOOKING_CORE_URL . 'admin/css/channel-manager.css',
			array( 'bbc-cm-inter' ),
			BOAT_BOOKING_CORE_VERSION
		);
	}

	/** Shared header for every CM page. */
	public static function page_header( $title, $subtitle = '' ) {
		?>
		<div class="bbc-cm-page">
			<header class="bbc-cm-page__header">
				<div class="bbc-cm-page__brand">
					<span class="bbc-cm-page__logo" aria-hidden="true">⚓</span>
					<div>
						<h1 class="bbc-cm-page__title"><?php echo esc_html( $title ); ?></h1>
						<?php if ( $subtitle ) : ?>
							<p class="bbc-cm-page__subtitle"><?php echo esc_html( $subtitle ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<nav class="bbc-cm-page__nav">
					<?php
					$tabs = array(
						self::SLUG_DASHBOARD => __( 'Dashboard', 'boat-booking-core' ),
						self::SLUG_CHANNELS  => __( 'Channels', 'boat-booking-core' ),
						self::SLUG_LOGS      => __( 'Sync Logs', 'boat-booking-core' ),
						self::SLUG_SETTINGS  => __( 'Settings', 'boat-booking-core' ),
					);
					/**
					 * Filter the Channel Manager header tabs so subsystems
					 * (e.g. Calendar Sync) can register their own pages.
					 *
					 * @param array $tabs slug => label
					 */
					$tabs = apply_filters( 'bbc_cm_nav_tabs', $tabs );
					$current = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
					foreach ( $tabs as $slug => $label ) {
						$active = $current === $slug ? ' is-active' : '';
						printf(
							'<a class="bbc-cm-page__tab%s" href="%s">%s</a>',
							esc_attr( $active ),
							esc_url( admin_url( 'admin.php?page=' . $slug ) ),
							esc_html( $label )
						);
					}
					?>
				</nav>
			</header>
		<?php
	}

	public static function page_footer() {
		echo '</div>';
	}

	/**
	 * Premium gate. Call as the first line of a page render. Returns true
	 * when the licence is active; false (with upsell rendered) otherwise.
	 */
	public static function guard_or_upsell() {
		if ( FeatureGate::is_active() ) {
			return true;
		}
		FeatureGate::render_upgrade_card();
		self::page_footer();
		return false;
	}
}

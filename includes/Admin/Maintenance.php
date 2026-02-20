<?php

namespace BoatBookingCore\Admin;

/**
 * Maintenance and Health Check Utility
 */
class Maintenance
{

    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_maintenance_menu'));
    }

    public function add_maintenance_menu()
    {
        add_submenu_page(
            'boat-booking-core',
            __('Database Maintenance', 'boat-booking-core'),
            __('Maintenance', 'boat-booking-core'),
            'manage_options',
            'bbc-maintenance',
            array($this, 'render_maintenance_page')
        );
    }

    public function render_maintenance_page()
    {
        global $wpdb;
        $prefix = $wpdb->prefix;

        // Detect database type
        $is_sqlite = ($wpdb->dbh && get_class($wpdb->dbh) === 'SQLite3') ||
            (defined('DB_ENGINE') && DB_ENGINE === 'sqlite') ||
            strpos(strtolower(get_class($wpdb)), 'sqlite') !== false;

        $tables = array(
            $prefix . 'bbc_bookings' => __('Bookings Table', 'boat-booking-core'),
            $prefix . 'bbc_availability' => __('Availability Table', 'boat-booking-core'),
            $prefix . 'bbc_reviews' => __('Reviews Table', 'boat-booking-core'),
        );

        $missing_tables = array();
        foreach ($tables as $table => $name) {
            if (!$this->table_exists($wpdb, $table, $is_sqlite)) {
                $missing_tables[] = $table;
            }
        }

        // Handle repair
        if (isset($_POST['bbc_repair_database']) && check_admin_referer('bbc_repair_nonce')) {
            if (method_exists('\BoatBookingCore\Core\Activator', 'check_tables')) {
                \BoatBookingCore\Core\Activator::check_tables();
                echo '<div class="notice notice-success"><p>' . __('Database repair attempt completed.', 'boat-booking-core') . '</p></div>';
                // Refresh missing tables list
                $missing_tables = array();
                foreach ($tables as $table => $name) {
                    if (!$this->table_exists($wpdb, $table, $is_sqlite)) {
                        $missing_tables[] = $table;
                    }
                }
            }
        }

        ?>
        <div class="wrap">
            <h1>
                <?php _e('Boat Booking Core Maintenance', 'boat-booking-core'); ?>
            </h1>

            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2>
                    <?php _e('System Status', 'boat-booking-core'); ?>
                </h2>
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th>
                                <?php _e('Component', 'boat-booking-core'); ?>
                            </th>
                            <th>
                                <?php _e('Status', 'boat-booking-core'); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>
                                    <?php _e('Database Connection', 'boat-booking-core'); ?>
                                </strong></td>
                            <td><span style="color: green;">✅
                                    <?php _e('Connected', 'boat-booking-core'); ?> (
                                    <?php echo $is_sqlite ? 'SQLite' : 'MySQL'; ?>)
                                </span></td>
                        </tr>
                        <?php foreach ($tables as $table => $name): ?>
                            <tr>
                                <td>
                                    <?php echo esc_html($name); ?> (<code><?php echo esc_html($table); ?></code>)
                                </td>
                                <td>
                                    <?php if (!$this->table_exists($wpdb, $table, $is_sqlite)): ?>
                                        <span style="color: red;">❌
                                            <?php _e('Missing', 'boat-booking-core'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: green;">✅
                                            <?php _e('OK', 'boat-booking-core'); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if (!empty($missing_tables)): ?>
                    <div style="margin-top: 20px;">
                        <p class="description">
                            <?php _e('One or more database tables are missing. This can cause the plugin to malfunction.', 'boat-booking-core'); ?>
                        </p>
                        <form method="post">
                            <?php wp_nonce_field('bbc_repair_nonce'); ?>
                            <input type="hidden" name="bbc_repair_database" value="1">
                            <?php submit_button(__('Repair Database Tables', 'boat-booking-core'), 'primary'); ?>
                        </form>
                    </div>
                <?php else: ?>
                    <div style="margin-top: 20px;">
                        <p style="color: green; font-weight: 600;">✨
                            <?php _e('All database tables are present and verified.', 'boat-booking-core'); ?>
                        </p>
                        <form method="post">
                            <?php wp_nonce_field('bbc_repair_nonce'); ?>
                            <input type="hidden" name="bbc_repair_database" value="1">
                            <?php submit_button(__('Force Recheck / Recreate Tables', 'boat-booking-core'), 'secondary'); ?>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function table_exists($wpdb, $table, $is_sqlite)
    {
        if ($is_sqlite) {
            $result = $wpdb->get_var($wpdb->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name=%s", $table));
        } else {
            $result = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
        }
        return $result === $table;
    }
}

<?php

namespace BoatBookingCore\Admin;

/**
 * Global Add-ons Admin
 *
 * Provides a centralized admin page to manage all add-on categories and items.
 * Add-ons are stored in the `bbc_global_addons` WordPress option.
 * Individual boats then select which add-ons apply via checkboxes on their edit page.
 */
class GlobalAddonsAdmin {

	public function __construct() {
		add_action( 'admin_post_bbc_save_global_addons', array( $this, 'handle_save' ) );
		add_action( 'admin_menu', array( $this, 'register_submenu' ) );
	}

	public function register_submenu() {
		add_submenu_page(
			'boat-booking-core',
			__( 'Add-ons', 'boat-booking-core' ),
			__( 'Add-ons', 'boat-booking-core' ),
			'manage_options',
			'bbc-global-addons',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the Global Add-ons admin page.
	 */
	public function render_page() {
		$addons = get_option( 'bbc_global_addons', array() );
		$saved  = isset( $_GET['saved'] ) && $_GET['saved'] === '1';
		?>
		<div class="wrap bbc-global-addons-wrap">
			<h1><?php _e( 'Global Add-ons', 'boat-booking-core' ); ?></h1>
			<p class="description"><?php _e( 'Manage all add-on categories and items here. Then open any boat and tick which add-ons apply to it.', 'boat-booking-core' ); ?></p>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php _e( 'Add-ons saved successfully.', 'boat-booking-core' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bbc-global-addons-form">
				<input type="hidden" name="action" value="bbc_save_global_addons">
				<?php wp_nonce_field( 'bbc_save_global_addons', 'bbc_global_addons_nonce' ); ?>

				<div id="bbc-global-addons-list">
					<?php foreach ( $addons as $cat_index => $cat ) : ?>
						<?php $this->render_category( $cat_index, $cat ); ?>
					<?php endforeach; ?>
				</div>

				<button type="button" id="bbc-add-category" class="button button-secondary" style="margin-top:16px;">
					+ <?php _e( 'Add Category', 'boat-booking-core' ); ?>
				</button>

				<p class="submit" style="margin-top:20px;">
					<?php submit_button( __( 'Save Add-ons', 'boat-booking-core' ), 'primary', 'submit', false ); ?>
				</p>
			</form>
		</div>

		<style>
		.bbc-global-addons-wrap { max-width: 900px; }
		.bbc-cat-block { background: #fff; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 20px; padding: 16px 20px; }
		.bbc-cat-header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
		.bbc-cat-header input[type="text"] { flex: 1; font-size: 15px; font-weight: 600; padding: 6px 10px; }
		.bbc-cat-remove { color: #b00; cursor: pointer; background: none; border: none; font-size: 13px; text-decoration: underline; }
		.bbc-items-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
		.bbc-items-table th { background: #f5f5f5; padding: 8px 10px; text-align: left; font-size: 12px; font-weight: 600; text-transform: uppercase; color: #555; border-bottom: 1px solid #ddd; }
		.bbc-items-table td { padding: 8px 10px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
		.bbc-items-table input[type="text"],
		.bbc-items-table input[type="number"],
		.bbc-items-table select { width: 100%; padding: 5px 7px; }
		.bbc-item-remove { color: #b00; cursor: pointer; background: none; border: none; font-size: 18px; line-height: 1; }
		.bbc-add-item-btn { margin-top: 6px; }
		</style>

		<script>
		(function($){
			var catTemplate = function(catIdx) {
				var catId = 'cat_' + Date.now() + '_' + Math.random().toString(36).substr(2,5);
				return '<div class="bbc-cat-block" data-cat-idx="' + catIdx + '">' +
					'<div class="bbc-cat-header">' +
						'<input type="text" name="bbc_addons[' + catIdx + '][category]" placeholder="<?php echo esc_js( __( 'Category name e.g. Water Activities', 'boat-booking-core' ) ); ?>" />' +
						'<input type="hidden" name="bbc_addons[' + catIdx + '][id]" value="' + catId + '" />' +
						'<button type="button" class="bbc-cat-remove"><?php echo esc_js( __( 'Remove Category', 'boat-booking-core' ) ); ?></button>' +
					'</div>' +
					'<table class="bbc-items-table">' +
						'<thead><tr>' +
							'<th><?php echo esc_js( __( 'Name', 'boat-booking-core' ) ); ?></th>' +
							'<th><?php echo esc_js( __( 'Description', 'boat-booking-core' ) ); ?></th>' +
							'<th style="width:90px"><?php echo esc_js( __( 'Price ($)', 'boat-booking-core' ) ); ?></th>' +
							'<th style="width:130px"><?php echo esc_js( __( 'Price Type', 'boat-booking-core' ) ); ?></th>' +
							'<th style="width:140px"><?php echo esc_js( __( 'Payment Mode', 'boat-booking-core' ) ); ?></th>' +
							'<th style="width:30px"></th>' +
						'</tr></thead>' +
						'<tbody class="bbc-items-body"></tbody>' +
					'</table>' +
					'<button type="button" class="button bbc-add-item-btn">+ <?php echo esc_js( __( 'Add Item', 'boat-booking-core' ) ); ?></button>' +
				'</div>';
			};

			var itemTemplate = function(catIdx, itemIdx) {
				var itemId = 'item_' + Date.now() + '_' + Math.random().toString(36).substr(2,5);
				var base = 'bbc_addons[' + catIdx + '][items][' + itemIdx + ']';
				return '<tr>' +
					'<td><input type="text" name="' + base + '[name]" placeholder="<?php echo esc_js( __( 'Item name', 'boat-booking-core' ) ); ?>" /></td>' +
					'<td><input type="text" name="' + base + '[description]" placeholder="<?php echo esc_js( __( 'Optional description', 'boat-booking-core' ) ); ?>" /></td>' +
					'<td><input type="number" name="' + base + '[price]" value="0" min="0" step="0.01" /></td>' +
					'<td><select name="' + base + '[price_type]">' +
						'<option value="fixed"><?php echo esc_js( __( 'Fixed', 'boat-booking-core' ) ); ?></option>' +
						'<option value="per_person"><?php echo esc_js( __( 'Per Person', 'boat-booking-core' ) ); ?></option>' +
						'<option value="per_hour"><?php echo esc_js( __( 'Per Hour', 'boat-booking-core' ) ); ?></option>' +
						'<option value="per_day"><?php echo esc_js( __( 'Per Day', 'boat-booking-core' ) ); ?></option>' +
					'</select></td>' +
					'<td><select name="' + base + '[payment_mode]">' +
						'<option value="with_booking"><?php echo esc_js( __( 'With Booking', 'boat-booking-core' ) ); ?></option>' +
						'<option value="before_booking"><?php echo esc_js( __( 'Before Booking', 'boat-booking-core' ) ); ?></option>' +
						'<option value="after_booking"><?php echo esc_js( __( 'After Booking', 'boat-booking-core' ) ); ?></option>' +
					'</select></td>' +
					'<input type="hidden" name="' + base + '[id]" value="' + itemId + '" />' +
					'<td><button type="button" class="bbc-item-remove" title="Remove">&times;</button></td>' +
				'</tr>';
			};

			var catCount = $('#bbc-global-addons-list .bbc-cat-block').length;

			// Add category
			$('#bbc-add-category').on('click', function() {
				$('#bbc-global-addons-list').append(catTemplate(catCount));
				catCount++;
			});

			// Remove category
			$(document).on('click', '.bbc-cat-remove', function() {
				$(this).closest('.bbc-cat-block').remove();
			});

			// Add item
			$(document).on('click', '.bbc-add-item-btn', function() {
				var $cat = $(this).closest('.bbc-cat-block');
				var catIdx = $cat.data('cat-idx');
				var itemCount = $cat.find('.bbc-items-body tr').length;
				$cat.find('.bbc-items-body').append(itemTemplate(catIdx, itemCount));
			});

			// Remove item
			$(document).on('click', '.bbc-item-remove', function() {
				$(this).closest('tr').remove();
			});
		})(jQuery);
		</script>
		<?php
	}

	/**
	 * Render a single category block (for existing categories on page load).
	 */
	private function render_category( $cat_index, $cat ) {
		$cat_id    = isset( $cat['id'] ) ? $cat['id'] : uniqid( 'cat_' );
		$cat_name  = isset( $cat['category'] ) ? $cat['category'] : '';
		$items     = isset( $cat['items'] ) ? $cat['items'] : array();
		?>
		<div class="bbc-cat-block" data-cat-idx="<?php echo esc_attr( $cat_index ); ?>">
			<div class="bbc-cat-header">
				<input type="text"
					name="bbc_addons[<?php echo esc_attr( $cat_index ); ?>][category]"
					value="<?php echo esc_attr( $cat_name ); ?>"
					placeholder="<?php esc_attr_e( 'Category name', 'boat-booking-core' ); ?>" />
				<input type="hidden"
					name="bbc_addons[<?php echo esc_attr( $cat_index ); ?>][id]"
					value="<?php echo esc_attr( $cat_id ); ?>" />
				<button type="button" class="bbc-cat-remove"><?php _e( 'Remove Category', 'boat-booking-core' ); ?></button>
			</div>

			<table class="bbc-items-table">
				<thead>
					<tr>
						<th><?php _e( 'Name', 'boat-booking-core' ); ?></th>
						<th><?php _e( 'Description', 'boat-booking-core' ); ?></th>
						<th style="width:90px"><?php _e( 'Price ($)', 'boat-booking-core' ); ?></th>
						<th style="width:130px"><?php _e( 'Price Type', 'boat-booking-core' ); ?></th>
						<th style="width:140px"><?php _e( 'Payment Mode', 'boat-booking-core' ); ?></th>
						<th style="width:30px"></th>
					</tr>
				</thead>
				<tbody class="bbc-items-body">
					<?php foreach ( $items as $item_index => $item ) : ?>
						<?php $this->render_item_row( $cat_index, $item_index, $item ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>

			<button type="button" class="button bbc-add-item-btn">+ <?php _e( 'Add Item', 'boat-booking-core' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Render a single item row.
	 */
	private function render_item_row( $cat_index, $item_index, $item ) {
		$base         = "bbc_addons[{$cat_index}][items][{$item_index}]";
		$item_id      = isset( $item['id'] ) ? $item['id'] : uniqid( 'item_' );
		$name         = isset( $item['name'] ) ? $item['name'] : '';
		$description  = isset( $item['description'] ) ? $item['description'] : '';
		$price        = isset( $item['price'] ) ? floatval( $item['price'] ) : 0;
		$price_type   = isset( $item['price_type'] ) ? $item['price_type'] : 'fixed';
		$payment_mode = isset( $item['payment_mode'] ) ? $item['payment_mode'] : 'with_booking';

		$price_types   = array( 'fixed' => 'Fixed', 'per_person' => 'Per Person', 'per_hour' => 'Per Hour', 'per_day' => 'Per Day' );
		$payment_modes = array( 'with_booking' => 'With Booking', 'before_booking' => 'Before Booking', 'after_booking' => 'After Booking' );
		?>
		<tr>
			<td><input type="text" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'Item name', 'boat-booking-core' ); ?>" /></td>
			<td><input type="text" name="<?php echo esc_attr( $base ); ?>[description]" value="<?php echo esc_attr( $description ); ?>" placeholder="<?php esc_attr_e( 'Optional', 'boat-booking-core' ); ?>" /></td>
			<td><input type="number" name="<?php echo esc_attr( $base ); ?>[price]" value="<?php echo esc_attr( $price ); ?>" min="0" step="0.01" /></td>
			<td>
				<select name="<?php echo esc_attr( $base ); ?>[price_type]">
					<?php foreach ( $price_types as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $price_type, $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td>
				<select name="<?php echo esc_attr( $base ); ?>[payment_mode]">
					<?php foreach ( $payment_modes as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $payment_mode, $val ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<input type="hidden" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( $item_id ); ?>" />
			<td><button type="button" class="bbc-item-remove" title="<?php esc_attr_e( 'Remove', 'boat-booking-core' ); ?>">&times;</button></td>
		</tr>
		<?php
	}

	/**
	 * Handle form submission — save global add-ons to the option.
	 */
	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Permission denied.', 'boat-booking-core' ) );
		}
		check_admin_referer( 'bbc_save_global_addons', 'bbc_global_addons_nonce' );

		$raw    = isset( $_POST['bbc_addons'] ) ? $_POST['bbc_addons'] : array();
		$addons = array();

		foreach ( $raw as $cat ) {
			$cat_name = isset( $cat['category'] ) ? sanitize_text_field( $cat['category'] ) : '';
			$cat_id   = isset( $cat['id'] ) ? sanitize_key( $cat['id'] ) : uniqid( 'cat_' );
			if ( empty( $cat_name ) ) continue;

			$items = array();
			if ( ! empty( $cat['items'] ) && is_array( $cat['items'] ) ) {
				foreach ( $cat['items'] as $item ) {
					$item_name = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
					if ( empty( $item_name ) ) continue;

					$items[] = array(
						'id'           => isset( $item['id'] ) ? sanitize_key( $item['id'] ) : uniqid( 'item_' ),
						'name'         => $item_name,
						'description'  => isset( $item['description'] ) ? sanitize_text_field( $item['description'] ) : '',
						'price'        => isset( $item['price'] ) ? floatval( $item['price'] ) : 0,
						'price_type'   => isset( $item['price_type'] ) ? sanitize_key( $item['price_type'] ) : 'fixed',
						'payment_mode' => isset( $item['payment_mode'] ) ? sanitize_key( $item['payment_mode'] ) : 'with_booking',
					);
				}
			}

			$addons[] = array(
				'id'       => $cat_id,
				'category' => $cat_name,
				'items'    => $items,
			);
		}

		update_option( 'bbc_global_addons', $addons );

		wp_redirect( admin_url( 'admin.php?page=bbc-global-addons&saved=1' ) );
		exit;
	}
}

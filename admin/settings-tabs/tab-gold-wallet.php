<?php
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selection of which gold wallet type to show in the edit form; no data is written or changed here.
$goldash_edit_id = isset($_GET['edit']) ? absint(wp_unslash($_GET['edit'])) : 0;
$goldash_edit_type = $goldash_edit_id ? Goldash_Gold_Wallet::get_type($goldash_edit_id) : null;
$goldash_types = Goldash_Gold_Wallet::get_types();

$goldash_products = function_exists('wc_get_products') ? wc_get_products(['limit' => 200, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']) : [];
?>
<h2><?php echo $goldash_edit_type ? esc_html__('Edit Gold Wallet Type', 'golden-dashboard') : esc_html__('Add New Type', 'golden-dashboard'); ?></h2>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('goldash_save_gold_type', 'goldash_gold_type_nonce'); ?>
    <input type="hidden" name="action" value="goldash_save_gold_type">
    <input type="hidden" name="id" value="<?php echo esc_attr($goldash_edit_id); ?>">

    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Name', 'golden-dashboard'); ?></th>
            <td><input type="text" name="name" class="regular-text" required value="<?php echo esc_attr($goldash_edit_type->name ?? ''); ?>" placeholder="<?php echo esc_attr__('e.g. 18-karat gold', 'golden-dashboard'); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Unit of measurement', 'golden-dashboard'); ?></th>
            <td><input type="text" name="unit_label" class="small-text" value="<?php echo esc_attr($goldash_edit_type->unit_label ?? __('gram', 'golden-dashboard')); ?>" placeholder="<?php echo esc_attr__('gram', 'golden-dashboard'); ?>">
                <p class="description"><?php esc_html_e('e.g. "gram" or "mesghal"', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('WooCommerce Price Reference Product', 'golden-dashboard'); ?></th>
            <td>
                <?php if ($goldash_products) : ?>
                    <select name="wc_product_id" required>
                        <option value=""><?php esc_html_e('Select...', 'golden-dashboard'); ?></option>
                        <?php foreach ($goldash_products as $goldash_product) : ?>
                            <option value="<?php echo esc_attr($goldash_product->get_id()); ?>" <?php selected($goldash_edit_type->wc_product_id ?? 0, $goldash_product->get_id()); ?>>
                                <?php echo esc_html($goldash_product->get_name()); ?> (#<?php echo esc_html($goldash_product->get_id()); ?>) - <?php echo wp_kses_post($goldash_product->get_price_html()); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('This product\'s price (updated by a rate-update plugin) is used as the price per unit.', 'golden-dashboard'); ?></p>
                <?php else : ?>
                    <p class="description"><?php esc_html_e('No product found in WooCommerce.', 'golden-dashboard'); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Suggested Amounts', 'golden-dashboard'); ?></th>
            <td>
                <input type="text" name="suggested_amounts" class="regular-text" value="<?php echo esc_attr($goldash_edit_type->suggested_amounts ?? ''); ?>" placeholder="1, 5, 10, 20">
                <p class="description"><?php esc_html_e('Several numbers separated by commas, in the same unit of measurement (e.g. grams)', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Minimum purchase amount', 'golden-dashboard'); ?></th>
            <td><input type="number" name="min_amount" step="0.001" min="0" value="<?php echo esc_attr($goldash_edit_type->min_amount ?? 0); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Maximum purchase amount', 'golden-dashboard'); ?></th>
            <td><input type="number" name="max_amount" step="0.001" min="0" value="<?php echo esc_attr($goldash_edit_type->max_amount ?? 0); ?>">
                <p class="description"><?php esc_html_e('Zero means no limit', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Step increment', 'golden-dashboard'); ?></th>
            <td><input type="number" name="step_amount" step="0.001" min="0.001" value="<?php echo esc_attr($goldash_edit_type->step_amount ?? 0.1); ?>"></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Payment Method', 'golden-dashboard'); ?></th>
            <td>
                <?php $goldash_payment_mode = $goldash_edit_type->payment_mode ?? 'wallet_only'; ?>
                <label>
                    <input type="radio" name="payment_mode" value="wallet_only" <?php checked($goldash_payment_mode, 'wallet_only'); ?>>
                    <?php esc_html_e('Wallet balance only (if the balance is insufficient, show a "please top up" message)', 'golden-dashboard'); ?>
                </label><br>
                <label>
                    <input type="radio" name="payment_mode" value="wallet_or_gateway" <?php checked($goldash_payment_mode, 'wallet_or_gateway'); ?>>
                    <?php esc_html_e('Wallet or direct gateway (if the balance is low, redirect directly to the payment gateway)', 'golden-dashboard'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
            <td>
                <label><input type="radio" name="status" value="active" <?php checked($goldash_edit_type->status ?? 'active', 'active'); ?>> <?php esc_html_e('Active', 'golden-dashboard'); ?></label>
                <label><input type="radio" name="status" value="inactive" <?php checked($goldash_edit_type->status ?? '', 'inactive'); ?>> <?php esc_html_e('Inactive', 'golden-dashboard'); ?></label>
            </td>
        </tr>
    </table>

    <p class="submit">
        <button type="submit" class="button button-primary"><?php echo $goldash_edit_type ? esc_html__('Update', 'golden-dashboard') : esc_html__('Add', 'golden-dashboard'); ?></button>
        <?php if ($goldash_edit_type) : ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-settings&tab=gold-wallet')); ?>" class="button"><?php esc_html_e('Cancel', 'golden-dashboard'); ?></a>
        <?php endif; ?>
    </p>
</form>

<hr>

<h2><?php esc_html_e('Defined Types', 'golden-dashboard'); ?></h2>

<?php if (empty($goldash_types)) : ?>
    <p><?php esc_html_e('No type has been defined yet.', 'golden-dashboard'); ?></p>
<?php else : ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Name', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Unit', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Reference Product', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Live Price', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Payment Method', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                <th><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($goldash_types as $type) :
                $goldash_product = function_exists('wc_get_product') ? wc_get_product($type->wc_product_id) : null;
                $goldash_price = $goldash_product ? (float) $goldash_product->get_price() : 0;
            ?>
                <tr>
                    <td><?php echo esc_html($type->name); ?></td>
                    <td><?php echo esc_html($type->unit_label); ?></td>
                    <td><?php echo $goldash_product ? esc_html($goldash_product->get_name()) . ' (#' . absint($type->wc_product_id) . ')' : esc_html__('Not found', 'golden-dashboard'); ?></td>
                    <td><?php echo $goldash_price ? wp_kses_post(wc_price($goldash_price)) : '-'; ?></td>
                    <td><?php echo $type->payment_mode === 'wallet_or_gateway' ? esc_html__('Wallet or Gateway', 'golden-dashboard') : esc_html__('Wallet only', 'golden-dashboard'); ?></td>
                    <td><?php echo $type->status === 'active' ? '<span style="color:#16a34a;">' . esc_html__('Active', 'golden-dashboard') . '</span>' : '<span style="color:#9ca3af;">' . esc_html__('Inactive', 'golden-dashboard') . '</span>'; ?></td>
                    <td>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-settings&tab=gold-wallet&edit=' . $type->id)); ?>" class="button button-small"><?php esc_html_e('Edit', 'golden-dashboard'); ?></a>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                            <?php wp_nonce_field('goldash_delete_gold_type', 'goldash_delete_gold_type_nonce'); ?>
                            <input type="hidden" name="action" value="goldash_delete_gold_type">
                            <input type="hidden" name="id" value="<?php echo esc_attr($type->id); ?>">
                            <button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e('Delete this type? Users\' balances will remain in the table, but it will no longer be purchasable.', 'golden-dashboard'); ?>');"><?php esc_html_e('Delete', 'golden-dashboard'); ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

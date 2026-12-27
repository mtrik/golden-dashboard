<?php
if (!defined('ABSPATH')) {
    exit;
}

$goldash_fee_percent = get_option('goldash_withdraw_fee_percent', 0);
$goldash_topup_product_id = (int) get_option('goldash_wallet_topup_product_id', 0);
$goldash_topup_min_amount = get_option('goldash_topup_min_amount', 0);
$goldash_topup_max_amount = get_option('goldash_topup_max_amount', 0);
$goldash_currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : '';
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('goldash_save_settings', 'goldash_settings_nonce'); ?>
    <input type="hidden" name="action" value="goldash_save_settings">
    <input type="hidden" name="goldash_settings_tab" value="wallet">

    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Active WooCommerce currency', 'golden-dashboard'); ?></th>
            <td>
                <strong><?php echo esc_html($goldash_currency ?: '-'); ?></strong>
                <p class="description"><?php esc_html_e('This value is informational only and is read from the WooCommerce settings (Store → Settings → General). All amounts throughout the plugin are automatically displayed in this currency.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Withdrawal fee percentage', 'golden-dashboard'); ?></th>
            <td>
                <input type="number" name="goldash_withdraw_fee_percent"
                       value="<?php echo esc_attr($goldash_fee_percent); ?>"
                       step="0.01" min="0" max="100">
                <p class="description"><?php esc_html_e('The percentage deducted from the requested withdrawal amount as a fee.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Minimum top-up amount', 'golden-dashboard'); ?></th>
            <td>
                <input type="number" name="goldash_topup_min_amount" value="<?php echo esc_attr($goldash_topup_min_amount); ?>" min="0" step="1">
                <p class="description"><?php esc_html_e('Based on the plugin\'s storage unit (Toman on Rial-based sites). Zero means no limit. A value set in the Elementor widget, if present, takes precedence over this value.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Maximum top-up amount', 'golden-dashboard'); ?></th>
            <td>
                <input type="number" name="goldash_topup_max_amount" value="<?php echo esc_attr($goldash_topup_max_amount); ?>" min="0" step="1">
                <p class="description"><?php esc_html_e('Based on the plugin\'s storage unit (Toman on Rial-based sites). Zero means no limit. A value set in the Elementor widget, if present, takes precedence over this value.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('WooCommerce Wallet Top-up Product', 'golden-dashboard'); ?></th>
            <td>
                <?php if (function_exists('wc_get_products')) :
                    $goldash_products = wc_get_products(['limit' => 200, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
                ?>
                    <select name="goldash_wallet_topup_product_id">
                        <option value="0" <?php selected($goldash_topup_product_id, 0); ?>><?php esc_html_e('Automatic (created by the plugin itself)', 'golden-dashboard'); ?></option>
                        <?php foreach ($goldash_products as $goldash_product) : ?>
                            <option value="<?php echo esc_attr($goldash_product->get_id()); ?>" <?php selected($goldash_topup_product_id, $goldash_product->get_id()); ?>>
                                <?php echo esc_html($goldash_product->get_name()); ?> (#<?php echo esc_html($goldash_product->get_id()); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($goldash_topup_product_id) : ?>
                        <a href="<?php echo esc_url(get_edit_post_link($goldash_topup_product_id)); ?>" class="button" target="_blank"><?php esc_html_e('Edit Product', 'golden-dashboard'); ?></a>
                    <?php endif; ?>
                    <p class="description"><?php esc_html_e('The WooCommerce product used to record wallet top-up orders. In "Automatic" mode, the plugin creates and manages a hidden product on the first top-up.', 'golden-dashboard'); ?></p>
                <?php else : ?>
                    <p class="description"><?php esc_html_e('WooCommerce is not currently active.', 'golden-dashboard'); ?></p>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Save Settings', 'golden-dashboard')); ?>
</form>

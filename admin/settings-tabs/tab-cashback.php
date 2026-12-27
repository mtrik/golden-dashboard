<?php
if (!defined('ABSPATH')) {
    exit;
}

$goldash_topup_enabled = get_option('goldash_cashback_topup_enabled', '');
$goldash_topup_percent = get_option('goldash_cashback_topup_percent', 0);

$goldash_gold_enabled = get_option('goldash_cashback_gold_enabled', '');
$goldash_gold_percent = get_option('goldash_cashback_gold_percent', 0);

$goldash_order_enabled = get_option('goldash_cashback_order_enabled', '');
$goldash_order_percent = get_option('goldash_cashback_order_percent', 0);
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('goldash_save_cashback_settings', 'goldash_cashback_nonce'); ?>
    <input type="hidden" name="action" value="goldash_save_cashback_settings">

    <h2><?php esc_html_e('Wallet Top-up Cashback', 'golden-dashboard'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Enable', 'golden-dashboard'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="cashback_topup_enabled" value="1" <?php checked($goldash_topup_enabled, '1'); ?>>
                    <?php esc_html_e('After every successful wallet top-up, return a percentage to the user\'s wallet as a bonus', 'golden-dashboard'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Cashback percentage', 'golden-dashboard'); ?></th>
            <td><input type="number" name="cashback_topup_percent" value="<?php echo esc_attr($goldash_topup_percent); ?>" min="0" max="100" step="0.1"> %</td>
        </tr>
    </table>

    <h2><?php esc_html_e('Gold Purchase Cashback', 'golden-dashboard'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Enable', 'golden-dashboard'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="cashback_gold_enabled" value="1" <?php checked($goldash_gold_enabled, '1'); ?>>
                    <?php esc_html_e('After every successful gold/metal purchase, return a percentage of the cash amount to the user\'s wallet', 'golden-dashboard'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Cashback percentage', 'golden-dashboard'); ?></th>
            <td><input type="number" name="cashback_gold_percent" value="<?php echo esc_attr($goldash_gold_percent); ?>" min="0" max="100" step="0.1"> %</td>
        </tr>
    </table>

    <h2><?php esc_html_e('Regular WooCommerce Purchase Cashback', 'golden-dashboard'); ?></h2>
    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Enable', 'golden-dashboard'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="cashback_order_enabled" value="1" <?php checked($goldash_order_enabled, '1'); ?>>
                    <?php esc_html_e('After every successful purchase (any regular completed store order), return a percentage of the order amount to the user\'s wallet', 'golden-dashboard'); ?>
                </label>
                <p class="description"><?php esc_html_e('The plugin\'s own internal orders (wallet top-up, gold purchase) are excluded from this section, as each has its own dedicated cashback.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Cashback percentage', 'golden-dashboard'); ?></th>
            <td><input type="number" name="cashback_order_percent" value="<?php echo esc_attr($goldash_order_percent); ?>" min="0" max="100" step="0.1"> %</td>
        </tr>
    </table>

    <p class="submit">
        <button type="submit" class="button button-primary button-large"><?php esc_html_e('Save Settings', 'golden-dashboard'); ?></button>
    </p>
</form>

<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection; no data is written or changed here.
$goldash_active_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general';
$goldash_tabs = [
    'general'     => __('General', 'golden-dashboard'),
    'wallet'      => __('Wallet', 'golden-dashboard'),
    'gold-wallet' => __('Gold Wallet', 'golden-dashboard'),
    'cashback'    => __('Cashback', 'golden-dashboard'),
    'security'    => __('Security Settings', 'golden-dashboard'),
];
if (!array_key_exists($goldash_active_tab, $goldash_tabs)) {
    $goldash_active_tab = 'general';
}

?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Golden Dashboard Settings', 'golden-dashboard'); ?></h1>

    <?php
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of a status message passed via redirect after an action whose own nonce was already verified; no data is written or changed here.
    if (isset($_GET['goldash_message'])) :
    ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html(sanitize_text_field(wp_unslash($_GET['goldash_message']))); ?></p>
        </div>
    <?php endif; ?>
    <?php // phpcs:enable WordPress.Security.NonceVerification.Recommended ?>

    <h2 class="nav-tab-wrapper">
        <?php foreach ($goldash_tabs as $goldash_tab_key => $goldash_tab_label) : ?>
            <a href="<?php echo esc_url(add_query_arg(['page' => 'gdb-settings', 'tab' => $goldash_tab_key], admin_url('admin.php'))); ?>"
               class="nav-tab <?php echo ($goldash_active_tab === $goldash_tab_key) ? 'nav-tab-active' : ''; ?>">
                <?php echo esc_html($goldash_tab_label); ?>
            </a>
        <?php endforeach; ?>
    </h2>

    <div class="gdb-settings-tab-content" style="margin-top: 20px;">
        <?php
        $goldash_tab_file = GOLDASH_PATH . 'admin/settings-tabs/tab-' . $goldash_active_tab . '.php';
        if (file_exists($goldash_tab_file)) {
            include $goldash_tab_file;
        }
        ?>
    </div>
</div>

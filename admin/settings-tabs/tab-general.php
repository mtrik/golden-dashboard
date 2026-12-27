<?php
if (!defined('ABSPATH')) {
    exit;
}

$goldash_enable_admin_email = get_option('goldash_enable_admin_email', 'yes');
$goldash_enable_user_email = get_option('goldash_enable_user_email', 'yes');
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('goldash_save_settings', 'goldash_settings_nonce'); ?>
    <input type="hidden" name="action" value="goldash_save_settings">
    <input type="hidden" name="goldash_settings_tab" value="general">

    <table class="form-table">
        <tr>
            <th scope="row"><?php esc_html_e('Send email to admin', 'golden-dashboard'); ?></th>
            <td>
                <label><input type="radio" name="goldash_enable_admin_email" value="yes" <?php checked($goldash_enable_admin_email, 'yes'); ?>> <?php esc_html_e('Active', 'golden-dashboard'); ?></label>
                <label><input type="radio" name="goldash_enable_admin_email" value="no" <?php checked($goldash_enable_admin_email, 'no'); ?>> <?php esc_html_e('Inactive', 'golden-dashboard'); ?></label>
                <p class="description"><?php esc_html_e('If enabled, an email is sent to the site admin when a withdrawal request is submitted.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Send email to user', 'golden-dashboard'); ?></th>
            <td>
                <label><input type="radio" name="goldash_enable_user_email" value="yes" <?php checked($goldash_enable_user_email, 'yes'); ?>> <?php esc_html_e('Active', 'golden-dashboard'); ?></label>
                <label><input type="radio" name="goldash_enable_user_email" value="no" <?php checked($goldash_enable_user_email, 'no'); ?>> <?php esc_html_e('Inactive', 'golden-dashboard'); ?></label>
                <p class="description"><?php esc_html_e('If enabled, an email is sent to the user when their withdrawal request is approved or rejected.', 'golden-dashboard'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Remove tables on plugin uninstall', 'golden-dashboard'); ?></th>
            <td>
                <label>
                    <input type="checkbox" name="goldash_uninstall_delete_tables" value="1" <?php checked(get_option('goldash_uninstall_delete_tables', false), true); ?>>
                    <?php esc_html_e('If enabled, all tables and settings related to the wallet are removed when the plugin is uninstalled.', 'golden-dashboard'); ?>
                </label>
            </td>
        </tr>
    </table>

    <?php submit_button(__('Save Settings', 'golden-dashboard')); ?>
</form>

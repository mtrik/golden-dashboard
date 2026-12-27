<?php
if (!defined('ABSPATH')) {
    exit;
}

$goldash_rate_limit_enabled          = get_option('goldash_security_rate_limit_enabled', '');
$goldash_rate_limit_window           = get_option('goldash_security_rate_limit_window', 60);
$goldash_rate_limit_max_attempts     = get_option('goldash_security_rate_limit_max_attempts', 5);
$goldash_rate_limit_block_duration   = get_option('goldash_security_rate_limit_block_duration', 300);
$goldash_suspicious_amount_threshold = get_option('goldash_security_suspicious_amount_threshold', 0);
$goldash_require_verification_above  = get_option('goldash_security_require_verification_above', 0);
$goldash_alert_admin_on_suspicious    = get_option('goldash_security_alert_admin_on_suspicious', '1');
$goldash_max_daily_transactions       = get_option('goldash_security_max_daily_transactions', 0);
$goldash_max_transaction_amount       = get_option('goldash_security_max_transaction_amount', 0);
$goldash_log_all_transactions         = get_option('goldash_security_log_all_transactions', '1');
$goldash_ip_header                    = get_option('goldash_security_ip_header', '');
?>
<div class="gdb-security-settings">
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('goldash_save_security_settings', 'goldash_security_nonce'); ?>
        <input type="hidden" name="action" value="goldash_save_security_settings">

        <h2><?php esc_html_e('Security Settings', 'golden-dashboard'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row" colspan="2"><h3 style="margin:0;"><?php esc_html_e('Visitor IP Detection', 'golden-dashboard'); ?></h3></th>
            </tr>
            <tr>
                <th scope="row"><label for="ip_header"><?php esc_html_e('IP header', 'golden-dashboard'); ?></label></th>
                <td>
                    <select name="ip_header" id="ip_header">
                        <option value="" <?php selected($goldash_ip_header, ''); ?>><?php esc_html_e('Direct connection address (REMOTE_ADDR) only - default', 'golden-dashboard'); ?></option>
                        <option value="HTTP_CF_CONNECTING_IP" <?php selected($goldash_ip_header, 'HTTP_CF_CONNECTING_IP'); ?>>Cloudflare (CF-Connecting-IP)</option>
                        <option value="HTTP_X_FORWARDED_FOR" <?php selected($goldash_ip_header, 'HTTP_X_FORWARDED_FOR'); ?>>X-Forwarded-For</option>
                        <option value="HTTP_X_REAL_IP" <?php selected($goldash_ip_header, 'HTTP_X_REAL_IP'); ?>>X-Real-IP</option>
                    </select>
                    <p class="description"><?php esc_html_e('If your site is behind a proxy or CDN (such as Cloudflare or ArvanCloud), all visitors may appear to have the same IP address. Only choose an option here if you are sure that only your proxy sets that header; otherwise a visitor can spoof their IP address.', 'golden-dashboard'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row" colspan="2"><h3 style="margin:0;"><?php esc_html_e('Request Rate Limiting', 'golden-dashboard'); ?></h3></th>
            </tr>
            <tr>
                <th scope="row"><label for="rate_limit_enabled"><?php esc_html_e('Enable rate limiting', 'golden-dashboard'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" name="rate_limit_enabled" id="rate_limit_enabled" value="1" <?php checked($goldash_rate_limit_enabled, '1'); ?>>
                        <?php esc_html_e('Limit the number of user requests', 'golden-dashboard'); ?>
                    </label>
                    <p class="description"><?php esc_html_e('Prevent brute-force attacks and excessive use', 'golden-dashboard'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rate_limit_window"><?php esc_html_e('Time window (seconds)', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="rate_limit_window" id="rate_limit_window" value="<?php echo esc_attr($goldash_rate_limit_window); ?>" min="1" class="small-text">
                    <p class="description"><?php esc_html_e('Time window for counting attempts (suggested: 60 seconds)', 'golden-dashboard'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rate_limit_max_attempts"><?php esc_html_e('Maximum attempts', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="rate_limit_max_attempts" id="rate_limit_max_attempts" value="<?php echo esc_attr($goldash_rate_limit_max_attempts); ?>" min="1" class="small-text">
                    <p class="description"><?php esc_html_e('Maximum number of attempts within the time window (suggested: 5)', 'golden-dashboard'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="rate_limit_block_duration"><?php esc_html_e('Block duration (seconds)', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="rate_limit_block_duration" id="rate_limit_block_duration" value="<?php echo esc_attr($goldash_rate_limit_block_duration); ?>" min="1" class="small-text">
                    <p class="description"><?php esc_html_e('How long to block after exceeding attempts (suggested: 300 seconds = 5 minutes)', 'golden-dashboard'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row" colspan="2"><h3 style="margin:20px 0 0 0;"><?php esc_html_e('Detect Suspicious Transactions', 'golden-dashboard'); ?></h3></th>
            </tr>
            <tr>
                <th scope="row"><label for="suspicious_amount_threshold"><?php esc_html_e('Suspicious amount threshold', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="suspicious_amount_threshold" id="suspicious_amount_threshold" value="<?php echo esc_attr($goldash_suspicious_amount_threshold); ?>" min="0" step="10000" class="regular-text">
                    <p class="description">
                        <?php esc_html_e('Transactions above this amount are flagged as suspicious. Zero means disabled.', 'golden-dashboard'); ?>
                        <?php if ($goldash_suspicious_amount_threshold > 0) : ?>
                            <br><?php
                            /* translators: %s: formatted amount */
                            echo wp_kses_post(sprintf(__('Current display equivalent: %s', 'golden-dashboard'), goldash_price($goldash_suspicious_amount_threshold)));
                            ?>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="require_verification_above"><?php esc_html_e('Require confirmation for amounts above', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="require_verification_above" id="require_verification_above" value="<?php echo esc_attr($goldash_require_verification_above); ?>" min="0" step="10000" class="regular-text">
                    <p class="description">
                        <?php esc_html_e('Transactions above this amount are flagged as "needs admin review" (they can be viewed in the security log). Zero means disabled.', 'golden-dashboard'); ?>
                        <?php if ($goldash_require_verification_above > 0) : ?>
                            <br><?php
                            /* translators: %s: formatted amount */
                            echo wp_kses_post(sprintf(__('Current display equivalent: %s', 'golden-dashboard'), goldash_price($goldash_require_verification_above)));
                            ?>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="alert_admin_on_suspicious"><?php esc_html_e('Notify Admin', 'golden-dashboard'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" name="alert_admin_on_suspicious" id="alert_admin_on_suspicious" value="1" <?php checked($goldash_alert_admin_on_suspicious, '1'); ?>>
                        <?php esc_html_e('Send an email to the admin when suspicious activity is detected', 'golden-dashboard'); ?>
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row" colspan="2"><h3 style="margin:20px 0 0 0;"><?php esc_html_e('Transaction Limits', 'golden-dashboard'); ?></h3></th>
            </tr>
            <tr>
                <th scope="row"><label for="max_daily_transactions"><?php esc_html_e('Maximum daily transactions', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="max_daily_transactions" id="max_daily_transactions" value="<?php echo esc_attr($goldash_max_daily_transactions); ?>" min="0" class="small-text">
                    <p class="description"><?php esc_html_e('The maximum number of transactions (top-up or withdrawal) per day per user. Zero means no limit.', 'golden-dashboard'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="max_transaction_amount"><?php esc_html_e('Maximum transaction amount', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="number" name="max_transaction_amount" id="max_transaction_amount" value="<?php echo esc_attr($goldash_max_transaction_amount); ?>" min="0" step="10000" class="regular-text">
                    <p class="description">
                        <?php esc_html_e('The maximum allowed amount for each top-up or withdrawal transaction. Zero means no limit.', 'golden-dashboard'); ?>
                        <?php if ($goldash_max_transaction_amount > 0) : ?>
                            <br><?php
                            /* translators: %s: formatted amount */
                            echo wp_kses_post(sprintf(__('Current display equivalent: %s', 'golden-dashboard'), goldash_price($goldash_max_transaction_amount)));
                            ?>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row" colspan="2"><h3 style="margin:20px 0 0 0;"><?php esc_html_e('Logging', 'golden-dashboard'); ?></h3></th>
            </tr>
            <tr>
                <th scope="row"><label for="log_all_transactions"><?php esc_html_e('Log All Transactions', 'golden-dashboard'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" name="log_all_transactions" id="log_all_transactions" value="1" <?php checked($goldash_log_all_transactions, '1'); ?>>
                        <?php esc_html_e('Record all transactions in the security log (even normal ones)', 'golden-dashboard'); ?>
                    </label>
                    <p class="description"><?php esc_html_e('Note: enabling this option increases database size. Genuinely security-related events (blocking, suspicious transactions, etc.) are always logged regardless of this setting.', 'golden-dashboard'); ?></p>
                </td>
            </tr>
        </table>

        <p class="submit">
            <button type="submit" class="button button-primary button-large"><?php esc_html_e('Save Settings', 'golden-dashboard'); ?></button>
        </p>
    </form>
</div>

<div class="gdb-blocked-ips" style="margin-top:40px;">
    <h2><?php esc_html_e('Manage Blocked IPs', 'golden-dashboard'); ?></h2>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom:20px;">
        <?php wp_nonce_field('goldash_block_ip', 'goldash_block_ip_nonce'); ?>
        <input type="hidden" name="action" value="goldash_block_ip">
        <table class="form-table">
            <tr>
                <th scope="row"><label for="ip_address"><?php esc_html_e('Block an IP', 'golden-dashboard'); ?></label></th>
                <td>
                    <input type="text" name="ip_address" id="ip_address" class="regular-text" placeholder="192.168.1.1" required>
                    <input type="text" name="reason" class="regular-text" placeholder="<?php esc_attr_e('Reason (optional)', 'golden-dashboard'); ?>">
                    <button type="submit" class="button"><?php esc_html_e('Block', 'golden-dashboard'); ?></button>
                    <p class="description"><?php esc_html_e('Enter the IP address you want to block', 'golden-dashboard'); ?></p>
                </td>
            </tr>
        </table>
    </form>

    <?php
    $goldash_blocked_ips = class_exists('Goldash_Security') ? Goldash_Security::get_blocked_ips() : [];
    if (empty($goldash_blocked_ips)) :
    ?>
        <p><?php esc_html_e('There are no blocked IPs.', 'golden-dashboard'); ?></p>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('IP', 'golden-dashboard'); ?></th>
                    <th><?php esc_html_e('Reason', 'golden-dashboard'); ?></th>
                    <th><?php esc_html_e('Block date', 'golden-dashboard'); ?></th>
                    <th><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($goldash_blocked_ips as $goldash_row) : ?>
                    <tr>
                        <td><code><?php echo esc_html($goldash_row->ip_address); ?></code></td>
                        <td><?php echo esc_html($goldash_row->reason ?: '-'); ?></td>
                        <td><?php echo esc_html($goldash_row->created_at); ?></td>
                        <td>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                                <?php wp_nonce_field('goldash_unblock_ip', 'goldash_unblock_ip_nonce'); ?>
                                <input type="hidden" name="action" value="goldash_unblock_ip">
                                <input type="hidden" name="id" value="<?php echo esc_attr($goldash_row->id); ?>">
                                <button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e('Are you sure?', 'golden-dashboard'); ?>');"><?php esc_html_e('Unblock', 'golden-dashboard'); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="gdb-security-stats" style="margin-top:40px;">
    <h2><?php esc_html_e('Security Statistics', 'golden-dashboard'); ?></h2>

    <?php $goldash_stats = class_exists('Goldash_Security') ? Goldash_Security::get_stats_24h() : ['critical' => 0, 'high' => 0, 'total' => 0]; ?>

    <div class="gdb-security-cards" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:20px;">
        <div class="card" style="padding:20px; background:#fff; border:1px solid #ddd; border-radius:5px; border-right:4px solid #dc3545;">
            <h3 style="margin:0 0 10px 0; color:#dc3545;"><?php echo esc_html(number_format_i18n($goldash_stats['critical'])); ?></h3>
            <p style="margin:0; color:#666;"><?php esc_html_e('Critical events (24 hours)', 'golden-dashboard'); ?></p>
        </div>
        <div class="card" style="padding:20px; background:#fff; border:1px solid #ddd; border-radius:5px; border-right:4px solid #ff9800;">
            <h3 style="margin:0 0 10px 0; color:#ff9800;"><?php echo esc_html(number_format_i18n($goldash_stats['high'])); ?></h3>
            <p style="margin:0; color:#666;"><?php esc_html_e('Dangerous events (24 hours)', 'golden-dashboard'); ?></p>
        </div>
        <div class="card" style="padding:20px; background:#fff; border:1px solid #ddd; border-radius:5px; border-right:4px solid #0073aa;">
            <h3 style="margin:0 0 10px 0; color:#0073aa;"><?php echo esc_html(number_format_i18n($goldash_stats['total'])); ?></h3>
            <p style="margin:0; color:#666;"><?php esc_html_e('Total events (24 hours)', 'golden-dashboard'); ?></p>
        </div>
    </div>

    <p style="margin-top:20px;">
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-security-log')); ?>" class="button">
            <?php esc_html_e('View full security log', 'golden-dashboard'); ?>
        </a>
    </p>
</div>

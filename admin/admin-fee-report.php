<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
// This file works directly with Golden Dashboard's own custom database tables
// (goldash_user_wallet, goldash_wallet_transactions, etc.), which have no WordPress core
// API equivalent, so direct $wpdb queries are required throughout. Every value
// that varies by request is passed through $wpdb->prepare() with %d/%s/%f
// placeholders (manually audited); object caching is intentionally not applied
// because wallet balances and transaction records must always reflect the
// latest write.
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$goldash_table_trans = $wpdb->prefix . 'goldash_wallet_transactions';
$goldash_table_wallet = $wpdb->prefix . 'goldash_user_wallet';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin report filtering; no data is written or changed here.
$goldash_date_from = isset($_GET['date_from']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_from']))) : '';
$goldash_date_to = isset($_GET['date_to']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_to']))) : '';
$goldash_filter_user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$goldash_filter_user = $goldash_filter_user_id ? get_userdata($goldash_filter_user_id) : false;

$goldash_where = "WHERE fee_amount > 0";
$goldash_params = [];
if ($goldash_date_from) {
    $goldash_where .= " AND created_at >= %s";
    $goldash_params[] = $goldash_date_from . ' 00:00:00';
}
if ($goldash_date_to) {
    $goldash_where .= " AND created_at <= %s";
    $goldash_params[] = $goldash_date_to . ' 23:59:59';
}
if ($goldash_filter_user_id) {
    $goldash_where .= " AND user_id = %d";
    $goldash_params[] = $goldash_filter_user_id;
}

$goldash_summary_sql = "SELECT COUNT(*) as cnt, COALESCE(SUM(fee_amount),0) as total_fee, COALESCE(AVG(fee_amount),0) as avg_fee, COALESCE(SUM(amount),0) as total_gross FROM {$goldash_table_trans} {$goldash_where}";
$goldash_summary = $goldash_params ? $wpdb->get_row($wpdb->prepare($goldash_summary_sql, $goldash_params)) : $wpdb->get_row($goldash_summary_sql);

$goldash_total_liability = (float) $wpdb->get_var("SELECT COALESCE(SUM(balance),0) FROM {$goldash_table_wallet}");

$goldash_per_user = [];
if (!$goldash_filter_user_id) {
    $goldash_per_user_sql = "SELECT user_id, COUNT(*) as cnt, SUM(fee_amount) as total_fee, SUM(amount) as total_gross
                      FROM {$goldash_table_trans} {$goldash_where}
                      GROUP BY user_id ORDER BY total_fee DESC LIMIT 100";
    $goldash_per_user = $goldash_params ? $wpdb->get_results($wpdb->prepare($goldash_per_user_sql, $goldash_params)) : $wpdb->get_results($goldash_per_user_sql);
}

$goldash_user_detail = null;
$goldash_user_fee_transactions = [];
if ($goldash_filter_user_id) {
    $goldash_detail_summary_where = "user_id = %d AND fee_amount > 0";
    $goldash_detail_summary_params = [$goldash_filter_user_id];
    if ($goldash_date_from) {
        $goldash_detail_summary_where .= " AND created_at >= %s";
        $goldash_detail_summary_params[] = $goldash_date_from . ' 00:00:00';
    }
    if ($goldash_date_to) {
        $goldash_detail_summary_where .= " AND created_at <= %s";
        $goldash_detail_summary_params[] = $goldash_date_to . ' 23:59:59';
    }
    // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $detail_summary_where/$detail_summary_params are built dynamically from a fixed set of %d/%s placeholders always pushed together in the same order and count; manually verified to match at every branch.
    $goldash_user_detail = $wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(*) as cnt, COALESCE(SUM(fee_amount),0) as total_fee, COALESCE(SUM(net_amount),0) as total_net, COALESCE(SUM(amount),0) as total_gross
         FROM {$goldash_table_trans} WHERE {$goldash_detail_summary_where}",
        $goldash_detail_summary_params
    ));
    // phpcs:enable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare




    $goldash_detail_where = "WHERE user_id = %d AND fee_amount > 0";
    $goldash_detail_params = [$goldash_filter_user_id];
    if ($goldash_date_from) {
        $goldash_detail_where .= " AND created_at >= %s";
        $goldash_detail_params[] = $goldash_date_from . ' 00:00:00';
    }
    if ($goldash_date_to) {
        $goldash_detail_where .= " AND created_at <= %s";
        $goldash_detail_params[] = $goldash_date_to . ' 23:59:59';
    }
    // phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $detail_where/$detail_params are built dynamically from a fixed set of %d/%s placeholders always pushed together in the same order and count; manually verified to match at every branch.
    $goldash_user_fee_transactions = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$goldash_table_trans} {$goldash_detail_where} ORDER BY created_at DESC LIMIT 200",
        $goldash_detail_params
    ));
    // phpcs:enable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
}
?>
<div class="wrap">
    <h1><?php esc_html_e('Fee & Revenue Report', 'golden-dashboard'); ?></h1>
    <p class="description">
        <?php esc_html_e('This report shows the amount you\'ve actually collected as revenue from withdrawal fees - separate from users\' wallet balances, which are held in trust for them, not your revenue.', 'golden-dashboard'); ?>
    </p>

    <form method="get" action="" style="margin: 20px 0; background:#f8fafc; padding:15px; border-radius:8px; display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
        <input type="hidden" name="page" value="gdb-fee-report">
        <div>
            <label style="display:block; font-size:12px; color:#666; margin-bottom:4px;"><?php esc_html_e('From date', 'golden-dashboard'); ?></label>
            <input type="text" class="date-picker" autocomplete="off" name="date_from" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_from)); ?>" placeholder="<?php esc_attr_e('From date', 'golden-dashboard'); ?>">
        </div>
        <div>
            <label style="display:block; font-size:12px; color:#666; margin-bottom:4px;"><?php esc_html_e('To date', 'golden-dashboard'); ?></label>
            <input type="text" class="date-picker" autocomplete="off" name="date_to" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_to)); ?>" placeholder="<?php esc_attr_e('To date', 'golden-dashboard'); ?>">
        </div>
        <div style="min-width:250px;">
            <label style="display:block; font-size:12px; color:#666; margin-bottom:4px;"><?php esc_html_e('Specific user (optional)', 'golden-dashboard'); ?></label>
            <select id="gdb-fee-report-user-search" name="user_id" style="width:100%;">
                <?php if ($goldash_filter_user) : ?>
                    <option value="<?php echo esc_attr($goldash_filter_user->ID); ?>" selected>
                        <?php echo esc_html($goldash_filter_user->display_name . ' (' . $goldash_filter_user->user_email . ')'); ?>
                    </option>
                <?php endif; ?>
            </select>
        </div>
        <div>
            <button type="submit" class="button button-primary"><?php esc_html_e('Apply Filter', 'golden-dashboard'); ?></button>
            <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-fee-report')); ?>" class="button"><?php esc_html_e('Clear Filter', 'golden-dashboard'); ?></a>
        </div>
    </form>

    <div class="gdb-dashboard-grid">
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Fees collected (your actual revenue)', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-green"><?php echo esc_html(goldash_price_localized($goldash_summary->total_fee)); ?></span>
            <?php if ($goldash_date_from || $goldash_date_to) : ?>
                <div class="gdb-stat-desc"><?php esc_html_e('In the selected period', 'golden-dashboard'); ?></div>
            <?php else : ?>
                <div class="gdb-stat-desc"><?php esc_html_e('Since the beginning', 'golden-dashboard'); ?></div>
            <?php endif; ?>
        </div>
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Number of fee-bearing transactions', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-blue"><?php echo esc_html(number_format_i18n($goldash_summary->cnt)); ?></span>
        </div>
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Average fee per transaction', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-purple"><?php echo esc_html(goldash_price_localized($goldash_summary->avg_fee)); ?></span>
        </div>
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Your liability to users (total wallet balances)', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-warning"><?php echo esc_html(goldash_price_localized($goldash_total_liability)); ?></span>
            <div class="gdb-stat-desc"><?php esc_html_e('This money is held in trust for users, not your revenue', 'golden-dashboard'); ?></div>
        </div>
    </div>

    <?php if ($goldash_filter_user && $goldash_user_detail) : ?>
        <div class="gdb-detail-card" style="margin-top:25px;">
            <div class="gdb-detail-card-title">
                <?php
                /* translators: %s: user display name */
                echo esc_html(sprintf(__('Fee-bearing transactions summary for %s', 'golden-dashboard'), $goldash_filter_user->display_name));
                ?>
            </div>
            <div class="gdb-detail-card-body">
                <div class="gdb-dashboard-grid">
                    <div class="gdb-dashboard-card">
                        <h3><?php esc_html_e('Total withdrawn (gross)', 'golden-dashboard'); ?></h3>
                        <span class="gdb-stat-number gdb-color-red"><?php echo esc_html(goldash_price_localized($goldash_user_detail->total_gross)); ?></span>
                    </div>
                    <div class="gdb-dashboard-card">
                        <h3><?php esc_html_e('Total fees paid', 'golden-dashboard'); ?></h3>
                        <span class="gdb-stat-number gdb-color-warning"><?php echo esc_html(goldash_price_localized($goldash_user_detail->total_fee)); ?></span>
                    </div>
                    <div class="gdb-dashboard-card">
                        <h3><?php esc_html_e('Total net received', 'golden-dashboard'); ?></h3>
                        <span class="gdb-stat-number gdb-color-green"><?php echo esc_html(goldash_price_localized($goldash_user_detail->total_net)); ?></span>
                    </div>
                </div>
                <p style="margin-top:15px;">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-manual-credit&user_id=' . $goldash_filter_user->ID)); ?>" class="button"><?php esc_html_e('View this user\'s full transactions', 'golden-dashboard'); ?></a>
                </p>

                <?php if ($goldash_user_fee_transactions) :
                    $goldash_fee_status_labels = [
                        'pending'    => __('Pending', 'golden-dashboard'),
                        'processing' => __('Processing', 'golden-dashboard'),
                        'completed'  => __('Completed', 'golden-dashboard'),
                        'cancelled'  => __('Cancelled', 'golden-dashboard'),
                        'refunded'   => __('Refunded', 'golden-dashboard'),
                        'failed'     => __('Failed', 'golden-dashboard'),
                        'rejected'   => __('Rejected', 'golden-dashboard'),
                    ];
                    ?>
                    <h3 style="margin-top:20px;"><?php esc_html_e('Fee-bearing transactions in this period', 'golden-dashboard'); ?></h3>
                    <div style="overflow-x:auto;">
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Date', 'golden-dashboard'); ?></th>
                                    <th><?php esc_html_e('Type', 'golden-dashboard'); ?></th>
                                    <th><?php esc_html_e('Gross amount', 'golden-dashboard'); ?></th>
                                    <th><?php esc_html_e('Fee', 'golden-dashboard'); ?></th>
                                    <th><?php esc_html_e('Net', 'golden-dashboard'); ?></th>
                                    <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                                    <th style="width:100px;"><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($goldash_user_fee_transactions as $goldash_ftx) : ?>
                                    <tr>
                                        <td><?php echo esc_html(goldash_date_jalali($goldash_ftx->created_at, true)); ?></td>
                                        <td><?php echo esc_html(goldash_transaction_label($goldash_ftx, $goldash_ftx->type === 'credit')); ?></td>
                                        <td><?php echo wp_kses_post(goldash_price($goldash_ftx->amount)); ?></td>
                                        <td><?php echo wp_kses_post(goldash_price($goldash_ftx->fee_amount)); ?></td>
                                        <td><?php echo wp_kses_post(goldash_price($goldash_ftx->net_amount)); ?></td>
                                        <td><span class="gdb-status-badge gdb-status-<?php echo esc_attr($goldash_ftx->status); ?>"><?php echo esc_html(isset($goldash_fee_status_labels[$goldash_ftx->status]) ? $goldash_fee_status_labels[$goldash_ftx->status] : $goldash_ftx->status); ?></span></td>
                                        <td><a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transaction-detail&id=' . $goldash_ftx->id)); ?>" class="button button-small"><?php esc_html_e('Details', 'golden-dashboard'); ?></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif (!$goldash_filter_user_id) : ?>
        <h2 style="margin-top:30px;"><?php esc_html_e('Breakdown by user (top 100 users by fees)', 'golden-dashboard'); ?></h2>
        <?php if ($goldash_per_user) : ?>
            <div style="overflow-x:auto;">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('Transaction count', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('Gross total', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('Total fee', 'golden-dashboard'); ?></th>
                            <th style="width:120px;"><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($goldash_per_user as $goldash_row) :
                            $goldash_u = get_userdata($goldash_row->user_id);
                        ?>
                            <tr>
                                <td><?php
                                if ($goldash_u) {
                                    echo esc_html($goldash_u->display_name . ' (' . $goldash_u->user_email . ')');
                                } else {
                                    /* translators: %d: user ID */
                                    echo esc_html(sprintf(__('User #%d (deleted)', 'golden-dashboard'), $goldash_row->user_id));
                                }
                                ?></td>
                                <td><?php echo esc_html(number_format_i18n($goldash_row->cnt)); ?></td>
                                <td><?php echo wp_kses_post(goldash_price($goldash_row->total_gross)); ?></td>
                                <td><strong><?php echo wp_kses_post(goldash_price($goldash_row->total_fee)); ?></strong></td>
                                <td>
                                    <a href="<?php echo esc_url(add_query_arg('user_id', $goldash_row->user_id)); ?>" class="button button-small"><?php esc_html_e('View', 'golden-dashboard'); ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <p><?php esc_html_e('No fee-bearing transactions were recorded in this period.', 'golden-dashboard'); ?></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    $('#gdb-fee-report-user-search').select2({
        ajax: {
            url: ajaxurl,
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return {
                    action: 'goldash_search_users',
                    nonce: '<?php echo esc_js(wp_create_nonce('goldash_search_users_nonce')); ?>',
                    term: params.term,
                    page: params.page || 1,
                };
            },
            processResults: function(data, params) {
                params.page = params.page || 1;
                return { results: data.data, pagination: { more: data.more } };
            },
            cache: true
        },
        minimumInputLength: 2,
        placeholder: '<?php echo esc_js(__('Enter username...', 'golden-dashboard')); ?>',
        allowClear: true,
        language: 'fa',
        dir: 'rtl',
        templateResult: function(user) {
            if (user.loading) return user.text;
            return user.display_name ? (user.display_name + ' (' + user.user_email + ')') : user.text;
        },
        templateSelection: function(user) {
            return user.display_name || user.text;
        }
    });
});
</script>
<?php // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange ?>

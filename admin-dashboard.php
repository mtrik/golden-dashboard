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
$goldash_table = $wpdb->prefix . 'goldash_wallet_transactions';
$goldash_table_wallet = $wpdb->prefix . 'goldash_user_wallet';

$goldash_pending_count = $wpdb->get_var("SELECT COUNT(*) FROM {$goldash_table} WHERE transaction_type = 'withdraw_request' AND status = 'pending'");
$goldash_total_count = $wpdb->get_var("SELECT COUNT(*) FROM {$goldash_table}");
$goldash_total_credit = $wpdb->get_var("SELECT SUM(amount) FROM {$goldash_table} WHERE type = 'credit' AND status = 'completed'");
$goldash_total_debit = $wpdb->get_var("SELECT SUM(amount) FROM {$goldash_table} WHERE type = 'debit' AND status = 'completed'");
$goldash_user_count = count_users();

$goldash_total_liability = (float) $wpdb->get_var("SELECT COALESCE(SUM(balance),0) FROM {$goldash_table_wallet}");
$goldash_total_fee_revenue = (float) $wpdb->get_var("SELECT COALESCE(SUM(fee_amount),0) FROM {$goldash_table}");

$goldash_pending_topup_orders = 0;
$goldash_pending_gold_orders = 0;
if (function_exists('wc_get_orders')) {
    // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- WooCommerce order meta flag lookup; no indexed alternative available via wc_get_orders().
    $goldash_pending_topup_orders = count(wc_get_orders([
        'limit' => -1,
        'status' => ['pending', 'processing', 'on-hold'],
        'meta_key' => '_goldash_is_topup',
        'meta_value' => 'yes',
        'return' => 'ids',
    ]));
    $goldash_pending_gold_orders = count(wc_get_orders([
        'limit' => -1,
        'status' => ['pending', 'processing', 'on-hold'],
        'meta_key' => '_goldash_is_gold_purchase',
        'meta_value' => 'yes',
        'return' => 'ids',
    ]));
    // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
}

$goldash_gold_purchase_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$goldash_table} WHERE transaction_type = 'gold_purchase' AND status = 'completed'");
$goldash_gold_holdings = $wpdb->get_results(
    "SELECT gt.name, gt.unit_label, COALESCE(SUM(umw.balance),0) as total_balance
     FROM {$wpdb->prefix}goldash_gold_wallet_types gt
     LEFT JOIN {$wpdb->prefix}goldash_user_metal_wallet umw ON umw.gold_type_id = gt.id
     GROUP BY gt.id
     ORDER BY gt.id ASC"
);

$goldash_recent_transactions = $wpdb->get_results("SELECT * FROM {$goldash_table} ORDER BY id DESC LIMIT 10");

$goldash_widget_id = 'gdb-dashboard-' . uniqid();

?>
<div class="wrap">
    <h1><?php esc_html_e('Golden Dashboard', 'golden-dashboard'); ?></h1>
    <p><?php esc_html_e('Welcome to the Golden Dashboard admin panel.', 'golden-dashboard'); ?></p>

    <h2 class="gdb-section-title"><?php esc_html_e('Needs Attention', 'golden-dashboard'); ?></h2>
    <div class="gdb-dashboard-grid">
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(admin_url('admin.php?page=gdb-withdraw-requests&status=pending')); ?>'">
            <h3><?php esc_html_e('Pending withdrawal requests', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-warning"><?php echo esc_html(number_format_i18n($goldash_pending_count)); ?></span>
        </div>
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(goldash_get_wc_orders_admin_url('_goldash_is_topup', 'yes', ['wc-pending', 'wc-processing', 'wc-on-hold'])); ?>'">
            <h3><?php esc_html_e('Pending wallet top-up orders', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-blue"><?php echo esc_html(number_format_i18n($goldash_pending_topup_orders)); ?></span>
            <div class="gdb-stat-desc"><?php esc_html_e('WooCommerce orders', 'golden-dashboard'); ?></div>
        </div>
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(goldash_get_wc_orders_admin_url('_goldash_is_gold_purchase', 'yes', ['wc-pending', 'wc-processing', 'wc-on-hold'])); ?>'">
            <h3><?php esc_html_e('Pending gold purchase orders', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-blue"><?php echo esc_html(number_format_i18n($goldash_pending_gold_orders)); ?></span>
            <div class="gdb-stat-desc"><?php esc_html_e('WooCommerce orders', 'golden-dashboard'); ?></div>
        </div>
    </div>

    <h2 class="gdb-section-title"><?php esc_html_e('Cash Wallet', 'golden-dashboard'); ?></h2>
    <div class="gdb-dashboard-grid">
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Your liability to users', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-warning"><?php echo esc_html(goldash_price_localized($goldash_total_liability)); ?></span>
            <div class="gdb-stat-desc"><?php esc_html_e('Total of all wallet balances - held in trust for users', 'golden-dashboard'); ?></div>
        </div>
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(admin_url('admin.php?page=gdb-fee-report')); ?>'">
            <h3><?php esc_html_e('Fees collected (your actual revenue)', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-green"><?php echo esc_html(goldash_price_localized($goldash_total_fee_revenue)); ?></span>
            <div class="gdb-stat-desc"><?php esc_html_e('View full report', 'golden-dashboard'); ?></div>
        </div>
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Total credits', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-green"><?php echo esc_html(goldash_price_localized($goldash_total_credit)); ?></span>
        </div>
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Total withdrawals (gross)', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-red"><?php echo esc_html(goldash_price_localized($goldash_total_debit)); ?></span>
        </div>
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(admin_url('admin.php?page=gdb-transactions-history')); ?>'">
            <h3><?php esc_html_e('Total transactions', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-blue"><?php echo esc_html(number_format_i18n($goldash_total_count)); ?></span>
        </div>
    </div>

    <h2 class="gdb-section-title"><?php esc_html_e('Gold Wallet', 'golden-dashboard'); ?></h2>
    <div class="gdb-dashboard-grid">
        <div class="gdb-dashboard-card gdb-clickable" onclick="window.location.href='<?php echo esc_url(admin_url('admin.php?page=gdb-transactions-history&tx_type_filter=gold_purchase')); ?>'">
            <h3><?php esc_html_e('Number of completed gold purchases', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-blue"><?php echo esc_html(number_format_i18n($goldash_gold_purchase_count)); ?></span>
        </div>
        <?php foreach ($goldash_gold_holdings as $goldash_gh) : ?>
            <div class="gdb-dashboard-card">
                <h3><?php echo esc_html($goldash_gh->name); ?></h3>
                <span class="gdb-stat-number gdb-color-purple"><?php echo esc_html(goldash_format_quantity($goldash_gh->total_balance)); ?> <?php echo esc_html($goldash_gh->unit_label); ?></span>
                <div class="gdb-stat-desc"><?php esc_html_e('Total user balance of this type', 'golden-dashboard'); ?></div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($goldash_gold_holdings)) : ?>
            <div class="gdb-dashboard-card">
                <p class="description"><?php esc_html_e('No gold wallet type has been defined yet.', 'golden-dashboard'); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <h2 class="gdb-section-title"><?php esc_html_e('Users', 'golden-dashboard'); ?></h2>
    <div class="gdb-dashboard-grid">
        <div class="gdb-dashboard-card">
            <h3><?php esc_html_e('Number of site users', 'golden-dashboard'); ?></h3>
            <span class="gdb-stat-number gdb-color-purple"><?php echo esc_html(number_format_i18n($goldash_user_count['total_users'])); ?></span>
        </div>
    </div>

    <h2 class="gdb-section-title"><?php esc_html_e('Activity Trend', 'golden-dashboard'); ?></h2>
    <div class="gdb-dashboard-chart-wrapper">
        <div class="gdb-chart-header">
            <h2><?php esc_html_e('Daily transaction count', 'golden-dashboard'); ?></h2>
            <div class="gdb-chart-range-buttons">
                <button class="button gdb-chart-range" data-range="today"><?php esc_html_e('Today', 'golden-dashboard'); ?></button>
                <button class="button gdb-chart-range active" data-range="7days"><?php esc_html_e('7 days', 'golden-dashboard'); ?></button>
                <button class="button gdb-chart-range" data-range="30days"><?php esc_html_e('30 days', 'golden-dashboard'); ?></button>
                <button class="button gdb-chart-range" data-range="90days"><?php esc_html_e('90 days', 'golden-dashboard'); ?></button>
                <button class="button gdb-chart-range" data-range="all"><?php esc_html_e('All', 'golden-dashboard'); ?></button>
            </div>
        </div>
        <div id="gdb-chart-container" style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ddd; margin-top:10px;">
            <div id="gdb-chart-loading" style="text-align:center; padding:40px 0; display:none;">
                <span class="spinner is-active" style="float:none;"></span> <?php esc_html_e('Loading...', 'golden-dashboard'); ?>
            </div>
            <div id="gdb-chart-bars" style="display:flex; align-items:flex-end; gap:10px; height:150px; padding-top:10px; border-bottom:2px solid #ddd; overflow-x:auto; min-height:150px;">
            </div>
        </div>
    </div>

    <h2 class="gdb-section-title"><?php esc_html_e('Recent Transactions', 'golden-dashboard'); ?></h2>
    <?php if ($goldash_recent_transactions) :
        $goldash_dash_status_labels = [
            'pending'    => __('Pending', 'golden-dashboard'),
            'processing' => __('Processing', 'golden-dashboard'),
            'completed'  => __('Completed', 'golden-dashboard'),
            'on-hold'    => __('Pending', 'golden-dashboard'),
            'cancelled'  => __('Cancelled', 'golden-dashboard'),
            'refunded'   => __('Refunded', 'golden-dashboard'),
            'failed'     => __('Failed', 'golden-dashboard'),
            'rejected'   => __('Rejected', 'golden-dashboard'),
        ];
        ?>
        <div style="overflow-x:auto;">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Type', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Amount', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($goldash_recent_transactions as $goldash_rtx) :
                        $goldash_ru = get_userdata($goldash_rtx->user_id);
                        
                        
                        
                        
                        if ($goldash_rtx->transaction_type === 'withdraw_request') {
                            $goldash_row_link = admin_url('admin.php?page=gdb-withdraw-requests&user_id=' . $goldash_rtx->user_id);
                        } else {
                            $goldash_row_link = admin_url('admin.php?page=gdb-transaction-detail&id=' . $goldash_rtx->id);
                        }
                    ?>
                        <tr class="gdb-clickable-row" onclick="window.location.href='<?php echo esc_url($goldash_row_link); ?>'" style="cursor:pointer;">
                            <td><?php echo esc_html(goldash_date_jalali($goldash_rtx->created_at, true)); ?></td>
                            <td><?php echo $goldash_ru ? esc_html($goldash_ru->display_name) : '#' . absint($goldash_rtx->user_id); ?></td>
                            <td><?php echo esc_html(goldash_transaction_label($goldash_rtx, $goldash_rtx->type === 'credit')); ?></td>
                            <td style="color:<?php echo $goldash_rtx->type === 'credit' ? '#16a34a' : '#dc2626'; ?>;"><?php echo wp_kses_post(goldash_price($goldash_rtx->amount)); ?></td>
                            <td><span class="gdb-status-badge gdb-status-<?php echo esc_attr($goldash_rtx->status); ?>"><?php echo esc_html(isset($goldash_dash_status_labels[$goldash_rtx->status]) ? $goldash_dash_status_labels[$goldash_rtx->status] : $goldash_rtx->status); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else : ?>
        <p><?php esc_html_e('No transactions have been recorded yet.', 'golden-dashboard'); ?></p>
    <?php endif; ?>

    <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-withdraw-requests')); ?>" class="button button-primary"><?php esc_html_e('Manage Withdrawals', 'golden-dashboard'); ?></a>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transactions-history')); ?>" class="button"><?php esc_html_e('View Transaction History', 'golden-dashboard'); ?></a>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-fee-report')); ?>" class="button"><?php esc_html_e('Fee & Revenue Report', 'golden-dashboard'); ?></a>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-settings')); ?>" class="button"><?php esc_html_e('Settings', 'golden-dashboard'); ?></a>
    </div>
</div>

<style>
    .gdb-dashboard-chart-wrapper {
        margin-top: 30px;
    }
    .gdb-chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .gdb-chart-header h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
        color: #1f2937;
    }
    .gdb-chart-range-buttons {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
    .gdb-chart-range-buttons .button {
        font-size: 12px;
        padding: 4px 12px;
        border-radius: 4px;
    }
    .gdb-chart-range-buttons .button.active {
        background: #2563eb;
        color: #fff;
        border-color: #2563eb;
    }
    .gdb-chart-bar {
        flex: 1;
        text-align: center;
        min-width: 30px;
    }
    .gdb-chart-bar .bar {
        background: #2563eb;
        border-radius: 4px 4px 0 0;
        min-height: 4px;
        width: 100%;
        transition: height 0.3s ease;
    }
    .gdb-chart-bar .date-label {
        font-size: 10px;
        margin-top: 4px;
        color: #6b7280;
        white-space: nowrap;
    }
    .gdb-chart-bar .count-label {
        font-size: 10px;
        font-weight: 700;
        color: #1f2937;
    }

    @media (max-width: 768px) {
        .gdb-chart-header {
            flex-direction: column;
            align-items: stretch;
        }
        .gdb-chart-range-buttons {
            justify-content: center;
        }
        #gdb-chart-bars {
            gap: 4px;
            height: 120px;
        }
        .gdb-chart-bar .date-label {
            font-size: 8px;
        }
    }
    @media (max-width: 480px) {
        #gdb-chart-bars {
            height: 100px;
        }
        .gdb-chart-range-buttons .button {
            font-size: 10px;
            padding: 2px 8px;
        }
    }
</style>

<script>
jQuery(document).ready(function($) {
    if (typeof gdbAdminVars === 'undefined') {
        console.warn('gdbAdminVars not defined. Creating fallback.');
        window.gdbAdminVars = {
            ajaxUrl: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
            nonce: '<?php echo esc_js(wp_create_nonce('goldash_filter_nonce')); ?>'
        };
    }

    function goldash_gregorian_to_jalali(gy, gm, gd) {
        var g_days_in_month = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        var j_days_in_month = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];
        
        var gy2 = gy - 1600;
        var gm2 = gm - 1;
        var gd2 = gd - 1;
        
        var g_day_no = 365 * gy2 + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400);
        for (var i = 0; i < gm2; i++) {
            g_day_no += g_days_in_month[i];
        }
        if (gm2 > 1 && ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0))) {
            g_day_no++;
        }
        g_day_no += gd2;
        
        var j_day_no = g_day_no - 79;
        var j_np = Math.floor(j_day_no / 12053);
        j_day_no %= 12053;
        var jy = 979 + 33 * j_np + 4 * Math.floor(j_day_no / 1461);
        j_day_no %= 1461;
        if (j_day_no >= 366) {
            jy += Math.floor((j_day_no - 1) / 365);
            j_day_no = (j_day_no - 1) % 365;
        }
        var jm = 0;
        for (var j = 0; j < 11 && j_day_no >= j_days_in_month[j]; j++) {
            j_day_no -= j_days_in_month[j];
        }
        jm = j + 1;
        var jd = j_day_no + 1;
        return [jy, jm, jd];
    }

    var currentRange = '7days';
    var chartContainer = $('#gdb-chart-bars');
    var loading = $('#gdb-chart-loading');

    function loadChart(range) {
        loading.show();
        chartContainer.empty();
        $.ajax({
            url: gdbAdminVars.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'goldash_get_chart_data',
                nonce: gdbAdminVars.nonce,
                range: range
            },
            success: function(response) {
                if (response.success && response.data.data) {
                    var data = response.data.data;
                    var maxCount = 1;
                    if (data.length > 0) {
                        maxCount = Math.max.apply(null, data.map(function(item) { return item.count; }));
                    }
                    var html = '';
                    data.reverse();
                    data.forEach(function(item) {
                        var height = (item.count / maxCount) * 130;
                        var dateLabel = item.date ? item.date : '';
                        if (dateLabel) {
                            var parts = dateLabel.split('-');
                            var jalali = goldash_gregorian_to_jalali(parseInt(parts[0]), parseInt(parts[1]), parseInt(parts[2]));
                            if (jalali) {
                                dateLabel = jalali[0] + '/' + ('0' + jalali[1]).slice(-2) + '/' + ('0' + jalali[2]).slice(-2);
                            }
                        }
                        html += '<div class="gdb-chart-bar">' +
                            '<div class="bar" style="height:' + height + 'px;"></div>' +
                            '<div class="count-label">' + item.count + '</div>' +
                            '<div class="date-label">' + dateLabel + '</div>' +
                            '</div>';
                    });
                    chartContainer.html(html);
                } else {
                    chartContainer.html('<p style="text-align:center;width:100%;color:#6b7280;">' + (response.data.message || '<?php echo esc_js(__('Error loading data', 'golden-dashboard')); ?>') + '</p>');
                }
            },
            error: function() {
                chartContainer.html('<p style="text-align:center;width:100%;color:#dc2626;"><?php echo esc_js(__('Server connection error', 'golden-dashboard')); ?></p>');
            },
            complete: function() {
                loading.hide();
            }
        });
    }

    loadChart(currentRange);

    $('.gdb-chart-range').on('click', function() {
        var range = $(this).data('range');
        if (range === currentRange) return;
        currentRange = range;
        $('.gdb-chart-range').removeClass('active');
        $(this).addClass('active');
        loadChart(range);
    });
});
</script>
<?php // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange ?>

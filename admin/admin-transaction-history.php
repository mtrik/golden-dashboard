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

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
}

global $wpdb;
$goldash_table = $wpdb->prefix . 'goldash_wallet_transactions';


// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin list filtering/pagination; no data is written or changed here.
$type = isset($_GET['type']) ? sanitize_text_field(wp_unslash($_GET['type'])) : '';
$status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
$goldash_date_from = isset($_GET['date_from']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_from']))) : '';
$goldash_date_to = isset($_GET['date_to']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_to']))) : '';
$search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';

$per_page = 50;
$page = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
$goldash_offset = ($page - 1) * $per_page;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$goldash_where = ['1=1'];
$goldash_params = [];



if ($type && in_array($type, ['credit', 'debit'])) {
    $goldash_where[] = 'type = %s';
    $goldash_params[] = $type;
}
if ($status) {
    $goldash_where[] = 'status = %s';
    $goldash_params[] = $status;
}
if ($goldash_date_from) {
    $goldash_where[] = 'DATE(created_at) >= %s';
    $goldash_params[] = $goldash_date_from;
}
if ($goldash_date_to) {
    $goldash_where[] = 'DATE(created_at) <= %s';
    $goldash_params[] = $goldash_date_to;
}
if ($search) {
    $goldash_where[] = '(description LIKE %s OR tracking_code LIKE %s OR transaction_type LIKE %s OR user_id IN (SELECT ID FROM ' . $wpdb->users . ' WHERE display_name LIKE %s OR user_login LIKE %s OR user_email LIKE %s))';
    $goldash_search_like = '%' . $wpdb->esc_like($search) . '%';
    $goldash_params = array_merge($goldash_params, [$goldash_search_like, $goldash_search_like, $goldash_search_like, $goldash_search_like, $goldash_search_like, $goldash_search_like]);
}

$goldash_where_sql = implode(' AND ', $goldash_where);
// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $where_sql/$params are built dynamically from a fixed set of %d/%s placeholders always pushed together in the same order and count; manually verified to match at every branch.
$goldash_count_sql = $wpdb->prepare("SELECT COUNT(*) FROM {$goldash_table} WHERE {$goldash_where_sql}", $goldash_params);
$goldash_total = (int) $wpdb->get_var($goldash_count_sql);

// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $where_sql/$params counts always match (see above); combined with the 2 literal LIMIT/OFFSET placeholders and array_merge($params, [$per_page, $offset]), counts always match. Manually verified.
$goldash_sql = $wpdb->prepare(
    "SELECT * FROM {$goldash_table} WHERE {$goldash_where_sql} ORDER BY id DESC LIMIT %d OFFSET %d",
    array_merge($goldash_params, [$per_page, $goldash_offset])
);
// phpcs:enable WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
$goldash_transactions = $wpdb->get_results($goldash_sql);
$pages = ceil($goldash_total / $per_page);





$goldash_status_labels = [
    'pending'    => __('Pending', 'golden-dashboard'),
    'processing' => __('Processing', 'golden-dashboard'),
    'completed'  => __('Completed', 'golden-dashboard'),
    'on-hold'    => __('Pending', 'golden-dashboard'),
    'cancelled'  => __('Cancelled', 'golden-dashboard'),
    'refunded'   => __('Refunded', 'golden-dashboard'),
    'failed'     => __('Failed', 'golden-dashboard'),
    'rejected'   => __('Rejected', 'golden-dashboard'),
];

$goldash_status_classes = [
    'pending'    => 'gdb-status-pending',
    'processing' => 'gdb-status-processing',
    'completed'  => 'gdb-status-completed',
    'on-hold'    => 'gdb-status-on-hold',
    'cancelled'  => 'gdb-status-cancelled',
    'refunded'   => 'gdb-status-refunded',
    'failed'     => 'gdb-status-failed',
    'rejected'   => 'gdb-status-rejected',
];

?>
<div class="wrap">
    <h1><?php esc_html_e('Full Transaction History', 'golden-dashboard'); ?></h1>
    
<?php
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only CSV export link that reflects the current page's own GET filters back into the URL; no data is written or changed here.
    $goldash_export_url = esc_url(admin_url('admin-post.php?action=goldash_export_transactions_csv&' . http_build_query(wp_unslash($_GET))));
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    ?>
    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
        <a href="<?php echo esc_url($goldash_export_url); ?>" class="button button-primary">
            <span class="dashicons dashicons-download" style="margin-top:4px;"></span> <?php esc_html_e('Export CSV', 'golden-dashboard'); ?>
        </a>
        <button type="button" class="button" onclick="window.print();">
            <span class="dashicons dashicons-printer" style="margin-top:4px;"></span> <?php esc_html_e('Print', 'golden-dashboard'); ?>
        </button>
    </div>

    <form method="get" action="" style="margin-bottom:20px; background:#f8fafc; padding:15px; border-radius:8px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
        <input type="hidden" name="page" value="gdb-transactions-history">


        <select name="type">
            <option value=""><?php esc_html_e('All types', 'golden-dashboard'); ?></option>
            <option value="credit" <?php selected($type, 'credit'); ?>><?php esc_html_e('Credit', 'golden-dashboard'); ?></option>
            <option value="debit" <?php selected($type, 'debit'); ?>><?php esc_html_e('Withdrawal', 'golden-dashboard'); ?></option>
        </select>

        <select name="status">
            <option value=""><?php esc_html_e('All statuses', 'golden-dashboard'); ?></option>
            <option value="pending" <?php selected($status, 'pending'); ?>><?php esc_html_e('Pending', 'golden-dashboard'); ?></option>
            <option value="completed" <?php selected($status, 'completed'); ?>><?php esc_html_e('Completed', 'golden-dashboard'); ?></option>
            <option value="on-hold" <?php selected($status, 'on-hold'); ?>><?php esc_html_e('Pending', 'golden-dashboard'); ?></option>
            <option value="rejected" <?php selected($status, 'rejected'); ?>><?php esc_html_e('Rejected', 'golden-dashboard'); ?></option>
            <option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php esc_html_e('Cancelled', 'golden-dashboard'); ?></option>
            <option value="refunded" <?php selected($status, 'refunded'); ?>><?php esc_html_e('Refunded', 'golden-dashboard'); ?></option>
            <option value="failed" <?php selected($status, 'failed'); ?>><?php esc_html_e('Failed', 'golden-dashboard'); ?></option>
        </select>

        <input type="text" class="date-picker" autocomplete="off" name="date_from" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_from)); ?>" placeholder="<?php esc_html_e('From date', 'golden-dashboard'); ?>">
        <input type="text" class="date-picker" autocomplete="off" name="date_to" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_to)); ?>" placeholder="<?php esc_html_e('To date', 'golden-dashboard'); ?>">

        <input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search user...', 'golden-dashboard'); ?>" style="min-width:150px;">

        <button type="submit" class="button"><?php esc_html_e('Filter', 'golden-dashboard'); ?></button>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transactions-history')); ?>" class="button"><?php esc_html_e('Reset', 'golden-dashboard'); ?></a>
    </form>

    <?php if ($goldash_transactions) : ?>
        <div style="overflow-x:auto;">
            <table class="wp-list-table widefat fixed striped" id="gdb-transactions-table">
                <thead>
                    <tr>
                        <th style="width:60px;"><?php esc_html_e('ID', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Type', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Amount', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Fee', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Net amount', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                        <th style="min-width:120px; white-space:nowrap;"><?php esc_html_e('Tracking code', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Date', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($goldash_transactions as $goldash_tx) :
                        $goldash_user = get_userdata($goldash_tx->user_id);
                        $goldash_status_class = isset($goldash_tx->status) ? $goldash_tx->status : 'completed';
                        $goldash_status_text = isset($goldash_status_labels[$goldash_status_class]) ? $goldash_status_labels[$goldash_status_class] : $goldash_status_class;
                        $goldash_status_badge_class = isset($goldash_status_classes[$goldash_status_class]) ? $goldash_status_classes[$goldash_status_class] : '';
                        $goldash_fee_amount = isset($goldash_tx->fee_amount) ? $goldash_tx->fee_amount : 0;
                        $goldash_net_amount = isset($goldash_tx->net_amount) ? $goldash_tx->net_amount : $goldash_tx->amount;
                    ?>
                        <tr>
                            <td style="width:60px;"><?php echo absint($goldash_tx->id); ?></td>
                            <td><?php echo $goldash_user ? esc_html($goldash_user->display_name) : esc_html__('Unknown', 'golden-dashboard'); ?></td>
                            <td>
                                <?php if ($goldash_tx->type === 'credit') : ?>
                                    <span style="color:#16a34a;"><?php esc_html_e('Credit', 'golden-dashboard'); ?></span>
                                <?php else : ?>
                                    <span style="color:#dc2626;"><?php esc_html_e('Withdrawal', 'golden-dashboard'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo wp_kses_post(goldash_price($goldash_tx->amount)); ?></td>
                            <td><?php echo $goldash_fee_amount > 0 ? wp_kses_post(goldash_price($goldash_fee_amount)) : '-'; ?></td>
                            <td><strong><?php echo wp_kses_post(goldash_price($goldash_net_amount)); ?></strong></td>
                            <td>
                                <span class="gdb-status-badge <?php echo esc_attr($goldash_status_badge_class); ?>">
                                    <?php echo esc_html($goldash_status_text); ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;"><code><?php echo esc_html($goldash_tx->tracking_code); ?></code></td>
                            <td><?php echo esc_html(goldash_date_jalali($goldash_tx->created_at, true)); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transaction-detail&id=' . $goldash_tx->id)); ?>" class="button button-secondary button-small">
                                    <?php esc_html_e('Details', 'golden-dashboard'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="tablenav">
            <div class="tablenav-pages">
                <?php
                $goldash_base_url = admin_url('admin.php?page=gdb-transactions-history');
                echo wp_kses_post(paginate_links([
                    'base'    => add_query_arg('paged', '%#%', $goldash_base_url),
                    'format'  => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total'   => $pages,
                    'current' => $page,
                ]));
                ?>
            </div>
        </div>
    <?php else : ?>
        <p><?php esc_html_e('No transactions found.', 'golden-dashboard'); ?></p>
    <?php endif; ?>
</div>

<style>
    @media print {
        #adminmenuwrap, #adminmenuback, #wpadminbar, .notice, .button, form, .tablenav { display: none !important; }
        #wpcontent { margin: 0 !important; padding: 20px !important; }
        .gdb-status-badge { border: 1px solid #ddd; }
    }
    .gdb-status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .gdb-status-pending { background: #fef3c7; color: #d97706; }
    .gdb-status-processing { background: #dbeafe; color: #2563eb; }
    .gdb-status-completed { background: #dcfce7; color: #16a34a; }
    .gdb-status-on-hold { background: #f3e8ff; color: #9333ea; }
    .gdb-status-cancelled { background: #e5e7eb; color: #6b7280; }
    .gdb-status-refunded { background: #fef2f2; color: #dc2626; }
    .gdb-status-failed { background: #fee2e2; color: #dc2626; }
    .gdb-status-rejected { background: #fee2e2; color: #dc2626; }
</style>
<?php // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange ?>

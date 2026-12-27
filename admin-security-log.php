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
$goldash_table = $wpdb->prefix . 'goldash_wallet_security_log';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin list filtering/pagination; no data is written or changed here.
$goldash_severity  = isset($_GET['severity']) ? sanitize_text_field(wp_unslash($_GET['severity'])) : '';
$goldash_event_type = isset($_GET['event_type']) ? sanitize_text_field(wp_unslash($_GET['event_type'])) : '';
$goldash_date_from = isset($_GET['date_from']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_from']))) : '';
$goldash_date_to   = isset($_GET['date_to']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_to']))) : '';
$search    = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';

$per_page = 50;
$page = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
$goldash_offset = ($page - 1) * $per_page;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$goldash_where = ['1=1'];
$goldash_params = [];

if ($goldash_severity && in_array($goldash_severity, ['low', 'medium', 'high', 'critical'])) {
    $goldash_where[] = 'severity = %s';
    $goldash_params[] = $goldash_severity;
}
if ($goldash_event_type) {
    $goldash_where[] = 'event_type = %s';
    $goldash_params[] = $goldash_event_type;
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
    $goldash_where[] = '(message LIKE %s OR ip_address LIKE %s OR user_id IN (SELECT ID FROM ' . $wpdb->users . ' WHERE display_name LIKE %s OR user_login LIKE %s))';
    $goldash_search_like = '%' . $wpdb->esc_like($search) . '%';
    $goldash_params = array_merge($goldash_params, [$goldash_search_like, $goldash_search_like, $goldash_search_like, $goldash_search_like]);
}

$goldash_where_sql = implode(' AND ', $goldash_where);
// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $where_sql/$params are built dynamically from a fixed set of %s placeholders always pushed together in the same order and count; manually verified to match at every branch (and prepare() is skipped entirely when $params is empty).
$goldash_count_sql = $goldash_params ? $wpdb->prepare("SELECT COUNT(*) FROM {$goldash_table} WHERE {$goldash_where_sql}", $goldash_params) : "SELECT COUNT(*) FROM {$goldash_table} WHERE {$goldash_where_sql}";
$goldash_total = (int) $wpdb->get_var($goldash_count_sql);

$goldash_sql_params = array_merge($goldash_params, [$per_page, $goldash_offset]);
// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $where_sql/$params counts always match (see above); combined with the 2 literal LIMIT/OFFSET placeholders, counts always match. Manually verified.
$goldash_sql = $wpdb->prepare("SELECT * FROM {$goldash_table} WHERE {$goldash_where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", $goldash_sql_params);
$goldash_logs = $wpdb->get_results($goldash_sql);
$pages = ceil($goldash_total / $per_page);

$goldash_event_types = $wpdb->get_col("SELECT DISTINCT event_type FROM {$goldash_table} ORDER BY event_type ASC");

$goldash_severity_labels = [
    'low'      => __('Normal', 'golden-dashboard'),
    'medium'   => __('Medium', 'golden-dashboard'),
    'high'     => __('Dangerous', 'golden-dashboard'),
    'critical' => __('Critical', 'golden-dashboard'),
];
$goldash_severity_classes = [
    'low'      => 'gdb-sev-low',
    'medium'   => 'gdb-sev-medium',
    'high'     => 'gdb-sev-high',
    'critical' => 'gdb-sev-critical',
];
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Wallet Security Log', 'golden-dashboard'); ?></h1>
    <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-settings&tab=security')); ?>" class="page-title-action"><?php esc_html_e('Back to security settings', 'golden-dashboard'); ?></a>
    <hr class="wp-header-end">

    <form method="get" action="" style="margin:20px 0; background:#f8fafc; padding:15px; border-radius:8px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
        <input type="hidden" name="page" value="gdb-security-log">

        <select name="severity">
            <option value=""><?php esc_html_e('All levels', 'golden-dashboard'); ?></option>
            <?php foreach ($goldash_severity_labels as $goldash_key => $goldash_label) : ?>
                <option value="<?php echo esc_attr($goldash_key); ?>" <?php selected($goldash_severity, $goldash_key); ?>><?php echo esc_html($goldash_label); ?></option>
            <?php endforeach; ?>
        </select>

        <select name="event_type">
            <option value=""><?php esc_html_e('All events', 'golden-dashboard'); ?></option>
            <?php foreach ($goldash_event_types as $goldash_et) : ?>
                <option value="<?php echo esc_attr($goldash_et); ?>" <?php selected($goldash_event_type, $goldash_et); ?>><?php echo esc_html($goldash_et); ?></option>
            <?php endforeach; ?>
        </select>

        <input type="text" class="date-picker" autocomplete="off" name="date_from" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_from)); ?>" placeholder="<?php esc_attr_e('From date', 'golden-dashboard'); ?>">
        <input type="text" class="date-picker" autocomplete="off" name="date_to" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_to)); ?>" placeholder="<?php esc_attr_e('To date', 'golden-dashboard'); ?>">

        <input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search user / message / IP...', 'golden-dashboard'); ?>" style="min-width:180px;">

        <button type="submit" class="button"><?php esc_html_e('Filter', 'golden-dashboard'); ?></button>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-security-log')); ?>" class="button"><?php esc_html_e('Reset', 'golden-dashboard'); ?></a>
    </form>

    <?php if ($goldash_logs) : ?>
        <div style="overflow-x:auto;">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:60px;"><?php esc_html_e('ID', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Event type', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Level', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Message', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('IP', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Date', 'golden-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($goldash_logs as $goldash_log) :
                        $goldash_user = $goldash_log->user_id ? get_userdata($goldash_log->user_id) : null;
                        $goldash_sev = $goldash_log->severity ?: 'low';
                        $goldash_sev_label = $goldash_severity_labels[$goldash_sev] ?? $goldash_sev;
                        $goldash_sev_class = $goldash_severity_classes[$goldash_sev] ?? '';
                    ?>
                        <tr>
                            <td><?php echo (int) $goldash_log->id; ?></td>
                            <td><?php echo $goldash_user ? esc_html($goldash_user->display_name) : ($goldash_log->user_id ? '#' . (int) $goldash_log->user_id : '-'); ?></td>
                            <td><code><?php echo esc_html($goldash_log->event_type); ?></code></td>
                            <td><span class="gdb-sev-badge <?php echo esc_attr($goldash_sev_class); ?>"><?php echo esc_html($goldash_sev_label); ?></span></td>
                            <td><?php echo esc_html($goldash_log->message); ?></td>
                            <td><code><?php echo esc_html($goldash_log->ip_address); ?></code></td>
                            <td><?php echo esc_html(function_exists('goldash_date_jalali') ? goldash_date_jalali($goldash_log->created_at, true) : $goldash_log->created_at); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="tablenav">
            <div class="tablenav-pages">
                <?php
                $goldash_base_url = admin_url('admin.php?page=gdb-security-log');
                echo wp_kses_post(paginate_links([
                    'base'      => add_query_arg('paged', '%#%', $goldash_base_url),
                    'format'    => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total'     => $pages,
                    'current'   => $page,
                ]));
                ?>
            </div>
        </div>
    <?php else : ?>
        <p><?php esc_html_e('No events found.', 'golden-dashboard'); ?></p>
    <?php endif; ?>
</div>

<style>
    .gdb-sev-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .gdb-sev-low { background: #e5e7eb; color: #4b5563; }
    .gdb-sev-medium { background: #fef3c7; color: #d97706; }
    .gdb-sev-high { background: #ffe5d0; color: #ff9800; }
    .gdb-sev-critical { background: #fee2e2; color: #dc3545; }
</style>
<?php // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange ?>

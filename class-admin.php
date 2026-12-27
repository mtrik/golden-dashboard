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

class Goldash_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_post_goldash_approve_withdraw', [$this, 'handle_approve']);
        add_action('admin_post_goldash_reject_withdraw', [$this, 'handle_reject']);
        add_action('admin_post_goldash_save_settings', [$this, 'handle_save_settings']);
        add_action('admin_post_goldash_save_security_settings', [$this, 'handle_save_security_settings']);
        add_action('admin_post_goldash_block_ip', [$this, 'handle_block_ip']);
        add_action('admin_post_goldash_unblock_ip', [$this, 'handle_unblock_ip']);
        add_action('admin_post_goldash_save_gold_type', [$this, 'handle_save_gold_type']);
        add_action('admin_post_goldash_delete_gold_type', [$this, 'handle_delete_gold_type']);
        add_action('admin_post_goldash_save_cashback_settings', [$this, 'handle_save_cashback_settings']);
        add_action('admin_post_goldash_update_transaction', [$this, 'handle_update_transaction']);
        add_action('admin_post_goldash_manual_credit', [$this, 'handle_manual_credit']);
        add_action('admin_post_goldash_delete_manual_transaction', [$this, 'handle_delete_manual_transaction']);
        add_action('wp_ajax_goldash_filter_withdraw_requests', [$this, 'handle_ajax_filter']);
        add_action('wp_ajax_goldash_search_users', [$this, 'ajax_search_users']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_post_goldash_export_transactions_csv', [$this, 'export_transactions_csv']);
        add_action('admin_post_goldash_export_withdraw_requests_csv', [$this, 'export_withdraw_requests_csv']);
        add_action('pre_get_posts', [$this, 'filter_orders_list_by_goldash_params']);
        add_filter('woocommerce_order_query_args', [$this, 'filter_hpos_orders_by_goldash_params']);
        add_filter('parent_file', [$this, 'fix_hidden_page_menu_highlight']);
        add_filter('submenu_file', [$this, 'fix_hidden_page_submenu_highlight']);
    }



    public function fix_hidden_page_menu_highlight($parent_file) {
        global $plugin_page;
        if (in_array($plugin_page, ['gdb-transaction-detail', 'gdb-security-log'], true)) {
            $parent_file = 'gdb-dashboard';
        }
        return $parent_file;
    }



    public function fix_hidden_page_submenu_highlight($submenu_file) {
        global $plugin_page;
        if ($plugin_page === 'gdb-transaction-detail') {
            
            
            $referer = wp_get_referer();
            if ($referer && strpos($referer, 'page=gdb-withdraw-requests') !== false) {
                return 'gdb-withdraw-requests';
            }
            return 'gdb-transactions-history';
        }
        if ($plugin_page === 'gdb-security-log') {
            return 'gdb-settings';
        }
        return $submenu_file;
    }



    public function filter_orders_list_by_goldash_params($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        global $pagenow;
        if ($pagenow !== 'edit.php' || $query->get('post_type') !== 'shop_order') {
            return;
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin list filter reading GET params to adjust a WooCommerce query; no data is written or changed here.
        if (!empty($_GET['goldash_meta_key']) && !empty($_GET['goldash_meta_value'])) {
            $query->set('meta_key', sanitize_key(wp_unslash($_GET['goldash_meta_key'])));
            $query->set('meta_value', sanitize_text_field(wp_unslash($_GET['goldash_meta_value'])));
        }
        if (!empty($_GET['goldash_statuses'])) {
            $statuses = array_map('sanitize_key', explode(',', sanitize_text_field(wp_unslash($_GET['goldash_statuses']))));
            $query->set('post_status', $statuses);
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
    }



    public function filter_hpos_orders_by_goldash_params($query_args) {
        if (!is_admin()) {
            return $query_args;
        }
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, WordPress.Security.NonceVerification.Recommended -- Optional read-only admin-only meta filter on a small WooCommerce order set; no data is written and no indexed alternative is available here.
        if (!empty($_GET['goldash_meta_key']) && !empty($_GET['goldash_meta_value'])) {
            $query_args['meta_key'] = sanitize_key(wp_unslash($_GET['goldash_meta_key']));
            $query_args['meta_value'] = sanitize_text_field(wp_unslash($_GET['goldash_meta_value']));
        }
        if (!empty($_GET['goldash_statuses'])) {
            $query_args['status'] = array_map('sanitize_key', explode(',', sanitize_text_field(wp_unslash($_GET['goldash_statuses']))));
        }
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, WordPress.Security.NonceVerification.Recommended
        return $query_args;
    }

    public function add_menu() {
        add_menu_page(
            __('Golden Dashboard', 'golden-dashboard'),
            __('Golden Dashboard', 'golden-dashboard'),
            'manage_options',
            'gdb-dashboard',
            [$this, 'render_dashboard_page'],
            'dashicons-awards',
            30
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Overview', 'golden-dashboard'),
            __('Overview', 'golden-dashboard'),
            'manage_options',
            'gdb-dashboard',
            [$this, 'render_dashboard_page']
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Wallet Withdrawal', 'golden-dashboard'),
            __('Wallet Withdrawal', 'golden-dashboard'),
            'manage_options',
            'gdb-withdraw-requests',
            [$this, 'render_withdraw_requests_page']
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Transaction History', 'golden-dashboard'),
            __('Transaction History', 'golden-dashboard'),
            'manage_options',
            'gdb-transactions-history',
            [$this, 'render_transactions_history_page']
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Manual Wallet Top-up', 'golden-dashboard'),
            __('Manual Top-up', 'golden-dashboard'),
            'manage_options',
            'gdb-manual-credit',
            [$this, 'render_manual_credit_page']
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Fee & Revenue Report', 'golden-dashboard'),
            __('Fee & Revenue Report', 'golden-dashboard'),
            'manage_options',
            'gdb-fee-report',
            [$this, 'render_fee_report_page']
        );

        add_submenu_page(
            'gdb-dashboard',
            __('Settings', 'golden-dashboard'),
            __('Settings', 'golden-dashboard'),
            'manage_options',
            'gdb-settings',
            [$this, 'render_settings_page']
        );

        add_submenu_page(
            null,
            __('Transaction Details', 'golden-dashboard'),
            __('Transaction Details', 'golden-dashboard'),
            'manage_options',
            'gdb-transaction-detail',
            [$this, 'render_transaction_detail_page']
        );

        add_submenu_page(
            null,
            __('Security Log', 'golden-dashboard'),
            __('Security Log', 'golden-dashboard'),
            'manage_options',
            'gdb-security-log',
            [$this, 'render_security_log_page']
        );
    }

    public function register_settings() {
        register_setting('goldash_settings_group', 'goldash_enable_admin_email', ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('goldash_settings_group', 'goldash_enable_user_email', ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('goldash_settings_group', 'goldash_withdraw_fee_percent', ['sanitize_callback' => 'floatval']);
        register_setting('goldash_settings_group', 'goldash_topup_min_amount', ['sanitize_callback' => 'floatval']);
        register_setting('goldash_settings_group', 'goldash_topup_max_amount', ['sanitize_callback' => 'floatval']);
    }

    

    public function render_dashboard_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-dashboard.php';
    }

    public function render_withdraw_requests_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-withdraw-requests.php';
    }

    public function render_transactions_history_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-transaction-history.php';
    }

    public function render_fee_report_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-fee-report.php';
    }

    public function render_transaction_detail_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-transaction-detail.php';
    }

    public function render_manual_credit_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-manual-credit.php';
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-settings.php';
    }

    public function render_security_log_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
        }
        include GOLDASH_ADMIN_PATH . 'admin-security-log.php';
    }

    

    private function get_filters_from_request($src) {
        $status   = isset($src['status']) ? sanitize_text_field(wp_unslash($src['status'])) : '';
        $search   = isset($src['search']) ? sanitize_text_field(wp_unslash($src['search'])) : '';
        $tracking = isset($src['tracking']) ? sanitize_text_field(wp_unslash($src['tracking'])) : '';

        $query = [];
        if ($status)        $query['status']  = $status;
        if ($search !== '') $query['search']  = $search;
        if ($tracking !== '') $query['tracking'] = $tracking;

        return [
            'query' => $query,
            'display' => [
                'status'   => $status,
                'search'   => $search,
                'tracking' => $tracking,
            ],
        ];
    }

    public function handle_ajax_filter() {
        check_ajax_referer('goldash_filter_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized access', 'golden-dashboard')], 403);
        }

        $filters = $this->get_filters_from_request($_POST);
        $per_page = 20;
        $page = isset($_POST['paged']) ? max(1, absint(wp_unslash($_POST['paged']))) : 1;

        $data = Goldash_Withdraw_Request::get_requests($filters['query'], $per_page, $page);
        
        ob_start();
        if ($data['items']) {
            $this->render_requests_table($data['items'], $data['total'], $data['pages'], $page);
        } else {
            echo '<p>' . esc_html__('No requests found.', 'golden-dashboard') . '</p>';
        }
        $html = ob_get_clean();

        wp_send_json_success([
            'html'  => $html,
            'total' => $data['total'],
        ]);
    }

    public function render_requests_table($requests, $total, $pages, $page) {
        if ($requests) :
            ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('ID', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Requested amount', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Fee', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Payable amount', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Tracking code', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Request date', 'golden-dashboard'); ?></th>
                        <th><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req) :
                        $user = get_userdata($req->user_id);
                        $status_meta = $this->get_status_meta($req->status);
                        $fee_amount = isset($req->fee_amount) ? $req->fee_amount : 0;
                        $net_amount = isset($req->net_amount) ? $req->net_amount : $req->amount;
                        ?>
                        <tr>
                            <td><?php echo absint($req->id); ?></td>
                            <td><?php echo $user ? esc_html($user->display_name) . ' (#' . absint($user->ID) . ')' : esc_html__('Unknown', 'golden-dashboard'); ?></td>
                            <td><?php echo wp_kses_post(goldash_price($req->amount)); ?></td>
                            <td><?php echo $fee_amount > 0 ? wp_kses_post(goldash_price($fee_amount)) : '-'; ?></td>
                            <td><strong><?php echo wp_kses_post(goldash_price($net_amount)); ?></strong></td>
                            <td><code><?php echo esc_html($req->tracking_code); ?></code></td>
                            <td><span class="gdb-status-badge gdb-status-<?php echo esc_attr($status_meta[0]); ?>"><?php echo esc_html($status_meta[1]); ?></span></td>
                            <td><?php echo esc_html(goldash_date_jalali($req->created_at, true)); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transaction-detail&id=' . $req->id)); ?>" class="button button-primary button-small">
                                    <?php esc_html_e('View & Manage', 'golden-dashboard'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="tablenav">
                <div class="tablenav-pages">
                    <?php
                    $base_url = admin_url('admin.php?page=gdb-withdraw-requests');
                    echo wp_kses_post(paginate_links([
                        'base'    => add_query_arg('paged', '%#%', $base_url),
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
            <p><?php esc_html_e('No requests found.', 'golden-dashboard'); ?></p>
        <?php endif;
    }

    private function get_status_meta($status) {
        $map = [
            'pending'    => ['pending', __('Under review', 'golden-dashboard')],
            'completed'  => ['completed', __('Approved', 'golden-dashboard')],
            'rejected'   => ['rejected', __('Rejected', 'golden-dashboard')],
            'processing' => ['processing', __('Processing', 'golden-dashboard')],
            'on-hold'    => ['on-hold', __('Pending', 'golden-dashboard')],
            'cancelled'  => ['cancelled', __('Cancelled', 'golden-dashboard')],
            'refunded'   => ['refunded', __('Refunded', 'golden-dashboard')],
            'failed'     => ['failed', __('Failed', 'golden-dashboard')],
        ];
        return isset($map[$status]) ? $map[$status] : ['default', $status];
    }

    public function handle_approve() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_approve_withdraw', 'goldash_approve_nonce');

        $request_id = isset($_POST['request_id']) ? absint(wp_unslash($_POST['request_id'])) : 0;
        $referer = wp_get_referer() ?: admin_url('admin.php?page=gdb-withdraw-requests');

        if (!$request_id) {
            wp_safe_redirect(add_query_arg('goldash_error', rawurlencode(__('Invalid request ID.', 'golden-dashboard')), $referer));
            exit;
        }

        $payment_data = [
            'bank_transaction_id' => sanitize_text_field((isset($_POST['bank_transaction_id']) ? wp_unslash($_POST['bank_transaction_id']) : '')),
            'admin_note'          => sanitize_text_field((isset($_POST['admin_note']) ? wp_unslash($_POST['admin_note']) : '')),
            'bank_date'           => goldash_normalize_admin_date_input(sanitize_text_field((isset($_POST['bank_date']) ? wp_unslash($_POST['bank_date']) : ''))),
        ];

        $result = Goldash_Withdraw_Request::approve($request_id, $payment_data);
        if (is_wp_error($result)) {
            wp_safe_redirect(add_query_arg('goldash_error', rawurlencode($result->get_error_message()), $referer));
            exit;
        }

        $this->save_audit_log($request_id, 'approved', get_current_user_id(), $payment_data['admin_note']);
        wp_safe_redirect(add_query_arg('message', 'approved', $referer));
        exit;
    }

    public function handle_reject() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_reject_withdraw', 'goldash_reject_nonce');

        $request_id = isset($_POST['request_id']) ? absint(wp_unslash($_POST['request_id'])) : 0;
        $referer = wp_get_referer() ?: admin_url('admin.php?page=gdb-withdraw-requests');

        if (!$request_id) {
            wp_safe_redirect(add_query_arg('goldash_error', rawurlencode(__('Invalid request ID.', 'golden-dashboard')), $referer));
            exit;
        }

        $reason = sanitize_text_field((isset($_POST['reason']) ? wp_unslash($_POST['reason']) : ''));
        $result = Goldash_Withdraw_Request::reject($request_id, $reason);
        if (is_wp_error($result)) {
            wp_safe_redirect(add_query_arg('goldash_error', rawurlencode($result->get_error_message()), $referer));
            exit;
        }

        $this->save_audit_log($request_id, 'rejected', get_current_user_id(), $reason);
        wp_safe_redirect(add_query_arg('message', 'rejected', $referer));
        exit;
    }

    public function handle_update_transaction() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_update_transaction', 'goldash_update_nonce');

        $transaction_id = isset($_POST['transaction_id']) ? absint(wp_unslash($_POST['transaction_id'])) : 0;
        if (!$transaction_id) {
            goldash_admin_redirect_error(__('Invalid transaction ID.', 'golden-dashboard'));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'goldash_wallet_transactions';

        $update_data = [
            'bank_transaction_id' => sanitize_text_field((isset($_POST['bank_transaction_id']) ? wp_unslash($_POST['bank_transaction_id']) : '')),
            'admin_note'          => sanitize_textarea_field((isset($_POST['admin_note']) ? wp_unslash($_POST['admin_note']) : '')),
            'bank_date'           => goldash_normalize_admin_date_input(sanitize_text_field((isset($_POST['bank_date']) ? wp_unslash($_POST['bank_date']) : ''))),
            'updated_at'          => current_time('mysql'),
        ];

        $wpdb->update(
            $table,
            $update_data,
            ['id' => $transaction_id],
            ['%s', '%s', '%s', '%s'],
            ['%d']
        );

        $this->save_audit_log($transaction_id, 'updated', get_current_user_id(), sprintf(
            /* translators: 1: bank transaction ID, 2: bank date, 3: admin note */
            __('Updated: transaction number=%1$s, deposit date=%2$s, note=%3$s', 'golden-dashboard'),
            $update_data['bank_transaction_id'],
            $update_data['bank_date'] ? goldash_date_jalali($update_data['bank_date'], false) : '',
            $update_data['admin_note']
        ));

        wp_safe_redirect(add_query_arg('message', 'updated', wp_get_referer()));
        exit;
    }

    public function export_withdraw_requests_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only CSV export of the same filters used on the list page; gated by the capability check above and no data is written or changed here.
        $status    = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        $date_from = isset($_GET['date_from']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_from']))) : '';
        $date_to   = isset($_GET['date_to']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_to']))) : '';
        $search    = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
        $user_id   = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $query = [];
        if ($status) {
            $query['status'] = $status;
        }
        if ($date_from) {
            $query['date_from'] = $date_from;
        }
        if ($date_to) {
            $query['date_to'] = $date_to;
        }
        if ($search !== '') {
            $query['search'] = $search;
        }
        if ($user_id) {
            $query['user_id'] = $user_id;
        }

        $data = Goldash_Withdraw_Request::get_requests($query, 10000, 1);

        $csv_safe = function ($value) {
            $value = (string) $value;
            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
                return "'" . $value;
            }
            return $value;
        };

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="withdraw-requests-' . gmdate('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, [
            __('ID', 'golden-dashboard'),
            __('User', 'golden-dashboard'),
            __('Requested amount', 'golden-dashboard'),
            __('Fee', 'golden-dashboard'),
            __('Payable amount', 'golden-dashboard'),
            __('Status', 'golden-dashboard'),
            __('Tracking code', 'golden-dashboard'),
            __('Request date', 'golden-dashboard'),
        ]);

        foreach ((array) $data['items'] as $req) {
            $user = get_userdata($req->user_id);
            fputcsv($output, [
                $req->id,
                $csv_safe($user ? $user->display_name : '#' . $req->user_id),
                $req->amount,
                $req->fee_amount,
                $req->net_amount,
                $req->status,
                $req->tracking_code,
                $req->created_at,
            ]);
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the php://output stream; no filesystem access is involved.
        fclose($output);
        exit;
    }

    public function export_transactions_csv() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'goldash_wallet_transactions';

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only CSV export using GET filters already validated by the current_user_can() check above; no data is written or changed here.
        $user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;
        $type = isset($_GET['type']) ? sanitize_text_field(wp_unslash($_GET['type'])) : '';
        $status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        $date_from = isset($_GET['date_from']) ? sanitize_text_field(wp_unslash($_GET['date_from'])) : '';
        $date_to = isset($_GET['date_to']) ? sanitize_text_field(wp_unslash($_GET['date_to'])) : '';
        $search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $where = ['1=1'];
        $params = [];

        if ($user_id) {
            $where[] = 'user_id = %d';
            $params[] = $user_id;
        }
        if ($type && in_array($type, ['credit', 'debit'])) {
            $where[] = 'type = %s';
            $params[] = $type;
        }
        if ($status) {
            $where[] = 'status = %s';
            $params[] = $status;
        }
        if ($date_from) {
            $where[] = 'DATE(created_at) >= %s';
            $params[] = $date_from;
        }
        if ($date_to) {
            $where[] = 'DATE(created_at) <= %s';
            $params[] = $date_to;
        }
        if ($search) {
            $where[] = '(description LIKE %s OR tracking_code LIKE %s OR transaction_type LIKE %s OR user_id IN (SELECT ID FROM ' . $wpdb->users . ' WHERE display_name LIKE %s OR user_login LIKE %s OR user_email LIKE %s))';
            $search_like = '%' . $wpdb->esc_like($search) . '%';
            $params = array_merge($params, [$search_like, $search_like, $search_like, $search_like, $search_like, $search_like]);
        }

        $where_sql = implode(' AND ', $where);
        // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $where_sql is built dynamically from a fixed set of %d/%s placeholders that are always pushed to $params in the same order and count; manually verified to match at every branch.
        $sql = $wpdb->prepare("SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC", $params);
        $transactions = $wpdb->get_results($sql);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="transactions-' . gmdate('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, [
            __('ID', 'golden-dashboard'),
            __('User', 'golden-dashboard'),
            __('Type', 'golden-dashboard'),
            __('Amount', 'golden-dashboard'),
            __('Fee', 'golden-dashboard'),
            __('Net amount', 'golden-dashboard'),
            __('Status', 'golden-dashboard'),
            __('Tracking code', 'golden-dashboard'),
            __('Created date', 'golden-dashboard'),
            __('Description', 'golden-dashboard'),
        ]);

        foreach ($transactions as $tx) {
            $user = get_userdata($tx->user_id);
            fputcsv($output, [
                $tx->id,
                $user ? $user->display_name : __('Unknown', 'golden-dashboard'),
                $tx->type === 'credit' ? __('Credit', 'golden-dashboard') : __('Withdrawal', 'golden-dashboard'),
                goldash_price_plain($tx->amount),
                isset($tx->fee_amount) ? goldash_price_plain($tx->fee_amount) : '',
                isset($tx->net_amount) ? goldash_price_plain($tx->net_amount) : goldash_price_plain($tx->amount),
                $tx->status,
                $tx->tracking_code,
                goldash_date_jalali($tx->created_at, true),
                goldash_localize_description($tx->description),
            ]);
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- $output is a php://output stream for direct CSV download, not a filesystem file; WP_Filesystem does not support this stream.
        fclose($output);
        exit;
    }

    public function handle_save_settings() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_save_settings', 'goldash_settings_nonce');

        
        
        
        $tab = sanitize_key((isset($_POST['goldash_settings_tab']) ? wp_unslash($_POST['goldash_settings_tab']) : 'general'));

        if ($tab === 'wallet') {
            update_option('goldash_withdraw_fee_percent', floatval((isset($_POST['goldash_withdraw_fee_percent']) ? wp_unslash($_POST['goldash_withdraw_fee_percent']) : 0)));
            update_option('goldash_topup_min_amount', max(0, floatval((isset($_POST['goldash_topup_min_amount']) ? wp_unslash($_POST['goldash_topup_min_amount']) : 0))));
            update_option('goldash_topup_max_amount', max(0, floatval((isset($_POST['goldash_topup_max_amount']) ? wp_unslash($_POST['goldash_topup_max_amount']) : 0))));
            if (isset($_POST['goldash_wallet_topup_product_id'])) {
                update_option('goldash_wallet_topup_product_id', absint(wp_unslash($_POST['goldash_wallet_topup_product_id'])));
            }
        } else {
            update_option('goldash_enable_admin_email', sanitize_text_field((isset($_POST['goldash_enable_admin_email']) ? wp_unslash($_POST['goldash_enable_admin_email']) : 'yes')));
            update_option('goldash_enable_user_email', sanitize_text_field((isset($_POST['goldash_enable_user_email']) ? wp_unslash($_POST['goldash_enable_user_email']) : 'yes')));
            update_option('goldash_uninstall_delete_tables', isset($_POST['goldash_uninstall_delete_tables']) ? true : false);
        }

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => $tab,
            'goldash_message' => rawurlencode(__('Settings saved successfully.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_save_security_settings() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_save_security_settings', 'goldash_security_nonce');

        update_option('goldash_security_rate_limit_enabled', isset($_POST['rate_limit_enabled']) ? '1' : '');
        update_option('goldash_security_rate_limit_window', max(1, absint((isset($_POST['rate_limit_window']) ? wp_unslash($_POST['rate_limit_window']) : 60))));
        update_option('goldash_security_rate_limit_max_attempts', max(1, absint((isset($_POST['rate_limit_max_attempts']) ? wp_unslash($_POST['rate_limit_max_attempts']) : 5))));
        update_option('goldash_security_rate_limit_block_duration', max(1, absint((isset($_POST['rate_limit_block_duration']) ? wp_unslash($_POST['rate_limit_block_duration']) : 300))));
        update_option('goldash_security_suspicious_amount_threshold', max(0, floatval((isset($_POST['suspicious_amount_threshold']) ? wp_unslash($_POST['suspicious_amount_threshold']) : 0))));
        update_option('goldash_security_require_verification_above', max(0, floatval((isset($_POST['require_verification_above']) ? wp_unslash($_POST['require_verification_above']) : 0))));
        update_option('goldash_security_alert_admin_on_suspicious', isset($_POST['alert_admin_on_suspicious']) ? '1' : '');
        update_option('goldash_security_max_daily_transactions', max(0, absint((isset($_POST['max_daily_transactions']) ? wp_unslash($_POST['max_daily_transactions']) : 0))));
        update_option('goldash_security_max_transaction_amount', max(0, floatval((isset($_POST['max_transaction_amount']) ? wp_unslash($_POST['max_transaction_amount']) : 0))));
        update_option('goldash_security_log_all_transactions', isset($_POST['log_all_transactions']) ? '1' : '');

        $ip_header_choice = isset($_POST['ip_header']) ? sanitize_text_field(wp_unslash($_POST['ip_header'])) : '';
        update_option(
            'goldash_security_ip_header',
            in_array($ip_header_choice, ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'], true) ? $ip_header_choice : ''
        );

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'security',
            'goldash_message' => rawurlencode(__('Security settings saved successfully.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_save_gold_type() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_save_gold_type', 'goldash_gold_type_nonce');

        if (!class_exists('Goldash_Gold_Wallet')) {
            wp_die(esc_html__('The gold wallet system is unavailable.', 'golden-dashboard'));
        }

        $id = absint((isset($_POST['id']) ? wp_unslash($_POST['id']) : 0));
        Goldash_Gold_Wallet::save_type($_POST, $id);

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'gold-wallet',
            'goldash_message' => rawurlencode(__('Gold wallet type saved.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_delete_gold_type() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_delete_gold_type', 'goldash_delete_gold_type_nonce');

        if (class_exists('Goldash_Gold_Wallet')) {
            Goldash_Gold_Wallet::delete_type(absint((isset($_POST['id']) ? wp_unslash($_POST['id']) : 0)));
        }

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'gold-wallet',
            'goldash_message' => rawurlencode(__('Gold wallet type deleted.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_save_cashback_settings() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_save_cashback_settings', 'goldash_cashback_nonce');

        update_option('goldash_cashback_topup_enabled', isset($_POST['cashback_topup_enabled']) ? '1' : '');
        update_option('goldash_cashback_topup_percent', max(0, min(100, floatval((isset($_POST['cashback_topup_percent']) ? wp_unslash($_POST['cashback_topup_percent']) : 0)))));

        update_option('goldash_cashback_gold_enabled', isset($_POST['cashback_gold_enabled']) ? '1' : '');
        update_option('goldash_cashback_gold_percent', max(0, min(100, floatval((isset($_POST['cashback_gold_percent']) ? wp_unslash($_POST['cashback_gold_percent']) : 0)))));

        update_option('goldash_cashback_order_enabled', isset($_POST['cashback_order_enabled']) ? '1' : '');
        update_option('goldash_cashback_order_percent', max(0, min(100, floatval((isset($_POST['cashback_order_percent']) ? wp_unslash($_POST['cashback_order_percent']) : 0)))));

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'cashback',
            'goldash_message' => rawurlencode(__('Cashback settings saved successfully.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_block_ip() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_block_ip', 'goldash_block_ip_nonce');

        $ip = sanitize_text_field((isset($_POST['ip_address']) ? wp_unslash($_POST['ip_address']) : ''));
        $reason = sanitize_text_field((isset($_POST['reason']) ? wp_unslash($_POST['reason']) : ''));

        if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
            Goldash_Security::block_ip($ip, $reason, get_current_user_id());
        }

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'security',
            'goldash_message' => rawurlencode(__('IP blocked.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    public function handle_unblock_ip() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_unblock_ip', 'goldash_unblock_ip_nonce');

        Goldash_Security::unblock_ip(absint((isset($_POST['id']) ? wp_unslash($_POST['id']) : 0)));

        $redirect = add_query_arg([
            'page'        => 'gdb-settings',
            'tab'         => 'security',
            'goldash_message' => rawurlencode(__('Unblocked successfully.', 'golden-dashboard')),
        ], admin_url('admin.php'));
        wp_safe_redirect($redirect);
        exit;
    }

    

    public function handle_manual_credit() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_manual_credit_action', 'goldash_manual_credit_nonce');

        $user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
        $type = isset($_POST['transaction_type']) ? sanitize_text_field(wp_unslash($_POST['transaction_type'])) : '';
        
        
        
        
        
        
        
        
        $amount = isset($_POST['amount']) ? goldash_storage_amount(floatval(wp_unslash($_POST['amount']))) : 0;
        $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';

        if (!$user_id || !get_userdata($user_id)) {
            goldash_admin_redirect_error(__('Invalid user.', 'golden-dashboard'));
        }
        if (!in_array($type, ['credit', 'debit'])) {
            goldash_admin_redirect_error(__('Invalid transaction type.', 'golden-dashboard'));
        }
        if ($amount <= 0) {
            goldash_admin_redirect_error(__('The amount must be greater than zero.', 'golden-dashboard'));
        }

        
        $fee_amount = 0;
        $net_amount = $amount;
        if ($type === 'debit') {
            $fee_type = isset($_POST['fee_type']) ? sanitize_text_field(wp_unslash($_POST['fee_type'])) : 'percent';
            $fee_value = isset($_POST['fee_value']) ? floatval(wp_unslash($_POST['fee_value'])) : 0;
            if ($fee_value > 0) {
                if ($fee_type === 'fixed') {
                    $fee_amount = goldash_storage_amount($fee_value);
                } else {
                    $fee_amount = $amount * (min($fee_value, 100) / 100);
                }
                $fee_amount = min($fee_amount, $amount); 
                $net_amount = $amount - $fee_amount;
            }
        }

        
        
        $created_at = current_time('mysql');
        if (!empty($_POST['transaction_date'])) {
            $tx_date = goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_POST['transaction_date'])));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tx_date)) {
                $created_at = $tx_date . ' ' . gmdate('H:i:s', current_time('timestamp'));
            }
        }

        $result = self::process_manual_transaction($user_id, $type, $amount, $description, [
            'fee_amount'  => $fee_amount,
            'net_amount'  => $net_amount,
            'created_at'  => $created_at,
        ]);
        if (is_wp_error($result)) {
            goldash_admin_redirect_error($result->get_error_message());
        }

        $return_url = !empty($_POST['goldash_return_url']) ? esc_url_raw(wp_unslash($_POST['goldash_return_url'])) : wp_get_referer();
        wp_safe_redirect(add_query_arg(['message' => 'success', 'user_id' => $user_id], $return_url ?: admin_url()));
        exit;
    }



    public function handle_delete_manual_transaction() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized access', 'golden-dashboard'));
        }
        check_admin_referer('goldash_delete_manual_transaction_action', 'goldash_delete_manual_transaction_nonce');

        global $wpdb;
        $table_transactions = $wpdb->prefix . 'goldash_wallet_transactions';
        $table_wallet = $wpdb->prefix . 'goldash_user_wallet';

        $transaction_id = isset($_POST['transaction_id']) ? absint(wp_unslash($_POST['transaction_id'])) : 0;
        $user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;

        $tx = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_transactions} WHERE id = %d AND user_id = %d", $transaction_id, $user_id));
        if (!$tx || !in_array($tx->transaction_type, ['admin_credit', 'admin_debit'])) {
            goldash_admin_redirect_error(__('This transaction cannot be deleted.', 'golden-dashboard'));
        }

        
        
        $reverse_effect = ($tx->type === 'credit') ? -1 * (float) $tx->amount : (float) $tx->amount;

        $wpdb->query('START TRANSACTION');
        try {
            $wallet = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_wallet} WHERE user_id = %d FOR UPDATE", $user_id));
            if (!$wallet) {
                throw new Exception(__('This user\'s wallet was not found.', 'golden-dashboard'));
            }

            $new_balance = $wallet->balance + $reverse_effect;
            if ($new_balance < 0) {
                throw new Exception(__('Deleting this transaction would make the user\'s balance negative.', 'golden-dashboard'));
            }

            $new_total_credit = $wallet->total_credit - (($tx->type === 'credit') ? $tx->amount : 0);
            $new_total_debit = $wallet->total_debit - (($tx->type === 'debit') ? $tx->amount : 0);

            $wpdb->update(
                $table_wallet,
                ['balance' => $new_balance, 'total_credit' => max(0, $new_total_credit), 'total_debit' => max(0, $new_total_debit), 'updated_at' => current_time('mysql')],
                ['user_id' => $user_id],
                ['%f', '%f', '%f', '%s'],
                ['%d']
            );

            $wpdb->delete($table_transactions, ['id' => $transaction_id], ['%d']);

            $wpdb->query('COMMIT');
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            goldash_admin_redirect_error($e->getMessage());
        }

        $this->save_audit_log(0, 'deleted', get_current_user_id(), sprintf(
            /* translators: 1: transaction ID, 2: amount, 3: user ID */
            __('Manual transaction #%1$d deleted (amount: %2$s, user: %3$d) by admin', 'golden-dashboard'),
            $transaction_id,
            goldash_price_plain($tx->amount),
            $user_id
        ));

        $return_url = !empty($_POST['goldash_return_url']) ? esc_url_raw(wp_unslash($_POST['goldash_return_url'])) : wp_get_referer();
        wp_safe_redirect(add_query_arg(['message' => 'updated', 'user_id' => $user_id], remove_query_arg(['edit_tx', 'goldash_error'], $return_url ?: admin_url())));
        exit;
    }

    public function ajax_search_users() {
        check_ajax_referer('goldash_search_users_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('Unauthorized access', 'golden-dashboard'));
        }

        $term = isset($_GET['term']) ? sanitize_text_field(wp_unslash($_GET['term'])) : '';
        if (strlen($term) < 2) {
            wp_send_json_success([]);
        }

        $users = get_users([
            'search' => '*' . $term . '*',
            'search_columns' => ['user_login', 'user_email', 'display_name'],
            'number' => 20,
            'fields' => ['ID', 'display_name', 'user_email'],
        ]);

        $results = [];
        foreach ($users as $user) {
            $results[] = [
                'id' => $user->ID,
                'display_name' => $user->display_name,
                'user_email' => $user->user_email,
                'text' => $user->display_name . ' (' . $user->user_email . ')',
            ];
        }

        wp_send_json_success($results);
    }

    public static function process_manual_transaction($user_id, $type, $amount, $description = '', $extra = []) {
        global $wpdb;
        $user_id = absint($user_id);
        $amount = floatval($amount);
        $type = $type === 'credit' ? 'credit' : 'debit';

        
        
        
        
        $fee_amount = ($type === 'debit' && !empty($extra['fee_amount'])) ? min(floatval($extra['fee_amount']), $amount) : 0;
        $net_amount = $amount - $fee_amount;
        $created_at = !empty($extra['created_at']) ? $extra['created_at'] : current_time('mysql');

        if ($user_id <= 0 || $amount <= 0) {
            return new WP_Error('invalid_data', __('The submitted data is invalid.', 'golden-dashboard'));
        }

        $balance_before = Goldash_Wallet::balance($user_id);
        if ($type === 'debit' && $amount > $balance_before) {
            return new WP_Error('insufficient_balance', __('The user\'s balance is insufficient for this withdrawal.', 'golden-dashboard'));
        }

        $balance_after = ($type === 'credit') ? $balance_before + $amount : $balance_before - $amount;

        $table_transactions = $wpdb->prefix . 'goldash_wallet_transactions';
        $table_wallet = $wpdb->prefix . 'goldash_user_wallet';

        $wpdb->query('START TRANSACTION');

        try {
            $wallet = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_wallet} WHERE user_id = %d FOR UPDATE", $user_id));
            if (!$wallet) {
                $wpdb->insert(
                    $table_wallet,
                    [
                        'user_id' => $user_id,
                        'balance' => $balance_after,
                        'total_credit' => ($type === 'credit') ? $amount : 0,
                        'total_debit' => ($type === 'debit') ? $amount : 0,
                        'created_at' => current_time('mysql'),
                        'updated_at' => current_time('mysql'),
                    ],
                    ['%d', '%f', '%f', '%f', '%s', '%s']
                );
                if ($wpdb->last_error) {
                    throw new Exception($wpdb->last_error);
                }
            } else {
                $new_balance = ($type === 'credit') ? $wallet->balance + $amount : $wallet->balance - $amount;
                $new_total_credit = ($type === 'credit') ? $wallet->total_credit + $amount : $wallet->total_credit;
                $new_total_debit = ($type === 'debit') ? $wallet->total_debit + $amount : $wallet->total_debit;
                $wpdb->update(
                    $table_wallet,
                    [
                        'balance' => $new_balance,
                        'total_credit' => $new_total_credit,
                        'total_debit' => $new_total_debit,
                        'updated_at' => current_time('mysql'),
                    ],
                    ['user_id' => $user_id],
                    ['%f', '%f', '%f', '%s'],
                    ['%d']
                );
                if ($wpdb->last_error) {
                    throw new Exception($wpdb->last_error);
                }
            }

            $tracking_code = function_exists('goldash_generate_tracking_code') ? goldash_generate_tracking_code() : wp_rand(100000000000, 999999999999);
            $transaction_type = ($type === 'credit') ? 'admin_credit' : 'admin_debit';
            $desc = $description ?: (($type === 'credit') ? __('Manual top-up by admin', 'golden-dashboard') : __('Manual withdrawal by admin', 'golden-dashboard'));
            if ($fee_amount > 0) {
                $desc .= ' - ' . sprintf(
                    /* translators: 1: fee amount, 2: net amount */
                    __('Fee: %1$s - Payable amount: %2$s', 'golden-dashboard'),
                    goldash_price_plain($fee_amount),
                    goldash_price_plain($net_amount)
                );
            }
            /* translators: %s: tracking code */
            $desc .= ' - ' . sprintf(__('Tracking code: %s', 'golden-dashboard'), $tracking_code);

            $wpdb->insert(
                $table_transactions,
                [
                    'user_id' => $user_id,
                    'type' => $type,
                    'amount' => $amount,
                    'fee_amount' => $fee_amount,
                    'net_amount' => $net_amount,
                    'balance_before' => $balance_before,
                    'balance_after' => $balance_after,
                    'transaction_type' => $transaction_type,
                    'reference_id' => 0,
                    'description' => $desc,
                    'status' => 'completed',
                    'tracking_code' => $tracking_code,
                    'created_by' => get_current_user_id(),
                    'ip_address' => goldash_get_client_ip(),
                    'user_agent' => substr(sanitize_text_field((isset($_SERVER['HTTP_USER_AGENT']) ? wp_unslash($_SERVER['HTTP_USER_AGENT']) : '')), 0, 255),
                    'created_at' => $created_at,
                    'updated_at' => current_time('mysql'),
                ],
                [
                    '%d', '%s', '%f', '%f', '%f', '%f', '%f', '%s', '%d', '%s',
                    '%s', '%s', '%d', '%s', '%s', '%s', '%s'
                ]
            );
            if ($wpdb->last_error) {
                throw new Exception($wpdb->last_error);
            }

            $wpdb->query('COMMIT');

            $audit_log_table = $wpdb->prefix . 'goldash_audit_log';
            $wpdb->insert(
                $audit_log_table,
                [
                    'transaction_id' => $wpdb->insert_id,
                    'user_id' => get_current_user_id(),
                    'action' => 'manual_' . $type,
                    'note' => $description,
                    'created_at' => current_time('mysql'),
                ],
                ['%d', '%d', '%s', '%s', '%s']
            );

            return [
                'new_balance' => $balance_after,
                'transaction_id' => $wpdb->insert_id,
            ];

        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('transaction_failed', $e->getMessage());
        }
    }

    

    private function save_audit_log($transaction_id, $action, $user_id, $note = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'goldash_audit_log';
        $wpdb->insert(
            $table,
            [
                'transaction_id' => $transaction_id,
                'user_id' => $user_id,
                'action' => $action,
                'note' => $note,
                'created_at' => current_time('mysql'),
            ],
            ['%d', '%d', '%s', '%s', '%s']
        );
    }

    private function get_audit_log($transaction_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'goldash_audit_log';
        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$table} WHERE transaction_id = %d ORDER BY id DESC", $transaction_id)
        );
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'gdb-') === false) {
            return;
        }

        wp_enqueue_style(
            'gdb-admin',
            GOLDASH_URL . 'assets/css/admin.css',
            [],
            goldash_asset_version('assets/css/admin.css')
        );

        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        $parsidate_active = defined('WP_PARSI_URL') && defined('WP_PARSI_VER');

        if ($parsidate_active) {
            $debug_suffix = (defined('WP_PARSI_DEBUG_MODE') && WP_PARSI_DEBUG_MODE) ? '' : '.min';
            wp_enqueue_script(
                'gdb-parsidate-datepicker',
                WP_PARSI_URL . 'assets/js-admin/jalalidatepicker.min.js',
                [],
                WP_PARSI_VER,
                true
            );
            wp_enqueue_style(
                'gdb-parsidate-datepicker',
                WP_PARSI_URL . 'assets/css-admin/jalalidatepicker' . $debug_suffix . '.css',
                [],
                WP_PARSI_VER
            );
        } else {
            wp_enqueue_script('jquery-ui-datepicker');
        }

        if (strpos($hook, 'gdb-manual-credit') !== false || strpos($hook, 'gdb-fee-report') !== false) {
            wp_enqueue_script('select2');
            wp_enqueue_style('select2');
        }

        wp_enqueue_script(
            'gdb-admin',
            GOLDASH_URL . 'assets/js/admin.js',
            $parsidate_active ? ['jquery'] : ['jquery', 'jquery-ui-datepicker'],
            goldash_asset_version('assets/js/admin.js'),
            true
        );

        wp_localize_script('gdb-admin', 'gdbAdminVars', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('goldash_filter_nonce'),
            'parsidateActive' => $parsidate_active,
            'i18n' => [
                'requestApproved'   => __('The request was approved successfully.', 'golden-dashboard'),
                'requestRejected'   => __('The request was rejected successfully.', 'golden-dashboard'),
                'settingsSaved'     => __('Settings saved successfully.', 'golden-dashboard'),
                'infoUpdated'       => __('Information updated successfully.', 'golden-dashboard'),
                'operationSuccess'  => __('Operation completed successfully.', 'golden-dashboard'),
            ],
        ]);
    }
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

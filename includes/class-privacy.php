<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
// This file works directly with Golden Dashboard's own custom database tables, which have no WordPress core
// API equivalent. Every value that varies by request is passed through $wpdb->prepare().
if (!defined('ABSPATH')) {
    exit;
}

class Goldash_Privacy
{
    private $per_page = 50;

    public function __construct()
    {
        add_action('admin_init', [$this, 'add_privacy_policy_content']);
        add_filter('wp_privacy_personal_data_exporters', [$this, 'register_exporter']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'register_eraser']);
    }

    public function add_privacy_policy_content()
    {
        if (!function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        $content = '<p>' . esc_html__('For every wallet transaction and security event, Golden Dashboard stores the user\'s IP address, browser information (user agent) and the transaction details (amount, status, description and tracking code). This data is used to keep wallets secure, detect suspicious activity and keep accounting records. Financial records are retained for accounting purposes; the IP address and browser information can be erased on request.', 'golden-dashboard') . '</p>';

        wp_add_privacy_policy_content('Golden Dashboard', wp_kses_post($content));
    }

    public function register_exporter($exporters)
    {
        $exporters['golden-dashboard'] = [
            'exporter_friendly_name' => __('Golden Dashboard', 'golden-dashboard'),
            'callback'               => [$this, 'export_user_data'],
        ];

        return $exporters;
    }

    public function register_eraser($erasers)
    {
        $erasers['golden-dashboard'] = [
            'eraser_friendly_name' => __('Golden Dashboard', 'golden-dashboard'),
            'callback'             => [$this, 'erase_user_data'],
        ];

        return $erasers;
    }

    public function export_user_data($email_address, $page = 1)
    {
        global $wpdb;

        $user = get_user_by('email', $email_address);
        if (!$user) {
            return ['data' => [], 'done' => true];
        }

        $page   = max(1, (int) $page);
        $offset = ($page - 1) * $this->per_page;
        $data   = [];

        $table_trans = $wpdb->prefix . 'goldash_wallet_transactions';
        $rows        = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table_trans} WHERE user_id = %d ORDER BY id ASC LIMIT %d OFFSET %d",
                $user->ID,
                $this->per_page,
                $offset
            )
        );

        foreach ((array) $rows as $row) {
            $data[] = [
                'group_id'    => 'gdb-transactions',
                'group_label' => __('Wallet Transactions', 'golden-dashboard'),
                'item_id'     => 'gdb-transaction-' . $row->id,
                'data'        => [
                    ['name' => __('Date', 'golden-dashboard'), 'value' => $row->created_at],
                    ['name' => __('Type', 'golden-dashboard'), 'value' => $row->transaction_type],
                    ['name' => __('Amount', 'golden-dashboard'), 'value' => $row->amount],
                    ['name' => __('Status', 'golden-dashboard'), 'value' => $row->status],
                    ['name' => __('Description', 'golden-dashboard'), 'value' => goldash_localize_description($row->description)],
                    ['name' => __('Tracking code', 'golden-dashboard'), 'value' => $row->tracking_code],
                    ['name' => __('IP Address', 'golden-dashboard'), 'value' => $row->ip_address],
                    ['name' => __('Browser', 'golden-dashboard'), 'value' => $row->user_agent],
                ],
            ];
        }

        $done = count((array) $rows) < $this->per_page;

        if ($done) {
            $table_log = $wpdb->prefix . 'goldash_wallet_security_log';
            $events    = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$table_log} WHERE user_id = %d ORDER BY id ASC", $user->ID)
            );

            foreach ((array) $events as $event) {
                $data[] = [
                    'group_id'    => 'gdb-security-log',
                    'group_label' => __('Wallet security events', 'golden-dashboard'),
                    'item_id'     => 'gdb-security-event-' . $event->id,
                    'data'        => [
                        ['name' => __('Date', 'golden-dashboard'), 'value' => $event->created_at],
                        ['name' => __('Event type', 'golden-dashboard'), 'value' => $event->event_type],
                        ['name' => __('Message', 'golden-dashboard'), 'value' => $event->message],
                        ['name' => __('IP Address', 'golden-dashboard'), 'value' => $event->ip_address],
                        ['name' => __('Browser', 'golden-dashboard'), 'value' => $event->user_agent],
                    ],
                ];
            }
        }

        return ['data' => $data, 'done' => $done];
    }

    public function erase_user_data($email_address, $page = 1)
    {
        global $wpdb;

        $user = get_user_by('email', $email_address);
        if (!$user) {
            return ['items_removed' => false, 'items_retained' => false, 'messages' => [], 'done' => true];
        }

        $table_trans = $wpdb->prefix . 'goldash_wallet_transactions';
        $table_log   = $wpdb->prefix . 'goldash_wallet_security_log';

        $anonymized_transactions = (int) $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_trans} SET ip_address = '', user_agent = '', session_id = '' WHERE user_id = %d AND (ip_address <> '' OR user_agent <> '' OR session_id <> '')",
                $user->ID
            )
        );

        $anonymized_events = (int) $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_log} SET ip_address = '', user_agent = '', request_data = '' WHERE user_id = %d AND (ip_address <> '' OR user_agent <> '' OR request_data <> '')",
                $user->ID
            )
        );

        return [
            'items_removed'  => ($anonymized_transactions + $anonymized_events) > 0,
            'items_retained' => true,
            'messages'       => [
                __('Wallet financial records are retained for accounting purposes; only their IP address and browser information were erased.', 'golden-dashboard'),
            ],
            'done'           => true,
        ];
    }
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

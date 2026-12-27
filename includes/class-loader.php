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

class Goldash_Loader
{
    private static $booted = false;
    private static $db_version = '1.0.0';

    public function __construct()
    {
        register_activation_hook(GOLDASH_FILE, [$this, 'install']);
        register_deactivation_hook(GOLDASH_FILE, [$this, 'deactivate']);

        $this->includes();

        add_action('plugins_loaded', ['Goldash_Migrator', 'run'], 0);
        add_action('plugins_loaded', [$this, 'load_textdomain'], 1);
        add_action('plugins_loaded', [$this, 'boot'], 20);
        add_action('plugins_loaded', [$this, 'check_db_version'], 10);
    }

    public function load_textdomain()
    {
        // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- This plugin is distributed outside WordPress.org (GitHub/self-hosted), so WordPress's automatic translation loading for wordpress.org-hosted plugins does not apply; this explicit call is required for the bundled /languages translations to load at all.
        load_plugin_textdomain('golden-dashboard', false, dirname(plugin_basename(GOLDASH_FILE)) . '/languages');
    }

    private function includes()
    {
        $files = [
            'helpers.php',
            'class-migrator.php',
            'class-privacy.php',
            'class-wallet.php',
            'class-security.php',
            'class-cashback.php',
            'class-gold-wallet.php',
            'class-shortcodes.php',
            'class-assets.php',
            'class-ajax.php',
            'class-wallet-topup.php',
            'class-withdraw-request.php',
            'class-wallet-withdraw.php',
        ];

        foreach ($files as $file) {
            $path = GOLDASH_PATH . 'includes/' . $file;
            if (file_exists($path)) {
                require_once $path;
            }
        }
    }

    public function boot()
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        if (get_option(Goldash_Migrator::FAILED)) {
            add_action('admin_notices', ['Goldash_Migrator', 'admin_notice']);
            return;
        }
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', [$this, 'woocommerce_missing_notice']);
        }

        if (class_exists('Goldash_Assets')) {
            new Goldash_Assets();
        }

        if (class_exists('Goldash_Shortcodes')) {
            new Goldash_Shortcodes();
        }
        if (class_exists('Goldash_Privacy')) {
            new Goldash_Privacy();
        }

        if (class_exists('Goldash_Ajax')) {
            new Goldash_Ajax();
        }

        
        
        
        if (is_admin()) {
            $this->load_admin_class();
        }

        if (class_exists('WooCommerce') && class_exists('Goldash_Wallet_Topup')) {
            static $wallet_topup = null;
            if (!$wallet_topup) {
                $wallet_topup = new Goldash_Wallet_Topup();
            }
        }

        if (class_exists('WooCommerce') && class_exists('Goldash_Gold_Wallet')) {
            static $gold_wallet = null;
            if (!$gold_wallet) {
                $gold_wallet = new Goldash_Gold_Wallet();
            }
        }

        if (class_exists('WooCommerce') && class_exists('Goldash_Cashback')) {
            static $cashback = null;
            if (!$cashback) {
                $cashback = new Goldash_Cashback();
            }
        }

        add_action('elementor/init', function () {
            if (!did_action('elementor/loaded')) {
                return;
            }

            $base_file = GOLDASH_PATH . 'includes/class-base-widget.php';
            if (file_exists($base_file)) {
                require_once $base_file;
            }

            $elementor_file = GOLDASH_PATH . 'includes/class-elementor.php';
            if (file_exists($elementor_file)) {
                require_once $elementor_file;
            }

            if (class_exists('Goldash_Elementor')) {
                new Goldash_Elementor();
            }
        });
    }



    public function woocommerce_missing_notice()
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-warning"><p>' . esc_html__('Golden Dashboard needs WooCommerce for wallet top-ups, gold purchases and cashback. Please install and activate WooCommerce.', 'golden-dashboard') . '</p></div>';
    }

    private function ensure_innodb_tables()
    {
        global $wpdb;

        $tables = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME LIKE %s',
                DB_NAME,
                $wpdb->esc_like($wpdb->prefix . 'goldash_') . '%'
            )
        );

        foreach ((array) $tables as $table) {
            if (strtoupper((string) $table->ENGINE) !== 'INNODB') {
                $wpdb->query("ALTER TABLE `{$table->TABLE_NAME}` ENGINE=InnoDB");
            }
        }
    }

    private function load_admin_class()
    {
        $admin_class = GOLDASH_ADMIN_PATH . 'class-admin.php';
        if (file_exists($admin_class)) {
            require_once $admin_class;
        }

        if (class_exists('Goldash_Admin') && !did_action('goldash_admin_loaded')) {
            new Goldash_Admin();
            do_action('goldash_admin_loaded');
        }
    }





    public function install()
    {
        global $wpdb;

        if (!Goldash_Migrator::run()) {
            return;
        }


        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        
        $table_wallet = $wpdb->prefix . 'goldash_user_wallet';
        $sql_wallet = "CREATE TABLE $table_wallet (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            balance decimal(20,2) NOT NULL DEFAULT '0.00',
            total_credit decimal(20,2) NOT NULL DEFAULT '0.00',
            total_debit decimal(20,2) NOT NULL DEFAULT '0.00',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_wallet);

        $this->add_index_if_not_exists($table_wallet, 'user_id', 'user_id');

        
        $table_trans = $wpdb->prefix . 'goldash_wallet_transactions';
        $sql_trans = "CREATE TABLE $table_trans (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            type varchar(20) NOT NULL,
            amount decimal(20,2) NOT NULL,
            fee_amount decimal(20,2) DEFAULT '0.00',
            net_amount decimal(20,2) DEFAULT '0.00',
            balance_before decimal(20,2) NOT NULL,
            balance_after decimal(20,2) NOT NULL,
            transaction_type varchar(50) NOT NULL,
            reference_id bigint(20) DEFAULT '0',
            description text,
            status varchar(20) DEFAULT 'completed',
            tracking_code varchar(12) DEFAULT '',
            admin_note text,
            bank_transaction_id varchar(100) DEFAULT '',
            bank_date varchar(50) DEFAULT '',
            meta_data text,
            created_by bigint(20) DEFAULT '0',
            ip_address varchar(45) DEFAULT '',
            user_agent varchar(255) DEFAULT '',
            session_id varchar(128) DEFAULT '',
            is_suspicious tinyint(1) DEFAULT '0',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_trans);

        $this->add_index_if_not_exists($table_trans, 'user_id', 'user_id');
        $this->add_index_if_not_exists($table_trans, 'status', 'status');
        $this->add_index_if_not_exists($table_trans, 'tracking_code', 'tracking_code');
        $this->add_index_if_not_exists($table_trans, 'transaction_type', 'transaction_type');

        $this->upgrade_tables();

        
        $table_log = $wpdb->prefix . 'goldash_wallet_security_log';
        $sql_log = "CREATE TABLE $table_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            event_type varchar(50) NOT NULL,
            severity varchar(20) DEFAULT 'low',
            message text,
            ip_address varchar(45) DEFAULT '',
            user_agent varchar(255) DEFAULT '',
            request_data text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_log);

        $this->add_index_if_not_exists($table_log, 'user_id', 'user_id');
        $this->add_index_if_not_exists($table_log, 'event_type', 'event_type');

        
        $table_audit = $wpdb->prefix . 'goldash_audit_log';
        $sql_audit = "CREATE TABLE $table_audit (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            transaction_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            action varchar(50) NOT NULL,
            note text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_audit);

        $this->add_index_if_not_exists($table_audit, 'transaction_id', 'transaction_id');

        
        $table_rate_limit = $wpdb->prefix . 'goldash_wallet_rate_limit';
        $sql_rate_limit = "CREATE TABLE $table_rate_limit (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            identifier varchar(100) NOT NULL,
            action_type varchar(50) NOT NULL,
            attempt_count int(11) DEFAULT '1',
            last_attempt datetime DEFAULT CURRENT_TIMESTAMP,
            blocked_until datetime DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY idx_identifier_action (identifier, action_type)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_rate_limit);

        $this->add_index_if_not_exists($table_rate_limit, 'idx_blocked', 'blocked_until');

        
        $table_blocked_ips = $wpdb->prefix . 'goldash_wallet_blocked_ips';
        $sql_blocked_ips = "CREATE TABLE $table_blocked_ips (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            ip_address varchar(45) NOT NULL,
            reason text,
            blocked_by bigint(20) DEFAULT '0',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_ip (ip_address)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_blocked_ips);

        

        
        $table_gold_types = $wpdb->prefix . 'goldash_gold_wallet_types';
        $sql_gold_types = "CREATE TABLE $table_gold_types (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(150) NOT NULL,
            unit_label varchar(30) NOT NULL DEFAULT 'گرم',
            wc_product_id bigint(20) NOT NULL,
            suggested_amounts text,
            min_amount decimal(20,6) NOT NULL DEFAULT '0.000000',
            max_amount decimal(20,6) NOT NULL DEFAULT '0.000000',
            step_amount decimal(20,6) NOT NULL DEFAULT '0.100000',
            payment_mode varchar(20) NOT NULL DEFAULT 'wallet_only',
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_gold_types);

        
        $table_user_gold = $wpdb->prefix . 'goldash_user_metal_wallet';
        $sql_user_gold = "CREATE TABLE $table_user_gold (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            gold_type_id bigint(20) NOT NULL,
            balance decimal(20,6) NOT NULL DEFAULT '0.000000',
            total_credit decimal(20,6) NOT NULL DEFAULT '0.000000',
            total_debit decimal(20,6) NOT NULL DEFAULT '0.000000',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_user_type (user_id, gold_type_id)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_user_gold);

        
        
        $table_metal_trans = $wpdb->prefix . 'goldash_metal_transactions';
        $sql_metal_trans = "CREATE TABLE $table_metal_trans (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            gold_type_id bigint(20) NOT NULL,
            type varchar(20) NOT NULL,
            quantity decimal(20,6) NOT NULL,
            price_per_unit decimal(20,2) NOT NULL DEFAULT '0.00',
            rial_amount decimal(20,2) NOT NULL DEFAULT '0.00',
            fee_amount decimal(20,2) NOT NULL DEFAULT '0.00',
            net_rial_amount decimal(20,2) NOT NULL DEFAULT '0.00',
            balance_before decimal(20,6) NOT NULL DEFAULT '0.000000',
            balance_after decimal(20,6) NOT NULL DEFAULT '0.000000',
            payment_mode varchar(20) NOT NULL DEFAULT 'wallet',
            reference_id bigint(20) DEFAULT '0',
            transaction_type varchar(50) NOT NULL DEFAULT 'gold_purchase',
            status varchar(20) NOT NULL DEFAULT 'completed',
            tracking_code varchar(12) DEFAULT '',
            description text,
            meta_data text,
            ip_address varchar(45) DEFAULT '',
            user_agent varchar(255) DEFAULT '',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_user (user_id),
            KEY idx_type (gold_type_id),
            KEY idx_tracking (tracking_code)
        ) ENGINE=InnoDB $charset_collate;";
        dbDelta($sql_metal_trans);

        $this->ensure_innodb_tables();
        update_option('goldash_db_version', self::$db_version);
        Goldash_Withdraw_Request::install();
    }



    private function add_index_if_not_exists($table, $index_name, $column)
    {
        global $wpdb;
        
        $indexes = $wpdb->get_results("SHOW INDEX FROM {$table}");
        $existing_indexes = [];
        foreach ($indexes as $idx) {
            $existing_indexes[] = $idx->Key_name;
        }

        if (!in_array($index_name, $existing_indexes)) {
            $wpdb->query("ALTER TABLE {$table} ADD INDEX {$index_name} ({$column})");
        }
    }



    private function upgrade_tables()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'goldash_wallet_transactions';
        $columns = $wpdb->get_col("SHOW COLUMNS FROM {$table}");
        
        if (!in_array('fee_amount', $columns)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN fee_amount decimal(20,2) DEFAULT '0.00' AFTER amount");
        }
        if (!in_array('net_amount', $columns)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN net_amount decimal(20,2) DEFAULT '0.00' AFTER fee_amount");
        }
        if (!in_array('verified_at', $columns)) {
            $wpdb->query("ALTER TABLE {$table} ADD COLUMN verified_at datetime DEFAULT NULL AFTER is_suspicious");
        }

        
        
        
        
        
        
        
        
        
        
        
        
        
        
        $table_metal = $wpdb->prefix . 'goldash_metal_transactions';
        $metal_columns = $wpdb->get_col("SHOW COLUMNS FROM {$table_metal}");

        if (!in_array('fee_amount', $metal_columns)) {
            $wpdb->query("ALTER TABLE {$table_metal} ADD COLUMN fee_amount decimal(20,2) DEFAULT '0.00' AFTER rial_amount");
        }
        if (!in_array('net_rial_amount', $metal_columns)) {
            $wpdb->query("ALTER TABLE {$table_metal} ADD COLUMN net_rial_amount decimal(20,2) DEFAULT '0.00' AFTER fee_amount");
        }
        if (!in_array('meta_data', $metal_columns)) {
            $wpdb->query("ALTER TABLE {$table_metal} ADD COLUMN meta_data text AFTER description");
        }
    }

    public function deactivate()
    {
        
    }


    public function check_db_version()
    {
        if (get_option(Goldash_Migrator::FAILED)) {
            return;
        }

        if (get_option('goldash_db_version') !== self::$db_version) {
            $this->install();
        }
    }
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

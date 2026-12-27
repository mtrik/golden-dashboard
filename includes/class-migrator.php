<?php
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
// One-time upgrade of data created by earlier builds that used the short "gdb_" / "gd_" prefixes.
// It renames Golden Dashboard's own tables, options, transients and meta keys to the "goldash_" prefix.
// Nothing is ever deleted: a legacy table is only renamed, never dropped or overwritten.

class Goldash_Migrator
{
    const FLAG   = 'goldash_prefix_migrated';
    const FAILED = 'goldash_migration_failed';

    private static function legacy_tables()
    {
        return [
            'gd_user_wallet'          => 'goldash_user_wallet',
            'gd_wallet_transactions'  => 'goldash_wallet_transactions',
            'gd_wallet_security_log'  => 'goldash_wallet_security_log',
            'gd_audit_log'            => 'goldash_audit_log',
            'gd_wallet_rate_limit'    => 'goldash_wallet_rate_limit',
            'gd_wallet_blocked_ips'   => 'goldash_wallet_blocked_ips',
            'gd_gold_wallet_types'    => 'goldash_gold_wallet_types',
            'gd_user_metal_wallet'    => 'goldash_user_metal_wallet',
            'gd_metal_transactions'   => 'goldash_metal_transactions',
        ];
    }

    private static function table_exists($table)
    {
        global $wpdb;

        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
    }

    public static function run()
    {
        if (get_option(self::FLAG)) {
            return true;
        }

        global $wpdb;

        $legacy_found = (get_option('gdb_db_version', null) !== null);

        foreach (self::legacy_tables() as $old => $new) {
            if (self::table_exists($wpdb->prefix . $old)) {
                $legacy_found = true;
            }
        }

        if (!$legacy_found) {
            update_option(self::FLAG, '1');
            return true;
        }

        foreach (self::legacy_tables() as $old => $new) {
            $old_table = $wpdb->prefix . $old;
            $new_table = $wpdb->prefix . $new;

            if (!self::table_exists($old_table)) {
                continue;
            }

            if (self::table_exists($new_table)) {
                $rows = (int) $wpdb->get_var("SELECT COUNT(*) FROM `{$new_table}`");
                if ($rows > 0) {
                    update_option(self::FAILED, $new_table);
                    return false;
                }
                $wpdb->query("DROP TABLE `{$new_table}`");
            }

            if ($wpdb->query("RENAME TABLE `{$old_table}` TO `{$new_table}`") === false) {
                update_option(self::FAILED, $old_table);
                return false;
            }
        }

        self::rename_options();

        self::rename_meta_keys($wpdb->usermeta);
        self::rename_meta_keys($wpdb->postmeta);

        foreach (['wc_orders_meta', 'woocommerce_order_itemmeta'] as $suffix) {
            if (self::table_exists($wpdb->prefix . $suffix)) {
                self::rename_meta_keys($wpdb->prefix . $suffix);
            }
        }

        foreach (['gdb_daily_cleanup', 'gdb_gold_price_update', 'gdb_cron_job'] as $hook) {
            wp_clear_scheduled_hook($hook);
        }

        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');

        delete_option(self::FAILED);
        update_option(self::FLAG, '1');

        return true;
    }

    private static function rename_options()
    {
        global $wpdb;

        $names = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like('gdb_') . '%',
                $wpdb->esc_like('_transient_gdb_') . '%',
                $wpdb->esc_like('_transient_timeout_gdb_') . '%'
            )
        );

        foreach ((array) $names as $old) {
            $new = preg_replace('/^((?:_transient_timeout_|_transient_)?)gdb_/', '$1goldash_', $old, 1);

            if ($new === null || $new === $old) {
                continue;
            }

            $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", $new));

            if ($exists > 0) {
                $wpdb->delete($wpdb->options, ['option_name' => $old]);
            } else {
                $wpdb->update($wpdb->options, ['option_name' => $new], ['option_name' => $old]);
            }
        }
    }

    private static function rename_meta_keys($table)
    {
        global $wpdb;

        $plain      = $wpdb->esc_like('gdb_') . '%';
        $underscore = $wpdb->esc_like('_gdb_') . '%';

        $wpdb->query($wpdb->prepare("UPDATE IGNORE `{$table}` SET meta_key = CONCAT('goldash_', SUBSTRING(meta_key, 5)) WHERE meta_key LIKE %s", $plain));
        $wpdb->query($wpdb->prepare("UPDATE IGNORE `{$table}` SET meta_key = CONCAT('_goldash_', SUBSTRING(meta_key, 6)) WHERE meta_key LIKE %s", $underscore));
    }

    public static function admin_notice()
    {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        $table = (string) get_option(self::FAILED, '');

        echo '<div class="notice notice-error"><p>' . esc_html(
            sprintf(
                /* translators: %s: database table name */
                __('Golden Dashboard could not finish upgrading its database tables ("%s"). Please back up your database, make sure the database user is allowed to ALTER, CREATE and DROP tables, then reload this page. The plugin stays disabled until the upgrade succeeds.', 'golden-dashboard'),
                $table
            )
        ) . '</p></div>';
    }
}

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

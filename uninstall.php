<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
// This file works directly with Golden Dashboard's own custom database tables
// (goldash_user_wallet, goldash_wallet_transactions, etc.), which have no WordPress core
// API equivalent, so direct $wpdb queries are required throughout. Nothing is deleted
// unless the administrator enabled "Remove tables on plugin uninstall".
// Tables and keys that still use the legacy "gd_" / "gdb_" prefixes from earlier builds are cleaned up too.

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$goldash_delete_all = get_option('goldash_uninstall_delete_tables', get_option('gdb_uninstall_delete_tables', false));

if (!$goldash_delete_all) {
    return;
}

$goldash_table_suffixes = [
    'user_wallet',
    'wallet_transactions',
    'wallet_security_log',
    'audit_log',
    'wallet_rate_limit',
    'wallet_blocked_ips',
    'gold_wallet_types',
    'user_metal_wallet',
    'metal_transactions',
];

foreach ($goldash_table_suffixes as $goldash_suffix) {
    foreach (['goldash_', 'gd_'] as $table_prefix) {
        $wpdb->query("DROP TABLE IF EXISTS `{$wpdb->prefix}{$table_prefix}{$goldash_suffix}`");
    }
}

$goldash_hpos_meta_table  = $wpdb->prefix . 'wc_orders_meta';
$goldash_hpos_table_exists = ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($goldash_hpos_meta_table))) === $goldash_hpos_meta_table);

foreach (['goldash_', 'gdb_'] as $goldash_key_prefix) {
    $goldash_plain      = $wpdb->esc_like($goldash_key_prefix) . '%';
    $goldash_underscore = $wpdb->esc_like('_' . $goldash_key_prefix) . '%';

    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $goldash_plain));
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s OR meta_key LIKE %s", $goldash_plain, $goldash_underscore));
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $goldash_underscore));

    if ($goldash_hpos_table_exists) {
        $wpdb->query($wpdb->prepare("DELETE FROM `{$goldash_hpos_meta_table}` WHERE meta_key LIKE %s", $goldash_underscore));
    }

    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like('_transient_' . $goldash_key_prefix) . '%',
            $wpdb->esc_like('_transient_timeout_' . $goldash_key_prefix) . '%'
        )
    );

    if (is_multisite()) {
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
                $wpdb->esc_like('_site_transient_' . $goldash_key_prefix) . '%',
                $wpdb->esc_like('_site_transient_timeout_' . $goldash_key_prefix) . '%'
            )
        );
    }
}

foreach (['goldash_daily_cleanup', 'goldash_gold_price_update', 'goldash_cron_job', 'gdb_daily_cleanup', 'gdb_gold_price_update', 'gdb_cron_job'] as $goldash_hook) {
    wp_clear_scheduled_hook($goldash_hook);
}

wp_cache_flush();

// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

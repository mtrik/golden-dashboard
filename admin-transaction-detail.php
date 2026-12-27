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

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selection of which transaction to display; no data is changed here.
$goldash_transaction_id = isset($_GET['id']) ? absint(wp_unslash($_GET['id'])) : 0;
if (!$goldash_transaction_id) {
    wp_die(esc_html__('Invalid transaction ID.', 'golden-dashboard'));
}

global $wpdb;
$goldash_table = $wpdb->prefix . 'goldash_wallet_transactions';
$goldash_transaction = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$goldash_table} WHERE id = %d", $goldash_transaction_id));

if (!$goldash_transaction) {
    wp_die(esc_html__('Transaction not found.', 'golden-dashboard'));
}

$goldash_user = get_userdata($goldash_transaction->user_id);
$goldash_meta_data = maybe_unserialize($goldash_transaction->meta_data);
$goldash_is_pending = ($goldash_transaction->status === 'pending' && $goldash_transaction->transaction_type === 'withdraw_request');

$goldash_audit_log = Goldash_Admin::get_audit_log($goldash_transaction_id);

?>
<div class="wrap">
    <h1><?php
    /* translators: %d: transaction ID */
    echo esc_html(sprintf(__('Transaction #%d details', 'golden-dashboard'), $goldash_transaction_id));
    ?></h1>
    
    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-withdraw-requests')); ?>" class="button">&larr; <?php esc_html_e('Back to the requests list', 'golden-dashboard'); ?></a>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transactions-history')); ?>" class="button">&larr; <?php esc_html_e('Back to transaction history', 'golden-dashboard'); ?></a>
        <button type="button" class="button button-primary" onclick="window.print();" style="margin-right:auto;">
            <span class="dashicons dashicons-printer" style="margin-top:4px;"></span> <?php esc_html_e('Print Receipt', 'golden-dashboard'); ?>
        </button>
    </div>

    <?php if ($goldash_is_pending) : ?>
        <div class="notice notice-warning">
            <p><strong><?php esc_html_e('This request is awaiting review.', 'golden-dashboard'); ?></strong></p>
        </div>
    <?php endif; ?>

    <div class="gdb-detail-card gdb-print-card">
        <h2 class="gdb-detail-card-title"><?php esc_html_e('User Information', 'golden-dashboard'); ?></h2>
        <div class="gdb-detail-card-body">
            <table class="gdb-detail-table">
                <tr>
                    <th><?php esc_html_e('Username', 'golden-dashboard'); ?></th>
                    <td>
                        <?php if ($goldash_user) : ?>
                            <strong><?php echo esc_html($goldash_user->display_name); ?></strong>
                            <br>
                            <?php echo esc_html($goldash_user->user_email); ?>
                            <br>
                            <?php echo esc_html__('User ID:', 'golden-dashboard'); ?> <?php echo absint($goldash_user->ID); ?>
                            <br>
                            <a href="<?php echo esc_url(get_edit_user_link($goldash_user->ID)); ?>" target="_blank"><?php esc_html_e('Edit User', 'golden-dashboard'); ?></a>
                        <?php else : ?>
                            <?php esc_html_e('User has been deleted', 'golden-dashboard'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="gdb-detail-card gdb-print-card">
        <h2 class="gdb-detail-card-title"><?php esc_html_e('Transaction Information', 'golden-dashboard'); ?></h2>
        <div class="gdb-detail-card-body">
            <table class="gdb-detail-table">
                <tr><th><?php esc_html_e('Transaction ID', 'golden-dashboard'); ?></th><td><strong>#<?php echo absint($goldash_transaction->id); ?></strong></td></tr>
                <tr><th><?php esc_html_e('Transaction Type', 'golden-dashboard'); ?></th><td><?php echo esc_html($goldash_transaction->transaction_type); ?></td></tr>
                <tr>
                    <th><?php esc_html_e('Type (credit/debit)', 'golden-dashboard'); ?></th>
                    <td>
                        <?php if ($goldash_transaction->type === 'credit') : ?>
                            <span style="color:green;"><?php esc_html_e('Credit', 'golden-dashboard'); ?></span>
                        <?php else : ?>
                            <span style="color:red;"><?php esc_html_e('Withdrawal', 'golden-dashboard'); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr><th><?php esc_html_e('Requested amount', 'golden-dashboard'); ?></th><td><strong><?php echo wp_kses_post(goldash_price($goldash_transaction->amount)); ?></strong></td></tr>
                <?php if (isset($goldash_transaction->fee_amount) && $goldash_transaction->fee_amount > 0) : ?>
                    <tr>
                        <th><?php esc_html_e('Fee', 'golden-dashboard'); ?></th>
                        <td>
                            <span style="color:#dc2626;"><?php echo wp_kses_post(goldash_price($goldash_transaction->fee_amount)); ?></span>
                            <?php
                            $goldash_fee_percent = 0;
                            if ($goldash_transaction->amount > 0) {
                                $goldash_fee_percent = ($goldash_transaction->fee_amount / $goldash_transaction->amount) * 100;
                            }
                            ?>
                            <small>(<?php echo esc_html(number_format($goldash_fee_percent, 2)); ?>%)</small>
                        </td>
                    </tr>
                    <tr><th><?php esc_html_e('Payable amount', 'golden-dashboard'); ?></th><td><strong style="color:#16a34a;"><?php echo wp_kses_post(goldash_price($goldash_transaction->net_amount)); ?></strong></td></tr>
                <?php endif; ?>
                <tr><th><?php esc_html_e('Balance before', 'golden-dashboard'); ?></th><td><?php echo wp_kses_post(goldash_price($goldash_transaction->balance_before)); ?></td></tr>
                <tr><th><?php esc_html_e('Balance after', 'golden-dashboard'); ?></th><td><strong><?php echo wp_kses_post(goldash_price($goldash_transaction->balance_after)); ?></strong></td></tr>
                <tr>
                    <th><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                    <td>
                        <?php
                        $goldash_status_labels = [
                            'pending'    => __('Awaiting payment', 'golden-dashboard'),
                            'processing' => __('Processing', 'golden-dashboard'),
                            'completed'  => __('Completed', 'golden-dashboard'),
                            'on-hold'    => __('Pending', 'golden-dashboard'),
                            'cancelled'  => __('Cancelled', 'golden-dashboard'),
                            'refunded'   => __('Refunded', 'golden-dashboard'),
                            'failed'     => __('Failed', 'golden-dashboard'),
                            'rejected'   => __('Rejected', 'golden-dashboard'),
                        ];
                        $goldash_status_class = isset($goldash_transaction->status) ? $goldash_transaction->status : 'completed';
                        $goldash_status_text = isset($goldash_status_labels[$goldash_status_class]) ? $goldash_status_labels[$goldash_status_class] : $goldash_status_class;
                        ?>
                        <span class="gdb-status-badge gdb-status-<?php echo esc_attr($goldash_status_class); ?>">
                            <?php echo esc_html($goldash_status_text); ?>
                        </span>
                    </td>
                </tr>
                <tr><th><?php esc_html_e('Tracking code', 'golden-dashboard'); ?></th><td><code><?php echo esc_html($goldash_transaction->tracking_code); ?></code></td></tr>
                <tr><th><?php esc_html_e('Created date', 'golden-dashboard'); ?></th><td><?php echo esc_html(goldash_date_jalali($goldash_transaction->created_at, true)); ?></td></tr>
                <tr><th><?php esc_html_e('Updated date', 'golden-dashboard'); ?></th><td><?php echo esc_html(goldash_date_jalali($goldash_transaction->updated_at, true)); ?></td></tr>
                <tr><th><?php esc_html_e('Description', 'golden-dashboard'); ?></th><td><?php echo esc_html(goldash_localize_description($goldash_transaction->description)); ?></td></tr>
            </table>
        </div>
    </div>

    <div class="gdb-detail-card gdb-print-card">
        <h2 class="gdb-detail-card-title"><?php esc_html_e('Bank Information & Notes', 'golden-dashboard'); ?></h2>
        <div class="gdb-detail-card-body">
            <table class="gdb-detail-table">
                <tr>
                    <th><label for="bank_transaction_id"><?php esc_html_e('Bank transaction number', 'golden-dashboard'); ?></label></th>
                    <td>
                        <?php if ($goldash_is_pending) : ?>
                            <input type="text" name="bank_transaction_id" id="bank_transaction_id" class="widefat" value="<?php echo esc_attr($goldash_transaction->bank_transaction_id); ?>" disabled>
                            <p class="description"><?php esc_html_e('Editable after the request is approved.', 'golden-dashboard'); ?></p>
                        <?php else : ?>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('goldash_update_transaction', 'goldash_update_nonce'); ?>
                                <input type="hidden" name="action" value="goldash_update_transaction">
                                <input type="hidden" name="transaction_id" value="<?php echo absint($goldash_transaction_id); ?>">
                                <input type="text" name="bank_transaction_id" class="widefat" value="<?php echo esc_attr($goldash_transaction->bank_transaction_id); ?>" style="margin-bottom:8px;">
                                <input type="text" class="widefat date-picker" autocomplete="off" name="bank_date" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_transaction->bank_date)); ?>" style="margin-bottom:8px;">
                                <textarea name="admin_note" class="widefat" rows="3" style="margin-bottom:8px;"><?php echo esc_textarea($goldash_transaction->admin_note); ?></textarea>
                                <button type="submit" class="button button-primary"><?php esc_html_e('Save Changes', 'golden-dashboard'); ?></button>
                            </form>
                            <p class="description"><?php esc_html_e('Edit the transaction number, deposit date, and admin note.', 'golden-dashboard'); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if (!empty($goldash_transaction->admin_note)) : ?>
                    <tr><th><?php esc_html_e('Admin note', 'golden-dashboard'); ?></th><td><?php echo esc_html($goldash_transaction->admin_note); ?></td></tr>
                <?php endif; ?>
                <?php if (!empty($goldash_transaction->bank_transaction_id)) : ?>
                    <tr><th><?php esc_html_e('Bank transaction number', 'golden-dashboard'); ?></th><td><?php echo esc_html($goldash_transaction->bank_transaction_id); ?></td></tr>
                <?php endif; ?>
                <?php if (!empty($goldash_transaction->bank_date)) : ?>
                    <tr><th><?php esc_html_e('Bank deposit date', 'golden-dashboard'); ?></th><td><?php echo esc_html(goldash_date_jalali($goldash_transaction->bank_date, false)); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="gdb-detail-card gdb-no-print">
        <h2 class="gdb-detail-card-title"><?php esc_html_e('Security Information', 'golden-dashboard'); ?></h2>
        <div class="gdb-detail-card-body">
            <table class="gdb-detail-table">
                <tr><th><?php esc_html_e('IP Address', 'golden-dashboard'); ?></th><td><?php echo esc_html($goldash_transaction->ip_address); ?></td></tr>
                <tr><th><?php esc_html_e('Browser', 'golden-dashboard'); ?></th><td><?php echo esc_html($goldash_transaction->user_agent); ?></td></tr>
                <tr><th><?php esc_html_e('Reference ID', 'golden-dashboard'); ?></th><td><?php echo $goldash_transaction->reference_id ? '#' . absint($goldash_transaction->reference_id) : '-'; ?></td></tr>
            </table>
        </div>
    </div>

    <?php if ($goldash_meta_data && is_array($goldash_meta_data)) : ?>
        <div class="gdb-detail-card gdb-no-print">
            <h2 class="gdb-detail-card-title"><?php esc_html_e('Additional Data', 'golden-dashboard'); ?></h2>
            <div class="gdb-detail-card-body">
                <table class="gdb-detail-table">
                    <?php 
                    $goldash_translated_keys = [
                        'fee_percent' => __('Fee percentage', 'golden-dashboard'),
                        'fee_amount' => __('Fee amount', 'golden-dashboard'),
                        'net_amount' => __('Payable amount', 'golden-dashboard'),
                        'original_amount' => __('Original requested amount', 'golden-dashboard'),
                        'order_id' => __('Order ID', 'golden-dashboard'),
                        'is_topup' => __('Wallet Top-up', 'golden-dashboard'),
                        'context' => __('Related to', 'golden-dashboard'),
                        'percent' => __('Cashback percentage', 'golden-dashboard'),
                        'base_amount' => __('Base amount for cashback calculation', 'golden-dashboard'),
                        'gold_type_id' => __('Gold wallet type', 'golden-dashboard'),
                        'quantity' => __('Quantity', 'golden-dashboard'),
                        'price_per_unit' => __('Price per unit', 'golden-dashboard'),
                        'amount' => __('Amount', 'golden-dashboard'),
                        'tracking_code' => __('Tracking code', 'golden-dashboard'),
                    ];
                    $goldash_context_labels = [
                        'topup' => __('Wallet Top-up', 'golden-dashboard'),
                        'gold'  => __('Gold Purchase', 'golden-dashboard'),
                        'order' => __('Store Purchase', 'golden-dashboard'),
                    ];
                    foreach ($goldash_meta_data as $goldash_key => $goldash_value) : 
                        $goldash_label = isset($goldash_translated_keys[$goldash_key]) ? $goldash_translated_keys[$goldash_key] : esc_html($goldash_key);
                        $goldash_display_value = $goldash_value;
                        if (is_numeric($goldash_value) && in_array($goldash_key, ['fee_amount', 'net_amount', 'original_amount', 'amount', 'base_amount', 'price_per_unit'])) {
                            $goldash_display_value = goldash_price_plain($goldash_value);
                        } elseif (in_array($goldash_key, ['fee_percent', 'percent'])) {
                            $goldash_display_value = number_format($goldash_value, 2) . '%';
                        } elseif ($goldash_key === 'is_topup') {
                            $goldash_display_value = $goldash_value ? __('Yes', 'golden-dashboard') : __('No', 'golden-dashboard');
                        } elseif ($goldash_key === 'context') {
                            $goldash_display_value = $goldash_context_labels[$goldash_value] ?? esc_html($goldash_value);
                        } elseif ($goldash_key === 'gold_type_id') {
                            $goldash_gold_type_row = class_exists('Goldash_Gold_Wallet') ? Goldash_Gold_Wallet::get_type((int) $goldash_value) : null;
                            $goldash_display_value = $goldash_gold_type_row ? $goldash_gold_type_row->name : $goldash_value;
                        } elseif ($goldash_key === 'quantity') {
                            $goldash_display_value = rtrim(rtrim(number_format((float) $goldash_value, 3), '0'), '.');
                        } elseif (is_array($goldash_value)) {
                            $goldash_display_value = '<pre>' . wp_json_encode($goldash_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>';
                        }
                    ?>
                        <tr>
                            <th><?php echo esc_html($goldash_label); ?></th>
                            <td><?php echo is_array($goldash_value) ? '<pre>' . esc_html(wp_json_encode($goldash_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>' : esc_html($goldash_display_value); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($goldash_audit_log)) : ?>
        <div class="gdb-detail-card gdb-no-print">
            <h2 class="gdb-detail-card-title"><?php esc_html_e('Edit History', 'golden-dashboard'); ?></h2>
            <div class="gdb-detail-card-body">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Time', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('Action', 'golden-dashboard'); ?></th>
                            <th><?php esc_html_e('Description', 'golden-dashboard'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($goldash_audit_log as $goldash_log) : 
                            $goldash_user = get_userdata($goldash_log->user_id);
                        ?>
                            <tr>
                                <td><?php echo esc_html(goldash_date_jalali($goldash_log->created_at, true)); ?></td>
                                <td><?php echo $goldash_user ? esc_html($goldash_user->display_name) : esc_html__('Deleted user', 'golden-dashboard'); ?></td>
                                <td>
                                    <?php if ($goldash_log->action === 'approved') : ?>
                                        <span style="color:#16a34a;"><?php esc_html_e('Approve', 'golden-dashboard'); ?></span>
                                    <?php elseif ($goldash_log->action === 'rejected') : ?>
                                        <span style="color:#dc2626;"><?php esc_html_e('Reject', 'golden-dashboard'); ?></span>
                                    <?php elseif ($goldash_log->action === 'updated') : ?>
                                        <span style="color:#2563eb;"><?php esc_html_e('Edit', 'golden-dashboard'); ?></span>
                                    <?php else : ?>
                                        <?php echo esc_html($goldash_log->action); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($goldash_log->note); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($goldash_is_pending) : ?>
        <div class="gdb-detail-card gdb-no-print" style="border-color: #f59e0b;">
            <h2 class="gdb-detail-card-title" style="color:#d97706;"><?php esc_html_e('Manage Request', 'golden-dashboard'); ?></h2>
            <div class="gdb-detail-card-body">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('goldash_approve_withdraw', 'goldash_approve_nonce'); ?>
                    <input type="hidden" name="action" value="goldash_approve_withdraw">
                    <input type="hidden" name="request_id" value="<?php echo absint($goldash_transaction_id); ?>">
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="bank_transaction_id"><?php esc_html_e('Bank transaction number', 'golden-dashboard'); ?></label></th>
                            <td><input type="text" name="bank_transaction_id" id="bank_transaction_id" class="widefat" required></td>
                        </tr>
                        <tr>
                            <th><label for="bank_date"><?php esc_html_e('Bank deposit date', 'golden-dashboard'); ?></label></th>
                            <td><input type="text" class="widefat date-picker" autocomplete="off" name="bank_date" id="bank_date" value="<?php echo esc_attr(goldash_display_admin_date_input(gmdate('Y-m-d', current_time('timestamp')))); ?>"></td>
                        </tr>
                        <tr>
                            <th><label for="admin_note"><?php esc_html_e('Admin note (optional)', 'golden-dashboard'); ?></label></th>
                            <td><textarea name="admin_note" id="admin_note" class="widefat" rows="3"></textarea></td>
                        </tr>
                    </table>

                    <div style="display:flex; gap:10px; margin-top:10px;">
                        <button type="submit" class="button button-primary" style="background:#16a34a; border-color:#16a34a;"><?php esc_html_e('Approve & Complete Request', 'golden-dashboard'); ?></button>
                        <button type="button" class="button" id="gdb-show-reject-form" style="background:#dc2626; color:#fff; border-color:#dc2626;"><?php esc_html_e('Reject Request', 'golden-dashboard'); ?></button>
                    </div>
                </form>

                <div id="gdb-reject-form" style="display:none; margin-top:20px; padding-top:20px; border-top:1px solid #ddd;">
                    <h3><?php esc_html_e('Reject Request', 'golden-dashboard'); ?></h3>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('goldash_reject_withdraw', 'goldash_reject_nonce'); ?>
                        <input type="hidden" name="action" value="goldash_reject_withdraw">
                        <input type="hidden" name="request_id" value="<?php echo absint($goldash_transaction_id); ?>">
                        <table class="form-table">
                            <tr>
                                <th><label for="reason"><?php esc_html_e('Rejection reason', 'golden-dashboard'); ?></label></th>
                                <td><textarea name="reason" id="reason" class="widefat" rows="3" required></textarea></td>
                            </tr>
                        </table>
                        <button type="submit" class="button" style="background:#dc2626; color:#fff; border-color:#dc2626;"><?php esc_html_e('Confirm Rejection', 'golden-dashboard'); ?></button>
                        <button type="button" class="button" id="gdb-hide-reject-form"><?php esc_html_e('Cancel', 'golden-dashboard'); ?></button>
                    </form>
                </div>
            </div>
        </div>

        <script>
        (function($) {
            $('#gdb-show-reject-form').on('click', function() {
                $('#gdb-reject-form').slideDown();
                $(this).hide();
            });
            $('#gdb-hide-reject-form').on('click', function() {
                $('#gdb-reject-form').slideUp();
                $('#gdb-show-reject-form').show();
            });
        })(jQuery);
        </script>
    <?php endif; ?>
</div>

<style>
    .gdb-detail-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    .gdb-detail-card-title {
        margin: 0;
        padding: 15px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e5e7eb;
        font-size: 16px;
        font-weight: 600;
        color: #1f2937;
    }
    .gdb-detail-card-body {
        padding: 20px;
    }
    .gdb-detail-table {
        width: 100%;
        border-collapse: collapse;
    }
    .gdb-detail-table th {
        width: 25%;
        text-align: right;
        padding: 10px 12px;
        font-weight: 600;
        color: #374151;
        vertical-align: top;
        border-bottom: 1px solid #f1f5f9;
    }
    .gdb-detail-table td {
        padding: 10px 12px;
        vertical-align: top;
        border-bottom: 1px solid #f1f5f9;
        color: #111827;
    }
    .gdb-detail-table tr:last-child th,
    .gdb-detail-table tr:last-child td {
        border-bottom: none;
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

    @media print {
        #adminmenuwrap, #adminmenuback, #wpadminbar, #wpfooter,
        .notice, .button, form, .tablenav, .description,
        .gdb-no-print, .wrap > h1 + .button,
        .wrap > .button, .wrap > .button-primary,
        a[href*="edit-user"], #gdb-reject-form,
        #gdb-show-reject-form, #gdb-hide-reject-form {
            display: none !important;
        }

        body {
            background: #fff !important;
            padding: 0 !important;
            margin: 0 !important;
            font-family: 'Courier New', Courier, monospace !important;
            font-size: 12px !important;
            color: #000 !important;
        }
        #wpcontent {
            margin: 0 !important;
            padding: 20px !important;
        }
        .wrap {
            max-width: 100% !important;
            margin: 0 !important;
        }
        .wrap h1 {
            font-size: 18px !important;
            text-align: center !important;
            margin-bottom: 20px !important;
            border-bottom: 2px solid #000 !important;
            padding-bottom: 10px !important;
        }

        .gdb-print-card {
            border: 1px solid #000 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            margin-bottom: 15px !important;
            page-break-inside: avoid;
            background: #fff !important;
        }
        .gdb-print-card .gdb-detail-card-title {
            background: #f5f5f5 !important;
            border-bottom: 1px solid #000 !important;
            font-size: 14px !important;
            font-weight: bold !important;
            padding: 10px 15px !important;
        }
        .gdb-print-card .gdb-detail-card-body {
            padding: 10px 15px !important;
        }
        .gdb-detail-table th {
            background: #fafafa !important;
            font-weight: bold !important;
            border-bottom: 1px solid #ccc !important;
            padding: 6px 8px !important;
            width: 30% !important;
        }
        .gdb-detail-table td {
            border-bottom: 1px solid #eee !important;
            padding: 6px 8px !important;
        }
        .gdb-detail-table tr:last-child th,
        .gdb-detail-table tr:last-child td {
            border-bottom: none !important;
        }

        .gdb-status-badge {
            border: 1px solid #000 !important;
            background: transparent !important;
            color: #000 !important;
        }

        a[href*="edit-user"] {
            display: none !important;
        }

        .gdb-print-card .gdb-detail-card-title::before {
            content: "▍ ";
        }
        .wrap h1::after {
            content: "<?php echo esc_attr__('Transaction receipt', 'golden-dashboard'); ?>";
            display: block;
            font-size: 14px;
            font-weight: normal;
            color: #555;
            margin-top: 5px;
        }
        .gdb-print-card .gdb-detail-table td code {
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
        }
    }
</style>
<?php // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange ?>

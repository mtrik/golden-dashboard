<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have permission to access this page.', 'golden-dashboard'));
}




// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin list filtering/pagination gated by the current_user_can() check above; no data is written or changed here.
$status    = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
$goldash_date_from = isset($_GET['date_from']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_from']))) : '';
$goldash_date_to   = isset($_GET['date_to']) ? goldash_normalize_admin_date_input(sanitize_text_field(wp_unslash($_GET['date_to']))) : '';
$search    = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
$goldash_filter_user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;

$goldash_query = [];
if ($status)    $goldash_query['status']    = $status;
if ($goldash_date_from) $goldash_query['date_from'] = $goldash_date_from;
if ($goldash_date_to)   $goldash_query['date_to']   = $goldash_date_to;
if ($search !== '') $goldash_query['search'] = $search;
if ($goldash_filter_user_id) $goldash_query['user_id'] = $goldash_filter_user_id;

$per_page = 20;
$page = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$goldash_data = Goldash_Withdraw_Request::get_requests($goldash_query, $per_page, $page);




function goldash_admin_render_requests_table($requests, $total, $pages, $page) {
    if ($requests) :
        ?>
        <table class="wp-list-table widefat fixed striped" style="table-layout:fixed; width:100%;">
            <thead>
                <tr>
                    <th style="width:60px;"><?php esc_html_e('ID', 'golden-dashboard'); ?></th>
                    <th style="width:18%;"><?php esc_html_e('User', 'golden-dashboard'); ?></th>
                    <th style="width:12%;"><?php esc_html_e('Requested amount', 'golden-dashboard'); ?></th>
                    <th style="width:10%;"><?php esc_html_e('Fee', 'golden-dashboard'); ?></th>
                    <th style="width:12%;"><?php esc_html_e('Payable amount', 'golden-dashboard'); ?></th>
                    <th style="width:150px; min-width:150px;"><?php esc_html_e('Tracking code', 'golden-dashboard'); ?></th>
                    <th style="width:10%;"><?php esc_html_e('Status', 'golden-dashboard'); ?></th>
                    <th style="width:13%;"><?php esc_html_e('Request date', 'golden-dashboard'); ?></th>
                    <th style="width:10%;"><?php esc_html_e('Actions', 'golden-dashboard'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $req) :
                    $user = get_userdata($req->user_id);
                    $status_meta = goldash_admin_get_status_meta($req->status);
                    $fee_amount = isset($req->fee_amount) ? $req->fee_amount : 0;
                    $net_amount = isset($req->net_amount) ? $req->net_amount : $req->amount;
                    ?>
                    <tr>
                        <td style="width:60px;"><?php echo absint($req->id); ?></td>
                        <td style="width:18%;"><?php echo $user ? esc_html($user->display_name) . ' (#' . absint($user->ID) . ')' : esc_html__('Unknown', 'golden-dashboard'); ?></td>
                        <td style="width:12%;"><?php echo wp_kses_post(goldash_price($req->amount)); ?></td>
                        <td style="width:10%;"><?php echo $fee_amount > 0 ? wp_kses_post(goldash_price($fee_amount)) : '-'; ?></td>
                        <td style="width:12%;"><strong><?php echo wp_kses_post(goldash_price($net_amount)); ?></strong></td>
                        <td style="width:150px; min-width:150px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <code><?php echo esc_html($req->tracking_code); ?></code>
                        </td>
                        <td style="width:10%;"><span class="gdb-status-badge gdb-status-<?php echo esc_attr($status_meta[0]); ?>"><?php echo esc_html($status_meta[1]); ?></span></td>
                        <td style="width:13%;"><?php echo esc_html(goldash_date_jalali($req->created_at, true)); ?></td>
                        <td style="width:10%;">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-transaction-detail&id=' . $req->id)); ?>" class="button button-secondary button-small">
                                <?php esc_html_e('Details', 'golden-dashboard'); ?>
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




function goldash_admin_get_status_meta($status) {
    $map = [
        'pending'    => ['pending', __('Pending', 'golden-dashboard')],
        'processing' => ['processing', __('Processing', 'golden-dashboard')],
        'completed'  => ['completed', __('Completed', 'golden-dashboard')],
        'on-hold'    => ['on-hold', __('Pending', 'golden-dashboard')],
        'cancelled'  => ['cancelled', __('Cancelled', 'golden-dashboard')],
        'refunded'   => ['refunded', __('Refunded', 'golden-dashboard')],
        'failed'     => ['failed', __('Failed', 'golden-dashboard')],
        'rejected'   => ['rejected', __('Rejected', 'golden-dashboard')],
    ];
    return isset($map[$status]) ? $map[$status] : ['default', $status];
}

?>
<div class="wrap">
    <h1><?php esc_html_e('Wallet Withdrawal Requests', 'golden-dashboard'); ?></h1>

    <?php
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display of a status message passed via redirect after an action whose own nonce was already verified; no data is written or changed here.
    if (isset($_GET['goldash_error'])) :
    ?>
        <div class="notice notice-error is-dismissible">
            <p><?php echo esc_html(sanitize_text_field(wp_unslash($_GET['goldash_error']))); ?></p>
        </div>
    <?php elseif (isset($_GET['message']) && sanitize_key(wp_unslash($_GET['message'])) === 'approved') : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e('The withdrawal request was approved successfully.', 'golden-dashboard'); ?></p>
        </div>
    <?php elseif (isset($_GET['message']) && sanitize_key(wp_unslash($_GET['message'])) === 'rejected') : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e('The withdrawal request was rejected and the amount was returned to the user\'s wallet.', 'golden-dashboard'); ?></p>
        </div>
    <?php endif; ?>
    <?php // phpcs:enable WordPress.Security.NonceVerification.Recommended ?>

    <?php
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only CSV export link that reflects the current page's own GET filters back into the URL; no data is written or changed here.
    $goldash_export_url = esc_url(admin_url('admin-post.php?action=goldash_export_withdraw_requests_csv&' . http_build_query(wp_unslash($_GET))));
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
        <input type="hidden" name="page" value="gdb-withdraw-requests">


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

        <input type="text" class="date-picker" autocomplete="off" name="date_from" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_from)); ?>" placeholder="<?php esc_attr_e('From date', 'golden-dashboard'); ?>">
        <input type="text" class="date-picker" autocomplete="off" name="date_to" value="<?php echo esc_attr(goldash_display_admin_date_input($goldash_date_to)); ?>" placeholder="<?php esc_attr_e('To date', 'golden-dashboard'); ?>">

        <input type="text" name="search" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search user...', 'golden-dashboard'); ?>" style="min-width:150px;">

        <button type="submit" class="button"><?php esc_html_e('Filter', 'golden-dashboard'); ?></button>
        <a href="<?php echo esc_url(admin_url('admin.php?page=gdb-withdraw-requests')); ?>" class="button"><?php esc_html_e('Reset', 'golden-dashboard'); ?></a>
    </form>

    <div id="gdb-requests-table-wrap">
        <?php
        if ($goldash_data['items']) {
            goldash_admin_render_requests_table($goldash_data['items'], $goldash_data['total'], $goldash_data['pages'], $page);
        } else {
            echo '<p>' . esc_html__('No requests found.', 'golden-dashboard') . '</p>';
        }
        ?>
    </div>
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
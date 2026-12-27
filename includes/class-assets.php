<?php

if (!defined('ABSPATH')) {
    exit;
}

class Goldash_Assets
{
    public function __construct()
    {
        add_action('wp_enqueue_scripts', array($this, 'frontend_assets'));
        add_action('elementor/frontend/after_enqueue_styles', array($this, 'elementor_styles'));
        add_action('elementor/frontend/after_register_scripts', array($this, 'elementor_scripts'));
        add_action('elementor/editor/after_enqueue_styles', array($this, 'editor_styles'));
    }

    public function editor_styles()
    {
        wp_enqueue_style(
            'gdb-editor',
            GOLDASH_URL . 'assets/css/editor.css',
            array(),
            goldash_asset_version('assets/css/editor.css')
        );
    }

    
    public function frontend_assets()
    {
        wp_register_style(
            'gdb-widgets',
            GOLDASH_URL . 'assets/css/widgets.css',
            array(),
            goldash_asset_version('assets/css/widgets.css')
        );

        $goldash_dir = is_rtl() ? 'rtl' : 'ltr';
        $goldash_inline_css = '.gdb-card,.gdb-transactions-wrapper,.gdb-wallet-container,.gdb-history-table{direction:' . $goldash_dir . ';}';
        if (!is_rtl()) {
            $goldash_inline_css .= '.gdb-transaction-amount,.gdb-transaction-date-inline{text-align:right;}';
        }
        wp_add_inline_style('gdb-widgets', $goldash_inline_css);

        wp_register_script(
            'gdb-script',
            GOLDASH_URL . 'assets/js/script.js',
            array('jquery', 'gdb-common'),
            goldash_asset_version('assets/js/script.js'),
            true
        );

        wp_localize_script(
            'gdb-script',
            'gdb',
            array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'user'    => get_current_user_id(),
                'nonce'   => wp_create_nonce('goldash_nonce')
            )
        );

        wp_register_script(
            'gdb-common',
            GOLDASH_URL . 'assets/js/gdb-common.js',
            array('jquery'),
            goldash_asset_version('assets/js/gdb-common.js'),
            true
        );

        wp_localize_script(
            'gdb-common',
            'gdbL10n',
            array(
                'dir'                    => is_rtl() ? 'rtl' : 'ltr',
                'close'                  => __('Close', 'golden-dashboard'),
                'gotIt'                  => __('Got it', 'golden-dashboard'),
                'trackingCode'           => __('Tracking code', 'golden-dashboard'),
                'operationSuccess'       => __('Operation Successful', 'golden-dashboard'),
                'error'                  => __('Error', 'golden-dashboard'),
                'orderNumber'            => __('Order Number', 'golden-dashboard'),
                'date'                   => __('Date', 'golden-dashboard'),
                'amount'                 => __('Amount', 'golden-dashboard'),
                'paymentMethod'          => __('Payment Method', 'golden-dashboard'),
                'orderStatus'            => __('Order Status', 'golden-dashboard'),
                'yourOrderStatus'        => __('Your Order Status', 'golden-dashboard'),
                'paymentSuccess'         => __('Payment Completed Successfully', 'golden-dashboard'),
                'walletToppedUp'         => __('Your wallet was topped up successfully.', 'golden-dashboard'),
                'errorFetchingOrder'     => __('Error retrieving order information.', 'golden-dashboard'),
                'serverErrorRefresh'     => __('Server connection error. Please refresh the page.', 'golden-dashboard'),
                'serverErrorRetry'       => __('Server connection error. Please try again.', 'golden-dashboard'),
                'goldPurchaseSuccess'    => __('Gold Purchase Completed Successfully', 'golden-dashboard'),
                'quantityPurchased'      => __('Quantity Purchased', 'golden-dashboard'),
                'paidFromWallet'         => __('Paid from Wallet', 'golden-dashboard'),
                'paidFromGateway'        => __('Paid via Gateway', 'golden-dashboard'),
                'totalAmount'            => __('Total Amount', 'golden-dashboard'),
                'processing'             => __('Processing...', 'golden-dashboard'),
                'enterValidAmount'       => __('Please enter a valid amount.', 'golden-dashboard'),
                'enterValidQuantity'     => __('Please enter a valid quantity.', 'golden-dashboard'),
                'withdrawalRequest'      => __('Withdrawal request', 'golden-dashboard'),
                'withdrawalRequestSubmitted' => __('Withdrawal Request Submitted', 'golden-dashboard'),
                'requestedAmount'        => __('Requested amount', 'golden-dashboard'),
                'currentBalance'         => __('Current Balance', 'golden-dashboard'),
                'status'                 => __('Status', 'golden-dashboard'),
                'awaitingApproval'       => __('Awaiting Approval', 'golden-dashboard'),
                'awaitingReview'         => __('Awaiting review', 'golden-dashboard'),
                'errorProcessingWithdrawal' => __('Error processing the withdrawal.', 'golden-dashboard'),
                'errorProcessingRequest' => __('Error processing the request.', 'golden-dashboard'),
                'errorRecordingPurchase' => __('Error recording the purchase.', 'golden-dashboard'),
                'hasPendingWithdrawals'  => __('You have withdrawal requests under review. The amount will be deducted from your wallet once approved by the admin.', 'golden-dashboard'),
                /* translators: %s: maximum allowed quantity, used from JavaScript */
                'maxQuantityIs'          => __('The maximum allowed quantity is %s.', 'golden-dashboard'),
                /* translators: %s: minimum allowed quantity, used from JavaScript */
                'minQuantityIs'          => __('The minimum allowed quantity is %s.', 'golden-dashboard'),
                /* translators: 1: wallet portion amount, 2: gateway portion amount, used from JavaScript */
                'fromWalletFromGateway'  => __('From wallet: %1$s — From gateway: %2$s', 'golden-dashboard'),
                'purchaseSuccess'        => __('Purchase Completed Successfully', 'golden-dashboard'),
                'walletPurchaseCompleted' => __('Your wallet purchase was recorded and completed successfully.', 'golden-dashboard'),
                'amountPaid'             => __('Amount Paid', 'golden-dashboard'),
            )
        );

        wp_register_script(
            'gdb-withdraw',
            GOLDASH_URL . 'assets/js/withdraw.js',
            array('jquery', 'gdb-common'),
            goldash_asset_version('assets/js/withdraw.js'),
            true
        );

        wp_register_script(
            'gdb-topup',
            GOLDASH_URL . 'assets/js/topup.js',
            array('jquery', 'gdb-common'),
            goldash_asset_version('assets/js/topup.js'),
            true
        );

        wp_register_script(
            'gdb-gold-wallet',
            GOLDASH_URL . 'assets/js/gold-wallet.js',
            array('jquery', 'gdb-common', 'gdb-script'),
            goldash_asset_version('assets/js/gold-wallet.js'),
            true
        );

        $currency_symbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : __('Toman', 'golden-dashboard');
        $thousand_sep = function_exists('wc_get_price_thousand_separator') ? wc_get_price_thousand_separator() : ',';
        $decimal_sep = function_exists('wc_get_price_decimal_separator') ? wc_get_price_decimal_separator() : '.';

        wp_localize_script(
            'gdb-withdraw',
            'goldash_withdraw',
            array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('goldash_withdraw_nonce'),
                'currency_symbol' => $currency_symbol,
                'thousand_separator' => $thousand_sep,
                'decimal_separator' => $decimal_sep,
            )
        );

        global $post;
        $has_shortcode = false;
        if ($post) {
            $has_shortcode = has_shortcode($post->post_content, 'gold_wallet_balance') ||
                             has_shortcode($post->post_content, 'gold_wallet_card') ||
                             has_shortcode($post->post_content, 'gold_wallet_transactions');
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only detection of whether the current request is the Elementor editor/preview; no data is written or changed here.
        $is_elementor_editor = (isset($_GET['elementor-preview']) || isset($_GET['elementor']) || (isset($_REQUEST['action']) && sanitize_key(wp_unslash($_REQUEST['action'])) === 'elementor'));

        $has_elementor_widget = false;
        if (!$has_shortcode && !$is_elementor_editor && !is_admin() && class_exists('\Elementor\Plugin')) {
            $doc = \Elementor\Plugin::$instance->documents->get_current();
            if ($doc) {
                $data = $doc->get_elements_data();
                if (!empty($data)) {
                    $widget_names = ['gdb-wallet', 'gdb-wallet-transactions', 'gdb-wallet-stats', 'gdb-wallet-topup', 'gdb-wallet-withdraw', 'gdb-gold-wallet', 'gdb-gold-balance'];
                    $has_elementor_widget = $this->search_widgets_in_elementor_data($data, $widget_names);
                }
            }
        }

        if (!$has_shortcode && !$is_elementor_editor && !is_admin() && !$has_elementor_widget) {
            return;
        }

        $this->enqueue_all_scripts();
    }

    
    private function enqueue_all_scripts() {
        wp_enqueue_style('gdb-widgets');
        wp_enqueue_script('gdb-script');
        wp_enqueue_script('gdb-common');
        wp_enqueue_script('gdb-withdraw');
        wp_enqueue_script('gdb-topup');
        wp_enqueue_script('gdb-gold-wallet');
    }

    private function search_widgets_in_elementor_data($elements_data, $widget_names)
    {
        foreach ($elements_data as $element) {
            if (isset($element['widgetType']) && in_array($element['widgetType'], $widget_names, true)) {
                return true;
            }
            if (isset($element['elements']) && is_array($element['elements'])) {
                if ($this->search_widgets_in_elementor_data($element['elements'], $widget_names)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function elementor_styles()
    {
        wp_enqueue_style('gdb-widgets');
    }

    public function elementor_scripts()
    {
        wp_enqueue_script('gdb-script');
    }
}
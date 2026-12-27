<?php

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

class Goldash_Gold_Wallet_Widget extends Goldash_Base_Widget {

    public function get_name() {
        return 'gdb-gold-wallet';
    }

    public function get_title() {
        return __('Gold Wallet - Purchase', 'golden-dashboard');
    }

    public function get_icon() {
        return 'gdb-wicon gdb-wicon-gold-buy';
    }

    public function get_keywords() {
        return ['gold', 'wallet', 'silver', 'metal'];
    }

    public function get_script_depends() {
        return ['gdb-script', 'gdb-common', 'gdb-gold-wallet'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('Content', 'golden-dashboard'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $types = class_exists('Goldash_Gold_Wallet') ? Goldash_Gold_Wallet::get_types(true) : [];
        $type_options = [0 => __('-- Select --', 'golden-dashboard')];
        foreach ($types as $type) {
            $type_options[$type->id] = $type->name;
        }

        $this->add_control(
            'gold_type_id',
            [
                'label'       => __('Gold wallet type', 'golden-dashboard'),
                'type'        => Controls_Manager::SELECT,
                'options'     => $type_options,
                'default'     => 0,
                'description' => __('Types are defined from the "Gold Wallet" tab in the admin settings.', 'golden-dashboard'),
            ]
        );

        $this->add_control('show_title', ['label' => __('Show title', 'golden-dashboard'), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes']);
        $this->add_control('title', ['label' => __('Title', 'golden-dashboard'), 'type' => Controls_Manager::TEXT, 'default' => __('Gold Purchase', 'golden-dashboard'), 'condition' => ['show_title' => 'yes']]);

        $this->add_control('placeholder_text', ['label' => __('Field helper text', 'golden-dashboard'), 'type' => Controls_Manager::TEXT, 'default' => __('Enter the quantity', 'golden-dashboard')]);
        $this->add_control('button_text', ['label' => __('Purchase button text', 'golden-dashboard'), 'type' => Controls_Manager::TEXT, 'default' => __('Purchase', 'golden-dashboard')]);

        $this->end_controls_section();

        $this->register_common_style_controls();

        $this->goldash_style_section('goldash_style_gold_rows', __('Price & Balance Rows', 'golden-dashboard'));

        $this->goldash_add_text_style(
            'gw_row_label',
            __('Labels', 'golden-dashboard'),
            '.gdb-gold-wallet-price-row span, .gdb-gold-wallet-balance-row span, .gdb-gold-wallet-total-row span'
        );
        $this->goldash_add_text_style(
            'gw_row_value',
            __('Values', 'golden-dashboard'),
            '.gdb-gold-wallet-unit-price, .gdb-gold-wallet-unit-price *, .gdb-gold-wallet-my-balance, .gdb-gold-wallet-my-balance *, .gdb-gold-wallet-total-price, .gdb-gold-wallet-total-price *'
        );
        $this->add_control(
            'gw_row_divider',
            [
                'label'     => __('Divider color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'separator' => 'before',
                'selectors' => [
                    '{{WRAPPER}} .gdb-gold-wallet-price-row, {{WRAPPER}} .gdb-gold-wallet-balance-row' => 'border-bottom-color: {{VALUE}};',
                    '{{WRAPPER}} .gdb-gold-wallet-total-row' => 'border-top-color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        $this->goldash_style_section('goldash_style_gold_input', __('Quantity Field', 'golden-dashboard'));

        $this->goldash_add_text_style('gw_label', __('Field label', 'golden-dashboard'), '.gdb-input-label');
        $this->add_control(
            'gw_input_heading',
            [
                'label'     => __('Quantity input', 'golden-dashboard'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        $this->goldash_add_color('gw_input_color', __('Text color', 'golden-dashboard'), '.gdb-gold-wallet-quantity');
        $this->goldash_add_box('gw_input', '.gdb-gold-wallet-quantity', false);

        $this->end_controls_section();

        $this->goldash_style_section('goldash_style_gold_suggested', __('Suggested Amounts', 'golden-dashboard'));

        $this->goldash_add_box('gw_suggested', '.gdb-suggested-btn', false);
        $this->goldash_add_color('gw_suggested_color', __('Buttons text color', 'golden-dashboard'), '.gdb-suggested-btn');
        $this->goldash_add_typography('gw_suggested_typography', __('Typography', 'golden-dashboard'), '.gdb-suggested-btn');
        $this->goldash_add_color('gw_suggested_hover_bg', __('Buttons background color (hover)', 'golden-dashboard'), '.gdb-suggested-btn:hover', 'background');
        $this->goldash_add_color('gw_suggested_active_bg', __('Selected button background color', 'golden-dashboard'), '.gdb-suggested-btn.active', 'background');
        $this->goldash_add_color('gw_suggested_active_color', __('Selected button text color', 'golden-dashboard'), '.gdb-suggested-btn.active');

        $this->end_controls_section();

        $this->goldash_style_section('goldash_style_gold_submit', __('Purchase Button', 'golden-dashboard'));

        $this->goldash_add_color('gw_submit_color', __('Text color', 'golden-dashboard'), '.gdb-gold-wallet-submit');
        $this->goldash_add_box('gw_submit', '.gdb-gold-wallet-submit', false);
        $this->goldash_add_typography('gw_submit_typography', __('Typography', 'golden-dashboard'), '.gdb-gold-wallet-submit');
        $this->goldash_add_color('gw_submit_hover_bg', __('Background color (hover)', 'golden-dashboard'), '.gdb-gold-wallet-submit:hover', 'background');
        $this->goldash_add_color('gw_submit_hover_color', __('Text color (hover)', 'golden-dashboard'), '.gdb-gold-wallet-submit:hover');

        $this->end_controls_section();

        $this->goldash_style_section('goldash_style_gold_split', __('Split Payment', 'golden-dashboard'));

        $this->goldash_add_text_style('gw_use_balance', __('Use-balance option', 'golden-dashboard'), '.gdb-gold-wallet-use-balance-row, .gdb-gold-wallet-use-balance-row small');
        $this->goldash_add_text_style('gw_split_info', __('Split amount note', 'golden-dashboard'), '.gdb-gold-wallet-split-info');

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $type_id = absint($settings['gold_type_id'] ?? 0);

        if (!class_exists('Goldash_Gold_Wallet') || !$type_id) {
            echo '<div class="gdb-card gdb-gold-wallet-widget"><p>' . esc_html__('Please select a gold wallet type from the widget settings.', 'golden-dashboard') . '</p></div>';
            return;
        }

        $type = Goldash_Gold_Wallet::get_type($type_id);
        if (!$type || $type->status !== 'active') {
            echo '<div class="gdb-card gdb-gold-wallet-widget"><p>' . esc_html__('This gold wallet type is currently unavailable.', 'golden-dashboard') . '</p></div>';
            return;
        }

        $price = Goldash_Gold_Wallet::get_live_price($type);
        $suggested = array_filter(array_map('trim', explode(',', (string) $type->suggested_amounts)));
        $user_id = get_current_user_id();
        $gold_balance = $user_id ? Goldash_Gold_Wallet::balance($user_id, $type->id) : 0;
        ?>
        <div class="gdb-card gdb-gold-wallet-widget" data-type-id="<?php echo esc_attr($type->id); ?>" data-price-per-unit="<?php echo esc_attr($price); ?>" data-wallet-balance="<?php echo esc_attr($user_id ? goldash_display_amount(Goldash_Wallet::balance($user_id)) : 0); ?>">
            <?php if ($settings['show_title'] === 'yes' && !empty($settings['title'])) : ?>
                <div class="gdb-title"><?php echo esc_html($settings['title']); ?></div>
            <?php endif; ?>

            <div class="gdb-gold-wallet-price-row">
                <span><?php esc_html_e('Live price per', 'golden-dashboard'); ?> <?php echo esc_html($type->unit_label); ?> <?php echo esc_html($type->name); ?>:</span>
                <strong class="gdb-gold-wallet-unit-price"><?php echo wp_kses_post(wc_price($price)); ?></strong>
            </div>

            <?php if ($user_id) : ?>
            <div class="gdb-gold-wallet-balance-row">
                <span><?php esc_html_e('Your current balance:', 'golden-dashboard'); ?></span>
                <strong class="gdb-gold-wallet-my-balance"><?php echo esc_html(rtrim(rtrim(number_format($gold_balance, 3), '0'), '.')); ?> <?php echo esc_html($type->unit_label); ?></strong>
            </div>
            <?php endif; ?>

            <form class="gdb-gold-wallet-form" data-ajax="1">
                <?php wp_nonce_field('goldash_gold_wallet_nonce', 'goldash_gold_wallet_nonce'); ?>
                <input type="hidden" name="type_id" value="<?php echo esc_attr($type->id); ?>">
                <?php
                    $goldash_current_url = goldash_get_current_url_clean();
                ?>
                <input type="hidden" name="goldash_return_url" value="<?php echo esc_url($goldash_current_url); ?>">

                <?php if (!empty($suggested)) : ?>
                    <div class="gdb-suggested-grid">
                        <?php foreach ($suggested as $amt) :
                            $amt = floatval($amt);
                            if ($amt > 0) : ?>
                                <button type="button" class="gdb-suggested-btn" data-amount="<?php echo esc_attr($amt); ?>"><?php echo esc_html($amt); ?> <?php echo esc_html($type->unit_label); ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="gdb-input-group">
                    <label class="gdb-input-label"><?php echo esc_html($settings['placeholder_text']); ?> (<?php echo esc_html($type->unit_label); ?>)</label>
                    <input type="number"
                           name="quantity"
                           class="gdb-amount-input gdb-gold-wallet-quantity"
                           min="<?php echo esc_attr($type->min_amount ?: $type->step_amount); ?>"
                           <?php if ($type->max_amount > 0) : ?>max="<?php echo esc_attr($type->max_amount); ?>"<?php endif; ?>
                           step="<?php echo esc_attr($type->step_amount ?: 0.1); ?>"
                           placeholder="<?php echo esc_attr($settings['placeholder_text']); ?>"
                           required>
                    <div class="gdb-quantity-warning" style="display:none; color:#dc2626; font-size:12px; margin-top:6px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:6px 10px;"></div>
                </div>

                <div class="gdb-gold-wallet-total-row">
                    <span><?php esc_html_e('Amount to pay:', 'golden-dashboard'); ?></span>
                    <strong class="gdb-gold-wallet-total-price">-</strong>
                </div>

                <?php if ($user_id && $type->payment_mode === 'wallet_or_gateway') :
                    $wallet_balance_plain = goldash_wc_price_plain(goldash_display_amount(Goldash_Wallet::balance($user_id)));
                ?>
                    <label class="gdb-gold-wallet-use-balance-row">
                        <input type="checkbox" name="use_wallet_balance" value="1" class="gdb-gold-wallet-use-balance">
                        <span>
                            <?php esc_html_e('Pay part of this order from my wallet balance and the rest through the gateway', 'golden-dashboard'); ?>
                            <br>
                            <small>(<?php
                            /* translators: %s: current wallet balance */
                            printf(esc_html__('Current balance: %s', 'golden-dashboard'), esc_html($wallet_balance_plain));
                            ?>)</small>
                        </span>
                    </label>
                    <div class="gdb-gold-wallet-split-info" style="display:none;"></div>
                <?php endif; ?>

                <div class="gdb-gold-wallet-message gdb-topup-message" style="display:none; margin-top:12px;"></div>

                <div class="gdb-topup-submit-wrap">
                    <button type="submit" class="gdb-topup-submit gdb-gold-wallet-submit"><?php echo esc_html($settings['button_text']); ?></button>
                </div>
            </form>
        </div>
        <?php
    }
}

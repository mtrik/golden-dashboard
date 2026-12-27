<?php

if (!defined('ABSPATH')) {
    exit;
}

use Elementor\Controls_Manager;

class Goldash_Gold_Balance_Widget extends Goldash_Base_Widget {

    public function get_name() {
        return 'gdb-gold-balance';
    }

    public function get_title() {
        return __('Gold Wallet - Balance', 'golden-dashboard');
    }

    public function get_icon() {
        return 'gdb-wicon gdb-wicon-gold-balance';
    }

    public function get_keywords() {
        return ['gold', 'wallet', 'balance', 'silver', 'metal'];
    }

    public function get_script_depends() {
        return ['gdb-script', 'gdb-common', 'gdb-gold-wallet'];
    }

    protected function register_controls() {
        $this->start_controls_section('section_content', ['label' => __('Content', 'golden-dashboard'), 'tab' => Controls_Manager::TAB_CONTENT]);
        $this->add_control('show_title', ['label' => __('Show title', 'golden-dashboard'), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes']);
        $this->add_control('title', ['label' => __('Title', 'golden-dashboard'), 'type' => Controls_Manager::TEXT, 'default' => __('Gold Wallet Balance', 'golden-dashboard'), 'condition' => ['show_title' => 'yes']]);
        $this->add_control('empty_text', ['label' => __('Empty state text', 'golden-dashboard'), 'type' => Controls_Manager::TEXT, 'default' => __('You have not purchased any gold yet.', 'golden-dashboard')]);
        $this->end_controls_section();

        $this->register_common_style_controls();

        $this->goldash_style_section('goldash_style_gold_items', __('Balance Items', 'golden-dashboard'));

        $this->goldash_add_slider('gold_items_gap', __('Spacing between items', 'golden-dashboard'), '.gdb-gold-balance-list', 'gap', 0, 60);
        $this->goldash_add_box('gold_item', '.gdb-gold-balance-item');

        $this->end_controls_section();

        $this->goldash_style_section('goldash_style_gold_texts', __('Texts', 'golden-dashboard'));

        $this->goldash_add_text_style('gold_name', __('Type name', 'golden-dashboard'), '.gdb-gold-balance-item-name');
        $this->goldash_add_text_style('gold_amount', __('Balance quantity', 'golden-dashboard'), '.gdb-gold-balance-item-amount');
        $this->goldash_add_text_style('gold_equivalent', __('Cash equivalent', 'golden-dashboard'), '.gdb-gold-balance-item-equivalent');
        $this->goldash_add_text_style('gold_empty', __('Empty state', 'golden-dashboard'), '.gdb-gold-balance-empty');

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $user_id = get_current_user_id();

        if (!$user_id || !class_exists('Goldash_Gold_Wallet')) {
            return;
        }

        $balances = Goldash_Gold_Wallet::get_user_balances($user_id);
        ?>
        <div class="gdb-card gdb-gold-balance-widget" data-gdb-gold-balance-widget="1" data-empty-text="<?php echo esc_attr($settings['empty_text']); ?>">
            <?php if ($settings['show_title'] === 'yes' && !empty($settings['title'])) : ?>
                <div class="gdb-title"><?php echo esc_html($settings['title']); ?></div>
            <?php endif; ?>

            <div class="gdb-gold-balance-content">
                <?php echo wp_kses_post(Goldash_Gold_Wallet::render_balances_html($user_id, $settings['empty_text'])); ?>
            </div>
        </div>
        <?php
    }
}

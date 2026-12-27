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

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;

class Goldash_Wallet_Stats_Widget extends Goldash_Base_Widget
{

    public function get_name()
    {
        return 'gdb-wallet-stats';
    }

    public function get_title()
    {
        return __('Wallet Stats', 'golden-dashboard');
    }

    public function get_icon()
    {
        return 'gdb-wicon gdb-wicon-stats';
    }

    protected function register_controls()
    {


        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Settings', 'golden-dashboard'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_responsive_control(
            'columns',
            [
                'label'   => __('Number of columns', 'golden-dashboard'),
                'type'    => Controls_Manager::SELECT,
                'default' => '3',
                'options' => [
                    '1' => __('1 column', 'golden-dashboard'),
                    '2' => __('2 columns', 'golden-dashboard'),
                    '3' => __('3 columns', 'golden-dashboard'),
                    '4' => __('4 columns', 'golden-dashboard'),
                ],
                'condition' => [
                    'layout_direction' => ['horizontal', 'auto'],
                ],
            ]
        );

        $this->add_control(
            'layout_direction',
            [
                'label'   => __('Display direction', 'golden-dashboard'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'auto',
                'options' => [
                    'horizontal' => __('Horizontal (Grid)', 'golden-dashboard'),
                    'vertical'   => __('Vertical (List)', 'golden-dashboard'),
                    'auto'       => __('Automatic (vertical on mobile)', 'golden-dashboard'),
                ],
            ]
        );



        $this->add_control(
            'show_credit',
            [
                'label'   => __('Show total top-ups', 'golden-dashboard'),
                'type'    => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'credit_title',
            [
                'label'     => __('Total top-ups title', 'golden-dashboard'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('Total top-ups', 'golden-dashboard'),
                'condition' => ['show_credit' => 'yes'],
            ]
        );

        $this->add_control(
            'credit_icon',
            [
                'label'     => __('Total top-ups icon', 'golden-dashboard'),
                'type'      => Controls_Manager::ICONS,
                'default'   => [
                    'value'   => 'fas fa-arrow-down',
                    'library' => 'fa-solid',
                ],
                'condition' => ['show_credit' => 'yes'],
            ]
        );



        $this->add_control(
            'show_debit',
            [
                'label'   => __('Show total withdrawals', 'golden-dashboard'),
                'type'    => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'debit_title',
            [
                'label'     => __('Total withdrawals title', 'golden-dashboard'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('Total withdrawals', 'golden-dashboard'),
                'condition' => ['show_debit' => 'yes'],
            ]
        );

        $this->add_control(
            'debit_icon',
            [
                'label'     => __('Total withdrawals icon', 'golden-dashboard'),
                'type'      => Controls_Manager::ICONS,
                'default'   => [
                    'value'   => 'fas fa-arrow-up',
                    'library' => 'fa-solid',
                ],
                'condition' => ['show_debit' => 'yes'],
            ]
        );



        $this->add_control(
            'show_count',
            [
                'label'   => __('Show transaction count', 'golden-dashboard'),
                'type'    => Controls_Manager::SWITCHER,
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'count_title',
            [
                'label'     => __('Transaction count title', 'golden-dashboard'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('Total transactions', 'golden-dashboard'),
                'condition' => ['show_count' => 'yes'],
            ]
        );

        $this->add_control(
            'count_icon',
            [
                'label'     => __('Transaction count icon', 'golden-dashboard'),
                'type'      => Controls_Manager::ICONS,
                'default'   => [
                    'value'   => 'fas fa-list',
                    'library' => 'fa-solid',
                ],
                'condition' => ['show_count' => 'yes'],
            ]
        );



        $this->add_control(
            'show_balance',
            [
                'label'   => __('Show current balance', 'golden-dashboard'),
                'type'    => Controls_Manager::SWITCHER,
                'default' => 'no',
            ]
        );

        $this->add_control(
            'balance_title',
            [
                'label'     => __('Balance title', 'golden-dashboard'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('Wallet Balance', 'golden-dashboard'),
                'condition' => ['show_balance' => 'yes'],
            ]
        );

        $this->add_control(
            'balance_icon',
            [
                'label'     => __('Balance icon', 'golden-dashboard'),
                'type'      => Controls_Manager::ICONS,
                'default'   => [
                    'value'   => 'fas fa-wallet',
                    'library' => 'fa-solid',
                ],
                'condition' => ['show_balance' => 'yes'],
            ]
        );

        $this->end_controls_section();



        $this->start_controls_section(
            'stats_style_section',
            [
                'label' => __('Wallet Stats', 'golden-dashboard'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'stats_gap',
            [
                'label'      => __('Spacing between cards', 'golden-dashboard'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'    => ['size' => 18],
                'selectors'  => [
                    '{{WRAPPER}} .wallet-stats-grid' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        
        $this->add_control(
            'credit_icon_color',
            [
                'label'     => __('Credit icon color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#16a34a',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-credit' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'credit_icon_bg',
            [
                'label'     => __('Credit icon background', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#dcfce7',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-credit' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'debit_icon_color',
            [
                'label'     => __('Withdrawal icon color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#dc2626',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-debit' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'debit_icon_bg',
            [
                'label'     => __('Withdrawal icon background', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#fee2e2',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-debit' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'total_icon_color',
            [
                'label'     => __('Total transactions icon color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#2563eb',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-total' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'total_icon_bg',
            [
                'label'     => __('Total transactions icon background', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#dbeafe',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-total' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'balance_icon_color',
            [
                'label'     => __('Balance icon color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#9333ea',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-balance' => 'color: {{VALUE}};',
                ],
                'condition' => ['show_balance' => 'yes'],
            ]
        );

        $this->add_control(
            'balance_icon_bg',
            [
                'label'     => __('Balance icon background', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f3e8ff',
                'selectors' => [
                    '{{WRAPPER}} .stat-icon-balance' => 'background: {{VALUE}};',
                ],
                'condition' => ['show_balance' => 'yes'],
            ]
        );

        $this->add_control(
            'label_color',
            [
                'label'     => __('Title color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#6b7280',
                'selectors' => [
                    '{{WRAPPER}} .stat-label' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'value_color',
            [
                'label'     => __('Amount/number color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#111827',
                'selectors' => [
                    '{{WRAPPER}} .stat-value' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'count_color',
            [
                'label'     => __('Transaction count color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#9ca3af',
                'selectors' => [
                    '{{WRAPPER}} .stat-count' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'icon_size',
            [
                'label'      => __('Icon size', 'golden-dashboard'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 14,
                        'max' => 50,
                    ],
                ],
                'default'    => ['size' => 22],
                'selectors'  => [
                    '{{WRAPPER}} .stat-icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .stat-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'icon_box_size',
            [
                'label'      => __('Icon box size', 'golden-dashboard'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 36,
                        'max' => 80,
                    ],
                ],
                'default'    => ['size' => 48],
                'selectors'  => [
                    '{{WRAPPER}} .stat-icon' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();



        $this->goldash_style_section('goldash_style_stat_card', __('Stat Card', 'golden-dashboard'));

        $this->goldash_add_box('stat_card', '.wallet-stat-item');
        $this->goldash_add_typography('stat_label_typography', __('Title typography', 'golden-dashboard'), '.stat-label');
        $this->goldash_add_typography('stat_value_typography', __('Value typography', 'golden-dashboard'), '.stat-value');
        $this->goldash_add_typography('stat_count_typography', __('Count typography', 'golden-dashboard'), '.stat-count');

        $this->end_controls_section();
    }



    protected function render()
    {
        if (!is_user_logged_in()) {
            echo wp_kses_post(goldash_login_required());
            return;
        }

        global $wpdb;

        $settings = $this->get_settings_for_display();
        $user_id  = get_current_user_id();
        $table    = $wpdb->prefix . 'goldash_wallet_transactions';



        $credit = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT SUM(amount) FROM {$table} WHERE user_id=%d AND type='credit' AND status='completed'",
                $user_id
            )
        );

        $debit = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT SUM(amount) FROM {$table} WHERE user_id=%d AND type='debit' AND status='completed'",
                $user_id
            )
        );

        $credit_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE user_id=%d AND type='credit' AND status='completed'",
                $user_id
            )
        );

        $debit_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE user_id=%d AND type='debit' AND status='completed'",
                $user_id
            )
        );

        $total_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE user_id=%d",
                $user_id
            )
        );

        
        $balance = (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT balance_after FROM {$table} WHERE user_id=%d ORDER BY id DESC LIMIT 1",
                $user_id
            )
        );
        if (!$balance) $balance = 0;

        
        $layout_class = '';
        $columns      = (int) $settings['columns'];
        if ($columns < 1) $columns = 1;

        $direction = $settings['layout_direction'];
        if ($direction === 'vertical') {
            $layout_class = 'layout-vertical';
        } elseif ($direction === 'horizontal') {
            $layout_class = 'layout-horizontal columns-' . $columns;
        } else { 
            $layout_class = 'layout-auto columns-' . $columns;
        }

        
        $active_items = 0;
        if ($settings['show_credit'] === 'yes')  $active_items++;
        if ($settings['show_debit'] === 'yes')   $active_items++;
        if ($settings['show_count'] === 'yes')   $active_items++;
        if ($settings['show_balance'] === 'yes') $active_items++;

        
        if ($direction !== 'vertical' && $active_items > 0 && $active_items < $columns) {
            $columns = $active_items;
            
            $layout_class = str_replace('columns-' . $settings['columns'], 'columns-' . $columns, $layout_class);
        }

        ?>
        <div class="wallet-stats-grid <?php echo esc_attr($layout_class); ?>">

            <?php if ($settings['show_credit'] === 'yes') : ?>
                <div class="wallet-stat-item">
                    <div class="stat-icon stat-icon-credit">
                        <?php Icons_Manager::render_icon($settings['credit_icon'], ['aria-hidden' => 'true']); ?>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label"><?php echo esc_html($settings['credit_title']); ?></div>
                        <div class="stat-value"><?php echo wp_kses_post(goldash_price($credit)); ?></div>
                        <div class="stat-count"><?php echo esc_html(number_format_i18n($credit_count)); ?> <?php esc_html_e('Transaction', 'golden-dashboard'); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($settings['show_debit'] === 'yes') : ?>
                <div class="wallet-stat-item">
                    <div class="stat-icon stat-icon-debit">
                        <?php Icons_Manager::render_icon($settings['debit_icon'], ['aria-hidden' => 'true']); ?>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label"><?php echo esc_html($settings['debit_title']); ?></div>
                        <div class="stat-value"><?php echo wp_kses_post(goldash_price($debit)); ?></div>
                        <div class="stat-count"><?php echo esc_html(number_format_i18n($debit_count)); ?> <?php esc_html_e('Transaction', 'golden-dashboard'); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($settings['show_count'] === 'yes') : ?>
                <div class="wallet-stat-item">
                    <div class="stat-icon stat-icon-total">
                        <?php Icons_Manager::render_icon($settings['count_icon'], ['aria-hidden' => 'true']); ?>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label"><?php echo esc_html($settings['count_title']); ?></div>
                        <div class="stat-value"><?php echo esc_html(number_format_i18n($total_count)); ?></div>
                        <div class="stat-count"><?php esc_html_e('Transaction', 'golden-dashboard'); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($settings['show_balance'] === 'yes') : ?>
                <div class="wallet-stat-item">
                    <div class="stat-icon stat-icon-balance">
                        <?php Icons_Manager::render_icon($settings['balance_icon'], ['aria-hidden' => 'true']); ?>
                    </div>
                    <div class="stat-content">
                        <div class="stat-label"><?php echo esc_html($settings['balance_title']); ?></div>
                        <div class="stat-value"><?php echo wp_kses_post(goldash_price($balance)); ?></div>
                        <div class="stat-count"><?php esc_html_e('Current Balance', 'golden-dashboard'); ?></div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

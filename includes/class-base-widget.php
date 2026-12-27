<?php

if (!defined('ABSPATH')) {
    exit;
}




if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

abstract class Goldash_Base_Widget extends Widget_Base
{

    public function get_categories()
    {
        return ['golden-dashboard'];
    }

    public function get_keywords()
    {
        return [
            'gold',
            'wallet',
            'dashboard'
        ];
    }

    public function get_style_depends()
    {
        return [
            'gdb-widgets'
        ];
    }

    public function get_script_depends()
    {
        return [
            'gdb-script'
        ];
    }



    protected function goldash_scope($selector)
    {
        $parts = array_filter(array_map('trim', explode(',', $selector)));

        return implode(', ', array_map(function ($part) {
            return '{{WRAPPER}} ' . $part;
        }, $parts));
    }

    protected function goldash_add_color($id, $label, $selector, $property = 'color', $default = '')
    {
        $args = [
            'label'     => $label,
            'type'      => Controls_Manager::COLOR,
            'selectors' => [
                $this->goldash_scope($selector) => $property . ': {{VALUE}};',
            ],
        ];

        if ($default !== '') {
            $args['default'] = $default;
        }

        $this->add_control($id, $args);
    }

    protected function goldash_add_typography($name, $label, $selector)
    {
        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => $name,
                'label'    => $label,
                'selector' => $this->goldash_scope($selector),
            ]
        );
    }

    protected function goldash_add_slider($id, $label, $selector, $property, $min = 0, $max = 100, $unit = 'px')
    {
        $this->add_responsive_control(
            $id,
            [
                'label'      => $label,
                'type'       => Controls_Manager::SLIDER,
                'size_units' => [$unit],
                'range'      => [
                    $unit => ['min' => $min, 'max' => $max],
                ],
                'selectors'  => [
                    $this->goldash_scope($selector) => $property . ': {{SIZE}}{{UNIT}};',
                ],
            ]
        );
    }

    protected function goldash_add_box($prefix, $selector, $with_shadow = true)
    {
        $scoped = $this->goldash_scope($selector);

        $this->add_control(
            $prefix . '_bg',
            [
                'label'     => __('Background color', 'golden-dashboard'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    $scoped => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => $prefix . '_border',
                'selector' => $scoped,
            ]
        );

        $this->add_responsive_control(
            $prefix . '_radius',
            [
                'label'      => __('Rounded corners', 'golden-dashboard'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    $scoped => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        if ($with_shadow) {
            $this->add_group_control(
                Group_Control_Box_Shadow::get_type(),
                [
                    'name'     => $prefix . '_shadow',
                    'selector' => $scoped,
                ]
            );
        }

        $this->add_responsive_control(
            $prefix . '_padding',
            [
                'label'      => __('Padding', 'golden-dashboard'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%', 'em'],
                'selectors'  => [
                    $scoped => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
    }

    protected function goldash_add_text_style($prefix, $heading, $selector)
    {
        $this->add_control(
            $prefix . '_heading',
            [
                'label'     => $heading,
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->goldash_add_color($prefix . '_color', __('Color', 'golden-dashboard'), $selector);
        $this->goldash_add_typography($prefix . '_typography', __('Typography', 'golden-dashboard'), $selector);
    }

    protected function goldash_style_section($id, $label)
    {
        $this->start_controls_section(
            $id,
            [
                'label' => $label,
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );
    }

    protected function register_common_style_controls($args = [])
    {
        $args = wp_parse_args(
            $args,
            [
                'card'  => '.gdb-card',
                'title' => '.gdb-title',
                'price' => '',
            ]
        );

        if ($args['card'] !== '') {
            $this->start_controls_section(
                'goldash_style_card',
                [
                    'label' => __('Card', 'golden-dashboard'),
                    'tab'   => Controls_Manager::TAB_STYLE,
                ]
            );

            $this->goldash_add_box('card', $args['card']);

            $this->end_controls_section();
        }

        if ($args['title'] !== '') {
            $this->start_controls_section(
                'goldash_style_title',
                [
                    'label' => __('Title', 'golden-dashboard'),
                    'tab'   => Controls_Manager::TAB_STYLE,
                ]
            );

            $this->goldash_add_color('title_color', __('Color', 'golden-dashboard'), $args['title']);
            $this->goldash_add_typography('title_typography', __('Typography', 'golden-dashboard'), $args['title']);

            $this->end_controls_section();
        }

        if ($args['price'] !== '') {
            $this->start_controls_section(
                'goldash_style_price',
                [
                    'label' => __('Amount', 'golden-dashboard'),
                    'tab'   => Controls_Manager::TAB_STYLE,
                ]
            );

            $this->goldash_add_color('price_color', __('Amount color', 'golden-dashboard'), $args['price'], 'color', '#16a34a');
            $this->goldash_add_typography('price_typography', __('Typography', 'golden-dashboard'), $args['price']);

            $this->end_controls_section();
        }
    }

}

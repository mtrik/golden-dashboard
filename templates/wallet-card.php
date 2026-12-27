<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$goldash_settings = isset( $goldash_settings ) && is_array( $goldash_settings ) ? $goldash_settings : array();

$title       = ! empty( $goldash_settings['title'] ) ? $goldash_settings['title'] : __( 'Current Wallet Balance', 'golden-dashboard' );
$goldash_description = ! empty( $goldash_settings['description'] ) ? $goldash_settings['description'] : __( 'You can use this balance when making a purchase.', 'golden-dashboard' );
$goldash_button_text = ! empty( $goldash_settings['button_text'] ) ? $goldash_settings['button_text'] : __( 'Wallet Top-up', 'golden-dashboard' );
$goldash_show_button = isset( $goldash_settings['show_button'] ) ? $goldash_settings['show_button'] : 'yes';

$goldash_user_id = get_current_user_id();
$goldash_balance = Goldash_Wallet::get_formatted_balance( $goldash_user_id );
$goldash_account_url = Goldash_Wallet::get_account_url();
?>

<div class="gdb-wallet-container">
    <div class="wallet-balance-card profile-section">
        <div class="wallet-balance-card__inner">
            <div class="wallet-balance-card__icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M21 7.28V5C21 3.9 20.1 3 19 3H5C3.89 3 3 3.9 3 5V19C3 20.1 3.89 21 5 21H19C20.1 21 21 20.1 21 19V16.72C21.59 16.37 22 15.74 22 15V9C22 8.26 21.59 7.63 21 7.28ZM20 9V15H13V9H20ZM5 19V5H19V7H13C11.9 7 11 7.9 11 9V15C11 16.1 11.9 17 13 17H19V19H5Z" fill="currentColor"/>
                    <circle cx="16" cy="12" r="1.5" fill="currentColor"/>
                </svg>
            </div>

            <div class="wallet-balance-card__content">
                <div class="wallet-balance-card__label">
                    <?php echo esc_html( $title ); ?>
                </div>

                <div class="wallet-balance-card__amount">
                    <?php echo wp_kses_post( $goldash_balance ); ?>
                </div>

                <div class="wallet-balance-card__description">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM13 17H11V11H13V17ZM13 9H11V7H13V9Z" fill="currentColor"/>
                    </svg>
                    <?php echo esc_html( $goldash_description ); ?>
                </div>

                <?php if ( 'yes' === $goldash_show_button ) : ?>
                    <div class="wallet-balance-card__actions">
                        <a href="<?php echo esc_url( $goldash_account_url ); ?>" class="button alt wp-element-button gdb-wallet-topup-btn">
                            <?php echo esc_html( $goldash_button_text ); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
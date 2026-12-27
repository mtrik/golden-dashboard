(function($) {
    'use strict';

    $(document).ready(function() {

        $(document).on('submit', '.gdb-withdraw-form[data-ajax="1"]', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $submit = $form.find('.gdb-withdraw-submit');
            var $message = $form.find('.gdb-withdraw-message');

            $submit.prop('disabled', true).text(gdbL10n.processing);
            $message.hide().removeClass('error success').text('');

            var amount = $form.find('.gdb-withdraw-amount').val();
            if (!amount || parseFloat(amount) <= 0) {
                GDBCommon.showMessage($message, gdbL10n.enterValidAmount, 'error');
                $submit.prop('disabled', false).text($submit.data('original-text') || gdbL10n.withdrawalRequest);
                return;
            }

            var minAmount = $form.data('min-amount');
            var maxAmount = $form.data('max-amount');
            var limitsSig = $form.data('limits-sig');

            $.ajax({
                url: goldash_withdraw.ajaxurl,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'goldash_process_withdraw',
                    amount: amount,
                    min_amount: minAmount,
                    max_amount: maxAmount,
                    limits_sig: limitsSig,
                    nonce: goldash_withdraw.nonce
                }
            })
            .done(function(response) {
                if (response.success) {
                    GDBCommon.showResultPopup({
                        success: true,
                        title: gdbL10n.withdrawalRequestSubmitted,
                        message: response.data.message,
                        tracking_code: response.data.tracking_code,
                        rows: [
                            { label: gdbL10n.requestedAmount, value: response.data.amount_formatted },
                            { label: gdbL10n.currentBalance, value: response.data.balance_formatted }
                        ],
                        status_row: '<tr><td>' + gdbL10n.status + '</td><td><span style="color:#d97706; font-weight:bold;">' + gdbL10n.awaitingApproval + '</span></td></tr>'
                    });
                    $form.find('.gdb-withdraw-amount').val('');
                    GDBCommon.showMessage($message, response.data.message, 'success');
                    GDBCommon.updateAllBalances(response.data.balance_formatted, response.data.balance_display);
                    $submit.prop('disabled', true).text(gdbL10n.awaitingReview);
                    refreshTransactions();
                } else {
                    GDBCommon.showMessage($message, response.data.message || gdbL10n.errorProcessingWithdrawal, 'error');
                    $submit.prop('disabled', false).text($submit.data('original-text') || gdbL10n.withdrawalRequest);
                }
            })
            .fail(function() {
                GDBCommon.showMessage($message, gdbL10n.serverErrorRetry, 'error');
                $submit.prop('disabled', false).text($submit.data('original-text') || gdbL10n.withdrawalRequest);
            });
        });

        $('.gdb-withdraw-submit').each(function() {
            $(this).data('original-text', $(this).text());
            if ($(this).prop('disabled')) {
                $(this).text(gdbL10n.awaitingReview);
            }
        });

        function refreshTransactions() {
            var $transactionsWrapper = $('.gdb-transactions-wrapper');
            if (!$transactionsWrapper.length) return;

            $.ajax({
                url: goldash_withdraw.ajaxurl,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'goldash_get_recent_transactions',
                    nonce: goldash_withdraw.nonce,
                    limit: 10
                }
            })
            .done(function(response) {
                if (response.success) {
                    var $results = $transactionsWrapper.find('.gdb-history-results').first();
                    if ($results.length) {
                        $results.html(response.data.html);
                    } else {
                        $transactionsWrapper.html(response.data.html);
                    }

                    if (response.data.balance_formatted) {
                        GDBCommon.updateAllBalances(response.data.balance_formatted, response.data.balance_display);
                    }

                    if (response.data.has_pending) {
                        $('.gdb-withdraw-submit').prop('disabled', true).text(gdbL10n.awaitingReview);
                        if (!$('.gdb-withdraw-pending-notice').length) {
                            var noticeHtml = '<div class="gdb-withdraw-pending-notice">' +
                                '<p>' + gdbL10n.hasPendingWithdrawals + '</p>' +
                                '</div>';
                            $('.gdb-withdraw-widget').prepend(noticeHtml);
                        }
                    } else {
                        $('.gdb-withdraw-submit').prop('disabled', false).text(gdbL10n.withdrawalRequest);
                        $('.gdb-withdraw-pending-notice').remove();
                    }
                }
            })
            .fail(function() {
            });
        }

    });

})(jQuery);

(function($) {
    'use strict';
    
    $(document).ready(function() {
        var gdbAdminI18n = $.extend({
            requestApproved: 'The request was approved successfully.',
            requestRejected: 'The request was rejected successfully.',
            settingsSaved: 'Settings saved successfully.',
            infoUpdated: 'Information updated successfully.',
            operationSuccess: 'Operation completed successfully.'
        }, (typeof gdbAdminVars !== 'undefined' && gdbAdminVars.i18n) ? gdbAdminVars.i18n : {});

        console.log('GDB Admin loaded.');

        $(document).on('wheel', 'input[type="number"]', function () {
            $(this).blur();
        });

        if (typeof gdbAdminVars !== 'undefined' && gdbAdminVars.parsidateActive && typeof jalaliDatepicker !== 'undefined') {
            $('.date-picker').attr('data-jdp', '');
            jalaliDatepicker.startWatch({
                date: true,
                time: false,
                autoShow: true,
                autoHide: true,
                hideAfterChange: true,
                useDropDownYears: true,
                separatorChars: { date: '-' }
            });
        } else if ($.fn.datepicker) {
            $('.date-picker').each(function() {
                if (!$(this).hasClass('hasDatepicker')) {
                    $(this).datepicker({
                        dateFormat: 'yy-mm-dd',
                        changeMonth: true,
                        changeYear: true
                    });
                }
            });
        }

        var urlParams = new URLSearchParams(window.location.search);
        var message = urlParams.get('message');
        var gdbError = urlParams.get('goldash_error');

        if (gdbError) {
            var $errorNotice = $('<div class="notice notice-error is-dismissible"><p>' + $('<div>').text(gdbError).html() + '</p></div>');
            $('.wrap h1:first').after($errorNotice);
            if (window.history && window.history.replaceState) {
                urlParams.delete('goldash_error');
                var newUrlErr = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrlErr);
            }
        }

        if (message) {
            var noticeClass = 'notice-success';
            var noticeText = '';
            switch(message) {
                case 'approved':
                    noticeText = gdbAdminI18n.requestApproved;
                    break;
                case 'rejected':
                    noticeText = gdbAdminI18n.requestRejected;
                    break;
                case 'saved':
                    noticeText = gdbAdminI18n.settingsSaved;
                    break;
                case 'updated':
                    noticeText = gdbAdminI18n.infoUpdated;
                    break;
                default:
                    noticeClass = 'notice-info';
                    noticeText = gdbAdminI18n.operationSuccess;
            }
            if (noticeText) {
                var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + noticeText + '</p></div>');
                $('.wrap h1:first').after($notice);
                if (window.history && window.history.replaceState) {
                    urlParams.delete('message');
                    var newUrl = window.location.pathname + '?' + urlParams.toString();
                    window.history.replaceState({}, '', newUrl);
                }
            }
        }
    });

})(jQuery);
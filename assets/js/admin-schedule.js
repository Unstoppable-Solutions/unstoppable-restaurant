/**
 * Unstoppable Restaurant - Schedule admin page.
 *
 * Tabs, per-day toggles and closure dates. Strings come from
 * urstScheduleConfig (wp_localize_script in Scheduling.php).
 *
 * @package Unstoppable_Restaurant
 */
jQuery(function($) {
    const i18n = (window.urstScheduleConfig && window.urstScheduleConfig.i18n) || {};
    // Tab switching
    $('.urst-tab-btn').on('click', function() {
        const tab = $(this).data('tab');
        $('.urst-tab-btn').removeClass('is-active');
        $(this).addClass('is-active');
        $('.urst-schedule-tab-content').removeClass('is-active');
        $('[data-tab-content="' + tab + '"]').addClass('is-active');
    });

    // Add time window
    $('.urst-add-window').on('click', function() {
        const service = $(this).data('service');
        const day = $(this).data('day');
        const container = $(this).prev('.urst-day-windows');
        const idx = container.find('.urst-time-window').length;
        
        const html = `
            <div class="urst-time-window">
                <input type="time" name="urst_schedule[${service}][${day}][${idx}][start]" />
                <span class="urst-time-separator">–</span>
                <input type="time" name="urst_schedule[${service}][${day}][${idx}][end]" />
                <button type="button" class="button-link urst-remove-window" title="Remove">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
        `;
        container.append(html);
    });

    // Remove time window
    $(document).on('click', '.urst-remove-window', function() {
        $(this).closest('.urst-time-window').remove();
    });

    // Closure type toggle
    $('input[name="urst_closure_type"]').on('change', function() {
        if ($(this).val() === 'single') {
            $('.urst-closure-single').prop('hidden', false).show();
            $('.urst-closure-range').prop('hidden', true);
        } else {
            $('.urst-closure-single').prop('hidden', true);
            $('.urst-closure-range').prop('hidden', false).show();
        }
    });

    // Add closure
    $('#urst-add-closure-btn').on('click', function() {
        const type = $('input[name="urst_closure_type"]:checked').val();
        const reason = $('#urst-closure-reason').val();
        const idx = $('.urst-closure-item').length;
        
        const $item = $('<div class="urst-closure-item"></div>');
        let dateDisplay;

        if (type === 'single') {
            const date = $('#urst-closure-date').val();
            if (!date) {
                alert(i18n.selectDate);
                return;
            }
            dateDisplay = new Date(date + 'T12:00:00').toLocaleDateString();
            $item.append($('<input type="hidden" />').attr('name', 'urst_closures[' + idx + '][date]').val(date));
        } else {
            const start = $('#urst-closure-start').val();
            const end = $('#urst-closure-end').val();
            if (!start || !end) {
                alert(i18n.selectBoth);
                return;
            }
            if (end < start) {
                alert(i18n.endAfterStart);
                return;
            }
            dateDisplay = new Date(start + 'T12:00:00').toLocaleDateString() + ' – ' + new Date(end + 'T12:00:00').toLocaleDateString();
            $item.append($('<input type="hidden" />').attr('name', 'urst_closures[' + idx + '][start]').val(start));
            $item.append($('<input type="hidden" />').attr('name', 'urst_closures[' + idx + '][end]').val(end));
        }

        // Built with .text()/.val() so typed text is never parsed as HTML.
        $item.append($('<span class="urst-closure-date"></span>').text(dateDisplay));
        $item.append(
            $('<input type="text" class="regular-text" />')
                .attr('name', 'urst_closures[' + idx + '][reason]')
                .attr('placeholder', i18n.reasonPlaceholder)
                .val(reason)
        );
        $item.append('<button type="button" class="button-link urst-remove-closure"><span class="dashicons dashicons-trash"></span></button>');

        $('.urst-no-closures').remove();
        $('#urst-closures-list').append($item);
        
        // Clear inputs
        $('#urst-closure-date, #urst-closure-start, #urst-closure-end, #urst-closure-reason').val('');
    });

    // Remove closure
    $(document).on('click', '.urst-remove-closure', function() {
        $(this).closest('.urst-closure-item').remove();
        if ($('.urst-closure-item').length === 0) {
            $('#urst-closures-list').empty().append($('<p class="urst-no-closures"></p>').text(i18n.noClosures));
        }
    });
});

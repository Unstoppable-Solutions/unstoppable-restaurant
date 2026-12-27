/**
 * Unstoppable Restaurant - Menus admin screen.
 *
 * Layout picker, categories, sections and the rules preview. Strings come
 * from urstMenusConfig (wp_localize_script in MenuAdminPage.php).
 *
 * @package Unstoppable_Restaurant
 */
jQuery(function($) {
    var i18n = (window.urstMenusConfig && window.urstMenusConfig.i18n) || {};
    // Layout selector
    $('.urst-layout-option').on('click', function() {
        $('.urst-layout-option').removeClass('selected');
        $(this).addClass('selected');
        $(this).find('input').prop('checked', true);
    });

    // Category picker - add categories
    $('#urst-add-categories').on('click', function() {
        $('#urst-available-categories input:checked').each(function() {
            var li = $(this).closest('li');
            var id = li.data('id');
            var name = li.find('label').text().trim();
            var count = li.find('.count').text();

            li.remove();

            // Built with .text()/.val() so category names are never parsed as HTML.
            $('<li></li>').attr('data-id', id)
                .append($('<input type="hidden" name="menu_categories[]" />').val(id))
                .append('<span class="dashicons dashicons-menu"></span> ')
                .append(document.createTextNode(name.replace(count, '')))
                .append($('<span class="count"></span>').text(count))
                .appendTo('#urst-selected-categories');
        });
    });

    // Category picker - remove categories
    $('#urst-remove-categories').on('click', function() {
        $('#urst-selected-categories li').each(function() {
            if ($(this).hasClass('selected-for-remove')) {
                var li = $(this);
                var id = li.data('id');
                var name = li.text().trim();
                var count = li.find('.count').text();

                li.remove();

                $('<li></li>').attr('data-id', id)
                    .append(
                        $('<label></label>')
                            .append($('<input type="checkbox" />').val(id))
                            .append(document.createTextNode(name.replace(count, '').trim() + ' '))
                            .append($('<span class="count"></span>').text(count))
                    )
                    .appendTo('#urst-available-categories');
            }
        });
    });

    // Toggle selection in selected list
    $('#urst-selected-categories').on('click', 'li', function(e) {
        if (!$(e.target).is('.dashicons')) {
            $(this).toggleClass('selected-for-remove');
        }
    });

    // Sortable for selected categories
    $('#urst-selected-categories').sortable({
        placeholder: 'ui-sortable-placeholder',
        handle: '.dashicons',
        cursor: 'grabbing'
    });

    // ===== Phase 7.3: Sections functionality =====
    var sectionIndex = $('#urst-sections-container .urst-section-row').length;

    // Make sections sortable
    $('#urst-sections-container').sortable({
        placeholder: 'ui-sortable-placeholder',
        handle: '.urst-section-handle',
        cursor: 'grabbing',
        items: '.urst-section-row',
        update: function() {
            reindexSections();
        }
    });

    // Add new section
    $('#urst-add-section').on('click', function() {
        var template = $('#urst-section-template').html();
        template = template.replace(/{{INDEX}}/g, sectionIndex);
        $('#urst-sections-container').append(template);
        sectionIndex++;
    });

    // Remove section
    $(document).on('click', '.urst-section-remove', function() {
        if (confirm(i18n.removeSection)) {
            $(this).closest('.urst-section-row').remove();
            reindexSections();
        }
    });

    // Toggle section collapse
    $(document).on('click', '.urst-section-toggle', function() {
        var row = $(this).closest('.urst-section-row');
        row.toggleClass('collapsed');
        row.find('.urst-section-body').toggleClass('collapsed');
    });

    // Reindex sections after reorder/delete
    function reindexSections() {
        $('#urst-sections-container .urst-section-row').each(function(newIndex) {
            var row = $(this);
            row.attr('data-index', newIndex);
            row.find('input, select, textarea').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    name = name.replace(/menu_sections\[\d+\]/g, 'menu_sections[' + newIndex + ']');
                    $(this).attr('name', name);
                }
            });
        });
        sectionIndex = $('#urst-sections-container .urst-section-row').length;
    }

    // ===== Phase 7.5: Rules functionality =====

    // Toggle rules enabled state
    function updateRulesState() {
        var enabled = $('#menu_rules_enabled').is(':checked');
        $('.urst-rules-table').toggleClass('urst-rules-disabled', !enabled);
    }
    updateRulesState();
    $('#menu_rules_enabled').on('change', updateRulesState);

    // Day picker toggle
    $('.urst-day-option').on('click', function() {
        $(this).toggleClass('selected');
        var checkbox = $(this).find('input[type=checkbox]');
        checkbox.prop('checked', !checkbox.prop('checked'));
    });

    // Time presets
    $('.urst-time-preset').on('click', function() {
        var start = $(this).data('start');
        var end = $(this).data('end');
        $('#menu_rules_time_start').val(start);
        $('#menu_rules_time_end').val(end);
    });

    // Preview - use current time
    $('#urst-preview-now').on('click', function() {
        var now = new Date();
        var offset = now.getTimezoneOffset();
        now = new Date(now.getTime() - (offset * 60000));
        var isoStr = now.toISOString().slice(0, 16);
        $('#urst-preview-datetime').val(isoStr);
    });

    // Preview - test rules (requires AJAX endpoint)
    $('#urst-preview-rules').on('click', function() {
        var datetime = $('#urst-preview-datetime').val();
        if (!datetime) {
            alert(i18n.pickDateTime);
            return;
        }

        var $result = $('#urst-preview-result');
        var $status = $result.find('.urst-preview-status');
        var $reason = $result.find('.urst-preview-reason');

        // Get current form values
        var rulesEnabled = $('#menu_rules_enabled').is(':checked');
        var days = [];
        $('input[name="menu_rules_days[]"]:checked').each(function() {
            days.push(parseInt($(this).val()));
        });
        var timeStart = $('#menu_rules_time_start').val();
        var timeEnd = $('#menu_rules_time_end').val();
        var dateStart = $('#menu_rules_date_start').val();
        var dateEnd = $('#menu_rules_date_end').val();

        // Client-side preview (simple check)
        var testDate = new Date(datetime);
        var dayOfWeek = testDate.getDay();
        var testTime = datetime.slice(11, 16);
        var testDateStr = datetime.slice(0, 10);

        var isActive = true;
        var reason = '';

        if (!rulesEnabled) {
            reason = i18n.rulesOff;
        } else {
            // Check day of week
            if (days.length > 0 && days.indexOf(dayOfWeek) === -1) {
                isActive = false;
                reason = i18n.wrongDay;
            }

            // Check time window
            if (isActive && timeStart && timeEnd) {
                if (timeStart <= timeEnd) {
                    // Normal range (e.g., 11:00 to 15:00)
                    if (testTime < timeStart || testTime > timeEnd) {
                        isActive = false;
                        reason = i18n.outsideTime + ' (' + timeStart + ' - ' + timeEnd + ')';
                    }
                } else {
                    // Overnight range (e.g., 22:00 to 02:00)
                    if (testTime < timeStart && testTime > timeEnd) {
                        isActive = false;
                        reason = i18n.outsideTime + ' (' + timeStart + ' - ' + timeEnd + ')';
                    }
                }
            }

            // Check date range
            if (isActive && dateStart && testDateStr < dateStart) {
                isActive = false;
                reason = i18n.beforeStart + ' (' + dateStart + ')';
            }
            if (isActive && dateEnd && testDateStr > dateEnd) {
                isActive = false;
                reason = i18n.afterEnd + ' (' + dateEnd + ')';
            }

            if (isActive) {
                reason = i18n.allOk;
            }
        }

        $result.removeClass('active inactive').addClass(isActive ? 'active' : 'inactive').prop('hidden', false);
        $status.text(isActive ? i18n.active : i18n.inactive);
        $reason.text(reason);
    });
});

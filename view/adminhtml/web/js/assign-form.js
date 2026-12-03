define([
    'jquery',
    'Magento_Ui/js/modal/confirm',
    'Magento_Ui/js/modal/alert'
], function ($, confirm, alert) {
    'use strict';

    return function (config, element) {
        var form = $(element),
            select = form.find('#mconnect-cma-categories'),
            search = form.find('#mconnect-cma-search'),
            confirmed = false;

        search.on('input', function () {
            var term = $.trim(String(search.val())).toLowerCase();

            select.find('option').each(function () {
                var option = $(this),
                    match = term === '' || option.text().toLowerCase().indexOf(term) !== -1 || option.is(':selected');

                option.prop('hidden', !match).toggle(match);
            });
        });

        form.on('submit', function (event) {
            if (confirmed) {
                return true;
            }
            event.preventDefault();

            if (!select.val() || !select.val().length) {
                alert({
                    content: config.emptyText
                });

                return false;
            }

            confirm({
                title: config.title,
                content: config.confirmText,
                actions: {
                    confirm: function () {
                        confirmed = true;
                        form.find('button[type=submit]').prop('disabled', true);
                        form.trigger('submit');
                    }
                }
            });

            return false;
        });
    };
});

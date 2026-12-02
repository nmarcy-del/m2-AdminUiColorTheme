define([
    'jquery',
    'mage/translate',
    'jquery/colorpicker/js/colorpicker'
], function ($, $t) {
    'use strict';

    function readableInk(hex) {
        var digits = hex.slice(1), values;
        if (digits.length === 3) { digits = digits.replace(/./g, '$&$&'); }
        values = digits.match(/../g).map(function (channel) {
            var value = parseInt(channel, 16) / 255;
            return value <= 0.04045 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
        });
        return (0.2126 * values[0] + 0.7152 * values[1] + 0.0722 * values[2]) > 0.179 ? '#000000' : '#ffffff';
    }

    return function (config, element) {
        var input = $(element).find('input[type="text"]').first(),
            pattern = /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i,
            error, selectedColor;

        if (!input.length) {
            return;
        }

        error = $('<div class="mage-error" role="status"></div>')
            .text($t('Enter a hexadecimal color such as #fff or #ffffff.'))
            .hide()
            .appendTo(element);
        selectedColor = input.val().trim();

        input.ColorPicker({
            color: pattern.test(selectedColor) ? selectedColor : '#ffffff',
            onShow: function () {
                return !input.prop('disabled') && !input.prop('readOnly');
            },
            onChange: function (hsb, hex) {
                if (input.prop('disabled') || input.prop('readOnly')) {
                    return;
                }

                input.val('#' + hex).trigger('change');
            }
        });

        input.on('input change', function () {
            var color = input.val().trim(),
                valid = pattern.test(color);

            error.toggle(color !== '' && !valid);
            input.css('backgroundColor', valid ? color : '');
            input.css('color', valid ? readableInk(color) : '');

            if (valid) {
                input.ColorPickerSetColor(color);
            }
        }).triggerHandler('input');
    };
});

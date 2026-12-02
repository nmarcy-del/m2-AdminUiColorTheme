define([], function () {
    'use strict';

    return function (config, element) {
        var title = document.querySelector('#login-form .admin__legend span');

        document.title = config.title;
        if (title) {
            title.textContent = config.title;
        } else {
            element.hidden = false;
        }
    };
});

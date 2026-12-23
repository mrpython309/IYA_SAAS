(function () {
    'use strict';

    var tizen = window.tizen;
    var appCommon = window.webapis && window.webapis.appcommon;
    var message = document.getElementById('message');
    var pair = document.getElementById('pair');
    var screensaverEnabled;

    function exit() {
        if (tizen && tizen.application) {
            tizen.application.getCurrentApplication().exit();
        } else {
            window.close();
        }
    }

    window.AnnapoornaSamsung = { exit: exit };

    if (tizen && tizen.tvinputdevice) {
        try {
            var numbers = tizen.tvinputdevice.getSupportedKeys()
                .map(function (key) { return key.name; })
                .filter(function (name) { return /^[0-9]$/.test(name); });
            if (numbers.length) tizen.tvinputdevice.registerKeyBatch(numbers);
        } catch (error) {
            console.warn('Samsung number keys unavailable', error);
        }
    }

    if (!appCommon || !message || !pair) return;

    function updateScreensaver() {
        var enable = document.hidden || !message.hidden || !pair.hidden;
        if (enable === screensaverEnabled) return;
        screensaverEnabled = enable;
        var states = appCommon.AppCommonScreenSaverState;
        try {
            appCommon.setScreenSaver(enable ? states.SCREEN_SAVER_ON : states.SCREEN_SAVER_OFF,
                function () {}, function (error) { console.warn('Samsung screensaver setting unavailable', error); });
        } catch (error) {
            console.warn('Samsung screensaver setting unavailable', error);
        }
    }

    var observer = new MutationObserver(updateScreensaver);
    observer.observe(message, { attributes: true, attributeFilter: ['hidden'] });
    observer.observe(pair, { attributes: true, attributeFilter: ['hidden'] });
    document.addEventListener('visibilitychange', updateScreensaver);
})();

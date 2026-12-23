/* The packaged TV app uses the same screen API and playback engine as the web player. */
(function () {
    'use strict';

    var server = 'https://sms.araza.co.in';
    var sessionKey = 'anpor.webos.pairing.v1';
    var pair = document.getElementById('pair');
    var panel = document.getElementById('settings');
    var settingsActions = document.getElementById('settings-actions');
    var unpairActions = document.getElementById('unpair-actions');
    var pairStatus = document.getElementById('pair-error');
    var passcode = document.getElementById('passcode');
    var stage = document.getElementById('stage');
    var message = document.getElementById('message');
    var keypad = document.getElementById('keypad');
    var keys = Array.prototype.slice.call(keypad.querySelectorAll('button'));
    var code = '';
    var pairing = false;
    var session = readSession();

    function validSession(value) {
        return value && value.server === server &&
            typeof value.screenCode === 'string' && /^[A-Za-z0-9_-]{1,40}$/.test(value.screenCode) &&
            typeof value.token === 'string' && value.token.length > 0;
    }

    function readSession() {
        try {
            var saved = JSON.parse(localStorage.getItem(sessionKey));
            return validSession(saved) ? saved : null;
        } catch (error) {
            return null;
        }
    }

    function saveSession(value) {
        try {
            localStorage.setItem(sessionKey, JSON.stringify(value));
        } catch (error) {
            // Playback can still start if the device cannot persist app storage.
        }
    }

    function returnToPairing(expired) {
        try {
            localStorage.removeItem(sessionKey);
            localStorage.removeItem('anpor.token.' + session.screenCode);
            localStorage.removeItem('anpor.cache.' + session.screenCode);
            localStorage.removeItem('anpor.cache.' + session.screenCode + '.savedAt');
        } catch (error) {}
        // Reload to dispose of the current player's polling and media.
        window.location.replace(expired ? 'index.html?pair=expired' : 'index.html');
    }

    function mediaUrl(url) {
        if (typeof url !== 'string' || !url) return url;
        try {
            return new URL(url, server + '/').href;
        } catch (error) {
            return url;
        }
    }

    function resolveItemUrls(items) {
        (items || []).forEach(function (item) {
            item.url = mediaUrl(item.url);
            var layers = item.studio && item.studio.layers;
            (layers || []).forEach(function (layer) {
                if (layer && (layer.type === 'logo' || layer.type === 'image')) {
                    layer.url = mediaUrl(layer.url || '/images/annapoorna-logo.png');
                }
            });
        });
    }

    function resolveContentUrls(payload) {
        if (payload.playlist) resolveItemUrls(payload.playlist.items);
        if (payload.layout) {
            (payload.layout.zones || []).forEach(function (zone) { resolveItemUrls(zone.items); });
        }
    }

    function startPlayer(value) {
        var api = server + '/api/tv';
        var screenApi = api + '/' + encodeURIComponent(value.screenCode);
        window.ANPOR_TV = {
            known: true,
            screenCode: value.screenCode,
            token: value.token,
            orientation: value.orientation,
            playerSource: 'device',
            fullscreen: false,
            contentUrl: screenApi + '/content',
            liveStateUrl: screenApi + '/live-state',
            acknowledgeUrl: screenApi + '/acknowledge',
            heartbeatUrl: api + '/heartbeat',
            offlineUrl: api + '/offline',
            pollInterval: 3,
            heartbeatInterval: 10,
            defaultImageDuration: 10,
            transformContent: resolveContentUrls,
            onPairingRequired: function () { returnToPairing(true); }
        };
        pair.hidden = true;
        message.textContent = 'Connecting to display…';
        message.hidden = false;
        stage.focus();
        var player = document.createElement('script');
        player.src = 'shared/tv-player.js';
        player.onerror = function () {
            message.textContent = 'The player could not start. Reopen the app to try again.';
        };
        document.body.appendChild(player);
    }

    function showCode() {
        var digits = [];
        for (var i = 0; i < 4; i++) digits.push(code.charAt(i) || '•');
        passcode.textContent = digits.join(' ');
    }

    function removeDigit() {
        if (pairing) return;
        code = code.slice(0, -1);
        pairStatus.textContent = '';
        showCode();
    }

    function enterDigit(digit) {
        if (pairing || code.length === 4) return;
        code += digit;
        pairStatus.textContent = '';
        showCode();
        if (code.length === 4) submitCode();
    }

    function submitCode() {
        if (pairing) return;
        if (code.length !== 4) {
            pairStatus.textContent = 'Enter all four digits.';
            return;
        }

        pairing = true;
        pairStatus.textContent = 'Verifying passcode…';
        var request = new XMLHttpRequest();
        request.open('POST', server + '/api/tv/register', true);
        request.timeout = 10000;
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('Content-Type', 'application/json');

        function failed(text) {
            pairing = false;
            code = '';
            showCode();
            pairStatus.textContent = text;
        }

        request.onload = function () {
            var payload;
            try { payload = JSON.parse(request.responseText); } catch (error) {}
            var screen = payload && payload.screen;
            var value = screen && {
                server: server,
                screenCode: screen.code,
                screenName: typeof screen.name === 'string' ? screen.name : '',
                orientation: screen.orientation === 'portrait' ? 'portrait' : 'landscape',
                token: payload.token
            };

            if (request.status >= 200 && request.status < 300 && validSession(value)) {
                pairing = false;
                session = value;
                saveSession(value);
                startPlayer(value);
                return;
            }

            if (request.status === 404 || request.status === 422) {
                failed('Passcode not accepted. Check the code in the signage dashboard.');
            } else if (request.status === 429) {
                failed('Too many attempts. Wait a moment and try again.');
            } else {
                failed('The signage server could not complete pairing. Try again.');
            }
        };
        request.onerror = request.ontimeout = function () {
            failed('Could not reach the signage server. Check the TV’s connection.');
        };
        request.send(JSON.stringify({ pairing_code: code }));
    }

    function showSettings() {
        document.getElementById('screen-name').textContent = session.screenName || 'Paired display';
        document.getElementById('screen-code').textContent = session.screenCode;
        panel.hidden = false;
        showUnpairConfirmation(false);
    }

    function closeSettings() {
        panel.hidden = true;
        stage.focus();
    }

    function showUnpairConfirmation(visible) {
        settingsActions.hidden = visible;
        unpairActions.hidden = !visible;
        (visible ? unpairActions : settingsActions).querySelector('button').focus();
    }

    function moveFocus(event, controls, columns) {
        var key = event.keyCode;
        if (key < 37 || key > 40) return;
        event.preventDefault();
        var index = controls.indexOf(document.activeElement);
        if (index < 0) {
            controls[0].focus();
            return;
        }
        var column = index % columns;
        var next = index;
        if (key === 37 && column > 0) next--;
        if (key === 39 && column < columns - 1) next++;
        if (key === 38) next -= columns;
        if (key === 40) next += columns;
        if (controls[next]) controls[next].focus();
    }

    keypad.addEventListener('click', function (event) {
        var digit = event.target.getAttribute('data-digit');
        if (digit !== null) enterDigit(digit);
    });
    document.getElementById('delete-digit').addEventListener('click', removeDigit);
    document.getElementById('connect').addEventListener('click', submitCode);
    document.getElementById('resume').addEventListener('click', closeSettings);
    document.getElementById('open-unpair').addEventListener('click', function () { showUnpairConfirmation(true); });
    document.getElementById('cancel-unpair').addEventListener('click', function () { showUnpairConfirmation(false); });
    document.getElementById('confirm-unpair').addEventListener('click', function () { returnToPairing(false); });
    document.getElementById('exit-player').addEventListener('click', function () { window.close(); });

    document.addEventListener('keydown', function (event) {
        var key = event.keyCode;
        if (key === 461 || key === 27 || key === 8) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (event.repeat) return;
            if (!pair.hidden) {
                if (key === 8 || code.length) removeDigit();
                else if (!pairing) window.close();
            } else if (!unpairActions.hidden) {
                showUnpairConfirmation(false);
            } else if (!panel.hidden) {
                closeSettings();
            } else if (session) {
                showSettings();
            }
            return;
        }

        if (!pair.hidden) {
            if ((key >= 48 && key <= 57) || (key >= 96 && key <= 105)) {
                event.preventDefault();
                if (!event.repeat) enterDigit(String(key >= 96 ? key - 96 : key - 48));
            } else {
                moveFocus(event, keys, 3);
            }
        } else if (!panel.hidden) {
            var controls = (unpairActions.hidden ? settingsActions : unpairActions).querySelectorAll('button');
            moveFocus(event, Array.prototype.slice.call(controls), 1);
        }
    }, true);

    document.getElementById('server-name').textContent = server.replace('https://', '');
    if (session) {
        startPlayer(session);
    } else {
        showCode();
        pair.hidden = false;
        if (window.location.search === '?pair=expired') pairStatus.textContent = 'Pair this TV again.';
        keys[0].focus();
    }
})();

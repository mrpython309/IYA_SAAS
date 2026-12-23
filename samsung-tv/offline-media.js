(function () {
    'use strict';

    var tizen = window.tizen;
    if (!tizen || !tizen.filesystem || !tizen.download || !tizen.DownloadRequest) return;

    var filesystem = tizen.filesystem;
    var label = document.getElementById('offline-media-status');
    var directory = 'downloads/annapoorna-signage';
    var storageKey = 'anpor.samsung.media.v1';
    var managedFile = /^anpor-[a-z0-9-]+\.(mp4|webm|mov|jpg|jpeg|png|gif|webp|svg)$/;
    var files = new Map();
    var wanted = new Map();
    var retryAfter = new Map();
    var ready = false;
    var available = true;
    var assigned = false;
    var downloading = false;
    var retryTimer;

    function supports(url) {
        return available && /^https:\/\/sms\.araza\.co\.in\/(tv-media|storage|images)\//i.test(url);
    }

    function checkPath(method, path) {
        try { return filesystem[method](path); }
        catch (error) {
            if (error && error.name === 'NotFoundError') return false;
            throw error;
        }
    }

    function persist() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(Array.from(files)));
            return true;
        } catch (error) {
            return false;
        }
    }

    function remove(name) {
        if (!managedFile.test(name)) return;
        try { filesystem.deleteFile(directory + '/' + name, function () {}, function () {}); }
        catch (error) {}
    }

    function updateStatus() {
        if (!label || !assigned) return;
        var saved = 0;
        var supported = 0;
        wanted.forEach(function (extension, url) {
            if (extension) supported++;
            if (files.has(url)) saved++;
        });
        label.hidden = false;
        label.textContent = !available ? 'Samsung offline storage unavailable' :
            'Offline media: ' + saved + ' / ' + wanted.size + ' saved'
            + (ready && saved && saved === wanted.size ? ' (ready)' : '')
            + (supported < wanted.size ? ' (external media unverified)' : '');
    }

    function local(url) {
        var name = files.get(url);
        if (!name) return '';
        try { return filesystem.toURI(directory + '/' + name); }
        catch (error) { return ''; }
    }

    function pump() {
        clearTimeout(retryTimer);
        if (!ready || !assigned || downloading || navigator.onLine === false) return;

        var url;
        var nextRetry = Infinity;
        var now = Date.now();
        wanted.forEach(function (extension, candidate) {
            if (url || !extension || files.has(candidate)) return;
            var retry = retryAfter.get(candidate) || 0;
            if (retry > now) nextRetry = Math.min(nextRetry, retry);
            else url = candidate;
        });
        if (!url) {
            if (nextRetry < Infinity) retryTimer = setTimeout(pump, nextRetry - now);
            return;
        }

        var name = 'anpor-' + now.toString(36) + '-' + Math.random().toString(36).slice(2) + '.' + wanted.get(url);
        downloading = true;
        var complete = false;
        var timeout;
        var downloadId;

        function finish(saved) {
            if (complete) return;
            complete = true;
            clearTimeout(timeout);
            if (saved && wanted.has(url)) {
                files.set(url, name);
                if (!persist()) { files.delete(url); saved = false; }
            } else {
                saved = false;
            }
            if (saved) {
                retryAfter.delete(url);
            } else {
                if (wanted.has(url)) retryAfter.set(url, Date.now() + 30000);
                remove(name);
            }
            downloading = false;
            updateStatus();
            retryTimer = setTimeout(pump, 0);
        }

        function refreshTimeout() {
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                try { tizen.download.cancel(downloadId); }
                catch (error) {}
                finish(false);
            }, 90000);
        }

        try {
            downloadId = tizen.download.start(new tizen.DownloadRequest(url, directory, name), {
                onprogress: refreshTimeout,
                oncompleted: function () {
                    try { finish(checkPath('isFile', directory + '/' + name)); }
                    catch (error) { finish(false); }
                },
                onfailed: function () { finish(false); },
                oncanceled: function () { finish(false); }
            });
            if (downloadId < 0) finish(false);
            else if (!complete) refreshTimeout();
        } catch (error) { finish(false); }
    }

    function add(url, type, mime) {
        if (!url) return;
        var suffix = (url.split(/[?#]/)[0].match(/\.(mp4|webm|mov|jpg|jpeg|png|gif|webp|svg)$/i) || [])[1];
        var known = { 'video/quicktime': 'mov', 'image/jpeg': 'jpg', 'image/svg+xml': 'svg' };
        var subtype = (String(mime || '').match(/^(?:video|image)\/(mp4|webm|png|gif|webp)$/i) || [])[1];
        var extension = known[mime] || subtype || suffix || (type === 'video' ? 'mp4' : 'jpg');
        wanted.set(url, supports(url) ? extension.toLowerCase() : '');
    }

    function sync(items) {
        assigned = true;
        wanted.clear();
        items.forEach(function (item) {
            if (!item) return;
            add(item.url, item.type, item.mime_type);
            ((item.studio && item.studio.layers) || []).forEach(function (layer) {
                if (layer && (layer.type === 'logo' || layer.type === 'image')) add(layer.url, 'image');
            });
        });
        files.forEach(function (name, url) {
            if (!wanted.has(url)) { files.delete(url); remove(name); }
        });
        retryAfter.forEach(function (time, url) {
            if (!wanted.has(url)) retryAfter.delete(url);
        });
        persist();
        updateStatus();
        pump();
    }

    window.AnporOfflineMedia = {
        supports: supports,
        local: local,
        sync: sync,
        retryRemote: function (media, url) {
            var fileUrl = local(url);
            if (!fileUrl || media.getAttribute('src') !== fileUrl) return false;
            remove(files.get(url));
            files.delete(url);
            persist();
            retryAfter.set(url, Date.now() + 30000);
            media.src = url;
            updateStatus();
            pump();
            return true;
        }
    };

    function unavailable(error) {
        available = false;
        console.warn('Samsung offline storage initialization failed', error && error.name);
        updateStatus();
    }

    try {
        if (checkPath('isDirectory', directory)) {
            var saved;
            try { saved = JSON.parse(localStorage.getItem(storageKey) || '[]'); }
            catch (error) { saved = []; }
            if (!Array.isArray(saved)) saved = [];
            saved.forEach(function (entry) {
                if (!Array.isArray(entry)) return;
                var url = entry[0];
                var name = entry[1];
                if (supports(url) && managedFile.test(name) && checkPath('isFile', directory + '/' + name)) {
                    files.set(url, name);
                }
            });
            ready = true;
        } else {
            filesystem.createDirectory(directory, true, function () {
                ready = true;
                pump();
            }, unavailable);
        }
    } catch (error) { unavailable(error); }

    window.addEventListener('online', pump);
})();

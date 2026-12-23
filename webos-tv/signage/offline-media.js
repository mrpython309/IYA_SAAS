/* Commercial signage 4.1. SCAP copies HTTPS media into webOS internal storage.
 * Only completed copies are published to the player; remote URLs remain in its playlist. */
(function () {
    'use strict';
    var label = document.getElementById('offline-media-status');
    if (!window.PalmServiceBridge || !window.PalmSystem) return;

    var directory = 'file://internal/annapoorna-media';
    var playback = 'http://127.0.0.1:9080/annapoorna-media/';
    var key = 'anpor.webos.scap-media.v1';
    var filePattern = /^media-[a-z0-9]+-[a-z0-9]+\.(mp4|webm|mov|jpg|png|gif|webp|svg)$/;
    var files = Object.create(null);
    var wanted = Object.create(null);
    var retryAfter = Object.create(null);
    var busy = false;
    var ready = false;
    var assigned = false;
    var otherSources = 0;
    var timer;
    var storage;
    try {
        var saved = JSON.parse(localStorage.getItem(key) || '{}');
        Object.keys(saved).forEach(function (url) {
            if (filePattern.test(saved[url])) files[url] = saved[url];
        });
    } catch (error) {}

    function persist() {
        try { localStorage.setItem(key, JSON.stringify(files)); return true; }
        catch (error) { return false; }
    }
    function remove(file) {
        if (storage && filePattern.test(file)) {
            storage.removeFile(function () {}, function () {}, { file: directory + '/' + file });
        }
    }
    function status() {
        if (!label || !assigned) return;
        var urls = Object.keys(wanted);
        var count = urls.filter(function (url) { return !!files[url]; }).length;
        label.hidden = false;
        var total = urls.length + otherSources;
        label.textContent = 'Offline media: ' + count + ' / ' + total + ' saved';
        if (total && count === total && ready) label.textContent += ' (ready)';
        if (otherSources) label.textContent += ' (external media unverified)';
    }
    function supported(url) {
        return /^https:\/\/sms\.araza\.co\.in\/(tv-media|storage|images)\//i.test(url);
    }
    function add(list, external, url, type, mime) {
        if (!url) return;
        if (!supported(url)) { external[url] = true; return; }
        var known = { 'video/quicktime': 'mov', 'image/jpeg': 'jpg', 'image/svg+xml': 'svg' };
        var suffix = (url.split(/[?#]/)[0].match(/\.(mp4|webm|mov|jpg|png|gif|webp|svg)$/i) || [])[1];
        var mediaType = String(mime || '').toLowerCase();
        list[url] = known[mediaType] || (mediaType.match(/^(?:video|image)\/(mp4|webm|png|gif|webp)$/) || [])[1]
            || (suffix && suffix.toLowerCase()) || (type === 'video' ? 'mp4' : 'jpg');
    }
    function pump() {
        clearTimeout(timer);
        if (!ready || !assigned || busy) return;
        var now = Date.now();
        var missing = Object.keys(wanted).filter(function (url) { return !files[url]; });
        if (!missing.length) return;
        var url = missing.filter(function (u) { return !(retryAfter[u] > now); })[0];
        if (!url) { timer = setTimeout(pump, 30000); return; }
        var name = 'media-' + now.toString(36) + '-' + Math.random().toString(36).slice(2, 12) + '.' + wanted[url];
        busy = true;
        function finish() { busy = false; status(); timer = setTimeout(pump, 0); }
        function failed() { retryAfter[url] = Date.now() + 30000; remove(name); finish(); }
        storage.copyFile(function () {
            if (!wanted[url]) { remove(name); finish(); return; }
            files[url] = name;
            if (!persist()) { delete files[url]; failed(); return; }
            delete retryAfter[url];
            finish();
        }, failed, { source: url, destination: directory + '/' + name });
    }
    function sync(items) {
        var next = Object.create(null);
        var external = Object.create(null);
        items.forEach(function (item) {
            add(next, external, item.url, item.type, item.mime_type);
            ((item.studio && item.studio.layers) || []).forEach(function (layer) {
                if (layer && (layer.type === 'image' || layer.type === 'logo')) add(next, external, layer.url, 'image');
            });
        });
        assigned = true;
        otherSources = Object.keys(external).length;
        wanted = next;
        if (ready) {
            Object.keys(files).forEach(function (url) {
                if (!wanted[url]) { remove(files[url]); delete files[url]; }
            });
            persist();
        }
        status();
        pump();
    }
    window.AnporOfflineMedia = {
        sync: sync,
        supports: supported,
        local: function (url) { return files[url] ? playback + files[url] : ''; },
        retryRemote: function (media, remote) {
            var current = media.getAttribute('src') || '';
            if (current.indexOf(playback) !== 0) return false;
            if (current === playback + files[remote]) {
                remove(files[remote]);
                delete files[remote];
                persist();
            }
            media.src = remote;
            status();
            pump();
            return true;
        }
    };
    function initialize() {
        storage = new window.Storage();
        function list() {
            storage.listFiles(function (result) {
                var present = Object.create(null);
                result.files.forEach(function (f) {
                    if (f.type === 'file' && filePattern.test(f.name)) present[f.name] = Number(f.size) > 0;
                });
                Object.keys(files).forEach(function (url) {
                    var name = files[url];
                    if (!present[name] || (assigned && !wanted[url])) delete files[url];
                    else delete present[name];
                });
                Object.keys(present).forEach(remove);
                persist();
                ready = true;
                status();
                pump();
            }, function () { setTimeout(initialize, 30000); }, { path: directory });
        }
        // mkdir also fails when this app-owned directory already exists.
        storage.mkdir(list, list, { path: directory });
    }
    function script(src, next) {
        var tag = document.createElement('script');
        tag.src = src;
        tag.onload = next;
        tag.onerror = function () {
            if (label) { label.hidden = false; label.textContent = 'Offline storage unavailable'; }
        };
        document.head.appendChild(tag);
    }
    script('scap/cordova.webos.js', function () { script('scap/storage.js', initialize); });
})();

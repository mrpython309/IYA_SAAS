(function () {
    var boot = window.ANPOR_TV || {};
    var stage = document.getElementById('stage');
    var stageImage = document.getElementById('slide');
    var stageVideo = document.getElementById('clip');
    var message = document.getElementById('message');
    var pair = document.getElementById('pair');
    var pairError = document.getElementById('pair-error');
    var pairingInput = document.getElementById('pairing-code');
    var tokenKey = 'anpor.token.' + boot.screenCode;
    var cacheKey = 'anpor.cache.' + boot.screenCode;
    var token = boot.preview ? (boot.token || '') : (boot.token || readStorage(tokenKey) || boot.autoToken || '');
    if (token && !readStorage(tokenKey)) {
        writeStorage(tokenKey, token);
    }
    var items = [];
    var index = 0;
    var layoutTimers = [];
    var layoutBoard = document.getElementById('layout-board');
    var version = '';
    var playlistId = null;
    var timer = null;
    // Schedule-window timeout id. A function must not use this name: `var` would replace it and playback would never start.
    var stopTimer = null;
    var activeUntilMs = 0;
    var playing = false;
    var standby = false;
    var audio = true;
    var volume = 1.0;
    var started = false;
    var preview = !!boot.preview;
    var itemStartedAt = Date.now();
    var liveSample = null;
    var liveSampleAt = 0;
    var livePending = false;
    var contentPending = false;
    var forceContentPending = false;
    var heartbeatPending = false;
    if (stage) stage.style.visibility = 'visible';

    function trackState(media, itemIndex, startedAt) {
        return { index: itemIndex, position: media && media.tagName === 'VIDEO'
            ? (media.currentTime || 0) : Math.max(0, (Date.now() - startedAt) / 1000),
            paused: media && media.tagName === 'VIDEO' ? !!media.paused : false };
    }

    function liveTick() {
        if (!boot.liveStateUrl || !token || livePending) return;
        livePending = true;
        if (preview) {
            request('GET', boot.liveStateUrl, null, function (status, payload) {
                livePending = false;
                if (status !== 200) return;
                liveSample = payload && payload.state;
                liveSampleAt = Date.now();
                followLive();
            });
        } else if (version) {
            var tracks = [];
            if (layoutBoard && !layoutBoard.hidden) {
                Array.prototype.forEach.call(layoutBoard.children, function (zone) {
                    if (zone.liveTrack) tracks.push(trackState(zone.liveTrack.media, zone.liveTrack.index, zone.liveTrack.startedAt));
                });
            } else if (playing && items.length) {
                tracks.push(trackState(items[index].type === 'video' ? stageVideo : null, index, itemStartedAt));
            }
            request('POST', boot.liveStateUrl, { source: boot.playerSource || 'web', version: version,
                status: standby ? 'standby' : (playing ? 'playing' : 'idle'), tracks: tracks }, function () { livePending = false; });
        } else { livePending = false; }
    }

    function seekLive(media, track) {
        if (!media || media.tagName !== 'VIDEO') return;
        var sample = liveSample;
        function seek() {
            if (!sample || liveSample !== sample || sample.version !== version) return;
            var target = track.position + (track.paused ? 0 : (sample.age_seconds || 0) + (Date.now() - liveSampleAt) / 1000);
            if (isFinite(media.duration) && media.duration > 0) target = Math.min(target, media.duration - 0.05);
            if (Math.abs((media.currentTime || 0) - target) > 0.75) {
                try { media.currentTime = Math.max(0, target); } catch (error) {}
            }
            if (track.paused) media.pause();
            else media.play().catch(function () {});
        }
        if (media.readyState >= 1) seek();
        else media.addEventListener('loadedmetadata', seek, { once: true });
    }

    function followLive() {
        if (!preview || !boot.liveStateUrl) return;
        var hasLive = liveSample && liveSample.version === version && liveSample.status === 'playing';
        if (stage) stage.style.visibility = hasLive ? 'visible' : 'hidden';
        if (!hasLive) {
            clearSlideTimer();
            stageVideo.pause();
            if (layoutBoard) {
                Array.prototype.forEach.call(layoutBoard.querySelectorAll('video'), function (video) { video.pause(); });
            }
            playing = false;
            return;
        }
        if (layoutBoard && !layoutBoard.hidden) {
            Array.prototype.forEach.call(layoutBoard.children, function (zone, zoneNumber) {
                var track = liveSample.tracks[zoneNumber];
                var current = zone.liveTrack;
                if (!track || !current) return;
                if (current.index !== track.index) playLayoutZone(zone, current.items, current.fit, current.align, track.index, false);
                seekLive(zone.liveTrack.media, track);
            });
        } else {
            var track = liveSample.tracks[0];
            if (!track || !items[track.index]) return;
            if (!playing || index !== track.index) {
                index = track.index;
                playing = true;
                playCurrent();
            }
            seekLive(items[index].type === 'video' ? stageVideo : null, track);
        }
    }

    function readStorage(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            return null;
        }
    }

    function writeStorage(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (error) {}
    }

    var blobUrlMap = {};
    var mediaDb = null;

    function openMediaDb(callback) {
        if (mediaDb) {
            callback(mediaDb);
            return;
        }
        if (!window.indexedDB) {
            callback(null);
            return;
        }
        try {
            var req = window.indexedDB.open('anpor_tv_media_db', 1);
            req.onupgradeneeded = function (e) {
                var db = e.target.result;
                if (!db.objectStoreNames.contains('media_blobs')) {
                    db.createObjectStore('media_blobs', { keyPath: 'url' });
                }
            };
            req.onsuccess = function (e) {
                mediaDb = e.target.result;
                callback(mediaDb);
            };
            req.onerror = function () {
                callback(null);
            };
        } catch (err) {
            callback(null);
        }
    }

    function getMediaBlob(url, callback) {
        if (!url) {
            callback(null);
            return;
        }
        openMediaDb(function (db) {
            if (!db) {
                callback(null);
                return;
            }
            try {
                var tx = db.transaction('media_blobs', 'readonly');
                var store = tx.objectStore('media_blobs');
                var req = store.get(url);
                req.onsuccess = function () {
                    callback(req.result ? req.result.blob : null);
                };
                req.onerror = function () {
                    callback(null);
                };
            } catch (err) {
                callback(null);
            }
        });
    }

    function saveMediaBlob(url, blob, type) {
        if (!url || !blob) return;
        openMediaDb(function (db) {
            if (!db) return;
            try {
                var tx = db.transaction('media_blobs', 'readwrite');
                var store = tx.objectStore('media_blobs');
                store.put({
                    url: url,
                    blob: blob,
                    type: type || 'video',
                    savedAt: Date.now()
                });
            } catch (err) {}
        });
    }

    function downloadMediaBlob(url, type, callback) {
        if (!url || preview) {
            if (callback) callback(null);
            return;
        }
        try {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.responseType = 'blob';
            xhr.timeout = 180000;
            xhr.onload = function () {
                if (xhr.status >= 200 && xhr.status < 300 && xhr.response) {
                    var mime = (type === 'video') ? 'video/mp4' : 'image/jpeg';
                    var typedBlob = xhr.response.type ? xhr.response : new Blob([xhr.response], { type: mime });
                    if (callback) callback(typedBlob);
                } else {
                    if (callback) callback(null);
                }
            };
            xhr.onerror = function () {
                if (callback) callback(null);
            };
            xhr.ontimeout = function () {
                if (callback) callback(null);
            };
            xhr.send();
        } catch (err) {
            if (callback) callback(null);
        }
    }

    var cacheQueue = [];
    var cacheInProgress = false;
    var cacheTimer = null;

    function scheduleCache(delay) {
        clearTimeout(cacheTimer);
        if (!cacheQueue.length || standby) return;
        cacheTimer = setTimeout(function () {
            cacheTimer = null;
            processCacheQueue();
        }, delay);
    }

    function stopCacheQueue() {
        clearTimeout(cacheTimer);
        cacheTimer = null;
        cacheQueue = [];
    }

    function processCacheQueue() {
        if (cacheInProgress || !cacheQueue.length) return;
        var nextItem = cacheQueue.shift();
        if (!nextItem || !nextItem.url || blobUrlMap[nextItem.url]) {
            processCacheQueue();
            return;
        }
        cacheInProgress = true;
        getMediaBlob(nextItem.url, function (existingBlob) {
            if (existingBlob) {
                if (!blobUrlMap[nextItem.url]) {
                    blobUrlMap[nextItem.url] = URL.createObjectURL(existingBlob);
                }
                cacheInProgress = false;
                scheduleCache(500);
                return;
            }
            downloadMediaBlob(nextItem.url, nextItem.type, function (downloadedBlob) {
                if (downloadedBlob) {
                    saveMediaBlob(nextItem.url, downloadedBlob, nextItem.type);
                    if (!blobUrlMap[nextItem.url]) {
                        blobUrlMap[nextItem.url] = URL.createObjectURL(downloadedBlob);
                    }
                }
                cacheInProgress = false;
                scheduleCache(500);
            });
        });
    }

    function cachePlaylistMedia(itemList) {
        if (preview || !itemList || !itemList.length) return;
        cacheQueue = [];
        itemList.forEach(function (it) {
            if (it && it.url && !blobUrlMap[it.url]) {
                cacheQueue.push(it);
            }
        });
        scheduleCache(1500);
    }

    function pruneUnusedMedia(activeUrls) {
        if (preview || !activeUrls) return;
        var activeSet = {};
        activeUrls.forEach(function (u) { activeSet[u] = true; });

        // Revoke memory blob URLs for inactive items
        Object.keys(blobUrlMap).forEach(function (url) {
            if (!activeSet[url]) {
                try {
                    URL.revokeObjectURL(blobUrlMap[url]);
                } catch (e) {}
                delete blobUrlMap[url];
            }
        });

        // Delete removed items from IndexedDB
        openMediaDb(function (db) {
            if (!db) return;
            try {
                var tx = db.transaction('media_blobs', 'readwrite');
                var store = tx.objectStore('media_blobs');
                var req = store.openCursor();
                req.onsuccess = function (e) {
                    var cursor = e.target.result;
                    if (cursor) {
                        var record = cursor.value;
                        if (!activeSet[record.url]) {
                            cursor.delete();
                            console.log('Pruned deleted media from IndexedDB cache:', record.url);
                        }
                        cursor.continue();
                    }
                };
            } catch (err) {}
        });
    }

    function request(method, url, body, done) {
        var xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.timeout = 10000;
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Player-Source', preview ? 'preview' : (boot.playerSource || 'web'));
        if (token) {
            xhr.setRequestHeader('Authorization', 'Bearer ' + token);
        }
        if (body) {
            xhr.setRequestHeader('Content-Type', 'application/json');
        }
        var completed = false;
        function finish(status, payload) {
            if (completed) return;
            completed = true;
            done(status, payload);
        }
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) {
                return;
            }
            var payload = null;
            if (xhr.responseText) {
                try {
                    payload = JSON.parse(xhr.responseText);
                } catch (error) {
                    payload = null;
                }
            }
            finish(xhr.status, payload);
        };
        xhr.onerror = function () {
            finish(0, null);
        };
        xhr.ontimeout = function () {
            finish(0, null);
        };
        xhr.send(body ? JSON.stringify(body) : null);
    }

    function showPair(text) {
        clearSlideTimer();
        clearStopTimer();
        clearLayoutBoard();
        playing = false;
        stageImage.style.display = 'none';
        stageVideo.pause();
        stageVideo.style.display = 'none';
        message.hidden = true;
        if (typeof boot.onPairingRequired === 'function') {
            boot.onPairingRequired();
            return;
        }
        pair.hidden = false;
        pairError.textContent = text || '';
    }

    function showMessage(text) {
        stageImage.style.display = 'none';
        stageVideo.pause();
        stageVideo.removeAttribute('src');
        stageVideo.style.display = 'none';
        if (window.AnporStudio) AnporStudio.clear(stage);
        pair.hidden = true;
        message.hidden = false;
        message.textContent = text;
    }

    function clearSlideTimer() {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
    }

    function clearLayoutBoard() {
        layoutTimers.forEach(function (timerId) {
            clearTimeout(timerId);
        });
        layoutTimers = [];
        if (!layoutBoard) {
            return;
        }
        layoutBoard.querySelectorAll('video').forEach(function (video) {
            try {
                video.pause();
                video.removeAttribute('src');
                video.load();
            } catch (error) {}
        });
        layoutBoard.innerHTML = '';
        layoutBoard.hidden = true;
    }

    function applyOrientation(orient) {
        orient = (orient || 'landscape').toLowerCase();
        document.body.className = orient + (preview ? ' preview' : '');
        document.body.setAttribute('data-orientation', orient);
        var stageElem = document.getElementById('stage');
        if (stageElem) {
            stageElem.className = orient;
        }
    }

    function zoneObjectPosition(align) {
        if (align === 'top') return 'center top';
        if (align === 'bottom') return 'center bottom';
        if (align === 'left') return 'left center';
        if (align === 'right') return 'right center';
        return 'center center';
    }

    function playLayoutZone(zoneEl, zoneItems, fit, align, zoneIndex, unmuted) {
        if (!zoneItems.length) {
            return;
        }
        var item = zoneItems[zoneIndex % zoneItems.length];
        zoneEl.innerHTML = '';
        var targetUrl = blobUrlMap[item.url] || item.url;
        var mediaEl;
        if (item.type === 'video') {
            mediaEl = document.createElement('video');
            mediaEl.src = targetUrl;
            mediaEl.autoplay = true;
            mediaEl.playsInline = true;
            mediaEl.muted = preview || !unmuted;
            mediaEl.volume = (volume >= 0 && volume <= 1) ? volume : 1.0;
            mediaEl.setAttribute('playsinline', '');
            mediaEl.onerror = function () {
                if (mediaEl.getAttribute('src') !== blobUrlMap[item.url]) {
                    getMediaBlob(item.url, function (blob) {
                        if (blob) {
                            var bUrl = URL.createObjectURL(blob);
                            blobUrlMap[item.url] = bUrl;
                            mediaEl.src = bUrl;
                            try { mediaEl.load(); } catch (e) {}
                            mediaEl.play().catch(function () {});
                        }
                    });
                }
            };
        } else {
            mediaEl = document.createElement('img');
            mediaEl.src = targetUrl;
            mediaEl.alt = item.name || '';
            mediaEl.onerror = function () {
                if (mediaEl.getAttribute('src') !== blobUrlMap[item.url]) {
                    getMediaBlob(item.url, function (blob) {
                        if (blob) {
                            var bUrl = URL.createObjectURL(blob);
                            blobUrlMap[item.url] = bUrl;
                            mediaEl.src = bUrl;
                        }
                    });
                }
            };
        }
        mediaEl.style.objectFit = fit;
        mediaEl.style.objectPosition = zoneObjectPosition(align);
        zoneEl.appendChild(mediaEl);
        zoneEl.liveTrack = { media: mediaEl, index: zoneIndex % zoneItems.length, startedAt: Date.now(), items: zoneItems, fit: fit, align: align };
        var studio = item.studio || {};
        var trim = window.AnporStudio ? AnporStudio.trimRange(studio) : null;
        if (window.AnporStudio) {
            AnporStudio.apply(zoneEl, mediaEl, studio, { fitFallback: fit });
        }

        var single = zoneItems.length === 1;
        function advance() {
            if (preview && boot.liveStateUrl && liveSample && liveSample.version === version && liveSample.status === 'playing') return;
            if (standby || !playing || !zoneEl.parentNode) return;
            playLayoutZone(zoneEl, zoneItems, fit, align, zoneIndex + 1, unmuted);
        }

        if (item.type === 'video') {
            if (trim) {
                mediaEl.loop = false;
                mediaEl.addEventListener('loadedmetadata', function () {
                    try { mediaEl.currentTime = trim.start; } catch (error) {}
                });
                mediaEl.addEventListener('timeupdate', function () {
                    if (mediaEl.currentTime >= trim.end - 0.05) {
                        if (single) {
                            try { mediaEl.currentTime = trim.start; } catch (error) {}
                        } else {
                            advance();
                        }
                    } else if (mediaEl.currentTime < trim.start - 0.05) {
                        try { mediaEl.currentTime = trim.start; } catch (error) {}
                    }
                });
                if (!single) {
                    layoutTimers.push(setTimeout(advance, Math.max((trim.end - trim.start + 3) * 1000, 4000)));
                }
            } else if (single) {
                mediaEl.loop = true;
            } else {
                mediaEl.onended = advance;
                var limit = item.duration_seconds ? (item.duration_seconds + 2) * 1000 : 20 * 60 * 1000;
                layoutTimers.push(setTimeout(advance, limit));
            }
            var playAttempt = mediaEl.play();
            if (playAttempt && playAttempt.catch) {
                playAttempt.catch(function () {
                    if (standby || !playing || !zoneEl.parentNode) return;
                    mediaEl.muted = true;
                    mediaEl.play().catch(function () {});
                });
            }
        } else if (!single) {
            var seconds = item.duration_seconds || boot.defaultImageDuration || 10;
            layoutTimers.push(setTimeout(advance, seconds * 1000));
        }
    }

    function renderLayoutBoard(layout) {
        if (!layoutBoard) {
            return;
        }
        clearLayoutBoard();
        layoutBoard.hidden = false;
        var unmutedZone = -1;
        (layout.zones || []).forEach(function (zone, zoneIndex) {
            var hasVideo = (zone.items || []).some(function (item) { return item.type === 'video'; });
            if (unmutedZone < 0 && hasVideo && audio) {
                unmutedZone = zoneIndex;
            }
        });
        (layout.zones || []).forEach(function (zone, zoneIndex) {
            var zoneEl = document.createElement('div');
            zoneEl.className = 'layout-zone';
            zoneEl.style.left = (zone.x || 0) + '%';
            zoneEl.style.top = (zone.y || 0) + '%';
            zoneEl.style.width = (zone.width || 100) + '%';
            zoneEl.style.height = (zone.height || 100) + '%';
            layoutBoard.appendChild(zoneEl);
            var fit = zone.media_fit === 'contain' || zone.media_fit === 'fill' ? zone.media_fit : 'cover';
            playLayoutZone(zoneEl, zone.items || [], fit, zone.media_align, 0, zoneIndex === unmutedZone);
        });
    }

    function applyLayout(payload) {
        if (!layoutBoard) {
            showMessage('No content assigned.');
            playing = false;
            return;
        }
        clearSlideTimer();
        stageImage.style.display = 'none';
        stageVideo.pause();
        stageVideo.removeAttribute('src');
        stageVideo.style.display = 'none';
        if (window.AnporStudio) AnporStudio.clear(stage);
        items = [];
        playlistId = null;
        message.hidden = true;
        pair.hidden = true;
        playing = true;
        audio = payload.screen ? (payload.screen.audio_enabled !== false && payload.screen.audio_enabled !== 0) : true;
        if (payload.screen && typeof payload.screen.volume !== 'undefined') {
            var rawVol = parseInt(payload.screen.volume, 10);
            volume = isNaN(rawVol) ? (audio ? 1.0 : 0.0) : (Math.max(0, Math.min(100, rawVol)) / 100);
        } else {
            volume = 1.0;
        }
        var orient = (payload.layout && payload.layout.orientation) || (payload.screen && payload.screen.orientation);
        applyOrientation(orient);
        var versionChanged = version !== '' && payload.version && payload.version !== version;
        version = payload.version || version;
        writeStorage(cacheKey, JSON.stringify(payload));
        writeStorage(cacheKey + '.savedAt', String(Date.now()));
        armStop(payload.active_until);
        var layoutItems = [];
        ((payload.layout && payload.layout.zones) || []).forEach(function (zone) {
            (zone.items || []).forEach(function (it) { layoutItems.push(it); });
        });
        cachePlaylistMedia(layoutItems);
        pruneUnusedMedia(layoutItems.map(function (it) { return it.url; }));
        if (versionChanged || layoutBoard.hidden || !layoutBoard.childElementCount) {
            renderLayoutBoard(payload.layout);
        }
    }

    function isStandbyPayload(payload) {
        return payload && payload.playback !== 'disabled' && (payload.playback === 'standby'
            || (payload.screen && (payload.screen.is_operating === false || payload.screen.is_operating === 0)));
    }

    function mergeCachedPayload(payload) {
        var cached = null;
        try { cached = JSON.parse(readStorage(cacheKey) || 'null'); } catch (error) {}
        if (!cached || typeof cached !== 'object') return payload;
        Object.keys(payload).forEach(function (key) { cached[key] = payload[key]; });
        return cached;
    }

    function enterStandby(payload) {
        standby = true;
        playing = false;
        stopCacheQueue();
        clearSlideTimer();
        clearStopTimer();
        clearLayoutBoard();
        stageVideo.onended = null;
        stageVideo.ontimeupdate = null;
        stageVideo.onerror = null;
        stageVideo.onloadedmetadata = null;
        stageVideo.loop = false;
        stageVideo.muted = true;
        showMessage(payload.reason || 'Display sleeping according to its power schedule.');
        version = payload.version || version;
        // Unchanged responses omit the playlist/layout: retain it for wake-up and offline recovery.
        writeStorage(cacheKey, JSON.stringify(payload.changed === false ? mergeCachedPayload(payload) : payload));
    }

    function resumeFromStandby(payload) {
        var resumed = mergeCachedPayload(payload);
        if (resumed.playlist || resumed.layout || resumed.playback === 'empty' || resumed.playback === 'disabled') {
            applyPayload(resumed, true);
        } else {
            // A full response is needed when no content has been cached on this device yet.
            version = '';
            checkContent(true);
        }
    }

    function applyPayload(payload, restart) {
        if (!payload || payload.playback === 'disabled') {
            if (payload && payload.version) version = payload.version;
            playlistId = null;
            items = [];
            standby = false;
            clearSlideTimer();
            clearLayoutBoard();
            clearStopTimer();
            clearCache();
            showMessage('This screen is not active.');
            playing = false;
            return;
        }
        if (isStandbyPayload(payload)) {
            enterStandby(payload);
            return;
        }
        restart = restart || standby;
        standby = false;
        if (payload.playback === 'layout' && payload.layout && payload.layout.zones) {
            applyLayout(payload);
            return;
        }
        clearLayoutBoard();
        if (payload.playback === 'empty' || !payload.playlist || !payload.playlist.items || !payload.playlist.items.length) {
            clearSlideTimer();
            clearStopTimer();
            clearCache();
            version = payload.version || version;
            playlistId = null;
            items = [];
            showMessage('No content assigned.');
            playing = false;
            return;
        }

        var samePlaylist = playlistId === payload.playlist.id;
        var nextItems = payload.playlist.items;
        var itemsChanged = itemSignature(items) !== itemSignature(nextItems);
        items = nextItems;
        playlistId = payload.playlist.id;
        version = payload.version || version;
        audio = payload.screen ? (payload.screen.audio_enabled !== false && payload.screen.audio_enabled !== 0) : true;
        if (payload.screen && typeof payload.screen.volume !== 'undefined') {
            var rawVol = parseInt(payload.screen.volume, 10);
            volume = isNaN(rawVol) ? (audio ? 1.0 : 0.0) : (Math.max(0, Math.min(100, rawVol)) / 100);
        } else {
            volume = 1.0;
        }

        // Apply volume and mute state immediately to currently active video without restarting
        if (stageVideo && stageVideo.style.display !== 'none') {
            stageVideo.muted = preview || !audio || volume === 0;
            stageVideo.volume = (volume >= 0 && volume <= 1) ? volume : 1.0;
        }

        // Dynamically apply orientation (landscape or portrait)
        if (payload.screen && payload.screen.orientation) {
            var orient = payload.screen.orientation.toLowerCase();
            document.body.className = orient + (preview ? ' preview' : '');
            document.body.setAttribute('data-orientation', orient);
            var stageElem = document.getElementById('stage');
            if (stageElem) stageElem.className = orient;
        }

        writeStorage(cacheKey, JSON.stringify(payload));
        message.hidden = true;
        pair.hidden = true;
        playing = true;
        armStop(payload.active_until);
        cachePlaylistMedia(items);
        pruneUnusedMedia((items || []).map(function (it) { return it.url; }));

        if (restart || !samePlaylist || itemsChanged || index >= items.length) {
            index = 0;
            if (preview && boot.liveStateUrl) {
                playing = false;
                followLive();
                liveTick();
            } else {
                playCurrent();
            }
        }
    }

    function itemSignature(list) {
        return (list || []).map(function (item) {
            var studio = item.studio || {};
            var layers = (studio.layers || []).map(function (layer) {
                return [layer.type, layer.text || '', layer.x, layer.y, layer.fontSize || '', layer.widthPx || ''].join(',');
            }).join(';');
            return [
                item.id,
                item.media_id,
                item.url,
                item.duration_seconds || '',
                item.play_once ? 1 : 0,
                studio.fitMode || '',
                studio.trimStart || '',
                studio.trimEnd || '',
                studio.videoAnimation || '',
                layers
            ].join(':');
        }).join('|');
    }

    function playCurrent() {
        if (standby || !playing) return;
        if (!items.length) {
            showMessage('No content assigned.');
            return;
        }
        clearSlideTimer();
        stageVideo.onended = null;
        stageVideo.ontimeupdate = null;
        var item = items[index];
        itemStartedAt = Date.now();
        try {
            if (window.parent && window.parent !== window && item && item.name) {
                window.parent.postMessage({
                    type: 'ANPOR_MEDIA_CHANGE',
                    screenCode: boot.screenCode,
                    mediaId: item.media_id,
                    mediaName: item.name
                }, '*');
            }
        } catch (e) {}
        var studio = item.studio || {};
        var trim = window.AnporStudio ? AnporStudio.trimRange(studio) : null;
        var moved = false;
        preload(index + 1);

        function goNext() {
            if (preview && boot.liveStateUrl && liveSample && liveSample.version === version && liveSample.status === 'playing') return;
            if (moved || !items.length || standby || !playing) {
                return;
            }
            moved = true;
            clearSlideTimer();
            stageVideo.onended = null;

            if (item && item.play_once) {
                var isLastPlayOnce = true;
                for (var pi = index + 1; pi < items.length; pi++) {
                    if (items[pi] && items[pi].play_once) {
                        isLastPlayOnce = false;
                        break;
                    }
                }

                if (isLastPlayOnce) {
                    if (!preview && boot.acknowledgeUrl) {
                        request('POST', boot.acknowledgeUrl, {
                            playlist_id: playlistId,
                            media_id: item.media_id,
                            assignment_id: item.assignment_id || null,
                            status: 'completed'
                        }, function () {});
                    }

                    items = items.filter(function (i) { return !i.play_once; });
                    if (index >= items.length) {
                        index = 0;
                    }
                    if (items.length > 0) {
                        playCurrent();
                        return;
                    } else {
                        checkContent();
                        return;
                    }
                }
            }

            index = (index + 1) % items.length;
            playCurrent();
        }

        var targetUrl = (navigator.onLine === false && blobUrlMap[item.url]) ? blobUrlMap[item.url] : (item.url || blobUrlMap[item.url]);

        if (item.type === 'video') {
            stageImage.style.display = 'none';
            stageVideo.style.display = 'block';
            stageVideo.playsInline = true;
            stageVideo.setAttribute('playsinline', '');
            stageVideo.muted = preview || !audio || volume === 0;
            stageVideo.volume = (volume >= 0 && volume <= 1) ? volume : 1.0;
            var loopInsideTrim = !!(trim && items.length === 1 && !item.play_once);
            // Never loop a play_once item even if single
            stageVideo.loop = !trim && (items.length === 1 && !item.duration_seconds && !item.play_once);

            stageVideo.onerror = function (e) {
                console.error('Video error encountered on item:', item, e);
                var currentSrc = stageVideo.currentSrc || stageVideo.src || stageVideo.getAttribute('src') || '';
                // 1. If error occurred while playing blob URL, fall back immediately to direct network URL
                if (currentSrc.indexOf('blob:') === 0 && item.url) {
                    console.warn('Blob playback error; falling back to direct network URL:', item.url);
                    delete blobUrlMap[item.url];
                    stageVideo.src = item.url;
                    try { stageVideo.load(); } catch (loadErr) {}
                    stageVideo.play().catch(function () {});
                    return;
                }
                // 2. If error occurred while playing network URL (e.g. offline), try cached blob
                if (currentSrc.indexOf('blob:') !== 0) {
                    getMediaBlob(item.url, function (blob) {
                        if (blob) {
                            var bUrl = URL.createObjectURL(blob);
                            blobUrlMap[item.url] = bUrl;
                            console.log('Network offline; falling back to cached offline blob for item:', item.url);
                            stageVideo.src = bUrl;
                            try { stageVideo.load(); } catch (loadErr) {}
                            stageVideo.play().catch(function () {});
                            return;
                        }
                        clearSlideTimer();
                        timer = setTimeout(goNext, 2000);
                    });
                    return;
                }
                clearSlideTimer();
                timer = setTimeout(goNext, 2000);
            };

            stageVideo.onloadedmetadata = function () {
                if (trim) {
                    try { stageVideo.currentTime = trim.start; } catch (error) {}
                }
                var length = trim
                    ? (trim.end - trim.start)
                    : (stageVideo.duration && isFinite(stageVideo.duration) ? stageVideo.duration : 0);
                if (length && !loopInsideTrim && !stageVideo.loop) {
                    clearSlideTimer();
                    timer = setTimeout(goNext, Math.max((length + 4) * 1000, 6000));
                }
            };

            if (trim) {
                stageVideo.ontimeupdate = function () {
                    if (stageVideo.currentTime >= trim.end - 0.05) {
                        if (loopInsideTrim) {
                            try { stageVideo.currentTime = trim.start; } catch (error) {}
                            stageVideo.play().catch(function () {});
                        } else {
                            goNext();
                        }
                    } else if (stageVideo.currentTime < trim.start - 0.05) {
                        try { stageVideo.currentTime = trim.start; } catch (error) {}
                    }
                };
            }

            if (stageVideo.getAttribute('src') !== targetUrl && stageVideo.src !== targetUrl) {
                stageVideo.src = targetUrl;
                try {
                    stageVideo.load();
                } catch (loadErr) {}
            } else {
                try {
                    stageVideo.currentTime = trim ? trim.start : 0;
                } catch (error) {}
            }

            if (window.AnporStudio) {
                AnporStudio.apply(stage, stageVideo, studio, { fitFallback: 'contain' });
            }

            var playAttempt = stageVideo.play();
            if (playAttempt && playAttempt.catch) {
                playAttempt.catch(function (err) {
                    if (standby || !playing) return;
                    console.warn('Video play attempt rejected (autoplay policy), falling back to muted autoplay:', err);
                    stageVideo.defaultMuted = true;
                    stageVideo.muted = true;
                    stageVideo.play().catch(function (e) {
                        console.error('Video play failed even when muted:', e);
                    });
                });
            }

            if (!stageVideo.loop && !loopInsideTrim) {
                stageVideo.onended = goNext;
                // Play the whole file. A short playlist duration must not cut a longer video.
                // Metadata replaces this with the real length; this only moves on if the file never ends.
                var limit = trim
                    ? Math.max((trim.end - trim.start + 3) * 1000, 4000)
                    : 20 * 60 * 1000;
                timer = setTimeout(goNext, limit);
            }
        } else {
            stageVideo.pause();
            stageVideo.style.display = 'none';
            stageImage.style.display = 'block';
            stageImage.src = targetUrl;
            stageImage.onerror = function () {
                if (stageImage.getAttribute('src') !== blobUrlMap[item.url]) {
                    getMediaBlob(item.url, function (blob) {
                        if (blob) {
                            var bUrl = URL.createObjectURL(blob);
                            blobUrlMap[item.url] = bUrl;
                            stageImage.src = bUrl;
                        }
                    });
                }
            };
            if (window.AnporStudio) {
                AnporStudio.apply(stage, stageImage, studio, { fitFallback: 'contain' });
            }
            var seconds = item.duration_seconds || boot.defaultImageDuration || 10;
            timer = setTimeout(goNext, seconds * 1000);
        }

        acknowledge(item);
        if (!preview && boot.liveStateUrl) setTimeout(liveTick, 250);
    }

    function preload(nextIndex) {
        var item = items[nextIndex >= items.length ? 0 : nextIndex];
        if (item) {
            if (item.type !== 'video') {
                var image = new Image();
                image.src = blobUrlMap[item.url] || item.url;
            } else if (!blobUrlMap[item.url]) {
                getMediaBlob(item.url, function (blob) {
                    if (blob && !blobUrlMap[item.url]) {
                        blobUrlMap[item.url] = URL.createObjectURL(blob);
                    }
                });
            }
        }
    }

    function clearCache() {
        stopCacheQueue();
        try {
            window.localStorage.removeItem(cacheKey);
            window.localStorage.removeItem(cacheKey + '.savedAt');
        } catch (error) {}
    }

    function acknowledge(item) {
        if (preview || !boot.acknowledgeUrl) {
            return;
        }
        request('POST', boot.acknowledgeUrl, {
            playlist_id: playlistId,
            media_id: item.media_id,
            assignment_id: item.assignment_id || null,
            status: 'playing'
        }, function () {});
    }

    function clearStopTimer() {
        if (stopTimer) {
            clearTimeout(stopTimer);
            stopTimer = null;
        }
    }

    function armStop(activeUntil) {
        clearStopTimer();
        activeUntilMs = 0;
        if (!activeUntil) {
            return;
        }
        var when = Date.parse(activeUntil);
        if (!isFinite(when)) {
            return;
        }
        activeUntilMs = when;
        var delay = when - Date.now();
        if (delay <= 0) {
            return;
        }
        stopTimer = setTimeout(function () {
            stopTimer = null;
            if (stageVideo) {
                stageVideo.loop = false;
            }
            checkContent(true);
        }, Math.min(delay + 400, 2147483647));
    }

    function checkContent(force) {
        if (!boot.contentUrl || !token) {
            return;
        }
        if (contentPending) {
            if (force) forceContentPending = true;
            return;
        }

        contentPending = true;
        var url = boot.contentUrl + '?version=' + encodeURIComponent(force ? '' : (version || ''));
        request('GET', url, null, function (status, payload) {
            contentPending = false;
            if (forceContentPending) {
                forceContentPending = false;
                setTimeout(function () { checkContent(true); }, 0);
            }
            if (status === 401 || (boot.onPairingRequired && (status === 403 || status === 404))) {
                token = '';
                writeStorage(tokenKey, '');
                writeStorage(cacheKey, '');
                boot.token = boot.autoToken = '';
                showPair('Pair this screen again.');
                return;
            }
            if (status === 0) {
                if (!playing) restoreCache();
                return;
            }
            if (status >= 200 && status < 300 && payload) {
                if (boot.transformContent) boot.transformContent(payload);
                if (isStandbyPayload(payload)) {
                    enterStandby(payload);
                    return;
                }
                if (standby && !payload.changed) {
                    resumeFromStandby(payload);
                    return;
                }
                if (payload.changed) {
                    applyPayload(payload, false);
                } else {
                    if (payload.screen) {
                        if (typeof payload.screen.audio_enabled !== 'undefined') {
                            audio = (payload.screen.audio_enabled !== false && payload.screen.audio_enabled !== 0);
                        }
                        if (typeof payload.screen.volume !== 'undefined') {
                            var rawVol = parseInt(payload.screen.volume, 10);
                            volume = isNaN(rawVol) ? (audio ? 1.0 : 0.0) : (Math.max(0, Math.min(100, rawVol)) / 100);
                        }
                        if (stageVideo && stageVideo.style.display !== 'none') {
                            stageVideo.muted = preview || !audio || volume === 0;
                            stageVideo.volume = (volume >= 0 && volume <= 1) ? volume : 1.0;
                        }
                    }
                    var screenOrient = (payload.screen && payload.screen.orientation) || payload.orientation;
                    if (screenOrient) {
                        var orient = screenOrient.toLowerCase();
                        if (document.body.getAttribute('data-orientation') !== orient) {
                            document.body.className = orient + (preview ? ' preview' : '');
                            document.body.setAttribute('data-orientation', orient);
                            var stageElem = document.getElementById('stage');
                            if (stageElem) stageElem.className = orient;
                        }
                    }
                    if ((payload.playback === 'empty' || payload.playback === 'disabled') && playing) {
                        applyPayload(payload, false);
                    }
                }
            }
        });
    }

    function heartbeat() {
        if (preview || !boot.heartbeatUrl || !token || heartbeatPending) {
            return;
        }
        var item = items[index] || {};
        heartbeatPending = true;
        request('POST', boot.heartbeatUrl, {
            screen_code: boot.screenCode,
            status: standby ? 'standby' : (playing ? 'playing' : 'idle'),
            current_playlist: standby ? null : playlistId,
            current_media: standby ? null : (item.media_id || null)
        }, function () { heartbeatPending = false; });
    }

    function restoreCache() {
        if (playing) {
            return;
        }
        var raw = readStorage(cacheKey);
        if (!raw) {
            showMessage('Waiting for connection.');
            return;
        }
        try {
            if (!preview) applyPayload(JSON.parse(raw), true);
        } catch (error) {
            showMessage('Waiting for connection.');
        }
    }

    function start() {
        pair.hidden = true;
        if (!started && !preview && readStorage(cacheKey)) restoreCache();
        checkContent();
        if (!preview) {
            heartbeat();
        }
        if (started) {
            return;
        }
        started = true;
        if (boot.liveStateUrl) { liveTick(); setInterval(liveTick, 2000); }
        setInterval(checkContent, (boot.pollInterval || 20) * 1000);
        if (!preview) {
            setInterval(heartbeat, (boot.heartbeatInterval || 45) * 1000);
        }
    }

    if (!boot.onPairingRequired) pair.addEventListener('submit', function (event) {
        event.preventDefault();
        pairError.textContent = '';
        request('POST', boot.registerUrl, {
            screen_code: boot.screenCode,
            pairing_code: pairingInput.value
        }, function (status, payload) {
            if (status >= 200 && status < 300 && payload && payload.token) {
                token = payload.token;
                writeStorage(tokenKey, token);
                start();
                return;
            }
            pairError.textContent = (payload && payload.message) ? payload.message : 'Pairing failed.';
        });
    });

    function userInteracted() {
        tryFullscreen();
        if (!preview && audio && volume > 0 && stageVideo && stageVideo.muted) {
            stageVideo.defaultMuted = false;
            stageVideo.muted = false;
            stageVideo.volume = (volume >= 0 && volume <= 1) ? volume : 1.0;
        }
    }

    if (!preview) {
        document.addEventListener('keydown', userInteracted);
        document.addEventListener('click', userInteracted);
        document.addEventListener('touchstart', userInteracted);
    }

    function tryFullscreen() {
        if (boot.fullscreen === false) return;
        var root = document.documentElement;
        var method = root.requestFullscreen || root.webkitRequestFullscreen;
        if (method) {
            try {
                method.call(root);
            } catch (error) {}
        }
    }

    if (boot.orientation) {
        var initialOrient = boot.orientation.toLowerCase();
        document.body.className = initialOrient + (preview ? ' preview' : '');
        document.body.setAttribute('data-orientation', initialOrient);
        var stageElem = document.getElementById('stage');
        if (stageElem) stageElem.className = initialOrient;
    }

    if (!boot.known) {
        showMessage('This screen code is not registered.');
        return;
    }

    function sendOfflineSignal() {
        if (preview || !boot.offlineUrl || !token) return;
        // Beacon cannot attach the screen Authorization header.
        if (typeof fetch === 'function') {
            fetch(boot.offlineUrl, {
                method: 'POST', keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer ' + token,
                    'X-Player-Source': boot.playerSource || 'web'
                },
                body: JSON.stringify({ screen_code: boot.screenCode })
            }).catch(function () {});
        }
    }

    window.addEventListener('beforeunload', sendOfflineSignal);
    window.addEventListener('pagehide', sendOfflineSignal);

    if (token) {
        start();
    } else {
        showPair('');
    }
})();

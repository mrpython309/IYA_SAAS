const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');

const sourcePath = process.env.TV_PLAYER_SOURCE || path.resolve(__dirname, '../../public/js/tv-player.js');
const source = fs.readFileSync(sourcePath, 'utf8');

class Element {
    constructor(tag = 'div') {
        this.tagName = tag.toUpperCase();
        this.style = {};
        this.attributes = {};
        this.children = [];
        this.listeners = {};
        this.hidden = false;
        this.paused = true;
        this.playCalls = 0;
        this.pauseCalls = 0;
        this.loadCalls = 0;
    }
    set src(value) { this.attributes.src = value; }
    get src() { return this.attributes.src; }
    get childElementCount() { return this.children.length; }
    set innerHTML(value) {
        this.children.forEach(child => { child.parentNode = null; });
        this.children = [];
        this.html = value;
    }
    get innerHTML() { return this.html || ''; }
    appendChild(child) { child.parentNode = this; this.children.push(child); }
    setAttribute(name, value) { this.attributes[name] = value; }
    getAttribute(name) { return this.attributes[name] ?? null; }
    removeAttribute(name) { delete this.attributes[name]; }
    addEventListener(name, listener) { (this.listeners[name] ||= []).push(listener); }
    querySelectorAll(tag) {
        return this.children.flatMap(child => [
            ...(child.tagName === tag.toUpperCase() ? [child] : []),
            ...child.querySelectorAll(tag),
        ]);
    }
    pause() { this.paused = true; this.pauseCalls++; }
    play() { this.paused = false; this.playCalls++; return Promise.resolve(); }
    load() { this.loadCalls++; }
}

function player(bootOverrides = {}, initialStorage = []) {
    const ids = Object.fromEntries(['stage', 'slide', 'clip', 'message', 'pair', 'pair-error', 'pairing-code', 'layout-board']
        .map(id => [id, new Element(id === 'clip' ? 'video' : 'div')]));
    ids['layout-board'].hidden = true;
    const created = [];
    const requests = [];
    const storage = new Map(initialStorage);
    const timeouts = new Map();
    const intervals = new Map();
    let nextTimer = 1;
    class XMLHttpRequest {
        open(method, url) { this.method = method; this.url = url; }
        setRequestHeader() {}
        send(body) { this.body = body ? JSON.parse(body) : null; requests.push(this); }
        respond(status, payload) {
            this.answered = true;
            this.status = status;
            this.responseText = payload ? JSON.stringify(payload) : '';
            this.readyState = 4;
            this.onreadystatechange();
        }
    }
    const window = {
        ANPOR_TV: {
            known: true, token: 'test-token', screenCode: 'TV-TEST',
            contentUrl: '/content', heartbeatUrl: '/heartbeat', orientation: 'landscape', ...bootOverrides,
        },
        localStorage: {
            getItem: key => storage.get(key) || null,
            setItem: (key, value) => storage.set(key, value),
            removeItem: key => storage.delete(key),
        },
        addEventListener() {},
    };
    const document = {
        body: new Element(), documentElement: new Element(),
        getElementById: id => ids[id],
        addEventListener() {},
        createElement(tag) { const element = new Element(tag); created.push(element); return element; },
    };
    vm.runInNewContext(source, {
        window, document, XMLHttpRequest, navigator: {}, Image: class extends Element {},
        console, Date, Blob,
        setTimeout(fn, delay) { const id = nextTimer++; timeouts.set(id, { fn, delay }); return id; },
        clearTimeout: id => timeouts.delete(id),
        setInterval(fn, delay) { const id = nextTimer++; intervals.set(id, { fn, delay }); return id; },
        clearInterval: id => intervals.delete(id),
    }, { filename: sourcePath });
    return {
        ids, created, requests, storage, timeouts,
        live(state) { requests.find(r => r.url === "/live-state" && r.method === "GET" && !r.answered).respond(200, { state }); },
        livePoll() { [...intervals.values()].find(timer => timer.delay === 2000).fn(); },
        content(payload, status = 200) {
            const request = requests.find(request => request.method === 'GET' && !request.answered);
            assert.ok(request, 'Expected a pending content request');
            request.respond(status, payload);
        },
        poll() { [...intervals.values()].find(timer => timer.delay === 20000).fn(); },
        heartbeat() { [...intervals.values()].find(timer => timer.delay === 45000).fn(); },
    };
}

function playlistPayload(overrides = {}) {
    return {
        changed: true, playback: 'playing', version: 'v1', active_until: null,
        screen: { is_operating: true, audio_enabled: true, volume: 80, orientation: 'landscape' },
        playlist: { id: 7, items: [{ id: 10, media_id: 10, type: 'video', url: '/video.mp4', duration_seconds: 5 }] },
        ...overrides,
    };
}

function sleepingPayload(overrides = {}) {
    return playlistPayload({ playback: 'standby', version: 'v2', reason: 'Scheduled sleep',
        screen: { is_operating: false }, ...overrides });
}

test('scheduled sleep stops video, clears playback timers, keeps polling and reports standby', () => {
    const app = player();
    app.content(playlistPayload());
    assert.equal(app.ids.clip.playCalls, 1);
    assert.ok(app.timeouts.size > 0);
    const oldEnded = app.ids.clip.onended;

    app.poll();
    app.content(sleepingPayload());
    assert.equal(app.ids.clip.paused, true);
    assert.equal(app.ids.clip.muted, true);
    assert.equal(app.ids.clip.style.display, 'none');
    assert.equal(app.ids.clip.onended, null);
    assert.equal(app.timeouts.size, 0);
    assert.equal(app.ids.message.textContent, 'Scheduled sleep');
    assert.equal(JSON.parse(app.storage.get('anpor.cache.TV-TEST')).playlist.id, 7);
    oldEnded?.();
    assert.equal(app.ids.clip.playCalls, 1, 'A queued end event must not restart playback during sleep');

    app.requests.find(request => request.url === '/heartbeat' && !request.answered).respond(200, {});
    app.heartbeat();
    const heartbeat = app.requests.at(-1).body;
    assert.equal(heartbeat.status, 'standby');
    assert.equal(heartbeat.current_playlist, null);
    assert.equal(heartbeat.current_media, null);
    app.poll();
    assert.match(app.requests.at(-1).url, /version=v2$/);
});

test('waking with the same full playlist restarts paused video', () => {
    const app = player();
    app.content(playlistPayload());
    app.poll(); app.content(sleepingPayload());
    app.poll(); app.content(playlistPayload({ version: 'v3' }));
    assert.equal(app.ids.clip.playCalls, 2);
    assert.equal(app.ids.clip.paused, false);
    assert.equal(app.ids.message.hidden, true);
});

test('the server operating flag prevents playback even when a playlist is supplied as playing', () => {
    const app = player();
    app.content(playlistPayload({ screen: { is_operating: false } }));
    assert.equal(app.ids.clip.playCalls, 0);
    assert.equal(app.ids.clip.paused, true);
    assert.equal(app.ids.message.hidden, false);
    assert.match(app.ids.message.textContent, /sleeping/);
});

test('unchanged power-state responses retain full content and resume it at wake', () => {
    const app = player();
    app.content(playlistPayload());
    app.poll();
    app.content({ changed: false, playback: 'standby', version: 'v1', screen: { is_operating: false } });
    assert.equal(app.ids.clip.paused, true);
    assert.equal(JSON.parse(app.storage.get('anpor.cache.TV-TEST')).playlist.id, 7);
    app.poll();
    app.content({ changed: false, playback: 'playing', version: 'v1', screen: { is_operating: true, volume: 60 } });
    assert.equal(app.ids.clip.playCalls, 2);
    assert.equal(app.ids.clip.paused, false);
    assert.equal(app.ids.clip.volume, 0.6);
});

test('layout sleep stops every zone video and timer, and unchanged wake rebuilds zones', () => {
    const app = player();
    const layout = { orientation: 'landscape', zones: [{ items: [
        { type: 'video', url: '/zone-video.mp4', duration_seconds: 5 },
        { type: 'image', url: '/zone-image.png' },
    ] }] };
    app.content({ changed: true, playback: 'layout', version: 'layout-v1', layout, screen: { is_operating: true } });
    const zoneVideo = app.created.find(element => element.tagName === 'VIDEO');
    assert.equal(zoneVideo.playCalls, 1);
    assert.ok(app.timeouts.size > 0);
    app.poll();
    app.content({ changed: false, playback: 'standby', version: 'layout-v1', screen: { is_operating: false } });
    assert.equal(zoneVideo.paused, true);
    assert.equal(zoneVideo.getAttribute('src'), null);
    assert.equal(app.ids['layout-board'].hidden, true);
    assert.equal(app.timeouts.size, 0);
    app.poll();
    app.content({ changed: false, playback: 'layout', version: 'layout-v1', screen: { is_operating: true } });
    assert.equal(app.ids['layout-board'].hidden, false);
    assert.equal(app.created.filter(element => element.tagName === 'VIDEO').length, 2);
    assert.equal(app.created.filter(element => element.tagName === 'VIDEO')[1].playCalls, 1);
});

test('a full standby layout never begins playing before wake-up', () => {
    const app = player();
    const layout = { zones: [{ items: [{ type: 'video', url: '/sleeping-zone.mp4' }] }] };
    app.content(sleepingPayload({ playlist: null, layout }));
    assert.equal(app.created.filter(element => element.tagName === 'VIDEO').length, 0);
    assert.equal(app.ids.message.textContent, 'Scheduled sleep');
    app.poll();
    app.content({ changed: false, playback: 'layout', version: 'v2', screen: { is_operating: true } });
    assert.equal(app.created.filter(element => element.tagName === 'VIDEO')[0].playCalls, 1);
});

test('offline cache restoration cannot restart media while the saved state is standby', () => {
    const app = player();
    app.content(playlistPayload());
    app.poll(); app.content(sleepingPayload());
    app.poll(); app.content(null, 0);
    assert.equal(app.ids.clip.playCalls, 1);
    assert.equal(app.ids.clip.paused, true);
    assert.equal(app.ids.message.textContent, 'Scheduled sleep');
});

test('disabled screens take precedence over standby and discard cached content', () => {
    const app = player();
    app.content(playlistPayload());
    app.poll(); app.content(sleepingPayload({ playback: 'disabled' }));
    assert.equal(app.ids.message.textContent, 'This screen is not active.');
    assert.equal(app.storage.has('anpor.cache.TV-TEST'), false);
    assert.equal(app.ids.clip.paused, true);
    assert.equal(app.timeouts.size, 0);
    app.requests.find(request => request.url === '/heartbeat' && !request.answered).respond(200, {});
    app.heartbeat();
    assert.equal(app.requests.at(-1).body.status, 'idle');
});


test('Live View waits for device position, seeks into the video and follows item changes', () => {
    const app = player({ preview: true, liveStateUrl: '/live-state' });
    app.content(playlistPayload({ playlist: { id: 7, items: [
        { id: 10, media_id: 10, type: 'video', url: '/video.mp4' },
        { id: 11, media_id: 11, type: 'image', url: '/slide.png' }
    ] } }));
    assert.equal(app.ids.clip.playCalls, 0, 'Must not start video from zero before device reports');
    app.live({ version: 'v1', status: 'playing', age_seconds: 0.1, tracks: [{ index: 0, position: 42, paused: false }] });
    const video = app.ids.clip;
    video.duration = 120;
    video.readyState = 1;
    video.onloadedmetadata?.();
    video.listeners.loadedmetadata.forEach(fn => fn());
    assert.ok(video.currentTime >= 42 && video.currentTime < 43);
    assert.equal(app.ids.stage.style.visibility, 'visible');
    assert.equal(app.requests.filter(r => r.method === 'POST').length, 0, 'Preview must never report itself as the device');
    app.livePoll();
    app.live({ version: 'v1', status: 'playing', age_seconds: 0, tracks: [{ index: 1, position: 3, paused: false }] });
    assert.equal(app.ids.slide.src, '/slide.png');
    assert.equal(video.paused, true);
    app.livePoll(); app.live(null);
    assert.equal(app.ids.stage.style.visibility, 'hidden', 'Do not show stale playback as live');
});

test('device reports the actual video position for Live View', () => {
    const app = player({ playerSource: 'device', liveStateUrl: '/live-state' });
    app.content(playlistPayload());
    app.ids.clip.currentTime = 37;
    app.livePoll();
    const report = app.requests.at(-1);
    assert.equal(report.body.source, 'device');
    assert.equal(report.body.tracks[0].position, 37);
    assert.equal(report.body.tracks[0].index, 0);
});


test('Live View synchronizes layout zones without advancing independently', () => {
    const app = player({ preview: true, liveStateUrl: '/live-state' });
    app.content(playlistPayload({ playback: 'layout', playlist: null, layout: {
        zones: [{ items: [
            { type: 'video', url: '/first.mp4' },
            { type: 'video', url: '/second.mp4' }
        ] }]
    } }));
    app.live({ version: 'v1', status: 'playing', age_seconds: 0, tracks: [{ index: 1, position: 25, paused: false }] });
    const zone = app.ids['layout-board'].children[0];
    const video = zone.liveTrack.media;
    assert.equal(video.src, '/second.mp4');
    video.duration = 100;
    video.listeners.loadedmetadata.forEach(fn => fn());
    assert.ok(video.currentTime >= 25 && video.currentTime < 26);
    assert.equal(video.muted, true);
    video.onended();
    assert.equal(zone.liveTrack.media, video, 'Only the device report may switch the live zone');
});


test('slow Live View requests do not accumulate in the background', () => {
    const app = player({ preview: true, liveStateUrl: '/live-state' });
    app.content(playlistPayload());
    app.livePoll(); app.livePoll(); app.livePoll();
    assert.equal(app.requests.filter(r => r.url === '/live-state').length, 1);
    app.live(null);
    app.livePoll();
    assert.equal(app.requests.filter(r => r.url === '/live-state').length, 2);
});

test('recent cached content starts before the content API responds without restarting on revalidation', () => {
    const app = player({}, [
        ['anpor.cache.TV-TEST', JSON.stringify(playlistPayload())],
        ['anpor.cache.TV-TEST.savedAt', String(Date.now())]
    ]);
    assert.equal(app.ids.clip.playCalls, 1, 'Recent content should begin immediately');
    const loads = app.ids.clip.loadCalls;
    app.content(playlistPayload({ changed: false }));
    assert.equal(app.ids.clip.loadCalls, loads);
    assert.equal(app.ids.clip.playCalls, 1);
});

test('slow content and heartbeat requests stay single-flight and resume on completion', () => {
    const app = player();
    const pendingRequests = endpoint => app.requests.filter(request => request.url.split('?')[0] === endpoint && !request.answered);

    for (let i = 0; i < 3; i++) {
        app.poll();
        app.heartbeat();
    }

    assert.equal(pendingRequests('/content').length, 1);
    assert.equal(pendingRequests('/heartbeat').length, 1);
    app.content(null, 0);
    pendingRequests('/heartbeat')[0].respond(0, null);
    app.poll();
    app.heartbeat();
    assert.equal(pendingRequests('/content').length, 1);
    assert.equal(pendingRequests('/heartbeat').length, 1);
});

test('pausing all content then resuming the same playlist reloads and plays it', () => {
    const app = player();
    const active = playlistPayload();
    app.content(active);
    assert.equal(app.ids.clip.playCalls, 1);

    app.poll();
    app.content({ changed: true, playback: 'empty', version: 'paused-version' });
    assert.equal(app.ids.clip.paused, true);
    assert.equal(app.ids.message.textContent, 'No content assigned.');

    app.poll();
    const request = app.requests.find(request => request.method === 'GET' && !request.answered);
    assert.equal(request.url, '/content?version=paused-version');
    app.content(active);
    assert.equal(app.ids.clip.playCalls, 2);
    assert.equal(app.ids.clip.paused, false);
});

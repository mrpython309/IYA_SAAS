const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');

const root = __dirname;
const output = path.join(root, 'build', 'AnnapoornaSignage');
const webos = path.join(root, '..', 'webos-tv');
const files = [
    'app.css', 'app.js', 'icon.png', 'index.html',
    'shared/studio-playback.css', 'shared/studio-stage.js',
    'shared/tv-player.js', 'shared/tv.css',
];

function replace(source, before, after) {
    assert(source.includes(before), 'LG package entry has changed: ' + before);
    return source.replace(before, after);
}

function loadSharedPlayer() {
    const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'annapoorna-samsung-'));
    const source = path.join(temp, 'app');
    try {
        fs.cpSync(path.join(webos, 'app'), source, { recursive: true });
        execFileSync('git', ['apply', '--ignore-space-change', '-'], {
            cwd: temp,
            input: fs.readFileSync(path.join(webos, 'signage', 'chromium53.patch')),
            windowsHide: true,
        });
        execFileSync('git', ['apply', '--ignore-space-change', '-'], {
            cwd: temp,
            input: fs.readFileSync(path.join(root, 'video-recovery.patch')),
            windowsHide: true,
        });
        return new Map(files.map(file => [file, fs.readFileSync(path.join(source, file))]));
    } finally {
        assert.equal(path.dirname(temp), path.resolve(os.tmpdir()));
        assert(path.basename(temp).startsWith('annapoorna-samsung-'));
        fs.rmSync(temp, { recursive: true });
    }
}

const assets = loadSharedPlayer();
const config = fs.readFileSync(path.join(root, 'config.xml'), 'utf8');
const version = config.match(/\bversion="([\d.]+)" viewmodes=/)[1];
let html = assets.get('index.html').toString();
html = replace(html, '<script src="offline-media.js"></script>',
    '<script src="$WEBAPIS/webapis/webapis.js"></script>\n  <script src="samsung-platform.js"></script>\n  <script src="offline-media.js"></script>');
html = replace(html, '{{APP_VERSION}}', version);
assets.set('index.html', html);

let app = assets.get('app.js').toString().replace(/\r\n/g, '\n');
app = replace(app, 'key === 461 ||', 'key === 10009 ||');
assert(app.includes('window.close();'), 'LG exit entry point is missing');
app = app.replaceAll('window.close();', 'window.AnnapoornaSamsung.exit();');
// Samsung normally renders the complete HTML video frame without the LG canvas workaround.
app = replace(app, '        return true;\n    }\n\n    function updateCropCorrectionButton',
    '        return false;\n    }\n\n    function updateCropCorrectionButton');
app = app.replaceAll('anpor.webos.', 'anpor.samsung.');
assets.set('app.js', app);

let player = assets.get('shared/tv-player.js').toString().replace(/\r\n/g, '\n');
const rotationReader = player.match(/    var rotationRequest;\n[\s\S]+?(?=    function applyOrientation\()/);
assert(rotationReader, 'LG native rotation reader is missing');
player = replace(player, rotationReader[0], '');
player = replace(player, "        if (orient === 'portrait') readPanelRotation();\n", '');
player = replace(player, "        if (stage.className === 'portrait') readPanelRotation();\n", '');
assets.set('shared/tv-player.js', player);

for (const name of ['samsung-platform.js', 'offline-media.js']) {
    assets.set(name, fs.readFileSync(path.join(root, name)));
}
assets.set('config.xml', config);
for (const [name, content] of assets) {
    const destination = path.join(output, name);
    fs.mkdirSync(path.dirname(destination), { recursive: true });
    fs.writeFileSync(destination, content);
    if (name.endsWith('.js')) execFileSync(process.execPath, ['--check', destination], { windowsHide: true });
}
console.log(output);

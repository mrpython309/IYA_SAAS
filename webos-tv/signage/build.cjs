const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const appId = 'com.lg.app.signage';
const version = '1.1.11';
const source = path.join(__dirname, '..', 'app');
const release = path.join(__dirname, '..', 'release');
const tar = process.platform === 'win32' ? 'tar.exe' : 'bsdtar';
const packageTool = process.platform === 'win32' ? 'cmd.exe' : 'ares-package';

function run(command, args, options) {
    const result = spawnSync(command, args, { ...options, windowsHide: true });
    if (result.error) throw result.error;
    if (result.status !== 0) {
        throw new Error(`${command} exited with status ${result.status}\n${result.stdout}${result.stderr}`);
    }
    return result.stdout;
}

function packageApp(cwd, args) {
    const commandArgs = process.platform === 'win32' ? ['/d', '/c', 'ares-package.cmd', ...args] : args;
    return run(packageTool, commandArgs, { cwd }).toString().trim();
}

function entries(archive, options) {
    return run(tar, ['-tf', archive], options).toString().trim().split(/\r?\n/);
}

function validate(file, version) {
    assert.equal(fs.readFileSync(file).subarray(0, 8).toString('ascii'), '!<arch>\n');
    assert.deepEqual(entries(file).sort(), ['control.tar.gz', 'data.tar.gz', 'debian-binary']);
    assert.equal(run(tar, ['-xOf', file, 'debian-binary']).toString().trim(), '2.0');

    const control = { input: run(tar, ['-xOf', file, 'control.tar.gz']) };
    const controlEntry = entries('-', control).find(entry => /(^|\/)control$/.test(entry));
    assert(controlEntry, 'Package control metadata is missing');
    const fields = new Map(run(tar, ['-xOf', '-', controlEntry], control).toString().trim().split(/\r?\n/)
        .map(line => line.split(/: (.*)/)));
    assert.equal(fields.get('Package'), appId);
    assert.equal(fields.get('Version'), version);
    assert.equal(fields.get('Architecture'), 'all');
    assert.equal(fields.get('webOS-Package-Format-Version'), '2');

    const data = { input: run(tar, ['-xOf', file, 'data.tar.gz']) };
    const appRoot = `usr/palm/applications/${appId}/`;
    const packageManifest = `usr/palm/packages/${appId}/packageinfo.json`;
    const filenames = new Map(entries('-', data).filter(entry => !entry.endsWith('/'))
        .map(entry => [entry.replace(/^\.\//, ''), entry]));

    function read(entry) {
        assert(filenames.has(entry), `Missing packaged file ${entry}`);
        return run(tar, ['-xOf', '-', filenames.get(entry)], data).toString();
    }

    const app = JSON.parse(read(appRoot + 'appinfo.json'));
    const pkg = JSON.parse(read(packageManifest));
    assert.equal(app.id, appId);
    assert.equal(app.version, version);
    assert.equal(app.type, 'web');
    assert.equal(pkg.id, appId);
    assert.equal(pkg.app, appId);
    assert.equal(pkg.version, version);
    const html = read(appRoot + app.main);
    assert(html.includes('App version ' + app.version + '</p>'), 'Player settings version must match appinfo.json');
    for (const key of ['icon', 'largeIcon']) read(appRoot + app[key]);
    for (const asset of ['scap/cordova.webos.js', 'scap/storage.js', 'scap/LICENSE']) read(appRoot + asset);
    for (const resource of html.matchAll(/\b(?:src|href)="([^"]+)"/g)) read(appRoot + resource[1]);
    for (const resource of read(appRoot + 'app.js').matchAll(/\.src\s*=\s*'(shared\/[^']+)'/g)) {
        read(appRoot + resource[1]);
    }
    assert([...filenames.keys()].every(entry => entry === packageManifest || entry.startsWith(appRoot)),
        'Package contains files outside the signage application or package directory');
}

const staging = fs.mkdtempSync(path.join(os.tmpdir(), 'annapoorna-signage-'));
try {
    const stagedApp = path.join(staging, 'app');
    fs.cpSync(source, stagedApp, { recursive: true });
    run('git', ['apply', '--ignore-space-change', '-'], {
        cwd: staging,
        input: fs.readFileSync(path.join(__dirname, 'chromium53.patch')),
    });
    fs.cpSync(path.join(__dirname, 'scap'), path.join(stagedApp, 'scap'), { recursive: true });
    fs.copyFileSync(path.join(__dirname, 'offline-media.js'), path.join(stagedApp, 'offline-media.js'));
    const manifest = path.join(stagedApp, 'appinfo.json');
    const app = JSON.parse(fs.readFileSync(manifest, 'utf8'));
    app.id = appId;
    app.version = version;
    // Let the signage window manager size the app for the panel's native rotation.
    delete app.resolution;
    // SCAP storage uses the standard commercial signage app identity.
    if (Array.isArray(app.requiredACG) && app.requiredACG.length === 0) delete app.requiredACG;
    fs.writeFileSync(manifest, JSON.stringify(app, null, 2) + '\n');
    const entryPoint = path.join(stagedApp, app.main);
    const html = fs.readFileSync(entryPoint, 'utf8');
    fs.writeFileSync(entryPoint, html.replace('{{APP_VERSION}}', app.version));

    packageApp(staging, ['--check', 'app']);
    packageApp(staging, ['--outdir', '.', 'app']);
    const filename = `${appId}_${app.version}_all.ipk`;
    const packageFile = path.join(staging, filename);
    validate(packageFile, app.version);
    console.log(packageApp(staging, ['--info', filename]));

    const destination = path.join(release, `${appId}.ipk`);
    fs.mkdirSync(release, { recursive: true });
    const pending = path.join(release, `.${appId}.${path.basename(staging)}.ipk`);
    try {
        fs.copyFileSync(packageFile, pending);
        fs.renameSync(pending, destination);
    } finally {
        fs.rmSync(pending, { force: true });
    }
    console.log(destination);
} finally {
    assert.equal(path.dirname(staging), path.resolve(os.tmpdir()));
    assert(path.basename(staging).startsWith('annapoorna-signage-'));
    fs.rmSync(staging, { recursive: true, force: true });
}

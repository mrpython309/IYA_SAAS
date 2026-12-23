const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { spawnSync } = require('node:child_process');

const chrome = process.env.CHROME_PATH || (process.platform === 'win32'
  ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'
  : process.platform === 'darwin'
    ? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'
    : '/usr/bin/google-chrome');
const projectRoot = path.resolve(__dirname, '../..');
const artifacts = process.env.POWER_SCHEDULE_ARTIFACT_DIR
  || path.join(projectRoot, 'storage/framework/testing/power-schedule-browser');
fs.mkdirSync(artifacts, { recursive: true });
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'power-schedule-browser-'));
const args = [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  '--disable-background-networking', '--allow-file-access-from-files', '--user-data-dir=' + profile,
  '--window-size=520,900', '--virtual-time-budget=10000', '--run-all-compositor-stages-before-draw',
  '--screenshot=' + path.join(artifacts, 'power-schedule-360px.png'), '--dump-dom',
  pathToFileURL(path.join(__dirname, 'power-schedule-editor.browser.html')).href,
];
const browser = spawnSync(chrome, args, { encoding: 'utf8', timeout: 60000, maxBuffer: 5 * 1024 * 1024, windowsHide: true });
if (browser.error) throw browser.error;
fs.writeFileSync(path.join(artifacts, 'browser-test-dom.html'), browser.stdout);
const match = browser.stdout.match(/<pre id="test-results"[^>]*>([\s\S]*?)<\/pre>/);
if (!match) {
  console.error(browser.stderr.slice(-1500));
  throw new Error('Browser did not publish test results.');
}
const contents = match[1].replaceAll('&quot;', '"').replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&amp;', '&');
const report = JSON.parse(contents);
fs.writeFileSync(path.join(artifacts, 'browser-test-results.json'), JSON.stringify(report, null, 2));
console.log(JSON.stringify(report, null, 2));
console.log('Artifacts: ' + artifacts);
if (report.failed || report.total === 0) process.exitCode = 1;

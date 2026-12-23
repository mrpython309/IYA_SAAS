const fs = require('node:fs');
const path = require('node:path');

const serverPublic = path.resolve(__dirname, '../ANPOR_SMS_V1/public');
const packagedAssets = path.join(__dirname, 'app', 'shared');
const assets = [
    'js/tv-player.js',
    'js/studio-stage.js',
    'css/tv.css',
    'css/studio-playback.css',
];

fs.mkdirSync(packagedAssets, { recursive: true });
for (const asset of assets) {
    fs.copyFileSync(path.join(serverPublic, asset), path.join(packagedAssets, path.basename(asset)));
}

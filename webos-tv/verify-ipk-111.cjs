const { spawnSync } = require("child_process");
const assert = require("assert");

function tar(args, input) {
  const res = spawnSync("tar.exe", args, { input });
  assert.equal(res.status, 0, res.stderr ? res.stderr.toString() : "");
  return res.stdout;
}

const ipk = "../com.annapoorna.signage.player_1.1.1_all.ipk";
const dataArchive = tar(["-xOf", ipk, "data.tar.gz"]);
const files = tar(["-tf", "-"], dataArchive).toString().trim().split(/\r?\n/);
console.log("Package files count:", files.length);

function read(name) {
  const f = files.find(x => x.endsWith("/" + name));
  assert(f, name + " not found");
  return tar(["-xOf", "-", f], dataArchive).toString();
}

const appinfo = JSON.parse(read("appinfo.json"));
console.log("appinfo ID:", appinfo.id, "Version:", appinfo.version);
const appJs = read("app.js");
console.log("app.js server configured:", /https:\/\/sms\.araza\.co\.in/.test(appJs));
const tvPlayer = read("tv-player.js");
console.log("tv-player.js ANPOR_MEDIA_CHANGE present:", tvPlayer.includes("ANPOR_MEDIA_CHANGE"));
console.log("tv-player.js length:", tvPlayer.length);

# Annapoorna Signage Player 1.0.4-local

- Server: `http://192.168.15.169:8000/`, matching local Wi-Fi development with `php artisan serve --host=0.0.0.0 --port=8000`.
- Package: `com.annapoorna.signage.player` (release) / `com.annapoorna.signage.player.debug` (debug)
- Version code: `5`
- Version name: `1.0.4-local`
- Minimum supported OS: Android 8.0 (API 26).
- Android System WebView must be installed and enabled.
- Both debug and release builds use `http://192.168.15.169:8000/` for direct wireless access over local Wi-Fi.
- The pairing screen displays its server address, keeps error messages within the card, and prevents simultaneous pairing requests.

## Matching the browser TV player

After pairing, the application opens the same full-screen `https://demo.araza.co.in/tv/{screenCode}` player used in a TV browser. It streams media immediately instead of downloading the complete native playlist before starting. Layouts, studio overlays, scheduling, audio, and content changes use the deployed web player's implementation.

The application does not add a separate content polling loop. Published changes follow the same refresh timing as the browser player. Network transfer and decoder buffering still apply; zero network latency is not promised. Startup and offline behavior follow the web player and Android WebView cache. Previously downloaded native media files are no longer used by this playback screen.

Use the TV remote's **Menu** or **Back** button to open diagnostics. Diagnostics shows the exact display URL, can clear browser cache/storage, and can unpair the screen. Returning to playback reloads the same display URL. Initial page-load failures retry automatically after five seconds; media requests remain managed by the web player.

## APK verification

- Release build completed successfully with debugging disabled.
- All 30 unit tests passed in both debug and release variants, including paired display URL construction and navigation restrictions.
- Release lint completed with 0 errors and 89 warnings.
- APK signing and 16 KB ZIP alignment checks passed.
- Packaged architectures: ARM64, ARMv7, x86, and x86-64.
- Updated the existing debug app on the connected Android TV emulator without clearing its pairing data.
- Verified the embedded page is `https://demo.araza.co.in/tv/TV-IDN-IND-AC-001`, with its video actively playing at 1920 x 1080, no media error, and successful content/heartbeat requests. First contentful paint was about 1.9 seconds in the observed emulator run.
- Verified Menu opens native diagnostics and Back returns to the web player.
- WebView remote debugging is enabled only in debug builds.
- Physical TV installation has not been performed.

## Install on a TV / Tablet

1. Ensure the PC server is running and accessible on your Wi-Fi:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Copy `release/Annapoorna-Signage-TV-1.0.4-release.apk` (or the debug APK) to the tablet/TV, or install via ADB:
   ```powershell
   adb install -r "release/Annapoorna-Signage-TV-1.0.4-release.apk"
   ```
3. Open **Annapoorna Signage Player** on the device.
4. Verify the top of the card shows `Server: 192.168.15.169:8000`.
5. Enter the screen's four-digit pairing code from your local dashboard.

This APK reuses the dedicated release key from versions 1.0.1 and 1.0.2 and can update them in place, preserving pairing when the server remains the same. If an older app with the same package name was signed using the original debug key, Android will reject an in-place update. Uninstall that older app, install this release, and pair the screen again. Uninstalling removes the old app's data. The separate `com.annapoorna.signage.player.debug` app can coexist. After changing from another server, enter a pairing code from the dashboard at `demo.araza.co.in`.

## Future releases

Keep both `.signing/annapoorna-release.jks` and `keystore.properties` securely backed up. They contain the signing key and its credentials and are excluded from Git. Reuse this key for future app updates. Distribute only the APK to TVs.

To rebuild and validate:

```powershell
.\gradlew.bat :app:assembleDebug :app:assembleRelease :app:testDebugUnitTest :app:testReleaseUnitTest :app:lintRelease
```

Gradle produces `app/build/outputs/apk/release/app-release.apk`. A machine without the local signing files must restore the same keystore and credentials; `keystore.properties.example` documents the configuration format.

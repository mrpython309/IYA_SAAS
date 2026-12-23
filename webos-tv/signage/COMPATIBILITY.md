# LG commercial signage compatibility and installation

The `com.lg.app.signage.ipk` release targets the LG 65UM3DG-BJ with webOS Signage 4.1 and Chromium 53. The client confirmed installation and video playback with version 1.1.2 after updating the display firmware. The client photo showed that version 1.1.4 shrank the output window and still clipped the video. Version 1.1.5 draws the complete decoded frame onto the graphics layer for unedited single-stage videos. The result needs confirmation on the actual LG. [LG model specifications](https://www.lg.com/de/business/digital-signage/65um3dg-b/)

## Package

| Field | Value |
| --- | --- |
| Release file | [com.lg.app.signage.ipk](../release/com.lg.app.signage.ipk) |
| Application ID and package ID | `com.lg.app.signage` |
| Version and architecture | `1.1.10`, `all` |
| Application type and entry point | `web`, `index.html` |
| Application manifest | `usr/palm/applications/com.lg.app.signage/appinfo.json` |
| Package manifest | `usr/palm/packages/com.lg.app.signage/packageinfo.json` |
| SHA-256 | `3a8d1f7730a1eadfdd769f404b8ee1d95f8237e7fab105a71368d972c780d4a7` |

Run `node webos-tv/signage/build.cjs` from the workspace with Git, LG’s webOS CLI and BSD tar available. Windows includes BSD tar as `tar.exe`. The build stages the existing TV sources, applies the commercial compatibility patch, and packages them with `ares-package`. The build checks the IPK’s archive members, control fields, both manifests, internal paths and entry-point assets before publishing it under the SI filename.

The archive format, package format version `2`, architecture `all`, application ID and manifest paths match a published commercial IPK for webOS Signage 3.2–4.1. Version 1.1.10 bundles the storage library used in the LG signage SDK?s webOS 4.1 Local Content Scheduling sample. [Commercial reference package and target versions](https://knowledgebase.nowsignage.com/installing-nowsignage-for-lg-webos)

## Compatibility checks

| Area | Result |
| --- | --- |
| HTML and CSS | Reviewed the packaged entry page and its three stylesheets. The commercial styles use explicit edges for full-stage elements, viewport sizing and an aspect-ratio media query for the portrait stage, and sibling margins for flex spacing. Chromium 53 showed the keypad, portrait stage, layout zones and nutrition overlays. |
| JavaScript | Reviewed the app shell and both bundled playback scripts. The build uses an anchor fallback for URL resolution, supports both forms of `video.play()` return value, avoids native NodeList iteration and listener options in the changed paths, and uses authenticated XHR for graceful exit and as a best-effort unload fallback. Heartbeat expiry covers abrupt departures. |
| Pairing and authorization | Live TLS 1.2 registration succeeded using the supplied code. The returned bearer token authorized content, and the same request without the token returned HTTP 401. API preflights from `Origin: null` allowed the request methods and headers used by the player. |
| Playback | In desktop Chrome the extracted 1.1.5 package played an H.264 MP4 from a second origin. A screenshot with the underlying video element hidden showed the correct marker in each corner of the canvas. Switching to native presentation kept playback running. Hardware frame access and performance still require verification on the LG. |
| Offline storage | The extracted 1.1.10 app saved an MP4 and JPEG using the packaged SDK wrapper and a simulated SCAP storage bridge. Both played from local files after a full browser restart with the media origin offline. Physical display testing is pending. |
| Navigation | Chromium 53 exercised D-pad key codes, number keys, Backspace and Enter for pairing. It also exercised LG Back key handling, settings focus, canceling unpair, and the authenticated exit request. Test the physical remote and system exit behavior on the updated display. |
| Browser regression suite | The earlier browser-only build passed 12 of 13 existing JavaScript tests. The remaining dashboard Live View test expects playback to wait for a live device position. The original player also fails that assertion. The commercial app runs as a device client. |

### Playlist transitions

Version 1.1.6 keeps the outgoing picture visible while the incoming item loads. Desktop Chrome tests against the extracted package exercised consecutive MP4s and a mixed MP4/JPEG playlist. During a delayed incoming video response, the screenshot retained the previous picture. The player released it when the incoming video played. Physical LG transitions still need verification.

### Production media caching

Version 1.1.7 depended on browser-readable media responses. The 1.1.10 LG player uses SCAP to download assigned Araza media into its own directory under `file://internal/` and plays completed files through the display?s loopback media server. On each TV, press Back and wait for **Offline media: N / N saved (ready)** before disconnecting and restarting. The device must remain online until the downloads finish. External media outside the supported Araza paths are reported as unverified.

## Full-frame rendering

Full-frame rendering starts enabled with a new preference. It fits the decoded frame inside the stage and preserves its aspect ratio. The native video element provides decoding, audio and playback timing. Press Back during playback and select **Full-frame rendering** to switch to the native picture if this firmware cannot draw decoded frames onto the canvas. For a standalone display, check **EZ Setting > Video Wall > Tile Mode** if the picture still shows a single quadrant. [LG signage settings guide](https://gscs-b2c.lge.com/open/downloadFile?fileId=51uORuSxp1z0pmvCC5ywcw)

## USB installation

1. On a FAT32 USB drive, create a lowercase `application` folder at the root. Copy the IPK to `USB:\application\com.lg.app.signage.ipk`.
2. Before using a display that already runs a commercial signage app, record its SI settings and retain its original package. Apps using `com.lg.app.signage` share the same installation ID.
3. Insert the USB drive. On the LG remote, open **Settings → EZ Setting → SI Server Setting**. Open **SI Server Setting** again if the firmware shows a submenu.
4. Set **Application Launch Mode** to **Local** and **Application Type** to **IPK**. Select **USB** under **Local Application Upgrade** and confirm.
5. Wait for the upgrade to complete, then power the display off and back on. Verify the Annapoorna Signage pairing screen appears. Ensure the display’s date, time and network are correct before pairing. [LG signage settings guide](https://gscs-b2c.lge.com/open/downloadFile?fileId=51uORuSxp1z0pmvCC5ywcw) · [SI Server USB procedure](https://docs.signageos.io/devspace/guides/debugging/debugging-guides/lg-webos-native-debug/)

For a remote installation, host the same file at a direct URL reachable from the display. Enable **Fully Qualified Domain Name**, enter the complete URL to `com.lg.app.signage.ipk`, and select **Remote** under **Local Application Upgrade**. Check the updater’s HTTPS trust on the actual display. [SI Server remote procedure](https://docs.signageos.io/devspace/guides/debugging/debugging-guides/lg-webos-native-debug/)

On the display, test pairing, scheduled and layout playback, audio, portrait mode, remote navigation, and automatic launch after a power cycle. If it installs but stays on the input screen, record the SI update result and check the SI app in Home or the Input menu. For the offline test, load a playlist, disconnect networking, restart the display, and check which images and videos replay. Restore networking and confirm that the player receives updates and the dashboard reports the display online.

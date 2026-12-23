# Annapoorna Signage for Samsung QM65C

The target is Samsung QMC commercial signage running Tizen 7.0. Build the Tizen project from the repository root with Node.js and Git.

```powershell
node samsung-tv/build.cjs
```

The generated project is in `samsung-tv/build/AnnapoornaSignage`. The source ZIP contains the same workspace and can be extracted on the signing PC. It uses the shared Annapoorna player, the existing Araza HTTPS endpoints, and Samsung-specific remote, screensaver, and storage adapters.

## Build a signed test package

1. Install Tizen Studio with the Samsung TV Extensions and Samsung Certificate Extension.
2. In Certificate Manager, create or select a **Samsung TV** certificate profile. Add the QM65C's **DUID** when configuring a device-bound distributor certificate.
3. Build and sign from the directory containing the generated `AnnapoornaSignage` folder. Replace `MY_PROFILE` with the certificate profile name.

```powershell
tizen build-web -- .\AnnapoornaSignage
tizen package -t wgt -s MY_PROFILE -- .\AnnapoornaSignage\.buildResult
```

4. Use Tizen Studio/Device Manager for the first test. For USB deployment, prepare the signed widget with the matching Samsung SSSP configuration and use **Custom App Launcher → Install from USB Device** where the option is available. Confirm the panel accepts the signing profile through that installation method.

## Verify on the QM65C

Create a separate display record in Annapoorna and use its pairing code. Check assigned images and H.264 videos, Samsung Return and OK buttons, playlist changes, and unattended playback. Once Player settings reports offline media ready, disconnect the network and restart the player to verify that all assigned items remain available.

Browser verification used a local mock API and simulated Samsung storage. Samsung policy, signing, and native playback still require testing on the display.

[Samsung Tizen CLI](https://developer.samsung.com/smarttv/develop/getting-started/using-sdk/command-line-interface.html?device=signage) · [Samsung certificate setup](https://developer.samsung.com/smarttv/develop/getting-started/setting-up-sdk/creating-certificates.html?device=signage) · [Samsung signage USB installation](https://developer.samsung.com/smarttv/develop/faq/changes-and-news.html?device=signage)

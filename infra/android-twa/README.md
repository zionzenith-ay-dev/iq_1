# Android app (Trusted Web Activity)

> Owner: Frontend/PWA engineer · Status: Current · Step 1.6 in [../../docs/a0_dev.md](../../docs/a0_dev.md)

The Play Store app wraps the IQSkool PWA (`https://iqskool.com/learn`) as a Trusted Web Activity built with Bubblewrap. Requirements: valid `manifest.webmanifest`, service worker, Digital Asset Links file at `/.well-known/assetlinks.json`, app icons and splash, Google Play Families policy compliance (no ads, child privacy). The wrapper is released only when the shell changes; app content updates with every web release.

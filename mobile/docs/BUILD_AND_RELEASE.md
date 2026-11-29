# Build & release — Nipange mobile

Test APKs build on the GitHub Actions runner (`expo prebuild` → gradle,
release-signed from secrets); store builds still go through EAS. No local
Xcode/Android Studio needed. Workflows live in `.github/workflows/`.

## Workflows

| Workflow | Trigger | Output |
|---|---|---|
| `ci.yml` | PRs + pushes touching `mobile/**` or `api/**` | typecheck, lint, unit tests, expo-doctor |
| `android-apk.yml` | manual, tag `apk-v*` | signed APK → GitHub Release `nipange.apk` |
| `ios-build.yml` | manual only | scaffold — fails fast until Apple creds exist |
| `release.yml` | tag `mobile-v*`, manual | production AAB + iOS production build via EAS |

## Tester APK link

`android-apk.yml` publishes the APK to the repo's **latest GitHub Release**,
so the public link is stable:

```
https://github.com/Collinskib/tukutane/releases/latest/download/nipange.apk
```

Send that to testers; it always serves the newest build. Rebuild anytime
with Actions → Test APK → Run workflow (no EAS quota involved).

## Secrets

| Secret | Used by | Source |
|---|---|---|
| `ANDROID_KEYSTORE_B64` | `android-apk.yml` signing | base64 of the release `.p12` keystore |
| `KEYSTORE_PASSWORD` / `KEY_PASSWORD` / `KEY_ALIAS` | `android-apk.yml` signing | keystore credentials |
| `EXPO_TOKEN` | EAS workflows (`release.yml`) | https://expo.dev/settings/access-tokens |
| `APPLE_TEAM_ID` | iOS | Apple Developer → Membership |
| ASC API key vars | iOS submit (later) | App Store Connect → API keys |

The APK keystore lives only in the secrets — nothing sensitive is committed.
Its signing cert **SHA-1 `6F:42:C6:6B:9A:83:7C:DB:A1:54:5D:01:6F:46:2E:60:7A:07:D5:05`
must be registered as an Android OAuth client** for package `ke.co.nipange`
in Google Cloud (same project as `googleWebClientId`) or Google sign-in will
fail inside the APK.

## EAS profiles (`eas.json`)

| Profile | Purpose |
|---|---|
| `development` | dev-client build for native-module testing (e.g. Google sign-in) |
| `apk` | downloadable internal APK (EAS fallback — `android-apk.yml` builds on the runner instead) |
| `production` | store builds: AAB for Play, `.ipa` for iOS; `autoIncrement` |

## Releasing

1. CI green on `master`; APK smoke-tested from the workflow artifact.
2. Bump `version` in `app.json` when releasing user-facing changes.
3. Tag `mobile-vX.Y.Z` (or dispatch `release.yml`) → EAS builds AAB + iOS.
4. Play Store: upload the AAB artifact manually for now;
   `eas submit --platform android` can automate once a service-account key
   is added as a secret. iOS: `eas submit --platform ios` → TestFlight once
   the Apple account + ASC key exist.

## Versioning

`cli.appVersionSource: remote` — EAS is the source of truth for build
numbers; `app.json → version` is the user-facing semver.

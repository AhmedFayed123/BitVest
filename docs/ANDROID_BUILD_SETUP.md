# Android Build Setup

This guide is based on the project configuration and the local Android SDK inspection on 2026-12-07. It does not install packages or change machine configuration.

## Project toolchain

| Setting | Current project value |
| --- | --- |
| Flutter / Dart | Flutter 3.50.2 / Dart 3.14.2 |
| Android Gradle Plugin | 8.1.0 (`android/settings.gradle`) |
| Gradle wrapper | 8.3 (`android/gradle/wrapper/gradle-wrapper.properties`) |
| Kotlin Gradle plugin | 1.8.22 (`android/settings.gradle`) |
| compileSdk / targetSdk | Flutter-managed 36 / 36 |
| minSdk | Flutter-managed 24 |
| NDK | Flutter-managed 28.2.13676358 |
| Java | OpenJDK 21.0.12 installed; Flutter Doctor did not report a Java blocker |

`android/app/build.gradle` delegates SDK and NDK versions to the installed Flutter SDK, rather than pinning explicit values in the app module.

## Current machine findings

Flutter Doctor sees the Android SDK at `C:\Users\ascom\AppData\Local\Android\Sdk`. The SDK is present, but these requirements are missing:

- Android SDK Platform **36** (`platforms;android-36`). Installed platforms currently stop at 35.
- Android SDK Build Tools **28.0.3** (`build-tools;28.0.3`), the minimum reported by Flutter Doctor. Installed versions include 30.0.3, 33.0.1, and 34.0.0.
- Android NDK **28.2.13676358** (`ndk;28.2.13676358`), selected by this Flutter version. Other NDK versions are installed, but this configured version is not.
- Android SDK licenses have not been accepted. Existing license files do not mean all current license prompts were accepted.

Android SDK Command-line Tools 13.0, Platform Tools/ADB, and an emulator are present. Android Studio is not required if the SDK packages are installed by another supported SDK Manager.

## Install through Android Studio

1. Open **Tools > SDK Manager**.
2. Under **SDK Platforms**, select **Android API 36** and apply the change.
3. Under **SDK Tools**, enable **Show Package Details** and install **Android SDK Build-Tools 28.0.3** and **NDK (Side by side) 28.2.13676358**. Keep Platform Tools and Command-line Tools installed.
4. Accept the SDK license prompts in the SDK Manager.
5. From PowerShell, verify with `flutter doctor -v`, then run `flutter doctor --android-licenses` and accept any remaining terms interactively.

## Optional command-line installation

After confirming the SDK path, these commands install the missing SDK packages into that SDK directory and may modify the user's SDK installation. Review the package list first; they have not been run for this task:

```powershell
$sdk = "$env:LOCALAPPDATA\Android\Sdk"
& "$sdk\cmdline-tools\latest\bin\sdkmanager.bat" `
  "platforms;android-36" `
  "build-tools;28.0.3" `
  "ndk;28.2.13676358" `
  "platform-tools"
```

Then accept licenses interactively:

```powershell
flutter doctor --android-licenses
flutter doctor -v
```

`android/local.properties` already points to this user's SDK and Flutter SDK. It is a machine-local file and should not be replaced with another developer's paths.

## Manifest notes

The manifest declares network, media/storage, audio, notification, vibration, foreground-service, and biometric permissions. It also enables `usesCleartextTraffic`; review this before a production release. For Android emulator access to a host service, use the emulator host alias (`10.0.2.2`) rather than `localhost`. The manifest includes reset-password and payment deep-link intent filters. The Google Services plugin is configured and `android/app/google-services.json` exists; keep credentials out of public repos if it contains restricted project configuration.

## Build verification

After SDK packages and licenses are ready, from the repository root:

```powershell
flutter doctor -v
flutter build apk --debug
flutter test
```

Android build readiness remains **blocked on local SDK packages and license acceptance**. No SDK packages, system-wide tools, project Gradle versions, or machine configuration were changed as part of this inspection.

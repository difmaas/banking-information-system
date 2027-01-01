import 'package:flutter/foundation.dart';

/// Application-wide configuration values.
///
/// Values can be overridden at build time using `--dart-define`.
class AppConfig {
  const AppConfig._();

  /// Base URL for the channel middleware API.
  ///
  /// Defaults to the host loopback: `10.0.2.2` on Android emulators and
  /// `localhost` on iOS Simulator/desktop. Override with
  /// `--dart-define=API_BASE_URL=http://<host>:8000/api/v1` for a physical device.
  static String get apiBaseUrl {
    const override = String.fromEnvironment('API_BASE_URL');
    if (override.isNotEmpty) return override;
    return defaultTargetPlatform == TargetPlatform.android
        ? 'http://10.0.2.2:8000/api/v1'
        : 'http://localhost:8000/api/v1';
  }
}

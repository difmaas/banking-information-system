/// Application-wide configuration values.
///
/// Values can be overridden at build time using `--dart-define`.
class AppConfig {
  const AppConfig._();

  /// Base URL for the channel middleware API.
  ///
  /// Default targets the Android emulator's host loopback. Override with
  /// `--dart-define=API_BASE_URL=http://<host>:8000/api/v1` for a physical device.
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );
}

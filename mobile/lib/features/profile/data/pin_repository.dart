import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';

class PinRepository {
  const PinRepository(this._api);

  final ApiClient _api;

  Future<PinStatus> getStatus() async {
    final data = await _api.getMap(ApiEndpoints.pin);
    return PinStatus.fromJson(data);
  }

  Future<PinStatus> setPin({
    required String currentPassword,
    required String pin,
    required String pinConfirmation,
    String? idempotencyKey,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.pin,
      data: <String, dynamic>{
        'current_password': currentPassword,
        'pin': pin,
        'pin_confirmation': pinConfirmation,
      },
      idempotencyKey: idempotencyKey,
    );
    return PinStatus.fromJson(data);
  }
}

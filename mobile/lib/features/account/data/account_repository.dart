import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';

class AccountRepository {
  const AccountRepository(this._api);

  final ApiClient _api;

  Future<CustomerAccount> getAccount() async {
    final data = await _api.getMap(ApiEndpoints.account);
    return CustomerAccount.fromJson(data);
  }
}

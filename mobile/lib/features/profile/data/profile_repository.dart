import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';

import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';

class ProfileRepository {
  const ProfileRepository(this._api);

  final ApiClient _api;

  Future<CustomerProfile> getProfile() async {
    final data = await _api.getMap(ApiEndpoints.profile);
    return CustomerProfile.fromJson(data);
  }

  Future<CustomerProfile> updateProfile({
    required String phone,
    required String address,
    required String occupation,
    required int workDuration,
    required double monthlyIncome,
    required double monthlyExpense,
  }) async {
    final data = await _api.putMap(
      ApiEndpoints.profile,
      data: <String, dynamic>{
        'phone': phone,
        'address': address,
        'occupation': occupation,
        'work_duration': workDuration,
        'monthly_income': monthlyIncome,
        'monthly_expense': monthlyExpense,
      },
      idempotencyKey: 'profile-${DateTime.now().microsecondsSinceEpoch}',
    );
    return CustomerProfile.fromJson(data);
  }

  Future<List<CustomerDocument>> getDocuments() async {
    final data = await _api.getList(ApiEndpoints.documents);
    return data.map(CustomerDocument.fromJson).toList();
  }

  Future<List<String>> getRequiredDocuments() async {
    return _api.getStringList(ApiEndpoints.documentRequirements);
  }

  Future<CustomerDocument> uploadDocument({
    required String type,
    required PlatformFile file,
  }) async {
    final size = await file.length() ?? 0;
    if (size > 2 * 1024 * 1024) {
      throw ArgumentError('Ukuran file maksimal 2 MB.');
    }
    if (file.path == null) {
      throw ArgumentError('File tidak dapat dibaca.');
    }

    final form = FormData.fromMap(<String, dynamic>{
      'type': type,
      'file': await MultipartFile.fromFile(file.path!, filename: file.name),
    });

    final data = await _api.postMultipart(
      ApiEndpoints.documents,
      form: form,
      idempotencyKey: 'document-${DateTime.now().microsecondsSinceEpoch}',
    );
    return CustomerDocument.fromJson(data);
  }

  Future<List<CreditHistoryItem>> getCreditHistory() async {
    final data = await _api.getList(ApiEndpoints.creditHistory);
    return data.map(CreditHistoryItem.fromJson).toList();
  }

  Future<List<LoanNotification>> getNotifications() async {
    final data = await _api.getList(ApiEndpoints.notifications);
    return data.map(LoanNotification.fromJson).toList();
  }

  /// Human-readable size used by the documents list.
  String fileSize(int bytes) {
    if (bytes <= 0) return '-';
    if (bytes < 1024) return '$bytes B';
    if (bytes < 1024 * 1024) {
      return '${Formatters.currency(bytes / 1024).replaceFirst('Rp ', '')} KB';
    }
    return '${(bytes / (1024 * 1024)).toStringAsFixed(1)} MB';
  }
}

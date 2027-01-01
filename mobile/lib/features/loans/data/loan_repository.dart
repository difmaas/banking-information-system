import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/models/models.dart';

class LoanRepository {
  const LoanRepository(this._api);

  final ApiClient _api;

  Future<List<LoanProduct>> getProducts() async {
    final data = await _api.getList(ApiEndpoints.products);
    return data.map(LoanProduct.fromJson).toList();
  }

  Future<List<Loan>> getLoans() async {
    final data = await _api.getList(ApiEndpoints.loans);
    return data.map(Loan.fromJson).toList();
  }

  Future<Loan> getLoan(int id) async {
    final data = await _api.getMap(ApiEndpoints.loan(id));
    return Loan.fromJson(data);
  }

  Future<List<Installment>> getInstallments(int loanId) async {
    final data = await _api.getList(ApiEndpoints.installments(loanId));
    return data
        .map((item) => Installment.fromJson(item, loanId: loanId))
        .toList();
  }

  Future<List<Payment>> getPayments(int loanId) async {
    final data = await _api.getList(ApiEndpoints.payments(loanId));
    return data.map(Payment.fromJson).toList();
  }

  Future<PayoffQuote> getPayoffQuote(int loanId) async {
    final data = await _api.getMap(ApiEndpoints.payoffQuote(loanId));
    return PayoffQuote.fromJson(data);
  }

  Future<OtpChallenge> requestPaymentOtp({
    required int loanId,
    int? installmentId,
    List<int>? installmentIds,
    required double amount,
    String? idempotencyKey,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.paymentOtp(loanId),
      data: _paymentData(
        installmentId: installmentId,
        installmentIds: installmentIds,
        amount: amount,
      ),
      idempotencyKey: idempotencyKey,
    );
    return OtpChallenge.fromJson(data);
  }

  Future<OtpChallenge> requestPayoffOtp({
    required int loanId,
    String? idempotencyKey,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.payoffOtp(loanId),
      data: const <String, dynamic>{},
      idempotencyKey: idempotencyKey,
    );
    return OtpChallenge.fromJson(data);
  }

  Future<PaymentResult> payInstallment({
    required int loanId,
    int? installmentId,
    List<int>? installmentIds,
    required double amount,
    required String otpChallengeId,
    required String otpCode,
    String? idempotencyKey,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.payments(loanId),
      data: <String, dynamic>{
        ..._paymentData(
          installmentId: installmentId,
          installmentIds: installmentIds,
          amount: amount,
        ),
        'otp_challenge_id': otpChallengeId,
        'otp_code': otpCode,
      },
      idempotencyKey: idempotencyKey,
    );
    return PaymentResult.fromJson(data);
  }

  Future<PaymentResult> payoffLoan({
    required int loanId,
    required String otpChallengeId,
    required String otpCode,
    String? idempotencyKey,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.payoff(loanId),
      data: <String, dynamic>{
        'otp_challenge_id': otpChallengeId,
        'otp_code': otpCode,
      },
      idempotencyKey: idempotencyKey,
    );
    return PaymentResult.fromJson(data);
  }

  Map<String, dynamic> _paymentData({
    int? installmentId,
    List<int>? installmentIds,
    required double amount,
  }) {
    return <String, dynamic>{
      if (installmentIds != null && installmentIds.isNotEmpty)
        'installment_ids': installmentIds
      else
        'installment_id': ?installmentId,
      'amount': amount,
    };
  }

  Future<Loan> apply({
    required int productId,
    required double amount,
    required int tenorMonths,
    required String purpose,
  }) async {
    final data = await _api.postMap(
      ApiEndpoints.loans,
      data: <String, dynamic>{
        'product_id': productId,
        'amount': amount,
        'tenor_months': tenorMonths,
        'purpose': purpose,
      },
      idempotencyKey: 'loan-${DateTime.now().microsecondsSinceEpoch}',
    );
    return Loan.fromJson(data);
  }
}

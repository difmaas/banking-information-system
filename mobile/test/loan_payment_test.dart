import 'package:bis_mobile/app/theme.dart';
import 'package:bis_mobile/core/models/models.dart';
import 'package:bis_mobile/features/account/data/account_providers.dart';
import 'package:bis_mobile/features/loans/data/loan_providers.dart';
import 'package:bis_mobile/features/loans/data/loan_repository.dart';
import 'package:bis_mobile/features/loans/presentation/loan_payment_sheet.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'test_http.dart';

class _PaymentSheetHost extends ConsumerStatefulWidget {
  const _PaymentSheetHost({
    required this.installment,
    this.installments,
    this.payoff = false,
  });

  final Installment? installment;
  final List<Installment>? installments;
  final bool payoff;

  @override
  ConsumerState<_PaymentSheetHost> createState() => _PaymentSheetHostState();
}

class _PaymentSheetHostState extends ConsumerState<_PaymentSheetHost> {
  PaymentResult? _lastResult;

  Future<void> _open() async {
    final result = await showLoanPaymentSheet(
      context,
      loanId: 42,
      installment: widget.payoff ? null : widget.installment,
      installments: widget.installments,
      payoff: widget.payoff,
    );
    if (result == null || !mounted) return;
    setState(() => _lastResult = result);
    await showPaymentSuccessDialog(context, result, payoff: widget.payoff);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            FilledButton(
              key: const Key('open-payment-sheet'),
              onPressed: _open,
              child: Text(widget.payoff ? 'Lunasi' : 'Bayar angsuran'),
            ),
            if (_lastResult != null) Text('Selesai ${_lastResult!.reference}'),
          ],
        ),
      ),
    );
  }
}

Future<void> _useTallSurface(WidgetTester tester) async {
  await tester.binding.setSurfaceSize(const Size(800, 1400));
  addTearDown(() => tester.binding.setSurfaceSize(null));
}

Future<void> _tapWhenVisible(WidgetTester tester, Finder finder) async {
  await tester.ensureVisible(finder);
  await tester.pumpAndSettle();
  await tester.tap(finder);
}

const String _otpChallengeId = '11111111-1111-1111-1111-111111111111';
const String _otpChallengeJson =
    '{"message":"Kode OTP telah dikirim ke email Anda.","data":{"challenge_id":"$_otpChallengeId","masked_email":"na***@example.com","expires_at":"2030-01-01T00:05:00Z","resend_after_seconds":0}}';

Future<void> _requestPaymentOtp(WidgetTester tester) async {
  await _tapWhenVisible(tester, find.byKey(const Key('payment-submit-button')));
  await tester.pumpAndSettle();
}

Future<void> _completePaymentOtp(
  WidgetTester tester, {
  String otp = '123456',
}) async {
  await _requestPaymentOtp(tester);
  final field = find.byKey(const Key('payment-otp-field'));
  await tester.ensureVisible(field);
  await tester.pumpAndSettle();
  await tester.enterText(field, otp);
  await _tapWhenVisible(tester, find.byKey(const Key('payment-submit-button')));
  await tester.pumpAndSettle();
}

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID');
  });

  test(
    'installment model distinguishes unpaid from paid and parses outstanding',
    () {
      final unpaid = Installment.fromJson(<String, dynamic>{
        'id': 7,
        'number': 1,
        'due_date': '2026-12-01',
        'amount': 110000,
        'remaining_amount': 100000,
        'total_outstanding': 105000,
        'penalty_outstanding': 5000,
        'is_overdue': true,
        'days_past_due': 12,
        'status': 'Belum Lunas',
      }, loanId: 42);

      expect(unpaid.isPaid, isFalse);
      expect(unpaid.isPayable, isTrue);
      expect(unpaid.loanId, 42);
      expect(unpaid.payableAmount, 105000);
      expect(unpaid.isOverdue, isTrue);
      expect(unpaid.hasOverdue, isTrue);
      expect(unpaid.daysPastDue, 12);

      final paid = Installment.fromJson(<String, dynamic>{
        'id': 9,
        'number': 3,
        'due_date': '2027-02-01',
        'amount': 110000,
        'status': 'Lunas',
      });
      expect(paid.isPaid, isTrue);
      expect(paid.isPayable, isFalse);
      expect(paid.payableAmount, 0);
    },
  );

  test('payment result and payoff quote parse defensively', () {
    final result = PaymentResult.fromJson(<String, dynamic>{
      'id': 91,
      'installment_number': 7,
      'installment_numbers': [1, 2],
      'amount': '100000.00',
      'principal_amount': 90000,
      'interest_amount': 10000,
      'penalty_amount': 0,
      'advance_amount': 5000,
      'paid_at': '2026-12-20T10:00:00Z',
      'reference': 'CHN-TEST',
      'status': 'Aktif',
    });
    expect(result.installmentNumber, 7);
    expect(result.installmentNumbers, <int>[1, 2]);
    expect(result.hasAdvance, isTrue);
    expect(result.reference, 'CHN-TEST');

    final quote = PayoffQuote.fromJson(<String, dynamic>{
      'loan_id': 42,
      'principal': 1000000,
      'accrued_interest': 15000,
      'penalty': 0,
      'total': 1015000,
    });
    expect(quote.total, 1015000);
  });

  test('loan repository requests OTP then submits payments and payoff', () async {
    final adapter = fakeAdapter((options) {
      if (options.path.endsWith('/payoff-quote')) {
        return jsonResponse(
          '{"message":"OK","data":{"loan_id":42,"principal":1000000,"accrued_interest":15000,"penalty":0,"total":1015000}}',
        );
      }
      if (options.path.endsWith('/payments/otp')) {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.path.endsWith('/payoff/otp')) {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.path.endsWith('/payments')) {
        return jsonResponse(
          '{"message":"Pembayaran berhasil.","data":{"id":91,"installment_number":7,"installment_numbers":[1,2],"amount":100000,"principal_amount":90000,"interest_amount":10000,"penalty_amount":0,"advance_amount":5000,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-PAY","status":"Aktif"}}',
          statusCode: 201,
        );
      }
      if (options.path.endsWith('/payoff')) {
        return jsonResponse(
          '{"message":"Pelunasan berhasil.","data":{"id":92,"amount":1015000,"principal_amount":1000000,"interest_amount":15000,"penalty_amount":0,"advance_amount":0,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-PAYOFF","status":"Lunas"}}',
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final repository = LoanRepository(await testApi(adapter));

    final quote = await repository.getPayoffQuote(42);
    expect(quote.total, 1015000);

    final paymentChallenge = await repository.requestPaymentOtp(
      loanId: 42,
      installmentIds: <int>[7, 8],
      amount: 100000,
      idempotencyKey: 'payment-otp-key',
    );
    expect(paymentChallenge.challengeId, _otpChallengeId);
    expect(paymentChallenge.maskedEmail, 'na***@example.com');

    final payment = await repository.payInstallment(
      loanId: 42,
      installmentIds: <int>[7, 8],
      amount: 100000,
      otpChallengeId: paymentChallenge.challengeId,
      otpCode: '123456',
      idempotencyKey: 'payment-key',
    );
    expect(payment.reference, 'CHN-PAY');
    expect(payment.installmentNumbers, <int>[1, 2]);

    final payoffChallenge = await repository.requestPayoffOtp(
      loanId: 42,
      idempotencyKey: 'payoff-otp-key',
    );
    expect(payoffChallenge.challengeId, _otpChallengeId);

    final payoff = await repository.payoffLoan(
      loanId: 42,
      otpChallengeId: payoffChallenge.challengeId,
      otpCode: '654321',
      idempotencyKey: 'payoff-key',
    );
    expect(payoff.reference, 'CHN-PAYOFF');

    final paymentOtpRequest = adapter.requests.firstWhere(
      (request) => request.path.endsWith('/payments/otp'),
    );
    expect(paymentOtpRequest.method, 'POST');
    expect(paymentOtpRequest.headers['Idempotency-Key'], 'payment-otp-key');
    expect(paymentOtpRequest.data['installment_ids'], <int>[7, 8]);
    expect(paymentOtpRequest.data['amount'], 100000);

    final paymentRequest = adapter.requests.firstWhere(
      (request) => request.path.endsWith('/payments'),
    );
    expect(paymentRequest.method, 'POST');
    expect(paymentRequest.headers['Idempotency-Key'], 'payment-key');
    expect(paymentRequest.data['installment_ids'], <int>[7, 8]);
    expect(paymentRequest.data.containsKey('installment_id'), isFalse);
    expect(paymentRequest.data['amount'], 100000);
    expect(paymentRequest.data['otp_challenge_id'], _otpChallengeId);
    expect(paymentRequest.data['otp_code'], '123456');

    final payoffOtpRequest = adapter.requests.firstWhere(
      (request) => request.path.endsWith('/payoff/otp'),
    );
    expect(payoffOtpRequest.method, 'POST');
    expect(payoffOtpRequest.headers['Idempotency-Key'], 'payoff-otp-key');

    final payoffRequest = adapter.requests.firstWhere(
      (request) => request.path.endsWith('/payoff'),
    );
    expect(payoffRequest.method, 'POST');
    expect(payoffRequest.headers['Idempotency-Key'], 'payoff-key');
    expect(payoffRequest.data['otp_challenge_id'], _otpChallengeId);
    expect(payoffRequest.data['otp_code'], '654321');
  });

  testWidgets('customer can pay an installment from the mobile sheet', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter((options) {
      if (options.method == 'POST' &&
          options.path == '/loans/42/payments/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.method == 'POST' && options.path == '/loans/42/payments') {
        return jsonResponse(
          '{"message":"Pembayaran berhasil.","data":{"id":91,"installment_number":7,"installment_numbers":[1],"amount":100000,"principal_amount":90000,"interest_amount":10000,"penalty_amount":0,"advance_amount":5000,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-TEST-123","status":"Aktif"}}',
          statusCode: 201,
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2026-12-01',
      'amount': 110000,
      'remaining_amount': 100000,
      'total_outstanding': 100000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 250000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    expect(find.text('Bayar Angsuran'), findsOneWidget);
    expect(find.text('Rp 250.000'), findsOneWidget);

    await tester.enterText(
      find.byKey(const Key('payment-amount-field')),
      '50000',
    );
    await tester.pump();
    expect(
      find.textContaining('Minimal pembayaran angsuran adalah Rp 100.000'),
      findsOneWidget,
    );
    expect(find.textContaining('Pembayaran sebagian'), findsNothing);

    await tester.enterText(
      find.byKey(const Key('payment-amount-field')),
      '150000',
    );
    await tester.pump();
    expect(find.textContaining('saldo di muka'), findsOneWidget);

    await tester.tap(find.byKey(const Key('payment-fill-full-button')));
    await tester.pump();

    await _completePaymentOtp(tester, otp: '654321');

    final otpRequest = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payments/otp',
    );
    expect(otpRequest.method, 'POST');
    expect(otpRequest.data['amount'], 100000);
    expect(otpRequest.data['installment_ids'], <int>[7]);
    expect(otpRequest.headers['Idempotency-Key'], isA<String>());

    final post = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payments',
    );
    expect(post.method, 'POST');
    expect(post.data['amount'], 100000);
    expect(post.data['installment_ids'], <int>[7]);
    expect(post.data.containsKey('installment_id'), isFalse);
    expect(post.data['otp_challenge_id'], _otpChallengeId);
    expect(post.data['otp_code'], '654321');
    expect(post.headers['Idempotency-Key'], isA<String>());
    expect(
      post.headers['Idempotency-Key'],
      isNot(otpRequest.headers['Idempotency-Key']),
    );

    expect(find.text('Pembayaran berhasil'), findsOneWidget);
    expect(find.text('CHN-TEST-123'), findsOneWidget);
    expect(find.text('Angsuran dibayar'), findsOneWidget);
    expect(find.text('ke-1'), findsOneWidget);
    expect(find.text('Saldo di muka'), findsOneWidget);
    expect(find.text('Rp 5.000'), findsOneWidget);
  });

  testWidgets('payment sheet requests an OTP before confirming payment', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter((options) {
      if (options.method == 'POST' &&
          options.path == '/loans/42/payments/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2026-12-01',
      'amount': 100000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 250000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    expect(find.text('Kirim Kode OTP'), findsOneWidget);
    expect(find.byKey(const Key('payment-otp-field')), findsNothing);

    await _requestPaymentOtp(tester);

    expect(find.byKey(const Key('payment-otp-field')), findsOneWidget);
    expect(find.textContaining('na***@example.com'), findsOneWidget);
    expect(find.text('Konfirmasi & Bayar'), findsOneWidget);
    expect(
      adapter.requests.where((request) => request.path == '/loans/42/payments'),
      isEmpty,
    );
  });

  testWidgets('payment sheet shows api errors and rotates failed attempt key', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter((options) {
      if (options.path == '/loans/42/payments/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.path == '/loans/42/payments') {
        return jsonResponse(
          '{"message":"Kode OTP tidak valid atau sudah kedaluwarsa.","errors":{"otp_code":["Kode OTP tidak valid atau sudah kedaluwarsa."]}}',
          statusCode: 422,
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2026-12-01',
      'amount': 100000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 250000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    await _requestPaymentOtp(tester);
    await tester.enterText(
      find.byKey(const Key('payment-otp-field')),
      '000000',
    );
    await _tapWhenVisible(
      tester,
      find.byKey(const Key('payment-submit-button')),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('Kode OTP tidak valid atau sudah kedaluwarsa.'),
      findsWidgets,
    );
    expect(find.text('Bayar Angsuran'), findsOneWidget);
    final firstKey = adapter.requests
        .firstWhere((request) => request.path == '/loans/42/payments')
        .headers['Idempotency-Key'];

    await tester.enterText(
      find.byKey(const Key('payment-otp-field')),
      '111111',
    );
    await _tapWhenVisible(
      tester,
      find.byKey(const Key('payment-submit-button')),
    );
    await tester.pumpAndSettle();

    final payments = adapter.requests
        .where((request) => request.path == '/loans/42/payments')
        .toList();
    expect(payments, hasLength(2));
    expect(payments.last.headers['Idempotency-Key'], isNot(firstKey));
  });

  testWidgets('payment sheet requests a new OTP after a core rejection', (
    tester,
  ) async {
    await _useTallSurface(tester);
    var paymentCalls = 0;
    final adapter = fakeAdapter((options) {
      if (options.method == 'POST' &&
          options.path == '/loans/42/payments/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.method == 'POST' && options.path == '/loans/42/payments') {
        paymentCalls++;
        if (paymentCalls == 1) {
          return jsonResponse(
            '{"message":"Saldo rekening nasabah tidak mencukupi."}',
            statusCode: 422,
          );
        }
        return jsonResponse(
          '{"message":"Pembayaran berhasil.","data":{"id":91,"installment_numbers":[1],"amount":100000,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-RETRY-123","status":"Aktif"}}',
          statusCode: 201,
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2026-12-01',
      'amount': 110000,
      'remaining_amount': 100000,
      'total_outstanding': 100000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 250000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    await _completePaymentOtp(tester, otp: '123456');

    expect(
      find.text('Saldo rekening nasabah tidak mencukupi.'),
      findsOneWidget,
    );
    expect(find.byKey(const Key('payment-otp-field')), findsNothing);
    expect(find.text('Kirim Kode OTP'), findsOneWidget);

    final firstPayment = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payments',
    );

    await _requestPaymentOtp(tester);
    expect(find.byKey(const Key('payment-otp-field')), findsOneWidget);

    await tester.enterText(
      find.byKey(const Key('payment-otp-field')),
      '654321',
    );
    await _tapWhenVisible(
      tester,
      find.byKey(const Key('payment-submit-button')),
    );
    await tester.pumpAndSettle();

    final payments = adapter.requests
        .where((request) => request.path == '/loans/42/payments')
        .toList();
    expect(payments, hasLength(2));
    expect(
      payments.last.headers['Idempotency-Key'],
      isNot(firstPayment.headers['Idempotency-Key']),
    );
    expect(
      adapter.requests.where(
        (request) => request.path == '/loans/42/payments/otp',
      ),
      hasLength(2),
    );
    expect(find.text('CHN-RETRY-123'), findsOneWidget);
  });

  testWidgets('customer can request and submit a full payoff from mobile', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter((options) {
      if (options.method == 'GET' && options.path == '/loans/42/payoff-quote') {
        return jsonResponse(
          '{"message":"OK","data":{"loan_id":42,"as_of":"2026-12-30","principal":950000,"accrued_interest":50000,"penalty":0,"total":1000000,"advance_balance":0}}',
        );
      }
      if (options.method == 'POST' && options.path == '/loans/42/payoff/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.method == 'POST' && options.path == '/loans/42/payoff') {
        return jsonResponse(
          '{"message":"Pelunasan berhasil.","data":{"id":92,"amount":1000000,"principal_amount":950000,"interest_amount":50000,"penalty_amount":0,"advance_amount":0,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-PAYOFF-999","status":"Lunas"}}',
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 2000000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: const _PaymentSheetHost(installment: null, payoff: true),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    expect(find.text('Lunasi Pinjaman'), findsOneWidget);
    expect(find.text('Total pelunasan'), findsOneWidget);
    expect(find.text('Rp 1.000.000'), findsOneWidget);

    await _completePaymentOtp(tester, otp: '654321');

    final otpRequest = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payoff/otp',
    );
    expect(otpRequest.method, 'POST');
    expect(otpRequest.headers['Idempotency-Key'], isA<String>());

    final post = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payoff',
    );
    expect(post.method, 'POST');
    expect(post.data['otp_challenge_id'], _otpChallengeId);
    expect(post.data['otp_code'], '654321');
    expect(post.headers['Idempotency-Key'], isA<String>());

    expect(find.text('Pelunasan berhasil'), findsOneWidget);
    expect(find.text('CHN-PAYOFF-999'), findsOneWidget);
  });

  testWidgets(
    'customer can select oldest installments and pay several together',
    (tester) async {
      await _useTallSurface(tester);
      final adapter = fakeAdapter((options) {
        if (options.method == 'POST' &&
            options.path == '/loans/42/payments/otp') {
          return jsonResponse(_otpChallengeJson);
        }
        if (options.method == 'POST' && options.path == '/loans/42/payments') {
          return jsonResponse(
            '{"message":"Pembayaran berhasil.","data":{"id":91,"installment_numbers":[1,2],"amount":210000,"principal_amount":190000,"interest_amount":20000,"penalty_amount":1500,"advance_amount":0,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-MULTI-123","status":"Aktif"}}',
            statusCode: 201,
          );
        }
        return jsonResponse('{"message":"Not found"}', statusCode: 404);
      });
      final api = await testApi(adapter);
      final first = Installment.fromJson(<String, dynamic>{
        'id': 7,
        'number': 1,
        'due_date': '2026-12-01',
        'amount': 110000,
        'remaining_amount': 100000,
        'total_outstanding': 100000,
        'penalty_outstanding': 1500,
        'is_overdue': true,
        'days_past_due': 12,
        'status': 'Belum Lunas',
      }, loanId: 42);
      final second = Installment.fromJson(<String, dynamic>{
        'id': 8,
        'number': 2,
        'due_date': '2027-01-01',
        'amount': 110000,
        'remaining_amount': 110000,
        'total_outstanding': 110000,
        'status': 'Belum Lunas',
      }, loanId: 42);
      final paid = Installment.fromJson(<String, dynamic>{
        'id': 9,
        'number': 3,
        'due_date': '2027-02-01',
        'amount': 110000,
        'status': 'Lunas',
      }, loanId: 42);

      await tester.pumpWidget(
        ProviderScope(
          overrides: <Override>[
            loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
            accountProvider.overrideWith(
              (ref) async => CustomerAccount.fromJson(<String, dynamic>{
                'bank_name': 'Bank Mitra',
                'account_number': '880800000001',
                'account_holder_name': 'Nasabah Demo',
                'balance': 500000,
              }),
            ),
          ],
          child: MaterialApp(
            theme: AppTheme.light,
            home: _PaymentSheetHost(
              installment: second,
              installments: <Installment>[second, paid, first],
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('open-payment-sheet')));
      await tester.pumpAndSettle();

      String amountText() => tester
          .widget<TextFormField>(find.byKey(const Key('payment-amount-field')))
          .controller!
          .text;

      expect(find.textContaining('sampai ke-2'), findsWidgets);
      expect(find.textContaining('Terlambat 12 hari'), findsWidgets);
      expect(find.textContaining('Denda Rp 1.500'), findsWidgets);
      expect(amountText(), '210000');

      await tester.tap(
        find.byKey(const Key('payment-installment-count-field')),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('1 angsuran').last);
      await tester.pumpAndSettle();
      expect(amountText(), '100000');

      await tester.tap(
        find.byKey(const Key('payment-installment-count-field')),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('2 angsuran').last);
      await tester.pumpAndSettle();
      expect(amountText(), '210000');

      await _completePaymentOtp(tester, otp: '654321');

      final post = adapter.requests.firstWhere(
        (request) => request.path == '/loans/42/payments',
      );
      expect(post.data['amount'], 210000);
      expect(post.data['installment_ids'], <int>[7, 8]);
      expect(post.data.containsKey('installment_id'), isFalse);
      expect(find.text('Pembayaran berhasil'), findsOneWidget);
      expect(find.text('ke-1, ke-2'), findsOneWidget);
    },
  );

  testWidgets('payment sheet rejects an amount below the minimum', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter(
      (_) => jsonResponse('{"message":"Not found"}', statusCode: 404),
    );
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2026-12-01',
      'amount': 150000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 500000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('payment-amount-field')),
      '99999',
    );
    final submitButton = tester.widget<FilledButton>(
      find.byKey(const Key('payment-submit-button')),
    );
    submitButton.onPressed?.call();
    await tester.pumpAndSettle();

    expect(
      find.textContaining(
        'Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.',
      ),
      findsWidgets,
    );
    expect(
      adapter.requests.where(
        (request) =>
            request.path == '/loans/42/payments' ||
            request.path == '/loans/42/payments/otp',
      ),
      isEmpty,
    );
    expect(find.text('Bayar Angsuran'), findsOneWidget);
  });

  testWidgets('payment sheet allows settling a full bill under Rp 100.000', (
    tester,
  ) async {
    await _useTallSurface(tester);
    final adapter = fakeAdapter((options) {
      if (options.method == 'POST' &&
          options.path == '/loans/42/payments/otp') {
        return jsonResponse(_otpChallengeJson);
      }
      if (options.method == 'POST' && options.path == '/loans/42/payments') {
        return jsonResponse(
          '{"message":"Pembayaran berhasil.","data":{"id":91,"installment_numbers":[1],"amount":80000,"principal_amount":70000,"interest_amount":10000,"penalty_amount":0,"advance_amount":0,"paid_at":"2026-12-20T10:00:00Z","reference":"CHN-SMALL-123","status":"Aktif"}}',
          statusCode: 201,
        );
      }
      return jsonResponse('{"message":"Not found"}', statusCode: 404);
    });
    final api = await testApi(adapter);
    final installment = Installment.fromJson(<String, dynamic>{
      'id': 7,
      'number': 1,
      'due_date': '2027-01-01',
      'amount': 80000,
      'total_outstanding': 80000,
      'status': 'Belum Lunas',
    }, loanId: 42);

    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          loanRepositoryProvider.overrideWithValue(LoanRepository(api)),
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 500000,
            }),
          ),
        ],
        child: MaterialApp(
          theme: AppTheme.light,
          home: _PaymentSheetHost(installment: installment),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('open-payment-sheet')));
    await tester.pumpAndSettle();
    await _completePaymentOtp(tester, otp: '654321');

    final post = adapter.requests.firstWhere(
      (request) => request.path == '/loans/42/payments',
    );
    expect(post.data['amount'], 80000);
    expect(post.data['installment_ids'], <int>[7]);
    expect(post.data['otp_challenge_id'], _otpChallengeId);
    expect(find.text('Pembayaran berhasil'), findsOneWidget);
  });
}

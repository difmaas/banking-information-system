import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../app/theme.dart';
import '../../../core/error/api_exception.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/utils/idempotency.dart';
import '../../../shared/widgets/ui.dart';
import '../../account/data/account_providers.dart';
import '../data/loan_providers.dart';

/// Opens the bottom sheet for an installment payment or full payoff.
Future<PaymentResult?> showLoanPaymentSheet(
  BuildContext context, {
  required int loanId,
  Installment? installment,
  List<Installment>? installments,
  bool payoff = false,
}) {
  return showModalBottomSheet<PaymentResult>(
    context: context,
    isScrollControlled: true,
    isDismissible: false,
    enableDrag: false,
    useSafeArea: true,
    backgroundColor: Colors.transparent,
    builder: (sheetContext) => Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.viewInsetsOf(sheetContext).bottom,
      ),
      child: _LoanPaymentSheet(
        loanId: loanId,
        installment: installment,
        installments: installments,
        payoff: payoff,
      ),
    ),
  );
}

/// Shows a receipt-style confirmation after a successful payment or payoff.
Future<void> showPaymentSuccessDialog(
  BuildContext context,
  PaymentResult result, {
  required bool payoff,
}) {
  return showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (dialogContext) {
      return Dialog(
        backgroundColor: Colors.transparent,
        insetPadding: const EdgeInsets.all(20),
        child: Container(
          decoration: AppTheme.cardDecoration(
            radius: AppTheme.radiusXl,
            borderWidth: 1.5,
          ),
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 56,
                  height: 56,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: AppTheme.lime,
                    border: Border.all(color: AppTheme.ink, width: 1.5),
                  ),
                  alignment: Alignment.center,
                  child: const Icon(
                    Icons.check_rounded,
                    size: 28,
                    color: AppTheme.ink,
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                payoff ? 'Pelunasan berhasil' : 'Pembayaran berhasil',
                textAlign: TextAlign.center,
                style: AppTheme.typeHeadline.copyWith(fontSize: 21),
              ),
              const SizedBox(height: 6),
              Text(
                payoff
                    ? 'Seluruh kewajiban pinjaman telah dilunasi.'
                    : 'Pembayaran angsuran telah dicatat.',
                textAlign: TextAlign.center,
                style: AppTheme.typeBody,
              ),
              const SizedBox(height: 18),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 10,
                ),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceAlt,
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                  border: Border.all(color: AppTheme.ink, width: 1.1),
                ),
                child: Column(
                  children: [
                    InfoRow('Nominal', Formatters.currency(result.amount)),
                    if (result.installmentNumbers.isNotEmpty)
                      InfoRow(
                        'Angsuran dibayar',
                        result.installmentNumbers
                            .map((number) => 'ke-$number')
                            .join(', '),
                      )
                    else if (result.installmentNumber != null)
                      InfoRow(
                        'Angsuran dibayar',
                        'ke-${result.installmentNumber}',
                      ),
                    InfoRow('Referensi', result.reference),
                    if (result.status.isNotEmpty)
                      InfoRow('Status', result.status),
                    if (result.hasAdvance)
                      InfoRow(
                        'Saldo di muka',
                        Formatters.currency(result.advanceAmount),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              FilledButton(
                onPressed: () => Navigator.of(dialogContext).pop(),
                child: const Text('Selesai'),
              ),
            ],
          ),
        ),
      );
    },
  );
}

class _LoanPaymentSheet extends ConsumerStatefulWidget {
  const _LoanPaymentSheet({
    required this.loanId,
    required this.payoff,
    this.installment,
    this.installments,
  });

  final int loanId;
  final Installment? installment;
  final List<Installment>? installments;
  final bool payoff;

  @override
  ConsumerState<_LoanPaymentSheet> createState() => _LoanPaymentSheetState();
}

class _LoanPaymentSheetState extends ConsumerState<_LoanPaymentSheet> {
  static const _minimumPayment = 100000.0;
  static const _minimumMessage =
      'Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.';

  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _amountController;
  final _otpController = TextEditingController();
  late int _installmentCount;
  bool _submitting = false;
  bool _requestingOtp = false;
  OtpChallenge? _challenge;
  late String _idempotencyKey;
  String? _errorMessage;

  bool get _busy => _submitting || _requestingOtp;

  @override
  void initState() {
    super.initState();
    _installmentCount = _initialInstallmentCount();
    final initial = widget.payoff ? 0.0 : _outstanding;
    _amountController = TextEditingController(text: _plainAmount(initial));
    _idempotencyKey = newIdempotencyKey(widget.payoff ? 'payoff' : 'payment');
  }

  @override
  void dispose() {
    _amountController.dispose();
    _otpController.dispose();
    super.dispose();
  }

  String _plainAmount(double value) {
    if (value <= 0) return '';
    if (value == value.roundToDouble()) return value.toStringAsFixed(0);
    return value.toStringAsFixed(2);
  }

  List<Installment> get _payableInstallments {
    final source =
        widget.installments ??
        (widget.installment == null
            ? const <Installment>[]
            : <Installment>[widget.installment!]);
    final payable = source
        .where(
          (item) =>
              item.isPayable &&
              (item.loanId <= 0 || item.loanId == widget.loanId),
        )
        .toList();
    if (payable.isEmpty && widget.installment?.isPayable == true) {
      payable.add(widget.installment!);
    }
    payable.sort((a, b) => a.number.compareTo(b.number));
    return payable;
  }

  int _initialInstallmentCount() {
    final payable = _payableInstallments;
    final selected = widget.installment;
    if (widget.payoff || selected == null || payable.isEmpty) return 1;
    final index = payable.indexWhere((item) => item.id == selected.id);
    return index < 0 ? 1 : index + 1;
  }

  int _normalizedCount(int value) {
    final maxCount = _payableInstallments.length;
    if (maxCount <= 0) return 1;
    if (value < 1) return 1;
    if (value > maxCount) return maxCount;
    return value;
  }

  List<Installment> get _selectedInstallments {
    final payable = _payableInstallments;
    if (payable.isEmpty) return const <Installment>[];
    final count = _normalizedCount(_installmentCount);
    return payable.take(count).toList();
  }

  double get _outstanding => _selectedInstallments.fold<double>(
    0,
    (sum, item) => sum + item.payableAmount,
  );

  int get _selectedOverdueDays => _selectedInstallments.fold<int>(
    0,
    (max, item) => item.daysPastDue > max ? item.daysPastDue : max,
  );

  double get _selectedPenalty => _selectedInstallments.fold<double>(
    0,
    (sum, item) => sum + item.penaltyOutstanding,
  );

  bool get _selectedHasOverdue =>
      _selectedInstallments.any((item) => item.hasOverdue);

  String _selectedRangeLabel(List<Installment> items) {
    if (items.isEmpty) return 'Angsuran';
    if (items.length == 1) return 'Angsuran ke-${items.first.number}';
    return 'Angsuran ke-${items.first.number} sampai ke-${items.last.number}';
  }

  double get _enteredAmount =>
      double.tryParse(_amountController.text.trim()) ?? 0;

  bool _meetsMinimum(double amount) {
    if (amount + 0.001 >= _minimumPayment) return true;
    return _outstanding > 0 &&
        _outstanding < _minimumPayment &&
        amount + 0.001 >= _outstanding;
  }

  bool get _belowMinimum =>
      !widget.payoff && _enteredAmount > 0 && !_meetsMinimum(_enteredAmount);

  bool get _isPartial =>
      !widget.payoff &&
      _enteredAmount > 0 &&
      !_belowMinimum &&
      _enteredAmount + 0.01 < _outstanding;

  bool get _isOverpayment =>
      !widget.payoff &&
      _outstanding > 0 &&
      _enteredAmount > _outstanding + 0.01;

  void _onInstallmentCountChanged(int? value) {
    if (value == null || _submitting || widget.payoff) return;
    _installmentCount = _normalizedCount(value);
    _amountController.text = _plainAmount(_outstanding);
    _idempotencyKey = newIdempotencyKey('payment');
    _otpController.clear();
    setState(() {
      _challenge = null;
      _errorMessage = null;
    });
  }

  void _onAmountChanged(String _) {
    _idempotencyKey = newIdempotencyKey('payment');
    _otpController.clear();
    setState(() {
      _challenge = null;
      _errorMessage = null;
    });
  }

  void _fillFullAmount() {
    if (widget.payoff || _busy) return;
    _amountController.text = _plainAmount(_outstanding);
    _idempotencyKey = newIdempotencyKey('payment');
    _otpController.clear();
    setState(() {
      _challenge = null;
      _errorMessage = null;
    });
  }

  _PaymentIntent? _validatedIntent() {
    if (!_formKey.currentState!.validate()) return null;

    if (widget.payoff) {
      final quote = ref.read(payoffQuoteProvider(widget.loanId)).value;
      if (quote == null || quote.total <= 0) {
        setState(() {
          _errorMessage = 'Perhitungan pelunasan belum tersedia.';
        });
        return null;
      }
      return _PaymentIntent(amount: quote.total);
    }

    final amount = double.tryParse(_amountController.text.trim());
    if (amount == null || amount <= 0) {
      setState(() {
        _errorMessage = 'Nominal pembayaran harus lebih dari nol.';
      });
      return null;
    }
    if (!_meetsMinimum(amount)) {
      setState(() {
        _errorMessage = _minimumMessage;
      });
      return null;
    }

    final selectedIds = _selectedInstallments
        .map((item) => item.id)
        .where((id) => id > 0)
        .toList();
    if (selectedIds.isEmpty && (widget.installment?.id ?? 0) > 0) {
      selectedIds.add(widget.installment!.id);
    }

    return _PaymentIntent(
      amount: amount,
      installmentIds: selectedIds.isEmpty ? null : selectedIds,
    );
  }

  Future<void> _requestOtp() async {
    if (_busy) return;
    FocusScope.of(context).unfocus();
    setState(() => _errorMessage = null);

    final intent = _validatedIntent();
    if (intent == null) return;

    setState(() => _requestingOtp = true);

    try {
      final repository = ref.read(loanRepositoryProvider);
      final challenge = widget.payoff
          ? await repository.requestPayoffOtp(
              loanId: widget.loanId,
              idempotencyKey: newIdempotencyKey('payoff-otp'),
            )
          : await repository.requestPaymentOtp(
              loanId: widget.loanId,
              installmentIds: intent.installmentIds,
              amount: intent.amount,
              idempotencyKey: newIdempotencyKey('payment-otp'),
            );

      if (!mounted) return;
      setState(() {
        _challenge = challenge;
        _otpController.clear();
        _errorMessage = null;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _errorMessage = error.firstError);
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Gagal mengirim kode OTP. Silakan coba lagi.';
      });
    } finally {
      if (mounted) setState(() => _requestingOtp = false);
    }
  }

  Future<void> _submit() async {
    if (_busy) return;
    FocusScope.of(context).unfocus();

    final challenge = _challenge;
    if (challenge == null) {
      await _requestOtp();
      return;
    }

    setState(() => _errorMessage = null);

    final code = _otpController.text.trim();
    if (!RegExp(r'^\d{6}$').hasMatch(code)) {
      setState(() => _errorMessage = 'Kode OTP harus 6 digit angka.');
      return;
    }

    final intent = _validatedIntent();
    if (intent == null) return;

    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    try {
      final repository = ref.read(loanRepositoryProvider);
      final result = widget.payoff
          ? await repository.payoffLoan(
              loanId: widget.loanId,
              otpChallengeId: challenge.challengeId,
              otpCode: code,
              idempotencyKey: _idempotencyKey,
            )
          : await repository.payInstallment(
              loanId: widget.loanId,
              installmentIds: intent.installmentIds,
              amount: intent.amount,
              otpChallengeId: challenge.challengeId,
              otpCode: code,
              idempotencyKey: _idempotencyKey,
            );

      if (!mounted) return;
      _otpController.clear();
      ref.invalidate(accountProvider);
      ref.invalidate(loansProvider);
      ref.invalidate(loanDetailProvider(widget.loanId));
      ref.invalidate(installmentsProvider(widget.loanId));
      ref.invalidate(paymentsProvider(widget.loanId));
      ref.invalidate(allInstallmentsProvider);
      ref.invalidate(allPaymentsProvider);
      ref.invalidate(nextInstallmentProvider);
      ref.invalidate(payoffQuoteProvider(widget.loanId));
      Navigator.of(context).pop(result);
    } on ApiException catch (error) {
      if (!mounted) return;
      final statusCode = error.statusCode;
      final otpRejected = error.fieldErrors.containsKey('otp_code');
      setState(() {
        _otpController.clear();
        _errorMessage = error.firstError;
        if (statusCode != null && !otpRejected) {
          _challenge = null;
        }
        if (statusCode == null || statusCode >= 500) {
          // Keep the key so retrying the same request stays idempotent.
        } else {
          _idempotencyKey = newIdempotencyKey(
            widget.payoff ? 'payoff' : 'payment',
          );
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _otpController.clear();
        _errorMessage = 'Pembayaran gagal diproses. Silakan coba lagi.';
      });
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final accountAsync = ref.watch(accountProvider);
    final quoteAsync = widget.payoff
        ? ref.watch(payoffQuoteProvider(widget.loanId))
        : null;

    return PopScope(
      canPop: !_busy,
      child: Container(
        decoration: BoxDecoration(
          color: AppTheme.surface,
          borderRadius: const BorderRadius.vertical(
            top: Radius.circular(AppTheme.radiusXl),
          ),
          border: Border.all(color: AppTheme.ink, width: 1.5),
        ),
        child: SafeArea(
          top: false,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxHeight: MediaQuery.sizeOf(context).height * 0.88,
            ),
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 10, 20, 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: Container(
                      width: 38,
                      height: 4,
                      decoration: BoxDecoration(
                        color: AppTheme.ink,
                        borderRadius: BorderRadius.circular(
                          AppTheme.radiusPill,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  _SheetHeader(
                    payoff: widget.payoff,
                    selectedInstallments: _selectedInstallments,
                    submitting: _busy,
                    onClose: () => Navigator.of(context).pop(),
                  ),
                  const SizedBox(height: 16),
                  if (quoteAsync != null)
                    quoteAsync.when(
                      loading: () => const _SheetLoading(
                        message: 'Menghitung kewajiban pelunasan...',
                      ),
                      error: (error, _) => _QuoteError(
                        message: error is ApiException
                            ? error.message
                            : 'Perhitungan pelunasan belum dapat dimuat.',
                        onRetry: () =>
                            ref.invalidate(payoffQuoteProvider(widget.loanId)),
                      ),
                      data: (quote) =>
                          _buildForm(accountAsync: accountAsync, quote: quote),
                    )
                  else
                    _buildForm(accountAsync: accountAsync, quote: null),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildForm({
    required AsyncValue<CustomerAccount> accountAsync,
    required PayoffQuote? quote,
  }) {
    final account = accountAsync.value;
    final accountInsufficient =
        widget.payoff &&
        quote != null &&
        account != null &&
        account.balance + 0.01 < quote.total;
    final submitBlocked = _busy;

    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (!widget.payoff)
            _InstallmentSummary(
              installments: _selectedInstallments,
              overdueDays: _selectedOverdueDays,
              penaltyTotal: _selectedPenalty,
            ),
          if (widget.payoff && quote != null) ...[
            _PayoffSummary(quote: quote),
            const SizedBox(height: 14),
          ],
          _AccountBalanceCard(accountAsync: accountAsync),
          const SizedBox(height: 14),
          if (!widget.payoff) ...[
            if (_payableInstallments.length > 1) ...[
              DropdownButtonFormField<int>(
                key: const Key('payment-installment-count-field'),
                initialValue: _installmentCount,
                isExpanded: true,
                decoration: const InputDecoration(
                  labelText: 'Bayar berapa angsuran?',
                  prefixIcon: Icon(Icons.view_list_outlined, size: 20),
                ),
                items: <DropdownMenuItem<int>>[
                  for (var i = 1; i <= _payableInstallments.length; i++)
                    DropdownMenuItem<int>(value: i, child: Text('$i angsuran')),
                ],
                onChanged: _busy ? null : _onInstallmentCountChanged,
              ),
              const SizedBox(height: 6),
              Text(
                'Pembayaran selalu dimulai dari angsuran tertua. '
                '${_selectedRangeLabel(_selectedInstallments)} dipilih dengan total ${Formatters.currency(_outstanding)}.',
                style: AppTheme.typeCaption,
              ),
              const SizedBox(height: 14),
            ],
            if (_selectedHasOverdue) ...[
              _NoticeBox(
                background: AppTheme.warningTint,
                tone: AppTheme.warning,
                icon: Icons.warning_amber_rounded,
                text: _selectedOverdueDays > 0
                    ? 'Terdapat tunggakan hingga $_selectedOverdueDays hari. Pembayaran dialokasikan ke denda, bunga, lalu pokok dari angsuran tertua.'
                    : 'Terdapat angsuran yang telah jatuh tempo. Pembayaran dialokasikan ke denda, bunga, lalu pokok dari angsuran tertua.',
              ),
              if (_selectedPenalty > 0) ...[
                const SizedBox(height: 8),
                _NoticeBox(
                  background: AppTheme.warningTint,
                  tone: AppTheme.warning,
                  icon: Icons.receipt_long_outlined,
                  text:
                      'Total denda terpilih ${Formatters.currency(_selectedPenalty)}.',
                ),
              ],
              const SizedBox(height: 14),
            ],
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Nominal pembayaran',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.ink,
                    ),
                  ),
                ),
                TextButton(
                  key: const Key('payment-fill-full-button'),
                  onPressed: _busy ? null : _fillFullAmount,
                  style: TextButton.styleFrom(
                    minimumSize: const Size(0, 32),
                    padding: const EdgeInsets.symmetric(horizontal: 4),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    textStyle: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      decoration: TextDecoration.underline,
                    ),
                  ),
                  child: const Text('Isi tagihan penuh'),
                ),
              ],
            ),
            const SizedBox(height: 5),
            TextFormField(
              key: const Key('payment-amount-field'),
              controller: _amountController,
              enabled: !_busy,
              keyboardType: const TextInputType.numberWithOptions(
                decimal: true,
              ),
              inputFormatters: <TextInputFormatter>[
                FilteringTextInputFormatter.allow(RegExp(r'[0-9.]')),
              ],
              onChanged: _onAmountChanged,
              decoration: const InputDecoration(
                prefixText: 'Rp ',
                hintText: '0',
              ),
              validator: (value) {
                final raw = value?.trim() ?? '';
                if (raw.isEmpty) return 'Nominal pembayaran wajib diisi.';
                final amount = double.tryParse(raw);
                if (amount == null) return 'Nominal pembayaran tidak valid.';
                if (amount <= 0) {
                  return 'Nominal pembayaran harus lebih dari nol.';
                }
                if (amount > 999999999999) {
                  return 'Nominal pembayaran terlalu besar.';
                }
                if (!_meetsMinimum(amount)) {
                  return _minimumMessage;
                }
                return null;
              },
            ),
            const SizedBox(height: 8),
            Text(
              'Minimal Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000. '
              'Tagihan penuh ${_selectedRangeLabel(_selectedInstallments)} ${Formatters.currency(_outstanding)}. '
              'Anda dapat mengubah nominal untuk pembayaran sebagian atau lebih besar untuk pembayaran di muka.',
              style: AppTheme.typeCaption,
            ),
            if (_belowMinimum) ...[
              const SizedBox(height: 10),
              const _NoticeBox(
                background: AppTheme.dangerTint,
                tone: AppTheme.danger,
                icon: Icons.error_outline_rounded,
                text: _minimumMessage,
              ),
            ] else if (_isPartial) ...[
              const SizedBox(height: 10),
              const _NoticeBox(
                background: AppTheme.skyTint,
                tone: AppTheme.info,
                icon: Icons.info_outline_rounded,
                text:
                    'Pembayaran sebagian akan dialokasikan ke denda, bunga, lalu pokok sesuai urutan angsuran.',
              ),
            ] else if (_isOverpayment) ...[
              const SizedBox(height: 10),
              const _NoticeBox(
                background: AppTheme.limeTint,
                tone: AppTheme.ink,
                icon: Icons.savings_outlined,
                text:
                    'Kelebihan pembayaran akan dicatat sebagai saldo di muka pinjaman.',
              ),
            ],
            const SizedBox(height: 16),
          ],
          if (accountInsufficient) ...[
            const _NoticeBox(
              background: AppTheme.warningTint,
              tone: AppTheme.warning,
              icon: Icons.warning_amber_rounded,
              text: 'Saldo rekening belum mencukupi untuk pelunasan ini.',
            ),
            const SizedBox(height: 14),
          ],
          if (_challenge == null) ...[
            const _NoticeBox(
              background: AppTheme.skyTint,
              tone: AppTheme.info,
              icon: Icons.mark_email_unread_outlined,
              text:
                  'Kode OTP akan dikirim ke email terdaftar untuk mengonfirmasi transaksi ini.',
            ),
            const SizedBox(height: 16),
          ] else ...[
            _NoticeBox(
              background: AppTheme.limeTint,
              tone: AppTheme.ink,
              icon: Icons.mark_email_read_outlined,
              text:
                  'Kode OTP dikirim ke ${_challenge!.maskedEmail}. Kode berlaku selama 5 menit dan hanya dapat digunakan satu kali.',
            ),
            const SizedBox(height: 14),
            const Text(
              'Kode OTP',
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w800,
                color: AppTheme.ink,
              ),
            ),
            const SizedBox(height: 6),
            TextFormField(
              key: const Key('payment-otp-field'),
              controller: _otpController,
              enabled: !_busy,
              keyboardType: TextInputType.number,
              textInputAction: TextInputAction.done,
              textAlign: TextAlign.center,
              maxLength: 6,
              autofillHints: const [AutofillHints.oneTimeCode],
              inputFormatters: <TextInputFormatter>[
                FilteringTextInputFormatter.digitsOnly,
              ],
              onFieldSubmitted: (_) {
                if (!submitBlocked) _submit();
              },
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                letterSpacing: 8,
              ),
              decoration: const InputDecoration(
                hintText: '••••••',
                counterText: '',
              ),
              validator: (value) {
                final code = value?.trim() ?? '';
                if (code.isEmpty) return 'Kode OTP wajib diisi.';
                if (!RegExp(r'^\d{6}$').hasMatch(code)) {
                  return 'Kode OTP harus 6 digit angka.';
                }
                return null;
              },
            ),
            const SizedBox(height: 2),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                key: const Key('payment-resend-otp-button'),
                onPressed: _busy ? null : _requestOtp,
                style: TextButton.styleFrom(
                  minimumSize: const Size(0, 32),
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  textStyle: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                    decoration: TextDecoration.underline,
                  ),
                ),
                child: const Text('Kirim ulang kode OTP'),
              ),
            ),
          ],
          if (_errorMessage != null) ...[
            const SizedBox(height: 12),
            _NoticeBox(
              background: AppTheme.dangerTint,
              tone: AppTheme.danger,
              icon: Icons.error_outline_rounded,
              text: _errorMessage!,
            ),
          ],
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: _busy ? null : () => Navigator.of(context).pop(),
                  child: const Text('Batal'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton(
                  key: const Key('payment-submit-button'),
                  onPressed: submitBlocked
                      ? null
                      : (_challenge == null ? _requestOtp : _submit),
                  child: _busy
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : Text(
                          _challenge == null
                              ? 'Kirim Kode OTP'
                              : widget.payoff
                              ? 'Konfirmasi & Lunasi'
                              : 'Konfirmasi & Bayar',
                        ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _PaymentIntent {
  const _PaymentIntent({required this.amount, this.installmentIds});

  final double amount;
  final List<int>? installmentIds;
}

class _SheetHeader extends StatelessWidget {
  const _SheetHeader({
    required this.payoff,
    required this.selectedInstallments,
    required this.submitting,
    required this.onClose,
  });

  final bool payoff;
  final List<Installment> selectedInstallments;
  final bool submitting;
  final VoidCallback onClose;

  String get _subtitle {
    if (payoff) {
      return 'Konfirmasi pelunasan seluruh kewajiban pinjaman.';
    }
    if (selectedInstallments.isEmpty) {
      return 'Konfirmasi pembayaran angsuran.';
    }
    if (selectedInstallments.length == 1) {
      final installment = selectedInstallments.first;
      return 'Angsuran ke-${installment.number} · Jatuh tempo ${Formatters.date(installment.dueDate)}';
    }
    return 'Angsuran ke-${selectedInstallments.first.number} sampai ke-${selectedInstallments.last.number} · ${selectedInstallments.length} angsuran dipilih';
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: payoff ? AppTheme.pinkTint : AppTheme.lime,
            border: Border.all(color: AppTheme.ink, width: 1.25),
          ),
          alignment: Alignment.center,
          child: Icon(
            payoff ? Icons.task_alt_rounded : Icons.payments_outlined,
            size: 22,
            color: AppTheme.ink,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                payoff ? 'Lunasi Pinjaman' : 'Bayar Angsuran',
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.3,
                  color: AppTheme.ink,
                ),
              ),
              const SizedBox(height: 3),
              Text(_subtitle, style: AppTheme.typeCaption),
            ],
          ),
        ),
        const SizedBox(width: 8),
        IconButton(
          key: const Key('payment-close-button'),
          onPressed: submitting ? null : onClose,
          tooltip: 'Tutup',
          icon: const Icon(Icons.close_rounded),
          style: IconButton.styleFrom(
            backgroundColor: AppTheme.surfaceAlt,
            side: const BorderSide(color: AppTheme.ink, width: 1),
          ),
        ),
      ],
    );
  }
}

class _InstallmentSummary extends StatelessWidget {
  const _InstallmentSummary({
    required this.installments,
    required this.overdueDays,
    required this.penaltyTotal,
  });

  final List<Installment> installments;
  final int overdueDays;
  final double penaltyTotal;

  String get _title {
    if (installments.isEmpty) return 'Pembayaran angsuran';
    if (installments.length == 1) {
      return 'Angsuran ke-${installments.first.number}';
    }
    return 'Angsuran ke-${installments.first.number} sampai ke-${installments.last.number}';
  }

  @override
  Widget build(BuildContext context) {
    if (installments.isEmpty) return const SizedBox.shrink();
    final total = installments.fold<double>(
      0,
      (sum, item) => sum + item.payableAmount,
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppTheme.surfaceAlt,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.ink, width: 1.1),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    _title,
                    style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.ink,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                if (installments.length == 1)
                  StatusChip(installments.first.status)
                else
                  StatusChip('${installments.length} angsuran'),
              ],
            ),
            const SizedBox(height: 3),
            Text(
              'Total tagihan ${Formatters.currency(total)}',
              style: AppTheme.typeCaption,
            ),
            if (overdueDays > 0)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  'Terlambat $overdueDays hari',
                  style: AppTheme.typeCaption.copyWith(
                    color: AppTheme.danger,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            if (penaltyTotal > 0)
              Padding(
                padding: const EdgeInsets.only(top: 2),
                child: Text(
                  'Denda ${Formatters.currency(penaltyTotal)}',
                  style: AppTheme.typeCaption.copyWith(
                    color: AppTheme.danger,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _PayoffSummary extends StatelessWidget {
  const _PayoffSummary({required this.quote});

  final PayoffQuote quote;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.surfaceAlt,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.ink, width: 1.1),
      ),
      child: Column(
        children: [
          InfoRow('Sisa pokok', Formatters.currency(quote.principal)),
          InfoRow('Bunga berjalan', Formatters.currency(quote.accruedInterest)),
          InfoRow('Denda', Formatters.currency(quote.penalty)),
          const Divider(color: AppTheme.borderStrong, height: 18),
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Total pelunasan',
                  style: TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.ink,
                  ),
                ),
              ),
              Text(
                Formatters.currency(quote.total),
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                  fontFeatures: AppTheme.tabularFigures,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _AccountBalanceCard extends StatelessWidget {
  const _AccountBalanceCard({required this.accountAsync});

  final AsyncValue<CustomerAccount> accountAsync;

  @override
  Widget build(BuildContext context) {
    final account = accountAsync.value;

    if (account == null) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppTheme.surfaceAlt,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          border: Border.all(color: AppTheme.borderStrong),
        ),
        child: Row(
          children: [
            if (accountAsync.isLoading) ...[
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Text(
                  'Memuat saldo rekening...',
                  style: AppTheme.typeCaption,
                ),
              ),
            ] else
              const Expanded(
                child: Text(
                  'Saldo rekening belum dapat dimuat.',
                  style: AppTheme.typeCaption,
                ),
              ),
          ],
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.surfaceAlt,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.ink, width: 1.1),
      ),
      child: Row(
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: AppTheme.lime,
              border: Border.all(color: AppTheme.ink, width: 1.1),
            ),
            alignment: Alignment.center,
            child: const Icon(
              Icons.account_balance_wallet_outlined,
              size: 19,
              color: AppTheme.ink,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Saldo rekening',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.muted,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  '${account.bankName} · ${account.accountNumber}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.typeCaption.copyWith(fontSize: 11.5),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Text(
            Formatters.currency(account.balance),
            style: const TextStyle(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              color: AppTheme.ink,
              fontFeatures: AppTheme.tabularFigures,
            ),
          ),
        ],
      ),
    );
  }
}

class _NoticeBox extends StatelessWidget {
  const _NoticeBox({
    required this.background,
    required this.tone,
    required this.icon,
    required this.text,
  });

  final Color background;
  final Color tone;
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: tone, width: 1.1),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 17, color: tone),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              text,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                height: 1.4,
                color: tone,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SheetLoading extends StatelessWidget {
  const _SheetLoading({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 32),
      child: Column(
        children: [
          const CircularProgressIndicator(strokeWidth: 2.4),
          const SizedBox(height: 12),
          Text(message, style: AppTheme.typeCaption),
        ],
      ),
    );
  }
}

class _QuoteError extends StatelessWidget {
  const _QuoteError({required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 22),
      child: Column(
        children: [
          const Icon(
            Icons.error_outline_rounded,
            size: 30,
            color: AppTheme.danger,
          ),
          const SizedBox(height: 10),
          Text(message, textAlign: TextAlign.center, style: AppTheme.typeBody),
          const SizedBox(height: 14),
          OutlinedButton(
            onPressed: onRetry,
            style: OutlinedButton.styleFrom(minimumSize: const Size(150, 44)),
            child: const Text('Coba lagi'),
          ),
        ],
      ),
    );
  }
}

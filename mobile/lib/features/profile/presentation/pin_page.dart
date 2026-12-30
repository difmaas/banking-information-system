import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/theme.dart';
import '../../../core/error/api_exception.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/idempotency.dart';
import '../../../shared/widgets/ui.dart';
import '../data/pin_providers.dart';

/// Creates or changes the six-digit transaction PIN.
class PinPage extends ConsumerStatefulWidget {
  const PinPage({super.key});

  @override
  ConsumerState<PinPage> createState() => _PinPageState();
}

class _PinPageState extends ConsumerState<PinPage> {
  final _formKey = GlobalKey<FormState>();
  final _currentPassword = TextEditingController();
  final _pin = TextEditingController();
  final _pinConfirmation = TextEditingController();
  bool _saving = false;
  bool _obscureCurrent = true;
  bool _obscurePin = true;
  bool _saved = false;
  String? _errorMessage;
  Map<String, List<String>> _serverErrors = const <String, List<String>>{};
  String _idempotencyKey = newIdempotencyKey('pin');

  @override
  void dispose() {
    _currentPassword.dispose();
    _pin.dispose();
    _pinConfirmation.dispose();
    super.dispose();
  }

  String? _serverError(String field) {
    final messages = _serverErrors[field];
    return messages == null || messages.isEmpty ? null : messages.first;
  }

  void _clearServerError(String field) {
    if (!_serverErrors.containsKey(field)) return;
    setState(() {
      final next = Map<String, List<String>>.from(_serverErrors)
        ..remove(field);
      _serverErrors = next;
      _errorMessage = null;
      _saved = false;
    });
  }

  Future<void> _submit() async {
    if (_saving) return;
    FocusScope.of(context).unfocus();

    setState(() {
      _serverErrors = const <String, List<String>>{};
      _errorMessage = null;
      _saved = false;
    });

    if (!_formKey.currentState!.validate()) return;

    setState(() => _saving = true);

    try {
      await ref
          .read(pinRepositoryProvider)
          .setPin(
            currentPassword: _currentPassword.text,
            pin: _pin.text,
            pinConfirmation: _pinConfirmation.text,
            idempotencyKey: _idempotencyKey,
          );
      ref.invalidate(pinStatusProvider);

      if (!mounted) return;
      _currentPassword.clear();
      _pin.clear();
      _pinConfirmation.clear();
      _idempotencyKey = newIdempotencyKey('pin');
      setState(() {
        _saved = true;
        _obscureCurrent = true;
        _obscurePin = true;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('PIN transaksi berhasil disimpan.')),
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      final statusCode = error.statusCode;
      setState(() {
        _serverErrors = error.fieldErrors;
        _errorMessage = error.fieldErrors.isEmpty ? error.message : null;
        if (statusCode == null || statusCode >= 500) {
          // Keep the key so a retry of the same request is idempotent.
        } else {
          _idempotencyKey = newIdempotencyKey('pin');
        }
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'PIN gagal disimpan. Silakan coba lagi.';
      });
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final statusAsync = ref.watch(pinStatusProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('PIN Transaksi')),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(pinStatusProvider);
          await ref.read(pinStatusProvider.future);
        },
        child: AsyncContent<PinStatus>(
          value: statusAsync,
          onRetry: () => ref.invalidate(pinStatusProvider),
          builder: (status) => Form(
            key: _formKey,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 32),
              children: [
                const HintBanner(
                  icon: Icons.shield_outlined,
                  text:
                      'PIN transaksi 6 digit dipakai untuk mengonfirmasi pembayaran angsuran dan pelunasan pinjaman.',
                ),
                const SizedBox(height: 18),
                _StatusCard(status: status),
                if (_saved) ...[
                  const SizedBox(height: 14),
                  const _MessageBox(
                    tone: AppTheme.success,
                    background: AppTheme.successTint,
                    icon: Icons.check_circle_outline_rounded,
                    message: 'PIN transaksi berhasil disimpan.',
                  ),
                ],
                if (_errorMessage != null) ...[
                  const SizedBox(height: 14),
                  _MessageBox(
                    tone: AppTheme.danger,
                    background: AppTheme.dangerTint,
                    icon: Icons.error_outline_rounded,
                    message: _errorMessage!,
                  ),
                ],
                if (status.isLocked) ...[
                  const SizedBox(height: 14),
                  _MessageBox(
                    tone: AppTheme.warning,
                    background: AppTheme.warningTint,
                    icon: Icons.lock_clock_outlined,
                    message: _lockedMessage(status),
                  ),
                ],
                const SizedBox(height: 18),
                AppCard(
                  padding: const EdgeInsets.all(16),
                  children: [
                    const Text(
                      'Kata sandi saat ini',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 7),
                    TextFormField(
                      key: const Key('pin-current-password'),
                      controller: _currentPassword,
                      obscureText: _obscureCurrent,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.password],
                      onChanged: (_) => _clearServerError('current_password'),
                      decoration: InputDecoration(
                        hintText: 'Masukkan kata sandi akun',
                        errorText: _serverError('current_password'),
                        suffixIcon: IconButton(
                          tooltip: _obscureCurrent
                              ? 'Tampilkan kata sandi'
                              : 'Sembunyikan kata sandi',
                          onPressed: () => setState(
                            () => _obscureCurrent = !_obscureCurrent,
                          ),
                          icon: Icon(
                            _obscureCurrent
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                            size: 20,
                          ),
                        ),
                      ),
                      validator: (value) => value == null || value.isEmpty
                          ? 'Kata sandi saat ini wajib diisi.'
                          : null,
                    ),
                    const SizedBox(height: 18),
                    const Text(
                      'PIN transaksi (6 digit)',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 7),
                    TextFormField(
                      key: const Key('pin-new'),
                      controller: _pin,
                      obscureText: _obscurePin,
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.next,
                      maxLength: 6,
                      inputFormatters: <TextInputFormatter>[
                        FilteringTextInputFormatter.digitsOnly,
                      ],
                      onChanged: (_) => _clearServerError('pin'),
                      decoration: InputDecoration(
                        hintText: '••••••',
                        counterText: '',
                        errorText:
                            _serverError('pin') ??
                            _serverError('pin_confirmation'),
                        suffixIcon: IconButton(
                          tooltip: _obscurePin
                              ? 'Tampilkan PIN'
                              : 'Sembunyikan PIN',
                          onPressed: () =>
                              setState(() => _obscurePin = !_obscurePin),
                          icon: Icon(
                            _obscurePin
                                ? Icons.visibility_outlined
                                : Icons.visibility_off_outlined,
                            size: 20,
                          ),
                        ),
                      ),
                      validator: (value) {
                        final pin = value ?? '';
                        if (pin.isEmpty) return 'PIN transaksi wajib diisi.';
                        if (!RegExp(r'^\d{6}$').hasMatch(pin)) {
                          return 'PIN transaksi harus 6 digit angka.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 18),
                    const Text(
                      'Ulangi PIN transaksi',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 7),
                    TextFormField(
                      key: const Key('pin-confirm'),
                      controller: _pinConfirmation,
                      obscureText: true,
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.done,
                      maxLength: 6,
                      inputFormatters: <TextInputFormatter>[
                        FilteringTextInputFormatter.digitsOnly,
                      ],
                      onFieldSubmitted: (_) => _submit(),
                      onChanged: (_) {
                        _clearServerError('pin_confirmation');
                        _clearServerError('pin');
                      },
                      decoration: InputDecoration(
                        hintText: '••••••',
                        counterText: '',
                        errorText: _serverError('pin_confirmation'),
                      ),
                      validator: (value) {
                        final confirmation = value ?? '';
                        if (confirmation.isEmpty) {
                          return 'Ulangi PIN transaksi wajib diisi.';
                        }
                        if (confirmation != _pin.text) {
                          return 'Konfirmasi PIN tidak cocok.';
                        }
                        return null;
                      },
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                FilledButton(
                  key: const Key('pin-submit'),
                  onPressed: _saving ? null : _submit,
                  child: _saving
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : Text(status.hasPin ? 'Ubah PIN' : 'Buat PIN'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  String _lockedMessage(PinStatus status) {
    if (status.remainingLockSeconds <= 0) {
      return 'PIN terkunci sementara. Coba lagi beberapa saat.';
    }
    final minutes = (status.remainingLockSeconds / 60).ceil();
    return 'PIN terkunci sementara. Coba lagi dalam $minutes menit.';
  }
}

class _StatusCard extends StatelessWidget {
  const _StatusCard({required this.status});

  final PinStatus status;

  @override
  Widget build(BuildContext context) {
    final hasPin = status.hasPin;
    return AppCard(
      padding: const EdgeInsets.all(16),
      color: hasPin ? AppTheme.limeTint : AppTheme.warningTint,
      children: [
        Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: hasPin ? AppTheme.lime : AppTheme.warningTint,
                border: Border.all(color: AppTheme.ink, width: 1.25),
              ),
              alignment: Alignment.center,
              child: Icon(
                hasPin ? Icons.verified_user_outlined : Icons.pin_outlined,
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
                    hasPin ? 'PIN transaksi aktif' : 'PIN belum dibuat',
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.ink,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    hasPin
                        ? 'Anda dapat membuat atau mengubah PIN di bawah.'
                        : 'Buat PIN sebelum melakukan pembayaran.',
                    style: AppTheme.typeCaption,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusChip(hasPin ? 'Aktif' : 'Belum dibuat'),
          ],
        ),
      ],
    );
  }
}

class _MessageBox extends StatelessWidget {
  const _MessageBox({
    required this.tone,
    required this.background,
    required this.icon,
    required this.message,
  });

  final Color tone;
  final Color background;
  final IconData icon;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: tone, width: 1.25),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 18, color: tone),
          const SizedBox(width: 9),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 12.5,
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

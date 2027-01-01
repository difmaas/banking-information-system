import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../data/auth_providers.dart';
import 'widgets/auth_widgets.dart';

class LoginOtpPage extends ConsumerStatefulWidget {
  const LoginOtpPage({super.key, required this.challenge});

  final OtpChallenge challenge;

  @override
  ConsumerState<LoginOtpPage> createState() => _LoginOtpPageState();
}

class _LoginOtpPageState extends ConsumerState<LoginOtpPage> {
  final _formKey = GlobalKey<FormState>();
  final _codeController = TextEditingController();
  late OtpChallenge _challenge;
  Timer? _timer;
  int _secondsRemaining = 0;
  bool _loading = false;
  bool _resending = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _challenge = widget.challenge;
    _startCountdown(_challenge.resendAfterSeconds);
  }

  @override
  void dispose() {
    _timer?.cancel();
    _codeController.dispose();
    super.dispose();
  }

  void _startCountdown(int seconds) {
    _timer?.cancel();
    setState(() => _secondsRemaining = seconds < 0 ? 0 : seconds);
    if (_secondsRemaining == 0) return;
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      if (_secondsRemaining <= 1) {
        timer.cancel();
        setState(() => _secondsRemaining = 0);
      } else {
        setState(() => _secondsRemaining--);
      }
    });
  }

  Future<void> _verify() async {
    if (_loading || _resending) return;
    FocusScope.of(context).unfocus();
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _loading = true;
      _errorMessage = null;
    });

    final success = await ref
        .read(authControllerProvider.notifier)
        .verifyLoginOtp(
          challengeId: _challenge.challengeId,
          otpCode: _codeController.text.trim(),
        );

    if (!mounted) return;
    setState(() {
      _loading = false;
      if (!success) {
        final auth = ref.read(authControllerProvider);
        _errorMessage =
            auth.errorFor('otp_code') ??
            auth.error ??
            'Kode OTP tidak valid atau sudah kedaluwarsa.';
        _codeController.clear();
      }
    });

    if (success && mounted) {
      context.go('/dashboard');
    }
  }

  Future<void> _resend() async {
    if (_loading || _resending || _secondsRemaining > 0) return;

    setState(() {
      _resending = true;
      _errorMessage = null;
    });

    final next = await ref
        .read(authControllerProvider.notifier)
        .resendLoginOtp(_challenge.challengeId);

    if (!mounted) return;
    if (next == null) {
      final auth = ref.read(authControllerProvider);
      setState(() {
        _resending = false;
        _errorMessage = auth.error ?? 'Gagal mengirim ulang kode OTP.';
      });
      return;
    }

    setState(() {
      _resending = false;
      _challenge = next;
      _codeController.clear();
    });
    _startCountdown(next.resendAfterSeconds);
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Kode OTP baru telah dikirim.')),
    );
  }

  @override
  Widget build(BuildContext context) {
    final email = _challenge.maskedEmail.isEmpty
        ? 'email Anda'
        : _challenge.maskedEmail;

    return AuthScaffold(
      title: 'Verifikasi Email',
      subtitle: 'Masukkan 6 digit kode OTP yang dikirim ke $email.',
      onBack: _loading ? null : () => context.go('/login'),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text('Kode OTP', style: _labelStyle),
            const SizedBox(height: 7),
            TextFormField(
              key: const Key('login-otp-field'),
              controller: _codeController,
              enabled: !_loading && !_resending,
              keyboardType: TextInputType.number,
              textInputAction: TextInputAction.done,
              textAlign: TextAlign.center,
              maxLength: 6,
              autofillHints: const [AutofillHints.oneTimeCode],
              inputFormatters: <TextInputFormatter>[
                FilteringTextInputFormatter.digitsOnly,
              ],
              onFieldSubmitted: (_) => _verify(),
              style: const TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: 8,
                color: AppTheme.ink,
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
            const SizedBox(height: 6),
            Text(
              'Kode berlaku selama 5 menit dan hanya dapat digunakan satu kali.',
              style: AppTheme.typeCaption,
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 10,
                ),
                decoration: BoxDecoration(
                  color: AppTheme.dangerTint,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.ink, width: 1.75),
                  boxShadow: const [
                    BoxShadow(color: AppTheme.ink, offset: Offset(3, 3)),
                  ],
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(
                      Icons.error_outline_rounded,
                      size: 18,
                      color: AppTheme.danger,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _errorMessage!,
                        style: const TextStyle(
                          fontSize: 12.5,
                          height: 1.4,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.danger,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 20),
            Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                boxShadow: const [
                  BoxShadow(color: AppTheme.ink, offset: Offset(4, 4)),
                ],
              ),
              child: FilledButton(
                key: const Key('login-otp-submit'),
                onPressed: _loading || _resending ? null : _verify,
                style: FilledButton.styleFrom(
                  backgroundColor: AppTheme.lime,
                  foregroundColor: AppTheme.ink,
                  disabledBackgroundColor: AppTheme.lime.withValues(alpha: 0.6),
                  disabledForegroundColor: AppTheme.ink.withValues(alpha: 0.6),
                  minimumSize: const Size.fromHeight(54),
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                    side: const BorderSide(color: AppTheme.ink, width: 2),
                  ),
                  textStyle: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.1,
                  ),
                ),
                child: _loading
                    ? const SizedBox(
                        height: 20,
                        width: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2.2,
                          color: AppTheme.ink,
                        ),
                      )
                    : const Text('Verifikasi & Masuk'),
              ),
            ),
            const SizedBox(height: 10),
            TextButton(
              key: const Key('login-otp-resend'),
              onPressed: _loading || _resending || _secondsRemaining > 0
                  ? null
                  : _resend,
              child: Text(
                _secondsRemaining > 0
                    ? 'Kirim ulang kode dalam $_secondsRemaining detik'
                    : 'Kirim ulang kode OTP',
              ),
            ),
            const SizedBox(height: 4),
            TextButton(
              onPressed: _loading || _resending
                  ? null
                  : () => context.go('/login'),
              child: const Text('Kembali ke halaman masuk'),
            ),
          ],
        ),
      ),
    );
  }
}

const TextStyle _labelStyle = TextStyle(
  fontSize: 12,
  fontWeight: FontWeight.w800,
  letterSpacing: 0.2,
  color: AppTheme.ink,
);

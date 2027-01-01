import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../data/auth_providers.dart';
import 'widgets/auth_widgets.dart';

class ForgotPasswordPage extends ConsumerStatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  ConsumerState<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends ConsumerState<ForgotPasswordPage> {
  final _emailFormKey = GlobalKey<FormState>();
  final _resetFormKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _otpController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();
  Timer? _timer;
  int _step = 0;
  int _cooldown = 0;
  bool _obscurePassword = true;
  bool _loading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _timer?.cancel();
    _emailController.dispose();
    _otpController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  void _startCooldown(int seconds) {
    _timer?.cancel();
    setState(() => _cooldown = seconds);
    if (seconds <= 0) return;
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      if (_cooldown <= 1) {
        timer.cancel();
        setState(() => _cooldown = 0);
      } else {
        setState(() => _cooldown--);
      }
    });
  }

  void _clearError() {
    if (_errorMessage == null) return;
    setState(() => _errorMessage = null);
  }

  Future<void> _sendOtp({bool resend = false}) async {
    if (_loading) return;
    FocusScope.of(context).unfocus();
    if (!resend && !_emailFormKey.currentState!.validate()) return;
    if (resend && _cooldown > 0) return;

    setState(() {
      _loading = true;
      _errorMessage = null;
    });

    final success = await ref
        .read(authControllerProvider.notifier)
        .forgotPassword(_emailController.text.trim());

    if (!mounted) return;
    setState(() {
      _loading = false;
      if (!success) {
        final auth = ref.read(authControllerProvider);
        _errorMessage =
            auth.errorFor('email') ??
            auth.error ??
            'Gagal mengirim kode OTP. Silakan coba lagi.';
        return;
      }
      _step = 1;
    });

    if (!success) return;
    _startCooldown(60);
    if (resend) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Jika email terdaftar, kode OTP telah dikirim.'),
        ),
      );
    }
  }

  Future<void> _resetPassword() async {
    if (_loading) return;
    FocusScope.of(context).unfocus();
    if (!_resetFormKey.currentState!.validate()) return;

    setState(() {
      _loading = true;
      _errorMessage = null;
    });

    final success = await ref
        .read(authControllerProvider.notifier)
        .resetPassword(
          email: _emailController.text.trim(),
          otpCode: _otpController.text.trim(),
          password: _passwordController.text,
          passwordConfirmation: _confirmController.text,
        );

    if (!mounted) return;
    setState(() {
      _loading = false;
      if (!success) {
        final auth = ref.read(authControllerProvider);
        _errorMessage =
            auth.errorFor('otp_code') ??
            auth.errorFor('password') ??
            auth.errorFor('email') ??
            auth.error ??
            'Kata sandi gagal diubah. Silakan coba lagi.';
      }
    });

    if (!success) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.',
        ),
      ),
    );
    context.go('/login');
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: _step == 0 ? 'Lupa Password' : 'Atur Ulang Password',
      subtitle: _step == 0
          ? 'Masukkan email terdaftar untuk menerima kode OTP.'
          : 'Masukkan kode OTP dan kata sandi baru Anda.',
      onBack: _loading ? null : () => context.go('/login'),
      child: _step == 0 ? _buildEmailStep() : _buildResetStep(),
    );
  }

  Widget _buildEmailStep() {
    return Form(
      key: _emailFormKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Email', style: _labelStyle),
          const SizedBox(height: 7),
          TextFormField(
            key: const Key('forgot-email-field'),
            controller: _emailController,
            enabled: !_loading,
            keyboardType: TextInputType.emailAddress,
            textInputAction: TextInputAction.done,
            autofillHints: const [AutofillHints.email],
            onChanged: (_) => _clearError(),
            onFieldSubmitted: (_) => _sendOtp(),
            decoration: const InputDecoration(
              hintText: 'nama@email.com',
              prefixIcon: Icon(Icons.alternate_email_rounded, size: 20),
            ),
            validator: (value) {
              final email = value?.trim() ?? '';
              if (email.isEmpty) return 'Email wajib diisi.';
              if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(email)) {
                return 'Format email tidak valid.';
              }
              return null;
            },
          ),
          if (_errorMessage != null) ...[
            const SizedBox(height: 14),
            _AuthErrorBox(message: _errorMessage!),
          ],
          const SizedBox(height: 20),
          _PrimaryButton(
            key: const Key('forgot-send-button'),
            loading: _loading,
            label: 'Kirim Kode OTP',
            onPressed: _sendOtp,
          ),
          const SizedBox(height: 8),
          TextButton(
            onPressed: _loading ? null : () => context.go('/login'),
            child: const Text('Kembali ke halaman masuk'),
          ),
        ],
      ),
    );
  }

  Widget _buildResetStep() {
    return Form(
      key: _resetFormKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: AppTheme.skyTint,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppTheme.ink, width: 1.25),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.mark_email_read_outlined,
                  size: 18,
                  color: AppTheme.ink,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Jika email terdaftar, kode OTP telah dikirim ke ${_emailController.text.trim()}.',
                    style: const TextStyle(
                      fontSize: 12.5,
                      height: 1.4,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.ink,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const Text('Kode OTP', style: _labelStyle),
          const SizedBox(height: 7),
          TextFormField(
            key: const Key('forgot-otp-field'),
            controller: _otpController,
            enabled: !_loading,
            keyboardType: TextInputType.number,
            textInputAction: TextInputAction.next,
            textAlign: TextAlign.center,
            maxLength: 6,
            autofillHints: const [AutofillHints.oneTimeCode],
            inputFormatters: <TextInputFormatter>[
              FilteringTextInputFormatter.digitsOnly,
            ],
            onChanged: (_) => _clearError(),
            style: const TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.w800,
              letterSpacing: 7,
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
          const SizedBox(height: 10),
          const Text('Kata sandi baru', style: _labelStyle),
          const SizedBox(height: 7),
          TextFormField(
            key: const Key('forgot-password-field'),
            controller: _passwordController,
            enabled: !_loading,
            obscureText: _obscurePassword,
            textInputAction: TextInputAction.next,
            autofillHints: const [AutofillHints.newPassword],
            onChanged: (_) => _clearError(),
            decoration: InputDecoration(
              prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20),
              suffixIcon: IconButton(
                tooltip: _obscurePassword
                    ? 'Tampilkan password'
                    : 'Sembunyikan password',
                icon: Icon(
                  _obscurePassword
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  size: 20,
                ),
                onPressed: () =>
                    setState(() => _obscurePassword = !_obscurePassword),
              ),
            ),
            validator: (value) {
              if (value == null || value.isEmpty) {
                return 'Kata sandi baru wajib diisi.';
              }
              if (value.length < 8) {
                return 'Kata sandi minimal 8 karakter.';
              }
              return null;
            },
          ),
          const SizedBox(height: 14),
          const Text('Konfirmasi kata sandi baru', style: _labelStyle),
          const SizedBox(height: 7),
          TextFormField(
            key: const Key('forgot-confirm-field'),
            controller: _confirmController,
            enabled: !_loading,
            obscureText: _obscurePassword,
            textInputAction: TextInputAction.done,
            autofillHints: const [AutofillHints.newPassword],
            onChanged: (_) => _clearError(),
            onFieldSubmitted: (_) => _resetPassword(),
            decoration: const InputDecoration(
              prefixIcon: Icon(Icons.lock_outline_rounded, size: 20),
            ),
            validator: (value) {
              if (value == null || value.isEmpty) {
                return 'Konfirmasi kata sandi wajib diisi.';
              }
              if (value != _passwordController.text) {
                return 'Konfirmasi kata sandi tidak cocok.';
              }
              return null;
            },
          ),
          if (_errorMessage != null) ...[
            const SizedBox(height: 14),
            _AuthErrorBox(message: _errorMessage!),
          ],
          const SizedBox(height: 20),
          _PrimaryButton(
            key: const Key('forgot-reset-button'),
            loading: _loading,
            label: 'Simpan Kata Sandi Baru',
            onPressed: _resetPassword,
          ),
          const SizedBox(height: 10),
          TextButton(
            key: const Key('forgot-resend-button'),
            onPressed: _loading || _cooldown > 0
                ? null
                : () => _sendOtp(resend: true),
            child: Text(
              _cooldown > 0
                  ? 'Kirim ulang kode dalam $_cooldown detik'
                  : 'Kirim ulang kode OTP',
            ),
          ),
          TextButton(
            onPressed: _loading
                ? null
                : () => setState(() {
                    _step = 0;
                    _errorMessage = null;
                    _otpController.clear();
                  }),
            child: const Text('Ganti email'),
          ),
        ],
      ),
    );
  }
}

class _PrimaryButton extends StatelessWidget {
  const _PrimaryButton({
    super.key,
    required this.loading,
    required this.label,
    required this.onPressed,
  });

  final bool loading;
  final String label;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [BoxShadow(color: AppTheme.ink, offset: Offset(4, 4))],
      ),
      child: FilledButton(
        onPressed: loading ? null : onPressed,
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
        child: loading
            ? const SizedBox(
                height: 20,
                width: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2.2,
                  color: AppTheme.ink,
                ),
              )
            : Text(label),
      ),
    );
  }
}

class _AuthErrorBox extends StatelessWidget {
  const _AuthErrorBox({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppTheme.dangerTint,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.ink, width: 1.75),
        boxShadow: const [BoxShadow(color: AppTheme.ink, offset: Offset(3, 3))],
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
              message,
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
    );
  }
}

const TextStyle _labelStyle = TextStyle(
  fontSize: 12,
  fontWeight: FontWeight.w800,
  letterSpacing: 0.2,
  color: AppTheme.ink,
);

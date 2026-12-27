import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../data/auth_providers.dart';
import 'widgets/auth_widgets.dart';

/// Registration page for new customers.
class RegisterPage extends ConsumerStatefulWidget {
  const RegisterPage({super.key});

  @override
  ConsumerState<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends ConsumerState<RegisterPage> {
  final _formKey = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _nik = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();
  bool _terms = false;
  bool _loading = false;

  @override
  void dispose() {
    for (final controller in [
      _name,
      _nik,
      _phone,
      _email,
      _password,
      _confirmation,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  String? _serverError(String field) {
    return ref.read(authControllerProvider).errorFor(field);
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (!_terms) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Setujui syarat dan ketentuan terlebih dahulu.'),
        ),
      );
      return;
    }

    setState(() => _loading = true);
    final success = await ref
        .read(authControllerProvider.notifier)
        .register(
          name: _name.text.trim(),
          nik: _nik.text.trim(),
          phone: _phone.text.trim(),
          email: _email.text.trim(),
          password: _password.text,
          passwordConfirmation: _confirmation.text,
          terms: true,
        );

    if (!mounted) return;
    setState(() => _loading = false);

    if (!success) {
      final auth = ref.read(authControllerProvider);
      final message =
          auth.errorFor('nik') ??
          auth.errorFor('email') ??
          auth.errorFor('phone') ??
          auth.error ??
          'Registrasi gagal.';
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Buat akun nasabah',
      subtitle: 'Lengkapi data diri sesuai KTP untuk mulai mengelola kredit.',
      onBack: () => context.go('/login'),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Data diri',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.2,
                color: AppTheme.ink,
              ),
            ),
            const SizedBox(height: 4),
            const Text(
              'Pastikan semua data sesuai dokumen resmi Anda.',
              style: AppTheme.typeCaption,
            ),
            const SizedBox(height: 18),
            _field(
              label: 'Nama lengkap',
              controller: _name,
              icon: Icons.badge_outlined,
              textCapitalization: TextCapitalization.words,
              error: _serverError('name'),
              validator: (value) => value == null || value.trim().length < 3
                  ? 'Nama minimal 3 karakter.'
                  : null,
            ),
            _field(
              label: 'NIK (16 digit)',
              controller: _nik,
              icon: Icons.credit_card_rounded,
              keyboard: TextInputType.number,
              error: _serverError('nik'),
              validator: (value) => value == null || value.length != 16
                  ? 'NIK harus 16 digit.'
                  : null,
            ),
            _field(
              label: 'Nomor telepon',
              controller: _phone,
              icon: Icons.phone_iphone_rounded,
              keyboard: TextInputType.phone,
              error: _serverError('phone'),
              validator: (value) => value == null || value.length < 10
                  ? 'Nomor telepon tidak valid.'
                  : null,
            ),
            _field(
              label: 'Email',
              controller: _email,
              icon: Icons.alternate_email_rounded,
              keyboard: TextInputType.emailAddress,
              error: _serverError('email'),
              validator: (value) => value == null || !value.contains('@')
                  ? 'Email tidak valid.'
                  : null,
            ),
            const SizedBox(height: 8),
            const Text(
              'Keamanan akun',
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.2,
                color: AppTheme.ink,
              ),
            ),
            const SizedBox(height: 14),
            _field(
              label: 'Password',
              controller: _password,
              icon: Icons.lock_outline_rounded,
              obscure: true,
              error: _serverError('password'),
              validator: (value) => value == null || value.length < 8
                  ? 'Password minimal 8 karakter.'
                  : null,
            ),
            _field(
              label: 'Konfirmasi password',
              controller: _confirmation,
              icon: Icons.lock_outline_rounded,
              obscure: true,
              error: _serverError('password_confirmation'),
              validator: (value) =>
                  value != _password.text ? 'Konfirmasi tidak cocok.' : null,
            ),
            Container(
              margin: const EdgeInsets.only(bottom: 8),
              decoration: BoxDecoration(
                color: AppTheme.surfaceAlt,
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                border: Border.all(color: AppTheme.borderStrong),
              ),
              child: CheckboxListTile(
                value: _terms,
                onChanged: (value) => setState(() => _terms = value ?? false),
                title: const Text(
                  'Saya menyetujui syarat dan ketentuan serta kebijakan privasi.',
                  style: TextStyle(
                    fontSize: 12,
                    height: 1.4,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.muted,
                  ),
                ),
                controlAffinity: ListTileControlAffinity.leading,
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 2,
                ),
                dense: true,
                activeColor: AppTheme.primary,
              ),
            ),
            if (_serverError('terms') != null)
              Padding(
                padding: const EdgeInsets.only(bottom: AppTheme.spaceSm),
                child: Text(
                  _serverError('terms')!,
                  style: const TextStyle(fontSize: 12, color: AppTheme.danger),
                ),
              ),
            const SizedBox(height: 8),
            FilledButton(
              onPressed: _loading ? null : _submit,
              child: _loading
                  ? const SizedBox(
                      height: 20,
                      width: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('Buat Akun'),
            ),
            const SizedBox(height: 6),
            Center(
              child: TextButton(
                onPressed: () => context.go('/login'),
                child: const Text('Sudah punya akun? Masuk'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _field({
    required String label,
    required TextEditingController controller,
    required String? Function(String?) validator,
    IconData? icon,
    String? error,
    TextInputType? keyboard,
    TextCapitalization textCapitalization = TextCapitalization.none,
    bool obscure = false,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppTheme.spaceSm),
      child: TextFormField(
        controller: controller,
        obscureText: obscure,
        keyboardType: keyboard,
        textCapitalization: textCapitalization,
        validator: validator,
        decoration: InputDecoration(
          labelText: label,
          errorText: error,
          prefixIcon: icon == null ? null : Icon(icon, size: 20),
        ),
      ),
    );
  }
}

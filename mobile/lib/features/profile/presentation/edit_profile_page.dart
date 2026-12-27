import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/error/api_exception.dart';
import '../../../shared/widgets/ui.dart';
import '../data/profile_providers.dart';

/// Form for updating the mutable customer profile fields.
class EditProfilePage extends ConsumerStatefulWidget {
  const EditProfilePage({super.key});

  @override
  ConsumerState<EditProfilePage> createState() => _EditProfilePageState();
}

class _EditProfilePageState extends ConsumerState<EditProfilePage> {
  final _formKey = GlobalKey<FormState>();
  final _phone = TextEditingController();
  final _address = TextEditingController();
  final _occupation = TextEditingController();
  final _workDuration = TextEditingController();
  final _income = TextEditingController();
  final _expense = TextEditingController();
  bool _loaded = false;
  bool _saving = false;

  @override
  void dispose() {
    _phone.dispose();
    _address.dispose();
    _occupation.dispose();
    _workDuration.dispose();
    _income.dispose();
    _expense.dispose();
    super.dispose();
  }

  String _formatAmount(num value) {
    final raw = value.round().toString();
    return raw.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+$)'),
      (match) => '${match[1]}.',
    );
  }

  double? _parseAmount(String? value) {
    if (value == null) return null;
    final digits = value.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return null;
    return double.tryParse(digits);
  }

  void _prefill() {
    final profile = ref.read(profileProvider).value;
    if (profile == null || _loaded) return;
    _phone.text = profile.phone;
    _address.text = profile.address;
    _occupation.text = profile.occupation;
    _workDuration.text = profile.workDuration?.toString() ?? '';
    _income.text = _formatAmount(profile.monthlyIncome);
    _expense.text = _formatAmount(profile.monthlyExpense);
    _loaded = true;
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _saving = true);

    try {
      await ref
          .read(profileRepositoryProvider)
          .updateProfile(
            phone: _phone.text.trim(),
            address: _address.text.trim(),
            occupation: _occupation.text.trim(),
            workDuration: int.tryParse(_workDuration.text) ?? 0,
            monthlyIncome: _parseAmount(_income.text) ?? 0,
            monthlyExpense: _parseAmount(_expense.text) ?? 0,
          );
      ref.invalidate(profileProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Profil berhasil diperbarui.')),
        );
        context.go('/profile');
      }
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(error.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    _prefill();
    final profileAsync = ref.watch(profileProvider);
    final hasProfile = profileAsync.value != null;

    return Scaffold(
      appBar: AppBar(title: const Text('Ubah Data Diri')),
      bottomNavigationBar: hasProfile
          ? BottomActionBar(
              child: FilledButton(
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
                    : const Text('Simpan Perubahan'),
              ),
            )
          : null,
      body: AsyncContent(
        value: profileAsync,
        onRetry: () => ref.invalidate(profileProvider),
        builder: (_) {
          return Form(
            key: _formKey,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
              children: [
                const HintBanner(
                  icon: Icons.info_outline_rounded,
                  text:
                      'Nama, NIK, dan email tidak dapat diubah dari aplikasi.',
                ),
                const SizedBox(height: 22),
                const SectionHeader(
                  'Kontak & alamat',
                  subtitle: 'Pastikan kontak aktif untuk verifikasi',
                ),
                AppCard(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _field(
                      controller: _phone,
                      label: 'Nomor telepon',
                      keyboard: TextInputType.phone,
                      validator: (value) => value == null || value.length < 10
                          ? 'Nomor telepon tidak valid.'
                          : null,
                    ),
                    const SizedBox(height: 14),
                    _field(
                      controller: _address,
                      label: 'Alamat',
                      maxLines: 2,
                      textCapitalization: TextCapitalization.sentences,
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Alamat wajib diisi.'
                          : null,
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                const SectionHeader(
                  'Pekerjaan & keuangan',
                  subtitle: 'Dipakai untuk analisis kemampuan bayar',
                ),
                AppCard(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _field(
                      controller: _occupation,
                      label: 'Pekerjaan',
                      textCapitalization: TextCapitalization.words,
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Pekerjaan wajib diisi.'
                          : null,
                    ),
                    const SizedBox(height: 14),
                    _field(
                      controller: _workDuration,
                      label: 'Lama bekerja (tahun)',
                      keyboard: TextInputType.number,
                      validator: (value) {
                        final years = int.tryParse(value ?? '');
                        if (years == null || years < 0 || years > 80) {
                          return 'Masukkan lama bekerja yang valid.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 14),
                    _field(
                      controller: _income,
                      label: 'Penghasilan bulanan',
                      prefixText: 'Rp ',
                      keyboard: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      validator: (value) {
                        final number = _parseAmount(value);
                        return number == null || number < 0
                            ? 'Masukkan nominal yang valid.'
                            : null;
                      },
                    ),
                    const SizedBox(height: 14),
                    _field(
                      controller: _expense,
                      label: 'Pengeluaran bulanan',
                      prefixText: 'Rp ',
                      keyboard: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      validator: (value) {
                        final number = _parseAmount(value);
                        return number == null || number < 0
                            ? 'Masukkan nominal yang valid.'
                            : null;
                      },
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _field({
    required TextEditingController controller,
    required String label,
    required String? Function(String?) validator,
    String? prefixText,
    TextInputType? keyboard,
    TextCapitalization textCapitalization = TextCapitalization.none,
    int maxLines = 1,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboard,
      textCapitalization: textCapitalization,
      maxLines: maxLines,
      validator: validator,
      decoration: InputDecoration(labelText: label, prefixText: prefixText),
    );
  }
}

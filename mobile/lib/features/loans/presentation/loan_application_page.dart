import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/error/api_exception.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../../profile/data/profile_providers.dart';
import '../data/loan_providers.dart';

/// Loan application form with an indicative installment simulation.
class LoanApplicationPage extends ConsumerStatefulWidget {
  const LoanApplicationPage({super.key});

  @override
  ConsumerState<LoanApplicationPage> createState() =>
      _LoanApplicationPageState();
}

class _LoanApplicationPageState extends ConsumerState<LoanApplicationPage> {
  final _formKey = GlobalKey<FormState>();
  final _amount = TextEditingController();
  final _purpose = TextEditingController();
  int? _productId;
  int _tenor = 12;
  bool _submitting = false;
  String? _uploadingType;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final products = ref.read(productsProvider).value;
      if (products != null && products.isNotEmpty) {
        setState(() => _productId ??= products.first.id);
      }
    });
  }

  @override
  void dispose() {
    _amount.dispose();
    _purpose.dispose();
    super.dispose();
  }

  bool get _uploadingDocument => _uploadingType != null;

  Future<void> _uploadDocument(String type) async {
    final files = await FilePicker.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf', 'jpg', 'jpeg', 'png'],
    );
    if (files.isEmpty || !mounted) return;

    setState(() => _uploadingType = type);
    try {
      await ref
          .read(profileRepositoryProvider)
          .uploadDocument(type: type, file: files.first);
      ref.invalidate(documentsProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Dokumen ${_documentLabel(type)} berhasil diunggah.'),
          ),
        );
      }
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(error.message)));
      }
    } on ArgumentError catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(error.message.toString())));
      }
    } finally {
      if (mounted) setState(() => _uploadingType = null);
    }
  }

  LoanProduct? get _selectedProduct {
    final products = ref.read(productsProvider).value ?? const <LoanProduct>[];
    if (_productId == null) return null;
    for (final product in products) {
      if (product.id == _productId) return product;
    }
    return null;
  }

  LoanSimulation? get _simulation {
    final product = _selectedProduct;
    final amount = double.tryParse(_amount.text);
    if (product == null || amount == null || amount <= 0) return null;
    return LoanSimulation.calculate(
      amount: amount,
      tenorMonths: _tenor,
      interestRate: product.interestRate,
    );
  }

  String _documentLabel(String type) {
    return switch (type.toLowerCase()) {
      'ktp' => 'KTP',
      'kk' => 'Kartu Keluarga',
      'slip_gaji' => 'Slip Gaji',
      _ => type.replaceAll('_', ' ').toUpperCase(),
    };
  }

  IconData _documentIcon(String type) {
    return switch (type.toLowerCase()) {
      'ktp' => Icons.badge_outlined,
      'kk' => Icons.family_restroom_rounded,
      'slip_gaji' => Icons.receipt_long_outlined,
      _ => Icons.description_outlined,
    };
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_productId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pilih produk kredit terlebih dahulu.')),
      );
      return;
    }

    final uploadedTypes =
        (ref.read(documentsProvider).value ?? const <CustomerDocument>[])
            .map((item) => item.type)
            .toSet();
    final required =
        ref.read(requiredDocumentsProvider).value ?? const <String>[];
    final missing = required
        .where((type) => !uploadedTypes.contains(type))
        .toList();
    if (missing.isNotEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lengkapi dokumen wajib: ${missing.join(', ')}.'),
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final loan = await ref
          .read(loanRepositoryProvider)
          .apply(
            productId: _productId!,
            amount: double.parse(_amount.text),
            tenorMonths: _tenor,
            purpose: _purpose.text.trim(),
          );
      ref.invalidate(loansProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Pengajuan kredit berhasil dibuat.')),
        );
        context.go('/loans/${loan.id}');
      }
    } on ApiException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(error.firstError)));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final productsAsync = ref.watch(productsProvider);
    final documentsAsync = ref.watch(documentsProvider);
    final requirementsAsync = ref.watch(requiredDocumentsProvider);
    final uploadedTypes = (documentsAsync.value ?? const <CustomerDocument>[])
        .map((item) => item.type)
        .toSet();
    final requiredDocs = requirementsAsync.value ?? const <String>[];
    final missingDocs = requiredDocs
        .where((type) => !uploadedTypes.contains(type))
        .toList();
    final simulation = _simulation;
    final canSubmit =
        !_submitting &&
        missingDocs.isEmpty &&
        productsAsync.hasValue &&
        (productsAsync.value?.isNotEmpty ?? false);

    return Scaffold(
      appBar: AppBar(title: const Text('Ajukan Kredit')),
      bottomNavigationBar: BottomActionBar(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (simulation != null) ...[
              Row(
                children: [
                  const Text('Estimasi angsuran', style: AppTheme.typeCaption),
                  const Spacer(),
                  Text(
                    '${Formatters.currency(simulation.monthlyInstallment)}/bln',
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.primaryDark,
                      fontFeatures: AppTheme.tabularFigures,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
            ],
            if (missingDocs.isNotEmpty && requiredDocs.isNotEmpty) ...[
              Row(
                children: [
                  const Icon(
                    Icons.info_outline_rounded,
                    size: 15,
                    color: AppTheme.warning,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Lengkapi dokumen wajib sebelum mengirim pengajuan.',
                      style: AppTheme.typeCaption.copyWith(
                        color: AppTheme.warning,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
            ],
            FilledButton(
              onPressed: canSubmit ? _submit : null,
              child: _submitting
                  ? const SizedBox(
                      height: 20,
                      width: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('Kirim Pengajuan'),
            ),
          ],
        ),
      ),
      body: AsyncContent<List<LoanProduct>>(
        value: productsAsync,
        onRetry: () => ref.invalidate(productsProvider),
        builder: (products) {
          if (products.isEmpty) {
            return const EmptyView(
              title: 'Belum ada produk kredit',
              message: 'Produk kredit belum tersedia untuk saat ini.',
              icon: Icons.account_balance_wallet_outlined,
            );
          }
          _productId ??= products.first.id;
          final product = _selectedProduct;
          final tenorValues =
              <int>{
                  if (product != null) product.minTenorMonths,
                  if (product != null) product.maxTenorMonths,
                  6,
                  12,
                  24,
                  36,
                }.where((value) {
                  final min = product?.minTenorMonths ?? 1;
                  final max = product?.maxTenorMonths ?? 999;
                  return value >= min && value <= max;
                }).toList()
                ..sort();
          if (!tenorValues.contains(_tenor) && tenorValues.isNotEmpty) {
            _tenor = tenorValues.first;
          }

          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
            children: [
              if (requiredDocs.isNotEmpty) ...[
                SectionHeader(
                  'Dokumen wajib',
                  subtitle: 'Unggah berkas sebelum mengirim pengajuan',
                  action: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color:
                          (missingDocs.isEmpty
                                  ? AppTheme.success
                                  : AppTheme.warning)
                              .withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                      border: Border.all(
                        color:
                            (missingDocs.isEmpty
                                    ? AppTheme.success
                                    : AppTheme.warning)
                                .withValues(alpha: 0.25),
                      ),
                    ),
                    child: Text(
                      '${requiredDocs.length - missingDocs.length}/${requiredDocs.length} lengkap',
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w800,
                        color: missingDocs.isEmpty
                            ? AppTheme.success
                            : AppTheme.warning,
                      ),
                    ),
                  ),
                ),
                AppCard(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 6),
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                      child: LinearProgressIndicator(
                        value: requiredDocs.isEmpty
                            ? 0
                            : (requiredDocs.length - missingDocs.length) /
                                  requiredDocs.length,
                        minHeight: 7,
                        backgroundColor: AppTheme.border,
                        color: missingDocs.isEmpty
                            ? AppTheme.success
                            : AppTheme.primary,
                      ),
                    ),
                    const SizedBox(height: 12),
                    for (var i = 0; i < requiredDocs.length; i++) ...[
                      if (i != 0) const ListDivider(indent: 52),
                      _documentRow(
                        requiredDocs[i],
                        uploadedTypes.contains(requiredDocs[i]),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 22),
              ],
              const SectionHeader(
                'Detail pengajuan',
                subtitle: 'Lengkapi nominal, tenor, dan tujuan kredit',
              ),
              Form(
                key: _formKey,
                child: AppCard(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        DropdownButtonFormField<int>(
                          initialValue: _productId,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Produk kredit',
                            prefixIcon: Icon(Icons.category_outlined, size: 20),
                          ),
                          items: [
                            for (final item in products)
                              DropdownMenuItem<int>(
                                value: item.id,
                                child: Text(
                                  item.name,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                          ],
                          onChanged: (value) {
                            LoanProduct? nextProduct;
                            for (final item in products) {
                              if (item.id == value) {
                                nextProduct = item;
                                break;
                              }
                            }
                            setState(() {
                              _productId = value;
                              if (nextProduct != null &&
                                  (_tenor < nextProduct.minTenorMonths ||
                                      _tenor > nextProduct.maxTenorMonths)) {
                                _tenor = nextProduct.minTenorMonths;
                              }
                            });
                          },
                          validator: (value) =>
                              value == null ? 'Pilih produk kredit.' : null,
                        ),
                        const SizedBox(height: 14),
                        TextFormField(
                          controller: _amount,
                          keyboardType: const TextInputType.numberWithOptions(
                            decimal: true,
                          ),
                          onChanged: (_) => setState(() {}),
                          decoration: const InputDecoration(
                            labelText: 'Nominal pinjaman',
                            prefixText: 'Rp ',
                            prefixIcon: Icon(Icons.payments_outlined, size: 20),
                          ),
                          validator: (value) {
                            final amount = double.tryParse(value ?? '');
                            if (amount == null || amount <= 0) {
                              return 'Masukkan nominal yang valid.';
                            }
                            if (product != null && amount < product.minAmount) {
                              return 'Minimal ${Formatters.currency(product.minAmount)}.';
                            }
                            if (product != null && amount > product.maxAmount) {
                              return 'Maksimal ${Formatters.currency(product.maxAmount)}.';
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'Tenor (bulan)',
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                            color: AppTheme.muted,
                          ),
                        ),
                        const SizedBox(height: 10),
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: [
                            for (final months in tenorValues)
                              _TenorOption(
                                months: months,
                                selected: _tenor == months,
                                onTap: () => setState(() => _tenor = months),
                              ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        TextFormField(
                          controller: _purpose,
                          maxLength: 255,
                          maxLines: 2,
                          minLines: 1,
                          textCapitalization: TextCapitalization.sentences,
                          decoration: const InputDecoration(
                            labelText: 'Tujuan pengajuan',
                            hintText: 'Contoh: Modal usaha, renovasi rumah',
                            prefixIcon: Icon(Icons.edit_note_rounded, size: 20),
                            counterText: '',
                          ),
                          validator: (value) =>
                              value == null || value.trim().isEmpty
                              ? 'Tujuan pengajuan wajib diisi.'
                              : null,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              if (simulation != null) ...[
                const SizedBox(height: 22),
                const SectionHeader('Simulasi angsuran'),
                _SimulationCard(simulation: simulation, tenor: _tenor),
              ],
            ],
          );
        },
      ),
    );
  }

  Widget _documentRow(String type, bool complete) {
    final uploading = _uploadingType == type;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 10),
          child: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: complete ? AppTheme.successTint : AppTheme.surfaceAlt,
                  borderRadius: BorderRadius.circular(13),
                  border: Border.all(color: AppTheme.ink, width: 1.1),
                ),
                alignment: Alignment.center,
                child: Icon(
                  complete ? Icons.check_rounded : _documentIcon(type),
                  size: 20,
                  color: complete ? AppTheme.success : AppTheme.ink,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _documentLabel(type),
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      complete ? 'Sudah diunggah' : 'Belum diunggah',
                      style: AppTheme.typeCaption.copyWith(
                        color: complete ? AppTheme.success : AppTheme.muted,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              TextButton(
                onPressed: _uploadingDocument
                    ? null
                    : () => _uploadDocument(type),
                style: TextButton.styleFrom(
                  minimumSize: const Size(0, 38),
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  side: const BorderSide(color: AppTheme.ink, width: 1.1),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                  ),
                ),
                child: uploading
                    ? const SizedBox(
                        height: 16,
                        width: 16,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : Text(complete ? 'Ganti' : 'Unggah'),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _TenorOption extends StatelessWidget {
  const _TenorOption({
    required this.months,
    required this.selected,
    required this.onTap,
  });

  final int months;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: selected,
      label: '$months bulan',
      child: Material(
        color: selected ? AppTheme.primary : AppTheme.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusPill),
          side: BorderSide(
            color: selected ? AppTheme.primary : AppTheme.borderStrong,
            width: 1.2,
          ),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Text(
              '$months bln',
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: selected ? Colors.white : AppTheme.ink,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _SimulationCard extends StatelessWidget {
  const _SimulationCard({required this.simulation, required this.tenor});

  final LoanSimulation simulation;
  final int tenor;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: AppTheme.lime,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        border: Border.all(color: AppTheme.ink, width: 1.5),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: AppTheme.ink, width: 1.1),
                ),
                alignment: Alignment.center,
                child: const Icon(
                  Icons.calculate_outlined,
                  size: 17,
                  color: AppTheme.ink,
                ),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Text(
                  'Estimasi angsuran per bulan',
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.ink,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              Formatters.currency(simulation.monthlyInstallment),
              style: const TextStyle(
                fontSize: 27,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.6,
                color: AppTheme.primaryDark,
                fontFeatures: AppTheme.tabularFigures,
              ),
            ),
          ),
          const SizedBox(height: 3),
          Text(
            'selama $tenor bulan',
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: AppTheme.ink.withValues(alpha: 0.7),
            ),
          ),
          const SizedBox(height: 18),
          _simulationRow(
            'Total bunga',
            Formatters.currency(simulation.totalInterest),
          ),
          const SizedBox(height: 7),
          _simulationRow(
            'Total pembayaran',
            Formatters.currency(simulation.totalPayment),
            bold: true,
          ),
          const SizedBox(height: 12),
          Text(
            'Perkiraan indikatif, bukan penawaran final.',
            style: TextStyle(
              fontSize: 12,
              color: AppTheme.ink.withValues(alpha: 0.62),
            ),
          ),
        ],
      ),
    );
  }

  Widget _simulationRow(String label, String value, {bool bold = false}) {
    return Row(
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            color: AppTheme.ink.withValues(alpha: 0.68),
          ),
        ),
        const Spacer(),
        Text(
          value,
          style: TextStyle(
            fontSize: bold ? 13.5 : 12.5,
            fontWeight: bold ? FontWeight.w800 : FontWeight.w700,
            color: AppTheme.primaryDark,
            fontFeatures: AppTheme.tabularFigures,
          ),
        ),
      ],
    );
  }
}

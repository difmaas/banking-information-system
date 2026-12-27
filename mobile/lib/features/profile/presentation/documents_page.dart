import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/theme.dart';
import '../../../core/error/api_exception.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../data/profile_providers.dart';

/// Customer documents with multipart upload.
class DocumentsPage extends ConsumerStatefulWidget {
  const DocumentsPage({super.key});

  @override
  ConsumerState<DocumentsPage> createState() => _DocumentsPageState();
}

class _DocumentsPageState extends ConsumerState<DocumentsPage> {
  bool _uploading = false;

  String _label(String type) {
    return switch (type.toLowerCase()) {
      'ktp' => 'KTP',
      'kk' => 'Kartu Keluarga',
      'slip_gaji' => 'Slip Gaji',
      _ => type.replaceAll('_', ' ').toUpperCase(),
    };
  }

  IconData _icon(String type) {
    return switch (type.toLowerCase()) {
      'ktp' => Icons.badge_outlined,
      'kk' => Icons.family_restroom_rounded,
      'slip_gaji' => Icons.receipt_long_outlined,
      _ => Icons.description_outlined,
    };
  }

  Future<String?> _pickDocumentType() {
    return showModalBottomSheet<String>(
      context: context,
      builder: (sheetContext) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppTheme.ink,
                    borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                  ),
                ),
              ),
              const SizedBox(height: 18),
              const Text(
                'Pilih jenis dokumen',
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.25,
                  color: AppTheme.ink,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Dokumen akan diunggah ke akun Anda.',
                style: AppTheme.typeCaption,
              ),
              const SizedBox(height: 14),
              for (final option in const ['ktp', 'kk', 'slip_gaji']) ...[
                _SheetOption(
                  icon: _icon(option),
                  label: _label(option),
                  onTap: () => Navigator.pop(sheetContext, option),
                ),
                const SizedBox(height: 8),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _upload() async {
    final type = await _pickDocumentType();
    if (type == null || !mounted) return;

    final files = await FilePicker.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf', 'jpg', 'jpeg', 'png'],
    );
    if (files.isEmpty || !mounted) return;

    setState(() => _uploading = true);
    try {
      await ref
          .read(profileRepositoryProvider)
          .uploadDocument(type: type, file: files.first);
      ref.invalidate(documentsProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('${_label(type)} berhasil diunggah.')),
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
      if (mounted) setState(() => _uploading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final documentsAsync = ref.watch(documentsProvider);
    final requirementsAsync = ref.watch(requiredDocumentsProvider);
    final repository = ref.read(profileRepositoryProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Dokumen Nasabah')),
      bottomNavigationBar: BottomActionBar(
        child: FilledButton.icon(
          onPressed: _uploading ? null : _upload,
          icon: _uploading
              ? const SizedBox(
                  height: 16,
                  width: 16,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: Colors.white,
                  ),
                )
              : const Icon(Icons.upload_file_outlined, size: 19),
          label: Text(_uploading ? 'Mengunggah...' : 'Unggah Dokumen'),
        ),
      ),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(documentsProvider);
          ref.invalidate(requiredDocumentsProvider);
          await ref.read(documentsProvider.future);
        },
        child: AsyncContent<List<CustomerDocument>>(
          value: documentsAsync,
          onRetry: () => ref.invalidate(documentsProvider),
          builder: (documents) {
            final requirements = requirementsAsync.value ?? const <String>[];
            final uploadedByType = {
              for (final document in documents) document.type: document,
            };
            final completed = requirements
                .where((type) => uploadedByType.containsKey(type))
                .length;
            final extras = requirements.isEmpty
                ? documents
                : documents
                      .where(
                        (document) => !requirements.contains(document.type),
                      )
                      .toList();

            if (documents.isEmpty && requirements.isEmpty) {
              return ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(20, 24, 20, 32),
                children: const [
                  EmptyView(
                    title: 'Belum ada dokumen',
                    message: 'Unggah dokumen wajib melalui tombol di bawah.',
                    icon: Icons.description_outlined,
                  ),
                ],
              );
            }

            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
              children: [
                if (requirements.isNotEmpty) ...[
                  _CompletenessCard(
                    completed: completed,
                    total: requirements.length,
                  ),
                  const SizedBox(height: 24),
                  const SectionHeader(
                    'Dokumen wajib',
                    subtitle: 'Berkas yang diperlukan untuk pengajuan kredit',
                  ),
                  AppCard(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    children: [
                      for (var i = 0; i < requirements.length; i++) ...[
                        if (i != 0) const ListDivider(),
                        _RequirementRow(
                          icon: _icon(requirements[i]),
                          label: _label(requirements[i]),
                          document: uploadedByType[requirements[i]],
                          size: uploadedByType[requirements[i]] == null
                              ? null
                              : repository.fileSize(
                                  uploadedByType[requirements[i]]!.size,
                                ),
                        ),
                      ],
                    ],
                  ),
                ],
                if (extras.isNotEmpty) ...[
                  if (requirements.isNotEmpty) const SizedBox(height: 24),
                  SectionHeader(
                    requirements.isEmpty ? 'Dokumen terunggah' : 'Dokumen lain',
                  ),
                  AppCard(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    children: [
                      for (var i = 0; i < extras.length; i++) ...[
                        if (i != 0) const ListDivider(),
                        _ExtraDocumentRow(
                          icon: _icon(extras[i].type),
                          label: _label(extras[i].type),
                          name: extras[i].name,
                          size: repository.fileSize(extras[i].size),
                          uploadedAt: Formatters.dateTime(extras[i].uploadedAt),
                        ),
                      ],
                    ],
                  ),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

class _CompletenessCard extends StatelessWidget {
  const _CompletenessCard({required this.completed, required this.total});

  final int completed;
  final int total;

  @override
  Widget build(BuildContext context) {
    final ratio = total == 0 ? 0.0 : (completed / total).clamp(0.0, 1.0);
    final done = completed >= total;
    final remaining = total - completed;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppTheme.lime,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        border: Border.all(color: AppTheme.ink, width: 1.5),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const Text(
                'Kelengkapan dokumen',
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                ),
              ),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                  border: Border.all(color: AppTheme.ink, width: 1),
                ),
                child: Text(
                  '$completed/$total',
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.ink,
                    fontFeatures: AppTheme.tabularFigures,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(AppTheme.radiusPill),
            child: LinearProgressIndicator(
              value: ratio,
              minHeight: 7,
              backgroundColor: Colors.white.withValues(alpha: 0.72),
              color: AppTheme.ink,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            done
                ? 'Semua dokumen wajib sudah lengkap.'
                : '$remaining dokumen wajib belum diunggah.',
            style: const TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AppTheme.ink,
            ),
          ),
        ],
      ),
    );
  }
}

class _SheetOption extends StatelessWidget {
  const _SheetOption({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppTheme.surfaceAlt,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        side: const BorderSide(color: AppTheme.ink, width: 1.1),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
          child: Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: AppTheme.lime,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.ink, width: 1),
                ),
                alignment: Alignment.center,
                child: Icon(icon, size: 18, color: AppTheme.ink),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  label,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.ink,
                  ),
                ),
              ),
              const Icon(
                Icons.chevron_right_rounded,
                size: 20,
                color: AppTheme.muted,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RequirementRow extends StatelessWidget {
  const _RequirementRow({
    required this.icon,
    required this.label,
    required this.document,
    required this.size,
  });

  final IconData icon;
  final String label;
  final CustomerDocument? document;
  final String? size;

  @override
  Widget build(BuildContext context) {
    final complete = document != null;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
          child: Row(
            children: [
              Icon(
                complete
                    ? Icons.check_circle_rounded
                    : Icons.radio_button_unchecked_rounded,
                size: 21,
                color: complete
                    ? AppTheme.success
                    : AppTheme.muted.withValues(alpha: 0.45),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      complete ? '${document!.name} · $size' : 'Belum diunggah',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.typeCaption,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  color: AppTheme.surfaceAlt,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.borderStrong),
                ),
                alignment: Alignment.center,
                child: Icon(icon, size: 17, color: AppTheme.muted),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _ExtraDocumentRow extends StatelessWidget {
  const _ExtraDocumentRow({
    required this.icon,
    required this.label,
    required this.name,
    required this.size,
    required this.uploadedAt,
  });

  final IconData icon;
  final String label;
  final String name;
  final String size;
  final String uploadedAt;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
          child: Row(
            children: [
              Icon(icon, size: 20, color: AppTheme.muted),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      label,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '$name · $size · $uploadedAt',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.typeCaption.copyWith(fontSize: 12),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

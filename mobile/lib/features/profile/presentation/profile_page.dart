import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../../auth/data/auth_providers.dart';
import '../data/profile_providers.dart';

/// Customer profile overview and account actions.
class ProfilePage extends ConsumerWidget {
  const ProfilePage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profileAsync = ref.watch(profileProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Profil')),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(profileProvider);
          await ref.read(profileProvider.future);
        },
        child: AsyncContent<CustomerProfile>(
          value: profileAsync,
          onRetry: () => ref.invalidate(profileProvider),
          builder: (profile) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
            children: [
              _ProfileHeader(profile: profile),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: _ProfileLinkTile(
                      icon: Icons.edit_outlined,
                      title: 'Ubah data diri',
                      subtitle: 'Info pribadi',
                      accent: AppTheme.lime,
                      onTap: () => context.go('/profile/edit'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _ProfileLinkTile(
                      icon: Icons.description_outlined,
                      title: 'Dokumen nasabah',
                      subtitle: 'Berkas wajib',
                      accent: AppTheme.pink,
                      onTap: () => context.go('/profile/documents'),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _ProfileLinkTile(
                icon: Icons.lock_outline_rounded,
                title: 'PIN transaksi',
                subtitle: 'Buat atau ubah PIN pembayaran',
                accent: AppTheme.lime,
                wide: true,
                onTap: () => context.go('/profile/pin'),
              ),
              const SizedBox(height: 12),
              _ProfileLinkTile(
                icon: Icons.history_edu_outlined,
                title: 'Riwayat kredit',
                subtitle: 'Catatan SLIK & kolektibilitas',
                accent: AppTheme.sky,
                wide: true,
                onTap: () => context.go('/profile/credit-history'),
              ),
              const SizedBox(height: 26),
              const SectionHeader(
                'Ringkasan finansial',
                subtitle: 'Data penghasilan dan pengeluaran bulanan',
              ),
              Row(
                children: [
                  Expanded(
                    child: _SummaryTile(
                      label: 'Penghasilan bulanan',
                      value: Formatters.currency(profile.monthlyIncome),
                      background: AppTheme.lime,
                      accent: AppTheme.ink,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _SummaryTile(
                      label: 'Pengeluaran bulanan',
                      value: Formatters.currency(profile.monthlyExpense),
                      background: AppTheme.pinkTint,
                      accent: AppTheme.pink,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 26),
              const SectionHeader('Data nasabah'),
              AppCard(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 10,
                ),
                children: [
                  InfoRow('NIK', profile.nik),
                  InfoRow(
                    'Telepon',
                    profile.phone.isEmpty ? '-' : profile.phone,
                  ),
                  InfoRow(
                    'Alamat',
                    profile.address.isEmpty ? '-' : profile.address,
                  ),
                  InfoRow(
                    'Pekerjaan',
                    profile.occupation.isEmpty ? '-' : profile.occupation,
                  ),
                  InfoRow(
                    'Lama bekerja',
                    profile.workDuration == null
                        ? '-'
                        : '${profile.workDuration} tahun',
                  ),
                  InfoRow('Kolektibilitas', profile.collectibility),
                ],
              ),
              const SizedBox(height: 20),
              OutlinedButton.icon(
                onPressed: () => _logout(context, ref),
                icon: const Icon(Icons.logout_rounded, size: 18),
                label: const Text('Keluar dari akun'),
                style: OutlinedButton.styleFrom(
                  foregroundColor: AppTheme.danger,
                  side: BorderSide(
                    color: AppTheme.danger.withValues(alpha: 0.45),
                    width: 1.2,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _logout(BuildContext context, WidgetRef ref) async {
    await ref.read(authControllerProvider.notifier).logout();
    if (context.mounted) context.go('/login');
  }
}

class _ProfileHeader extends StatelessWidget {
  const _ProfileHeader({required this.profile});

  final CustomerProfile profile;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(16),
      elevated: true,
      children: [
        Row(
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: AppTheme.lime,
                border: Border.all(color: AppTheme.ink, width: 1.5),
              ),
              alignment: Alignment.center,
              child: Text(
                Formatters.initial(profile.name),
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                ),
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    profile.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      height: 1.25,
                      letterSpacing: -0.35,
                      color: AppTheme.ink,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    profile.email,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.typeCaption.copyWith(fontSize: 12.5),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: AppTheme.limeTint,
                borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                border: Border.all(color: AppTheme.ink, width: 1),
              ),
              child: const Text(
                'Nasabah',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _SummaryTile extends StatelessWidget {
  const _SummaryTile({
    required this.label,
    required this.value,
    required this.background,
    required this.accent,
  });

  final String label;
  final String value;
  final Color background;
  final Color accent;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: AppTheme.cardDecoration(color: background),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 8,
                height: 8,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: accent,
                ),
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.ink,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: AppTheme.ink,
                fontFeatures: AppTheme.tabularFigures,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _ProfileLinkTile extends StatelessWidget {
  const _ProfileLinkTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.accent,
    required this.onTap,
    this.wide = false,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final Color accent;
  final VoidCallback onTap;
  final bool wide;

  @override
  Widget build(BuildContext context) {
    final foreground = accent == AppTheme.blue ? Colors.white : AppTheme.ink;
    final iconBox = Container(
      width: 40,
      height: 40,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: accent,
        border: Border.all(color: AppTheme.ink, width: 1.1),
      ),
      alignment: Alignment.center,
      child: Icon(icon, size: 20, color: foreground),
    );

    final arrow = Container(
      width: 26,
      height: 26,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: AppTheme.surfaceAlt,
        border: Border.all(color: AppTheme.ink, width: 1),
      ),
      alignment: Alignment.center,
      child: const Icon(
        Icons.arrow_outward_rounded,
        size: 14,
        color: AppTheme.ink,
      ),
    );

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Material(
        color: AppTheme.surface,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusLg),
          side: const BorderSide(color: AppTheme.ink, width: 1.25),
        ),
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: wide
                ? Row(
                    children: [
                      iconBox,
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              title,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.ink,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              subtitle,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12,
                                color: AppTheme.muted,
                              ),
                            ),
                          ],
                        ),
                      ),
                      arrow,
                    ],
                  )
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(children: [iconBox, const Spacer(), arrow]),
                      const SizedBox(height: 14),
                      Text(
                        title,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.ink,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppTheme.muted,
                        ),
                      ),
                    ],
                  ),
          ),
        ),
      ),
    );
  }
}

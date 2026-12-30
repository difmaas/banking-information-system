import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../../loans/data/loan_providers.dart';
import '../../profile/data/profile_providers.dart';

/// Customer dashboard with a credit summary and shortcuts to main features.
class DashboardPage extends ConsumerWidget {
  const DashboardPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profileAsync = ref.watch(profileProvider);
    final loansAsync = ref.watch(loansProvider);
    final nextInstallmentAsync = ref.watch(nextInstallmentProvider);
    final notificationsAsync = ref.watch(notificationsProvider);

    final userName = profileAsync.value?.name ?? 'Nasabah';
    final notifications =
        notificationsAsync.value ?? const <LoanNotification>[];
    final loans = loansAsync.value ?? const <Loan>[];
    final outstanding = loans
        .where((loan) => loan.isActive)
        .fold<double>(0, (sum, loan) => sum + loan.outstanding);
    final next = nextInstallmentAsync.value;
    final loadingSummary = loansAsync.isLoading && !loansAsync.hasValue;
    final nextLoading =
        nextInstallmentAsync.isLoading && !nextInstallmentAsync.hasValue;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.dark,
      child: Scaffold(
        backgroundColor: AppTheme.background,
        body: SafeArea(
          bottom: false,
          child: RefreshIndicator(
            color: AppTheme.primary,
            onRefresh: () async {
              ref.invalidate(loansProvider);
              ref.invalidate(profileProvider);
              ref.invalidate(nextInstallmentProvider);
              ref.invalidate(notificationsProvider);
              await ref.read(loansProvider.future);
            },
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 16, 20, 36),
              children: [
                _DashboardHeader(
                  userName: userName,
                  onProfile: () => context.go('/profile'),
                ),
                const SizedBox(height: 20),
                SummaryHeroCard(
                  label: 'Sisa pinjaman aktif',
                  amount: loadingSummary
                      ? '••••••'
                      : Formatters.currency(outstanding),
                  icon: Icons.account_balance_wallet_outlined,
                  footer: _NextInstallmentFooter(
                    next: next,
                    loading: nextLoading,
                    onTap: () => context.go('/installments'),
                  ),
                ),
                const SizedBox(height: 16),
                FilledButton.icon(
                  onPressed: () => context.go('/loans/apply'),
                  icon: const Icon(Icons.add_rounded, size: 20),
                  label: const Text('Ajukan Kredit'),
                ),
                if (notifications.isNotEmpty) ...[
                  const SizedBox(height: 28),
                  SectionHeader(
                    'Notifikasi',
                    subtitle: '${notifications.length} pemberitahuan',
                  ),
                  AppCard(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    children: [
                      for (
                        var i = 0;
                        i < notifications.take(3).length;
                        i++
                      ) ...[
                        if (i != 0) const ListDivider(indent: 16),
                        _NotificationRow(notification: notifications[i]),
                      ],
                    ],
                  ),
                ],
                const SizedBox(height: 28),
                const SectionHeader(
                  'Layanan',
                  subtitle: 'Akses cepat fitur utama',
                ),
                _BentoWideActionTile(
                  icon: Icons.account_balance_outlined,
                  label: 'Rekening Nasabah',
                  subtitle: 'Saldo dan mutasi rekening',
                  accent: AppTheme.lime,
                  onTap: () => context.go('/profile/account'),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: _BentoActionTile(
                        icon: Icons.account_balance_wallet_outlined,
                        label: 'Pinjaman',
                        subtitle: 'Daftar pengajuan',
                        accent: AppTheme.lime,
                        onTap: () => context.go('/loans'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: _BentoActionTile(
                        icon: Icons.receipt_long_outlined,
                        label: 'Angsuran',
                        subtitle: 'Jadwal tagihan',
                        accent: AppTheme.sky,
                        onTap: () => context.go('/installments'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: _BentoActionTile(
                        icon: Icons.description_outlined,
                        label: 'Dokumen',
                        subtitle: 'Berkas persyaratan',
                        accent: AppTheme.pink,
                        onTap: () => context.go('/profile/documents'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: _BentoActionTile(
                        icon: Icons.history_edu_outlined,
                        label: 'Riwayat Kredit',
                        subtitle: 'Catatan SLIK',
                        accent: AppTheme.blue,
                        onTap: () => context.go('/profile/credit-history'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 28),
                SectionHeader(
                  'Pengajuan terbaru',
                  subtitle: loans.isEmpty ? null : '${loans.length} pengajuan',
                  action: TextButton(
                    onPressed: () => context.go('/loans'),
                    style: TextButton.styleFrom(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      minimumSize: const Size(0, 32),
                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    ),
                    child: const Text('Lihat semua'),
                  ),
                ),
                AsyncContent<List<Loan>>(
                  value: loansAsync,
                  isEmpty: (items) => items.isEmpty,
                  emptyTitle: 'Belum ada pengajuan',
                  emptyMessage: 'Ajukan kredit pertama Anda sekarang.',
                  emptyIcon: Icons.account_balance_wallet_outlined,
                  onRetry: () => ref.invalidate(loansProvider),
                  builder: (items) {
                    final visible = items.take(3).toList();
                    return AppCard(
                      padding: const EdgeInsets.symmetric(vertical: 4),
                      children: [
                        for (var i = 0; i < visible.length; i++) ...[
                          if (i != 0) const ListDivider(),
                          _LoanRow(
                            loan: visible[i],
                            onTap: () => context.go('/loans/${visible[i].id}'),
                          ),
                        ],
                      ],
                    );
                  },
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _DashboardHeader extends StatelessWidget {
  const _DashboardHeader({required this.userName, required this.onProfile});

  final String userName;
  final VoidCallback onProfile;

  String get _firstName {
    final parts = userName.trim().split(RegExp(r'\s+'));
    return parts.isEmpty || parts.first.isEmpty ? 'Nasabah' : parts.first;
  }

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Selamat datang',
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.muted,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                'Halo, $_firstName',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.typeHeadline.copyWith(fontSize: 23),
              ),
            ],
          ),
        ),
        const SizedBox(width: 12),
        Semantics(
          button: true,
          label: 'Buka profil',
          child: InkWell(
            onTap: onProfile,
            customBorder: const CircleBorder(),
            child: Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: AppTheme.lime,
                border: Border.all(color: AppTheme.ink, width: 1.5),
                boxShadow: AppTheme.hardShadowSm,
              ),
              alignment: Alignment.center,
              child: Text(
                Formatters.initial(userName),
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class _NextInstallmentFooter extends StatelessWidget {
  const _NextInstallmentFooter({
    required this.next,
    required this.loading,
    required this.onTap,
  });

  final Installment? next;
  final bool loading;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return Row(
        children: [
          const SizedBox(
            width: 14,
            height: 14,
            child: CircularProgressIndicator(
              strokeWidth: 1.8,
              color: AppTheme.lime,
            ),
          ),
          const SizedBox(width: 8),
          Text(
            'Memuat angsuran berikutnya',
            style: TextStyle(
              fontSize: 12.5,
              color: Colors.white.withValues(alpha: 0.72),
            ),
          ),
        ],
      );
    }

    if (next == null) {
      return Row(
        children: [
          const Icon(
            Icons.check_circle_outline_rounded,
            size: 16,
            color: AppTheme.lime,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              'Tidak ada angsuran tertunda',
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w500,
                color: Colors.white.withValues(alpha: 0.8),
              ),
            ),
          ),
        ],
      );
    }

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.09),
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Angsuran berikutnya',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.lime,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'Jatuh tempo ${Formatters.date(next!.dueDate)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w500,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Text(
                Formatters.currency(next!.amount),
                style: const TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.lime,
                  fontFeatures: AppTheme.tabularFigures,
                ),
              ),
              const SizedBox(width: 2),
              const Icon(
                Icons.chevron_right_rounded,
                size: 18,
                color: AppTheme.lime,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _NotificationRow extends StatelessWidget {
  const _NotificationRow({required this.notification});

  final LoanNotification notification;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: notification.isUnread
                  ? AppTheme.lime
                  : AppTheme.surfaceAlt,
              border: Border.all(color: AppTheme.ink, width: 1.1),
            ),
            alignment: Alignment.center,
            child: Icon(
              Icons.notifications_active_outlined,
              size: 18,
              color: AppTheme.ink,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        notification.title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.ink,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    StatusChip(notification.status),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  notification.message,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.typeCaption,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _LoanRow extends StatelessWidget {
  const _LoanRow({required this.loan, required this.onTap});

  final Loan loan;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loan.product,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.ink,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    Formatters.date(loan.appliedAt ?? loan.createdAt),
                    style: AppTheme.typeCaption,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  Formatters.currency(loan.amount),
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.ink,
                    fontFeatures: AppTheme.tabularFigures,
                  ),
                ),
                const SizedBox(height: 4),
                StatusChip(loan.status),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _BentoWideActionTile extends StatelessWidget {
  const _BentoWideActionTile({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.accent,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final String subtitle;
  final Color accent;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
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
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: accent,
                    border: Border.all(color: AppTheme.ink, width: 1.1),
                  ),
                  alignment: Alignment.center,
                  child: Icon(icon, size: 20, color: AppTheme.ink),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 14,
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
                const SizedBox(width: 8),
                Container(
                  width: 28,
                  height: 28,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: AppTheme.surfaceAlt,
                    border: Border.all(color: AppTheme.ink, width: 1),
                  ),
                  alignment: Alignment.center,
                  child: const Icon(
                    Icons.arrow_forward_rounded,
                    size: 15,
                    color: AppTheme.ink,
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

class _BentoActionTile extends StatelessWidget {
  const _BentoActionTile({
    required this.icon,
    required this.label,
    required this.subtitle,
    required this.accent,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final String subtitle;
  final Color accent;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final foreground = accent == AppTheme.blue ? Colors.white : AppTheme.ink;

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
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: accent,
                        border: Border.all(color: AppTheme.ink, width: 1.1),
                      ),
                      alignment: Alignment.center,
                      child: Icon(icon, size: 20, color: foreground),
                    ),
                    const Spacer(),
                    Container(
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
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Text(
                  label,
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
                  style: const TextStyle(fontSize: 12, color: AppTheme.muted),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

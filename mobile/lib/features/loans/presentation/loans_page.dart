import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../data/loan_providers.dart';

/// List of loan applications and their current statuses.
class LoansPage extends ConsumerStatefulWidget {
  const LoansPage({super.key});

  @override
  ConsumerState<LoansPage> createState() => _LoansPageState();
}

class _LoansPageState extends ConsumerState<LoansPage> {
  int _filter = 0;

  @override
  Widget build(BuildContext context) {
    final loansAsync = ref.watch(loansProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Pinjaman'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: FilledButton.icon(
              onPressed: () => context.go('/loans/apply'),
              icon: const Icon(Icons.add_rounded, size: 18),
              label: const Text('Ajukan'),
              style: FilledButton.styleFrom(
                minimumSize: const Size(0, 38),
                padding: const EdgeInsets.symmetric(horizontal: 14),
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                visualDensity: VisualDensity.compact,
                shape: const StadiumBorder(),
                textStyle: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(loansProvider);
          await ref.read(loansProvider.future);
        },
        child: AsyncContent<List<Loan>>(
          value: loansAsync,
          isEmpty: (loans) => loans.isEmpty,
          emptyTitle: 'Belum ada pengajuan',
          emptyMessage: 'Tekan Ajukan untuk membuat pengajuan pertama Anda.',
          emptyIcon: Icons.account_balance_wallet_outlined,
          onRetry: () => ref.invalidate(loansProvider),
          builder: (loans) {
            final active = loans.where((loan) => loan.isActive).toList();
            final pending = loans
                .where((loan) => loan.status.toLowerCase().contains('diajukan'))
                .length;
            final outstanding = active.fold<double>(
              0,
              (sum, loan) => sum + loan.outstanding,
            );
            final filtered = switch (_filter) {
              0 => loans,
              1 => active,
              _ => loans.where((loan) => !loan.isActive).toList(),
            };

            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
              children: [
                SummaryHeroCard(
                  label: 'Total sisa pokok',
                  amount: Formatters.currency(outstanding),
                  icon: Icons.account_balance_wallet_outlined,
                  badge: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      HeroPill(
                        label: '${active.length} aktif',
                        highlight: true,
                      ),
                      if (pending > 0) HeroPill(label: '$pending diajukan'),
                      HeroPill(label: '${loans.length} total'),
                    ],
                  ),
                ),
                const SizedBox(height: 22),
                SectionTabs(
                  labels: const ['Semua', 'Aktif', 'Riwayat'],
                  selected: _filter,
                  onChanged: (index) => setState(() => _filter = index),
                ),
                const SizedBox(height: 14),
                if (filtered.isEmpty)
                  EmptyView(
                    title: _filter == 1
                        ? 'Tidak ada pinjaman aktif'
                        : 'Belum ada riwayat',
                    message: _filter == 1
                        ? 'Pengajuan yang masih berjalan akan muncul di sini.'
                        : 'Pinjaman yang sudah selesai atau ditolak akan muncul di sini.',
                    icon: Icons.account_balance_wallet_outlined,
                  )
                else
                  for (var i = 0; i < filtered.length; i++) ...[
                    if (i != 0) const SizedBox(height: 12),
                    _LoanCard(
                      loan: filtered[i],
                      onTap: () => context.go('/loans/${filtered[i].id}'),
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

class _LoanCard extends StatelessWidget {
  const _LoanCard({required this.loan, required this.onTap});

  final Loan loan;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final progress = loan.amount <= 0
        ? 0.0
        : (loan.outstanding / loan.amount).clamp(0.0, 1.0).toDouble();

    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.all(16),
      children: [
        Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: AppTheme.lime,
                border: Border.all(color: AppTheme.ink, width: 1.25),
              ),
              alignment: Alignment.center,
              child: const Icon(
                Icons.account_balance_wallet_outlined,
                size: 21,
                color: AppTheme.ink,
              ),
            ),
            const SizedBox(width: AppTheme.spaceSm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    loan.product,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.ink,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Diajukan ${Formatters.date(loan.appliedAt ?? loan.createdAt)}',
                    style: AppTheme.typeCaption,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusChip(loan.status),
          ],
        ),
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: AppTheme.surfaceAlt,
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            border: Border.all(color: AppTheme.borderStrong),
          ),
          child: Column(
            children: [
              Row(
                children: [
                  Expanded(
                    child: _LoanStat(
                      label: 'Plafon',
                      value: Formatters.currency(loan.amount),
                    ),
                  ),
                  const SizedBox(width: 20),
                  Expanded(
                    child: _LoanStat(
                      label: 'Sisa pokok',
                      value: Formatters.currency(loan.outstanding),
                      alignEnd: true,
                    ),
                  ),
                ],
              ),
              if (loan.isActive && loan.amount > 0) ...[
                const SizedBox(height: 12),
                ClipRRect(
                  borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                  child: LinearProgressIndicator(
                    value: progress,
                    minHeight: 6,
                    backgroundColor: AppTheme.border,
                  ),
                ),
                const SizedBox(height: 8),
                Align(
                  alignment: Alignment.centerLeft,
                  child: Text(
                    '${loan.tenorMonths} bulan tenor · sisa ${(progress * 100).round()}% dari plafon',
                    style: AppTheme.typeCaption.copyWith(fontSize: 12),
                  ),
                ),
              ] else ...[
                const SizedBox(height: 10),
                Align(
                  alignment: Alignment.centerLeft,
                  child: Text(
                    '${loan.tenorMonths} bulan tenor',
                    style: AppTheme.typeCaption.copyWith(fontSize: 12),
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _LoanStat extends StatelessWidget {
  const _LoanStat({
    required this.label,
    required this.value,
    this.alignEnd = false,
  });

  final String label;
  final String value;
  final bool alignEnd;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: alignEnd
          ? CrossAxisAlignment.end
          : CrossAxisAlignment.start,
      children: [
        Text(label, style: AppTheme.typeCaption.copyWith(fontSize: 12)),
        const SizedBox(height: 3),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: alignEnd ? Alignment.centerRight : Alignment.centerLeft,
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w800,
              color: AppTheme.ink,
              fontFeatures: AppTheme.tabularFigures,
            ),
          ),
        ),
      ],
    );
  }
}

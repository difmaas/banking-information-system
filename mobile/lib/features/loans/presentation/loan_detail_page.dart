import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../data/loan_providers.dart';
import 'loan_payment_sheet.dart';

/// Loan detail with installment schedule and payment history tabs.
class LoanDetailPage extends ConsumerStatefulWidget {
  const LoanDetailPage({super.key, required this.loanId});

  final int loanId;

  @override
  ConsumerState<LoanDetailPage> createState() => _LoanDetailPageState();
}

class _LoanDetailPageState extends ConsumerState<LoanDetailPage> {
  int _tab = 0;

  Future<void> _payInstallment(
    Installment item,
    List<Installment> installments,
  ) async {
    final result = await showLoanPaymentSheet(
      context,
      loanId: widget.loanId,
      installment: item,
      installments: installments,
    );
    if (result != null && mounted) {
      await showPaymentSuccessDialog(context, result, payoff: false);
    }
  }

  Future<void> _payoff() async {
    final result = await showLoanPaymentSheet(
      context,
      loanId: widget.loanId,
      payoff: true,
    );
    if (result != null && mounted) {
      await showPaymentSuccessDialog(context, result, payoff: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final loanAsync = ref.watch(loanDetailProvider(widget.loanId));
    final installmentsAsync = ref.watch(installmentsProvider(widget.loanId));
    final paymentsAsync = ref.watch(paymentsProvider(widget.loanId));

    return Scaffold(
      appBar: AppBar(title: const Text('Detail Pinjaman')),
      body: AsyncContent<Loan>(
        value: loanAsync,
        onRetry: () => ref.invalidate(loanDetailProvider(widget.loanId)),
        builder: (loan) => RefreshIndicator(
          color: AppTheme.primary,
          onRefresh: () async {
            ref.invalidate(loanDetailProvider(widget.loanId));
            ref.invalidate(installmentsProvider(widget.loanId));
            ref.invalidate(paymentsProvider(widget.loanId));
            await ref.read(loanDetailProvider(widget.loanId).future);
          },
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
            children: [
              _LoanHeroCard(loan: loan),
              if (loan.isActive) ...[
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  key: const Key('loan-payoff-button'),
                  onPressed: _payoff,
                  icon: const Icon(Icons.task_alt_rounded, size: 18),
                  label: const Text('Lunasi Pinjaman'),
                ),
              ],
              if (loan.rejectionReason != null &&
                  loan.rejectionReason!.isNotEmpty) ...[
                const SizedBox(height: 14),
                _RejectionNotice(reason: loan.rejectionReason!),
              ],
              if (loan.timeline.isNotEmpty) ...[
                const SizedBox(height: 14),
                AppCard(
                  title: 'Status pengajuan',
                  children: [
                    for (var i = 0; i < loan.timeline.length; i++)
                      _TimelineStep(
                        step: loan.timeline[i],
                        isLast: i == loan.timeline.length - 1,
                      ),
                  ],
                ),
              ],
              const SizedBox(height: 14),
              AppCard(
                title: 'Informasi pinjaman',
                children: [
                  InfoRow('Tujuan', loan.purpose.isEmpty ? '-' : loan.purpose),
                  InfoRow('Suku bunga', '${loan.interestRate}%'),
                  InfoRow(
                    'Diajukan',
                    Formatters.date(loan.appliedAt ?? loan.createdAt),
                  ),
                  if (loan.approvedAt != null)
                    InfoRow('Disetujui', Formatters.date(loan.approvedAt)),
                  if (loan.disbursedAt != null)
                    InfoRow('Dicairkan', Formatters.date(loan.disbursedAt)),
                ],
              ),
              const SizedBox(height: 22),
              SectionTabs(
                labels: const ['Jadwal Angsuran', 'Riwayat Bayar'],
                selected: _tab,
                onChanged: (index) => setState(() => _tab = index),
              ),
              const SizedBox(height: 14),
              AnimatedSwitcher(
                duration: const Duration(milliseconds: 220),
                switchInCurve: Curves.easeOutCubic,
                switchOutCurve: Curves.easeInCubic,
                child: _tab == 0
                    ? AsyncContent<List<Installment>>(
                        key: const ValueKey('installments'),
                        value: installmentsAsync,
                        isEmpty: (items) => items.isEmpty,
                        emptyTitle: 'Belum ada jadwal angsuran',
                        emptyMessage:
                            'Jadwal dibuat setelah pinjaman dicairkan.',
                        emptyIcon: Icons.event_note_outlined,
                        onRetry: () =>
                            ref.invalidate(installmentsProvider(widget.loanId)),
                        builder: (items) => AppCard(
                          padding: const EdgeInsets.symmetric(vertical: 4),
                          children: [
                            for (var i = 0; i < items.length; i++) ...[
                              if (i != 0) const ListDivider(),
                              InstallmentRow(
                                item: items[i],
                                showBreakdown: true,
                                onPay: items[i].isPayable
                                    ? () => _payInstallment(items[i], items)
                                    : null,
                              ),
                            ],
                          ],
                        ),
                      )
                    : AsyncContent<List<Payment>>(
                        key: const ValueKey('payments'),
                        value: paymentsAsync,
                        isEmpty: (items) => items.isEmpty,
                        emptyTitle: 'Belum ada pembayaran',
                        emptyMessage: 'Riwayat pembayaran akan muncul di sini.',
                        emptyIcon: Icons.receipt_long_outlined,
                        onRetry: () =>
                            ref.invalidate(paymentsProvider(widget.loanId)),
                        builder: (items) => AppCard(
                          padding: const EdgeInsets.symmetric(vertical: 4),
                          children: [
                            for (var i = 0; i < items.length; i++) ...[
                              if (i != 0) const ListDivider(),
                              PaymentRow(item: items[i]),
                            ],
                          ],
                        ),
                      ),
              ),
              const SizedBox(height: 18),
              OutlinedButton.icon(
                onPressed: () => context.go('/installments'),
                icon: const Icon(Icons.receipt_long_outlined, size: 18),
                label: const Text('Lihat semua angsuran'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _LoanHeroCard extends StatelessWidget {
  const _LoanHeroCard({required this.loan});

  final Loan loan;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppTheme.radiusXl),
        boxShadow: AppTheme.hardShadow,
      ),
      child: Container(
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(AppTheme.radiusXl),
          border: Border.all(color: AppTheme.ink, width: 1.5),
          gradient: const LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [AppTheme.heroStart, AppTheme.heroEnd],
          ),
        ),
        child: Stack(
          children: [
            Positioned(
              right: -58,
              top: -70,
              child: IgnorePointer(
                child: Container(
                  width: 180,
                  height: 180,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.07),
                      width: 28,
                    ),
                  ),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        width: 42,
                        height: 42,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: AppTheme.lime,
                          border: Border.all(color: AppTheme.ink, width: 1.25),
                        ),
                        alignment: Alignment.center,
                        child: const Icon(
                          Icons.account_balance_wallet_outlined,
                          size: 20,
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
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                                height: 1.3,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              'Diajukan ${Formatters.date(loan.appliedAt ?? loan.createdAt)}',
                              style: TextStyle(
                                fontSize: 12,
                                color: Colors.white.withValues(alpha: 0.64),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      StatusChip(loan.status, onDark: true),
                    ],
                  ),
                  const SizedBox(height: 18),
                  Text(
                    'Plafon pinjaman',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: Colors.white.withValues(alpha: 0.68),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(
                        Formatters.currency(loan.amount),
                        style: AppTheme.typeAmountLarge.copyWith(fontSize: 30),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: _HeroMetric(
                          label: 'Sisa pokok',
                          value: Formatters.currency(loan.outstanding),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _HeroMetric(
                          label: 'Tenor',
                          value: '${loan.tenorMonths} bulan',
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HeroMetric extends StatelessWidget {
  const _HeroMetric({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: Colors.white.withValues(alpha: 0.14)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.white.withValues(alpha: 0.68),
            ),
          ),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: const TextStyle(
                fontSize: 14.5,
                fontWeight: FontWeight.w800,
                color: Colors.white,
                fontFeatures: AppTheme.tabularFigures,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _RejectionNotice extends StatelessWidget {
  const _RejectionNotice({required this.reason});

  final String reason;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppTheme.dangerTint,
        borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        border: Border.all(color: AppTheme.danger, width: 1.25),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppTheme.danger.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppTheme.danger, width: 1),
            ),
            alignment: Alignment.center,
            child: const Icon(
              Icons.error_outline_rounded,
              size: 19,
              color: AppTheme.danger,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Pengajuan ditolak',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.danger,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  reason,
                  style: const TextStyle(
                    fontSize: 12.5,
                    height: 1.45,
                    color: AppTheme.ink,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _TimelineStep extends StatelessWidget {
  const _TimelineStep({required this.step, required this.isLast});

  final LoanTimelineStep step;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    final color = step.isRejected
        ? AppTheme.danger
        : step.isDone
        ? AppTheme.success
        : step.isCurrent
        ? AppTheme.primary
        : AppTheme.muted;
    final icon = step.isRejected
        ? Icons.close_rounded
        : step.isDone
        ? Icons.check_rounded
        : step.isCurrent
        ? Icons.radio_button_checked_rounded
        : Icons.circle_outlined;

    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: 28,
                height: 28,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: color.withValues(alpha: 0.35)),
                ),
                alignment: Alignment.center,
                child: Icon(icon, size: 15, color: color),
              ),
              if (!isLast)
                Container(
                  width: 1.5,
                  height: 26,
                  margin: const EdgeInsets.symmetric(vertical: 3),
                  color: AppTheme.border,
                ),
            ],
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    step.label,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: step.isRejected || step.isCurrent || step.isDone
                          ? AppTheme.ink
                          : AppTheme.muted,
                    ),
                  ),
                  if (step.at != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(
                        Formatters.dateTime(step.at),
                        style: AppTheme.typeCaption.copyWith(fontSize: 12),
                      ),
                    ),
                  if (step.note != null && step.note!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(
                        step.note!,
                        style: TextStyle(
                          fontSize: 12,
                          height: 1.4,
                          color: step.isRejected
                              ? AppTheme.danger
                              : AppTheme.muted,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

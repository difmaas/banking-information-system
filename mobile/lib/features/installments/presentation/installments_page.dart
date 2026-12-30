import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../../loans/data/loan_providers.dart';
import '../../loans/presentation/loan_payment_sheet.dart';

/// Combined installment schedule and payment history across all loans.
class InstallmentsPage extends ConsumerStatefulWidget {
  const InstallmentsPage({super.key});

  @override
  ConsumerState<InstallmentsPage> createState() => _InstallmentsPageState();
}

class _InstallmentsPageState extends ConsumerState<InstallmentsPage> {
  int _tab = 0;

  Future<void> _pay(Installment item, List<Installment> installments) async {
    if (!item.isPayable || item.loanId <= 0) return;
    final result = await showLoanPaymentSheet(
      context,
      loanId: item.loanId,
      installment: item,
      installments: installments
          .where((installment) => installment.loanId == item.loanId)
          .toList(),
    );
    if (result != null && mounted) {
      await showPaymentSuccessDialog(context, result, payoff: false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final installmentsAsync = ref.watch(allInstallmentsProvider);
    final paymentsAsync = ref.watch(allPaymentsProvider);

    final installments = installmentsAsync.value ?? const <Installment>[];
    final unpaid = installments.where((item) => !item.isPaid).toList()
      ..sort((a, b) => a.dueDate.compareTo(b.dueDate));
    final totalUnpaid = unpaid.fold<double>(
      0,
      (sum, item) => sum + item.amount,
    );
    final loading = installmentsAsync.isLoading && !installmentsAsync.hasValue;
    final failed = installmentsAsync.hasError && !installmentsAsync.hasValue;

    return Scaffold(
      appBar: AppBar(title: const Text('Angsuran')),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(loansProvider);
          ref.invalidate(allInstallmentsProvider);
          ref.invalidate(allPaymentsProvider);
          await ref.read(allInstallmentsProvider.future);
        },
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 32),
          children: [
            SummaryHeroCard(
              label: 'Total tagihan belum lunas',
              amount: loading
                  ? '••••••'
                  : failed
                  ? '—'
                  : Formatters.currency(totalUnpaid),
              icon: Icons.receipt_long_outlined,
              badge: loading || failed
                  ? HeroPill(
                      label: loading
                          ? 'Memuat tagihan...'
                          : 'Tagihan belum tersedia',
                    )
                  : Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        HeroPill(
                          label: '${unpaid.length} angsuran belum lunas',
                          highlight: unpaid.isEmpty,
                        ),
                        if (unpaid.isNotEmpty)
                          HeroPill(
                            label:
                                'Jatuh tempo ${Formatters.date(unpaid.first.dueDate)}',
                          ),
                      ],
                    ),
            ),
            const SizedBox(height: 22),
            SectionTabs(
              labels: const ['Jadwal Angsuran', 'Riwayat Pembayaran'],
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
                      key: const ValueKey('schedule'),
                      value: installmentsAsync,
                      isEmpty: (items) => items.isEmpty,
                      emptyTitle: 'Belum ada angsuran',
                      emptyMessage:
                          'Jadwal angsuran muncul setelah pinjaman dicairkan.',
                      emptyIcon: Icons.event_note_outlined,
                      onRetry: () => ref.invalidate(allInstallmentsProvider),
                      builder: (items) => AppCard(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        children: [
                          for (var i = 0; i < items.length; i++) ...[
                            if (i != 0) const ListDivider(),
                            InstallmentRow(
                              item: items[i],
                              onPay: items[i].isPayable && items[i].loanId > 0
                                  ? () => _pay(items[i], items)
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
                      emptyMessage:
                          'Bukti pembayaran angsuran akan muncul di sini.',
                      emptyIcon: Icons.receipt_long_outlined,
                      onRetry: () => ref.invalidate(allPaymentsProvider),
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
          ],
        ),
      ),
    );
  }
}

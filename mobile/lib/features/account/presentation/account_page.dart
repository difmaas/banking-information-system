import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../data/account_providers.dart';

/// Customer rekening summary with mutation history.
class AccountPage extends ConsumerWidget {
  const AccountPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final accountAsync = ref.watch(accountProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Rekening Nasabah')),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(accountProvider);
          await ref.read(accountProvider.future);
        },
        child: AsyncContent<CustomerAccount>(
          value: accountAsync,
          onRetry: () => ref.invalidate(accountProvider),
          builder: (account) {
            final mutations = account.mutations;

            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 36),
              children: [
                SummaryHeroCard(
                  label: 'Saldo rekening',
                  amount: Formatters.currency(account.balance),
                  icon: Icons.account_balance_outlined,
                  caption: '${account.bankName} · ${account.accountNumber}',
                  badge: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      HeroPill(
                        label: account.accountHolderName,
                        highlight: true,
                      ),
                      HeroPill(label: '${mutations.length} mutasi'),
                    ],
                  ),
                ),
                const SizedBox(height: 24),
                SectionHeader(
                  'Mutasi Rekening',
                  subtitle: 'Riwayat transaksi rekening Anda',
                ),
                if (mutations.isEmpty)
                  const AppCard(
                    padding: EdgeInsets.zero,
                    children: [
                      EmptyView(
                        title: 'Belum ada mutasi rekening',
                        message:
                            'Transaksi pencairan dan pembayaran angsuran akan tampil di sini.',
                        icon: Icons.account_balance_outlined,
                      ),
                    ],
                  )
                else
                  AppCard(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    children: [
                      for (var i = 0; i < mutations.length; i++) ...[
                        if (i != 0) const ListDivider(indent: 62),
                        _MutationRow(mutation: mutations[i]),
                      ],
                    ],
                  ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _MutationRow extends StatelessWidget {
  const _MutationRow({required this.mutation});

  final AccountMutation mutation;

  IconData get _icon {
    if (mutation.isDisbursement) return Icons.south_west_rounded;
    if (mutation.isPayment) return Icons.north_east_rounded;
    if (mutation.isReversal) return Icons.undo_rounded;
    if (mutation.isTopUp) return Icons.add_rounded;
    return Icons.swap_horiz_rounded;
  }

  @override
  Widget build(BuildContext context) {
    final incoming = mutation.isIncoming;
    final sign = incoming ? '+' : '-';

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: incoming ? AppTheme.lime : AppTheme.sky,
              border: Border.all(color: AppTheme.ink, width: 1.1),
            ),
            alignment: Alignment.center,
            child: Icon(_icon, size: 18, color: AppTheme.ink),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  mutation.typeLabel,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.ink,
                  ),
                ),
                if (mutation.description.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    mutation.description,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.typeCaption,
                  ),
                ],
                const SizedBox(height: 3),
                Text(
                  '${mutation.reference} · ${Formatters.dateTime(mutation.transferredAt)}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.typeCaption.copyWith(fontSize: 11),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '$sign ${Formatters.currency(mutation.amount)}',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  fontFeatures: AppTheme.tabularFigures,
                  color: incoming ? AppTheme.success : AppTheme.ink,
                ),
              ),
              const SizedBox(height: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: AppTheme.surfaceAlt,
                  borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                  border: Border.all(color: AppTheme.border),
                ),
                child: Text(
                  mutation.directionLabel,
                  style: const TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.muted,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

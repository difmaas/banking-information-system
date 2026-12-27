import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/theme.dart';
import '../../../core/models/models.dart';
import '../../../core/utils/formatters.dart';
import '../../../shared/widgets/ui.dart';
import '../data/profile_providers.dart';

/// Simulated credit history from CIS.
class CreditHistoryPage extends ConsumerWidget {
  const CreditHistoryPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final historyAsync = ref.watch(creditHistoryProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Riwayat Kredit')),
      body: RefreshIndicator(
        color: AppTheme.primary,
        onRefresh: () async {
          ref.invalidate(creditHistoryProvider);
          await ref.read(creditHistoryProvider.future);
        },
        child: AsyncContent<List<CreditHistoryItem>>(
          value: historyAsync,
          isEmpty: (items) => items.isEmpty,
          emptyTitle: 'Belum ada riwayat kredit',
          emptyMessage: 'Data riwayat kredit Anda akan muncul di sini.',
          emptyIcon: Icons.credit_score_outlined,
          onRetry: () => ref.invalidate(creditHistoryProvider),
          builder: (items) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 32),
            children: [
              SectionHeader(
                'Catatan kredit',
                subtitle: '${items.length} catatan dari SLIK',
              ),
              AppCard(
                padding: const EdgeInsets.symmetric(vertical: 4),
                children: [
                  for (var i = 0; i < items.length; i++) ...[
                    if (i != 0) const ListDivider(),
                    _HistoryRow(item: items[i]),
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _HistoryRow extends StatelessWidget {
  const _HistoryRow({required this.item});

  final CreditHistoryItem item;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item.institution,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        height: 1.3,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${item.loanType} · ${Formatters.date(item.date)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.typeCaption.copyWith(fontSize: 12),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    Formatters.currency(item.amount),
                    style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.ink,
                      fontFeatures: AppTheme.tabularFigures,
                    ),
                  ),
                  const SizedBox(height: 4),
                  StatusChip(item.status),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}

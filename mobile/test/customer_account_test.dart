import 'package:bis_mobile/app/theme.dart';
import 'package:bis_mobile/core/models/models.dart';
import 'package:bis_mobile/features/account/data/account_providers.dart';
import 'package:bis_mobile/features/account/presentation/account_page.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID');
  });

  test('parses customer account and mutation fields defensively', () {
    final account = CustomerAccount.fromJson(<String, dynamic>{
      'bank_name': 'Bank Mitra',
      'account_number': '880800000001',
      'account_holder_name': 'Nasabah Demo',
      'balance': '18229166.70',
      'mutations': <dynamic>[
        <String, dynamic>{
          'id': 6,
          'reference': 'TF-PAY-5',
          'type': 'payment',
          'type_label': 'Pembayaran Angsuran',
          'direction': 'out',
          'direction_label': 'Keluar',
          'amount': 1354166.66,
          'balance_after': 18229166.70,
          'description': 'Pembayaran kredit #1 dari rekening nasabah.',
          'transferred_at': '2026-12-20T10:00:00Z',
        },
      ],
    });

    expect(account.bankName, 'Bank Mitra');
    expect(account.balance, closeTo(18229166.70, 0.001));
    expect(account.mutations, hasLength(1));
    expect(account.mutations.first.isPayment, isTrue);
    expect(account.mutations.first.isIncoming, isFalse);
    expect(account.mutations.first.balanceAfter, closeTo(18229166.70, 0.001));
    expect(account.mutations.first.description, contains('Pembayaran kredit'));
  });

  testWidgets('account page shows balance and mutation rows', (tester) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          accountProvider.overrideWith(
            (ref) async => CustomerAccount.fromJson(<String, dynamic>{
              'bank_name': 'Bank Mitra',
              'account_number': '880800000001',
              'account_holder_name': 'Nasabah Demo',
              'balance': 18229166.70,
              'mutations': <dynamic>[
                <String, dynamic>{
                  'id': 6,
                  'reference': 'TF-PAY-5',
                  'type': 'payment',
                  'type_label': 'Pembayaran Angsuran',
                  'direction': 'out',
                  'direction_label': 'Keluar',
                  'amount': 1354166.66,
                  'description': 'Pembayaran kredit #1 dari rekening nasabah.',
                  'transferred_at': null,
                },
              ],
            }),
          ),
        ],
        child: MaterialApp(theme: AppTheme.light, home: const AccountPage()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Rekening Nasabah'), findsOneWidget);
    expect(find.text('Bank Mitra · 880800000001'), findsOneWidget);
    expect(find.text('Rp 18.229.167'), findsOneWidget);
    expect(find.text('Mutasi Rekening'), findsOneWidget);
    expect(find.text('Pembayaran Angsuran'), findsOneWidget);
    expect(find.textContaining('TF-PAY-5'), findsOneWidget);
  });
}

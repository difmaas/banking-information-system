import 'package:bis_mobile/app/app.dart';
import 'package:bis_mobile/core/storage/secure_storage_provider.dart';
import 'package:bis_mobile/core/storage/token_store.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('shows login page for a guest', (tester) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: <Override>[
          tokenStoreProvider.overrideWithValue(InMemoryTokenStore()),
        ],
        child: const BisApp(),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.widgetWithText(FilledButton, 'Masuk'), findsOneWidget);
    expect(find.widgetWithText(TextButton, 'Daftar'), findsOneWidget);
    expect(find.text('Email atau nomor HP'), findsOneWidget);
  });
}

import 'package:bis_mobile/app/theme.dart';
import 'package:bis_mobile/shared/widgets/ui.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('BottomActionBar hugs content without covering the page', (
    tester,
  ) async {
    final size = tester.view.physicalSize / tester.view.devicePixelRatio;

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light,
        home: Scaffold(
          appBar: AppBar(title: const Text('Ajukan Kredit')),
          body: const Text('Form body'),
          bottomNavigationBar: BottomActionBar(
            child: FilledButton(
              onPressed: () {},
              child: const Text('Kirim Pengajuan'),
            ),
          ),
        ),
      ),
    );

    expect(find.text('Ajukan Kredit'), findsOneWidget);
    expect(find.text('Form body'), findsOneWidget);
    expect(find.text('Kirim Pengajuan'), findsOneWidget);

    final buttonRect = tester.getRect(find.byType(FilledButton));
    expect(buttonRect.bottom, lessThanOrEqualTo(size.height));
    expect(buttonRect.center.dy, greaterThan(size.height * 0.7));
  });
}

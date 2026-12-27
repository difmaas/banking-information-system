import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'app/app.dart';

/// Application entry point.
///
/// Wraps the app in a Riverpod [ProviderScope] so providers can be accessed
/// throughout the widget tree.
Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID');
  runApp(const ProviderScope(child: BisApp()));
}

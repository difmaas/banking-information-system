import 'package:flutter/material.dart';

/// Centralized application theme configuration.
///
/// The visual language follows a refined neo-brutalist palette: warm paper
/// surfaces, near-black ink outlines, crisp hard shadows, and a lime, sky,
/// pink and blue accent set used sparingly for bento tiles and highlights.
class AppTheme {
  const AppTheme._();

  static const Color primary = Color(0xFF0B0F19);
  static const Color primaryDark = Color(0xFF0B0F19);
  static const Color sky = Color(0xFF9AD9F7);
  static const Color accent = sky;
  static const Color background = Color(0xFFF7F6F2);
  static const Color surface = Colors.white;
  static const Color surfaceAlt = Color(0xFFF1F0EA);
  static const Color ink = Color(0xFF0B0F19);
  static const Color muted = Color(0xFF5B6472);
  static const Color border = Color(0xFFE4E2DA);
  static const Color borderStrong = Color(0xFFD5D2C7);
  static const Color success = Color(0xFF15803D);
  static const Color warning = Color(0xFFB45309);
  static const Color danger = Color(0xFFDC2626);
  static const Color info = Color(0xFF0369A1);
  static const Color brandTint = Color(0xFFF1F0EA);
  static const Color skyTint = Color(0xFFE3F4FD);
  static const Color lime = Color(0xFFC8F169);
  static const Color limeTint = Color(0xFFEEFBD0);
  static const Color pink = Color(0xFFF472B6);
  static const Color pinkTint = Color(0xFFFCE7F3);
  static const Color blue = Color(0xFF2563EB);
  static const Color blueTint = Color(0xFFDBEAFE);
  static const Color gold = Color(0xFFC8F169);
  static const Color goldTint = Color(0xFFEEFBD0);
  static const Color successTint = Color(0xFFDCFCE7);
  static const Color warningTint = Color(0xFFFEF3C7);
  static const Color dangerTint = Color(0xFFFEE2E2);
  static const Color teal = Color(0xFF2563EB);
  static const Color tealTint = Color(0xFFDBEAFE);
  static const Color indigo = Color(0xFFF472B6);
  static const Color indigoTint = Color(0xFFFCE7F3);

  static const Color heroStart = Color(0xFF0B0F19);
  static const Color heroEnd = Color(0xFF1E293B);

  static const double spaceXxs = 4;
  static const double spaceXs = 8;
  static const double spaceSm = 12;
  static const double spaceMd = 16;
  static const double spaceLg = 24;
  static const double spaceXl = 32;
  static const double spaceXxl = 48;

  static const double radiusSm = 12;
  static const double radiusMd = 16;
  static const double radiusLg = 20;
  static const double radiusXl = 28;
  static const double radiusPill = 999;

  static const List<FontFeature> tabularFigures = [
    FontFeature.tabularFigures(),
  ];

  static const List<BoxShadow> hardShadow = [
    BoxShadow(color: ink, offset: Offset(3, 3)),
  ];

  static const List<BoxShadow> hardShadowSm = [
    BoxShadow(color: ink, offset: Offset(2, 2)),
  ];

  static const List<BoxShadow> softShadow = [
    BoxShadow(color: Color(0x140B0F19), blurRadius: 24, offset: Offset(0, 8)),
  ];

  static BoxDecoration cardDecoration({
    Color color = surface,
    bool elevated = false,
    double radius = radiusLg,
    Color borderColor = ink,
    double borderWidth = 1.25,
  }) {
    return BoxDecoration(
      color: color,
      borderRadius: BorderRadius.circular(radius),
      border: Border.all(color: borderColor, width: borderWidth),
      boxShadow: elevated ? hardShadow : null,
    );
  }

  static const TextStyle typeDisplay = TextStyle(
    fontSize: 32,
    fontWeight: FontWeight.w800,
    height: 1.1,
    letterSpacing: -1.0,
    color: ink,
    fontFeatures: tabularFigures,
  );
  static const TextStyle typeHeadline = TextStyle(
    fontSize: 24,
    fontWeight: FontWeight.w800,
    height: 1.2,
    letterSpacing: -0.6,
    color: ink,
  );
  static const TextStyle typeTitle = TextStyle(
    fontSize: 16,
    fontWeight: FontWeight.w700,
    height: 1.3,
    letterSpacing: -0.2,
    color: ink,
  );
  static const TextStyle typeSubtitle = TextStyle(
    fontSize: 15,
    fontWeight: FontWeight.w600,
    height: 1.35,
    letterSpacing: -0.15,
    color: ink,
  );
  static const TextStyle typeBody = TextStyle(
    fontSize: 14,
    height: 1.5,
    color: muted,
  );
  static const TextStyle typeCaption = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w500,
    height: 1.4,
    color: muted,
  );
  static const TextStyle typeLabel = TextStyle(
    fontSize: 12,
    fontWeight: FontWeight.w700,
    letterSpacing: 0.1,
    height: 1.3,
    color: ink,
  );
  static const TextStyle typeEyebrow = TextStyle(
    fontSize: 11,
    fontWeight: FontWeight.w700,
    letterSpacing: 1.1,
    height: 1.3,
    color: muted,
  );
  static const TextStyle typeAmount = TextStyle(
    fontSize: 20,
    fontWeight: FontWeight.w800,
    height: 1.2,
    letterSpacing: -0.4,
    color: ink,
    fontFeatures: tabularFigures,
  );
  static const TextStyle typeAmountLarge = TextStyle(
    fontSize: 32,
    fontWeight: FontWeight.w800,
    height: 1.1,
    letterSpacing: -1.0,
    color: Colors.white,
    fontFeatures: tabularFigures,
  );

  static ThemeData get light {
    final colorScheme = ColorScheme.fromSeed(
      seedColor: primary,
      primary: primary,
      onPrimary: Colors.white,
      secondary: accent,
      onSecondary: primaryDark,
      surface: surface,
      onSurface: ink,
      error: danger,
      onError: Colors.white,
    );

    return ThemeData(
      colorScheme: colorScheme,
      useMaterial3: true,
      scaffoldBackgroundColor: background,
      fontFamily: 'Roboto',
      textTheme: const TextTheme(
        displayLarge: typeDisplay,
        headlineMedium: typeHeadline,
        titleMedium: typeTitle,
        bodyMedium: typeBody,
        bodySmall: typeCaption,
        labelLarge: typeLabel,
        labelSmall: typeEyebrow,
      ),
      pageTransitionsTheme: const PageTransitionsTheme(
        builders: {
          TargetPlatform.android: SoftPageTransitionsBuilder(),
          TargetPlatform.iOS: SoftPageTransitionsBuilder(),
          TargetPlatform.macOS: SoftPageTransitionsBuilder(),
          TargetPlatform.windows: SoftPageTransitionsBuilder(),
          TargetPlatform.linux: SoftPageTransitionsBuilder(),
        },
      ),
      appBarTheme: const AppBarTheme(
        centerTitle: false,
        backgroundColor: background,
        surfaceTintColor: Colors.transparent,
        foregroundColor: ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: IconThemeData(color: ink, size: 22),
        titleTextStyle: TextStyle(
          fontSize: 19,
          fontWeight: FontWeight.w800,
          letterSpacing: -0.35,
          color: ink,
        ),
      ),
      cardTheme: CardThemeData(
        color: surface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shadowColor: Colors.transparent,
        margin: EdgeInsets.zero,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radiusLg),
          side: const BorderSide(color: ink, width: 1.25),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: surface,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 16,
          vertical: 16,
        ),
        labelStyle: const TextStyle(fontSize: 14, color: muted),
        floatingLabelStyle: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: ink,
        ),
        hintStyle: const TextStyle(fontSize: 14, color: Color(0xFF8B93A1)),
        prefixIconColor: muted,
        suffixIconColor: muted,
        prefixStyle: const TextStyle(
          fontSize: 15,
          fontWeight: FontWeight.w700,
          color: ink,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: borderStrong, width: 1.2),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: borderStrong, width: 1.2),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: ink, width: 1.8),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: danger, width: 1.4),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: danger, width: 1.8),
        ),
        disabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(radiusMd),
          borderSide: const BorderSide(color: border, width: 1.2),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: primary,
          foregroundColor: Colors.white,
          disabledBackgroundColor: const Color(0xFFE2E0D8),
          disabledForegroundColor: const Color(0xFF8B93A1),
          minimumSize: const Size.fromHeight(52),
          padding: const EdgeInsets.symmetric(horizontal: 20),
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(radiusPill),
          ),
          textStyle: const TextStyle(
            fontSize: 14.5,
            fontWeight: FontWeight.w700,
            letterSpacing: 0.1,
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: primary,
          disabledForegroundColor: const Color(0xFF8B93A1),
          side: const BorderSide(color: ink, width: 1.2),
          minimumSize: const Size.fromHeight(52),
          padding: const EdgeInsets.symmetric(horizontal: 20),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(radiusPill),
          ),
          textStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: primary,
          textStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
        ),
      ),
      iconTheme: const IconThemeData(color: ink, size: 22),
      dividerTheme: const DividerThemeData(
        color: border,
        thickness: 1,
        space: 1,
      ),
      checkboxTheme: CheckboxThemeData(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(5)),
        side: const BorderSide(color: Color(0xFF8B93A1), width: 1.6),
        fillColor: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) return primary;
          return Colors.transparent;
        }),
        checkColor: const WidgetStatePropertyAll(Colors.white),
      ),
      progressIndicatorTheme: const ProgressIndicatorThemeData(
        color: primary,
        linearTrackColor: Color(0xFFE4E2DA),
      ),
      chipTheme: ChipThemeData(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
      ),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: surface,
        selectedItemColor: primary,
        unselectedItemColor: muted,
        showSelectedLabels: true,
        showUnselectedLabels: true,
        selectedLabelStyle: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
        unselectedLabelStyle: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w500,
        ),
        type: BottomNavigationBarType.fixed,
        elevation: 0,
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: surface,
        surfaceTintColor: Colors.transparent,
        showDragHandle: false,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(radiusXl)),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: primaryDark,
        contentTextStyle: const TextStyle(color: Colors.white, fontSize: 13),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: surface,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(radiusXl),
          side: const BorderSide(color: ink, width: 1.25),
        ),
        titleTextStyle: typeTitle.copyWith(
          fontSize: 18,
          fontWeight: FontWeight.w800,
        ),
      ),
      textSelectionTheme: const TextSelectionThemeData(
        cursorColor: primary,
        selectionColor: Color(0x330B0F19),
        selectionHandleColor: primary,
      ),
    );
  }
}

/// Subtle fade and upward slide transition used across routes.
class SoftPageTransitionsBuilder extends PageTransitionsBuilder {
  const SoftPageTransitionsBuilder();

  @override
  Widget buildTransitions<T>(
    PageRoute<T> route,
    BuildContext context,
    Animation<double> animation,
    Animation<double> secondaryAnimation,
    Widget child,
  ) {
    final curved = CurvedAnimation(
      parent: animation,
      curve: Curves.easeOutCubic,
    );
    return FadeTransition(
      opacity: curved,
      child: SlideTransition(
        position: Tween<Offset>(
          begin: const Offset(0, 0.025),
          end: Offset.zero,
        ).animate(curved),
        child: child,
      ),
    );
  }
}

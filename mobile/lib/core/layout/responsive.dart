import 'package:flutter/material.dart';

/// Shared responsive breakpoints for the adaptive mobile/web layout.
class Breakpoints {
  const Breakpoints._();

  static const double compact = 840;
  static const double expandedNav = 1180;
  static const double table = 900;
  static const double twoColumn = 1100;
  static const double maxContentWidth = 1200;
}

extension ResponsiveContext on BuildContext {
  double get screenWidth => MediaQuery.sizeOf(this).width;

  bool get showSidebar => screenWidth >= Breakpoints.compact;

  bool get showExpandedSidebar => screenWidth >= Breakpoints.expandedNav;

  bool get showTable => screenWidth >= Breakpoints.table;

  bool get showTwoColumn => screenWidth >= Breakpoints.twoColumn;
}

/// Centers page content and caps its width on wide web/desktop viewports.
class ContentFrame extends StatelessWidget {
  const ContentFrame({
    super.key,
    required this.child,
    this.maxWidth = Breakpoints.maxContentWidth,
  });

  final Widget child;
  final double maxWidth;

  @override
  Widget build(BuildContext context) {
    return Align(
      alignment: Alignment.topCenter,
      child: ConstrainedBox(
        constraints: BoxConstraints(maxWidth: maxWidth),
        child: child,
      ),
    );
  }
}

/// Places two sections side-by-side on wide screens and stacks them on mobile.
class AdaptiveTwoColumn extends StatelessWidget {
  const AdaptiveTwoColumn({
    super.key,
    required this.first,
    required this.second,
    this.gap = 24,
    this.firstFlex = 1,
    this.secondFlex = 1,
    this.breakpoint = Breakpoints.twoColumn,
  });

  final Widget first;
  final Widget second;
  final double gap;
  final int firstFlex;
  final int secondFlex;
  final double breakpoint;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        if (constraints.maxWidth >= breakpoint) {
          return Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(flex: firstFlex, child: first),
              SizedBox(width: gap),
              Expanded(flex: secondFlex, child: second),
            ],
          );
        }
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [first, SizedBox(height: gap), second],
        );
      },
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../../app/theme.dart';
import '../../../../shared/widgets/ui.dart';

/// Dark status-bar icons tuned for the warm paper auth surfaces.
const SystemUiOverlayStyle authSystemUiOverlay = SystemUiOverlayStyle(
  statusBarColor: Colors.transparent,
  statusBarIconBrightness: Brightness.dark,
  statusBarBrightness: Brightness.light,
);

/// Subtle dot-grid texture used on authentication surfaces.
///
/// Must be placed inside a [Stack]; it fills the available space.
class AuthDotGrid extends StatelessWidget {
  const AuthDotGrid({
    super.key,
    this.color = AppTheme.ink,
    this.opacity = 0.055,
    this.spacing = 24,
  });

  final Color color;
  final double opacity;
  final double spacing;

  @override
  Widget build(BuildContext context) {
    return Positioned.fill(
      child: IgnorePointer(
        child: CustomPaint(
          painter: _DotGridPainter(
            color: color,
            opacity: opacity,
            spacing: spacing,
          ),
        ),
      ),
    );
  }
}

class _DotGridPainter extends CustomPainter {
  const _DotGridPainter({
    required this.color,
    required this.opacity,
    required this.spacing,
  });

  final Color color;
  final double opacity;
  final double spacing;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()..color = color.withValues(alpha: opacity);
    for (double y = spacing / 2; y < size.height; y += spacing) {
      for (double x = spacing / 2; x < size.width; x += spacing) {
        canvas.drawCircle(Offset(x, y), 1.15, paint);
      }
    }
  }

  @override
  bool shouldRepaint(_DotGridPainter oldDelegate) =>
      oldDelegate.color != color ||
      oldDelegate.opacity != opacity ||
      oldDelegate.spacing != spacing;
}

/// Compact bordered badge with a lime status dot.
class AuthSecureBadge extends StatelessWidget {
  const AuthSecureBadge({super.key, this.label = 'AMAN'});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(AppTheme.radiusPill),
        border: Border.all(color: AppTheme.ink, width: 1.5),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 8,
            height: 8,
            decoration: BoxDecoration(
              color: AppTheme.lime,
              shape: BoxShape.circle,
              border: Border.all(color: AppTheme.ink, width: 1.2),
            ),
          ),
          const SizedBox(width: 6),
          Text(
            label,
            style: const TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w800,
              letterSpacing: 0.9,
              color: AppTheme.ink,
            ),
          ),
        ],
      ),
    );
  }
}

/// Shared authentication shell: bold paper hero and a bordered form card.
class AuthScaffold extends StatelessWidget {
  const AuthScaffold({
    super.key,
    required this.title,
    required this.subtitle,
    required this.child,
    this.onBack,
    this.framed = true,
  });

  final String title;
  final String subtitle;
  final Widget child;
  final VoidCallback? onBack;

  /// Wraps [child] in a bordered neo-brutalist card when true.
  final bool framed;

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: authSystemUiOverlay,
      child: Scaffold(
        backgroundColor: AppTheme.background,
        resizeToAvoidBottomInset: true,
        body: Stack(
          children: [
            const AuthDotGrid(color: AppTheme.ink, opacity: 0.055, spacing: 24),
            SafeArea(
              bottom: false,
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 560),
                  child: CustomScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    slivers: [
                      SliverToBoxAdapter(
                        child: _Hero(
                          title: title,
                          subtitle: subtitle,
                          onBack: onBack,
                        ),
                      ),
                      SliverFillRemaining(
                        hasScrollBody: false,
                        fillOverscroll: true,
                        child: Padding(
                          padding: framed
                              ? const EdgeInsets.fromLTRB(16, 0, 16, 16)
                              : const EdgeInsets.fromLTRB(24, 4, 24, 20),
                          child: framed
                              ? Container(
                                  width: double.infinity,
                                  decoration: BoxDecoration(
                                    color: AppTheme.surface,
                                    borderRadius: BorderRadius.circular(26),
                                    border: Border.all(
                                      color: AppTheme.ink,
                                      width: 2,
                                    ),
                                    boxShadow: const [
                                      BoxShadow(
                                        color: AppTheme.ink,
                                        offset: Offset(5, 5),
                                      ),
                                    ],
                                  ),
                                  padding: const EdgeInsets.fromLTRB(
                                    20,
                                    24,
                                    20,
                                    20,
                                  ),
                                  child: SafeArea(top: false, child: child),
                                )
                              : SafeArea(top: false, child: child),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Hero extends StatelessWidget {
  const _Hero({required this.title, required this.subtitle, this.onBack});

  final String title;
  final String subtitle;
  final VoidCallback? onBack;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (onBack != null) ...[
                _SquareIconButton(
                  icon: Icons.arrow_back_rounded,
                  onTap: onBack!,
                ),
                const SizedBox(width: 12),
              ],
              const BrandWordmark(compact: true),
              const Spacer(),
              const AuthSecureBadge(),
            ],
          ),
          const SizedBox(height: 30),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 44,
                      height: 7,
                      decoration: BoxDecoration(
                        color: AppTheme.lime,
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(color: AppTheme.ink, width: 1.5),
                      ),
                    ),
                    const SizedBox(height: 14),
                    Text(
                      title,
                      style: const TextStyle(
                        fontSize: 30,
                        fontWeight: FontWeight.w900,
                        height: 1.12,
                        letterSpacing: -1.0,
                        color: AppTheme.ink,
                      ),
                    ),
                    const SizedBox(height: 10),
                    ConstrainedBox(
                      constraints: const BoxConstraints(maxWidth: 380),
                      child: Text(
                        subtitle,
                        style: const TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w500,
                          height: 1.5,
                          color: AppTheme.muted,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 16),
              const _HeroTile(),
            ],
          ),
        ],
      ),
    );
  }
}

class _SquareIconButton extends StatelessWidget {
  const _SquareIconButton({required this.icon, required this.onTap});

  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        boxShadow: const [BoxShadow(color: AppTheme.ink, offset: Offset(3, 3))],
      ),
      child: Material(
        color: AppTheme.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: const BorderSide(color: AppTheme.ink, width: 1.75),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: SizedBox(
            width: 42,
            height: 42,
            child: Icon(icon, size: 20, color: AppTheme.ink),
          ),
        ),
      ),
    );
  }
}

class _HeroTile extends StatelessWidget {
  const _HeroTile();

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 86,
      height: 90,
      child: Stack(
        children: [
          Positioned(
            right: 0,
            top: 10,
            child: Container(
              width: 72,
              height: 72,
              decoration: BoxDecoration(
                color: AppTheme.sky,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: AppTheme.ink, width: 2),
                boxShadow: const [
                  BoxShadow(color: AppTheme.ink, offset: Offset(4, 4)),
                ],
              ),
            ),
          ),
          Positioned(
            left: 2,
            top: 2,
            child: Container(
              width: 22,
              height: 22,
              decoration: BoxDecoration(
                color: AppTheme.pink,
                shape: BoxShape.circle,
                border: Border.all(color: AppTheme.ink, width: 1.75),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

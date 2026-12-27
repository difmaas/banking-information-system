import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../app/theme.dart';
import 'widgets/auth_widgets.dart';

/// Branded loading screen shown while the stored token is being verified.
class SplashPage extends StatefulWidget {
  const SplashPage({super.key});

  @override
  State<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends State<SplashPage>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _markScale;
  late final Animation<double> _markFade;
  late final Animation<double> _titleIn;
  late final Animation<double> _taglineIn;
  late final Animation<double> _footerIn;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1050),
    );
    _markScale = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.62, curve: Curves.easeOutBack),
    );
    _markFade = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.0, 0.38, curve: Curves.easeOut),
    );
    _titleIn = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.16, 0.66, curve: Curves.easeOutCubic),
    );
    _taglineIn = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.30, 0.80, curve: Curves.easeOutCubic),
    );
    _footerIn = CurvedAnimation(
      parent: _controller,
      curve: const Interval(0.46, 1.0, curve: Curves.easeOutCubic),
    );
    _controller.forward();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: authSystemUiOverlay,
      child: Scaffold(
        backgroundColor: AppTheme.background,
        body: Stack(
          children: [
            const Positioned.fill(
              child: ColoredBox(color: AppTheme.background),
            ),
            const AuthDotGrid(color: AppTheme.ink, opacity: 0.06, spacing: 24),
            Positioned(
              right: -34,
              top: 128,
              child: IgnorePointer(
                child: Transform.rotate(
                  angle: 0.2,
                  child: Container(
                    width: 108,
                    height: 108,
                    decoration: BoxDecoration(
                      color: AppTheme.sky.withValues(alpha: 0.45),
                      borderRadius: BorderRadius.circular(28),
                      border: Border.all(color: AppTheme.ink, width: 2),
                    ),
                  ),
                ),
              ),
            ),
            Positioned(
              left: -30,
              bottom: 170,
              child: IgnorePointer(
                child: Container(
                  width: 92,
                  height: 92,
                  decoration: BoxDecoration(
                    color: AppTheme.pink.withValues(alpha: 0.35),
                    shape: BoxShape.circle,
                    border: Border.all(color: AppTheme.ink, width: 2),
                  ),
                ),
              ),
            ),
            SafeArea(
              child: LayoutBuilder(
                builder: (context, constraints) {
                  final compact = constraints.maxHeight < 640;
                  return Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24),
                    child: Column(
                      children: [
                        Padding(
                          padding: const EdgeInsets.only(top: 12),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              _PaperPill(label: 'PORTAL NASABAH'),
                              const AuthSecureBadge(label: 'TERENKRIPSI'),
                            ],
                          ),
                        ),
                        Expanded(
                          child: Center(
                            child: SingleChildScrollView(
                              physics: const NeverScrollableScrollPhysics(),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  ScaleTransition(
                                    scale: _markScale,
                                    child: FadeTransition(
                                      opacity: _markFade,
                                      child: _BrandCard(compact: compact),
                                    ),
                                  ),
                                  SizedBox(height: compact ? 26 : 38),
                                  _FadeSlide(
                                    animation: _titleIn,
                                    child: const _WordmarkLockup(),
                                  ),
                                  SizedBox(height: compact ? 16 : 22),
                                  _FadeSlide(
                                    animation: _taglineIn,
                                    child: const Text(
                                      'Kredit lebih terukur,\nangsuran lebih tenang.',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(
                                        fontSize: 14,
                                        height: 1.55,
                                        fontWeight: FontWeight.w600,
                                        letterSpacing: -0.1,
                                        color: AppTheme.muted,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                        FadeTransition(
                          opacity: _footerIn,
                          child: Padding(
                            padding: EdgeInsets.only(bottom: compact ? 14 : 24),
                            child: Column(
                              children: [
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 16,
                                    vertical: 13,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppTheme.surface,
                                    borderRadius: BorderRadius.circular(16),
                                    border: Border.all(
                                      color: AppTheme.ink,
                                      width: 1.75,
                                    ),
                                    boxShadow: const [
                                      BoxShadow(
                                        color: AppTheme.ink,
                                        offset: Offset(4, 4),
                                      ),
                                    ],
                                  ),
                                  child: FittedBox(
                                    fit: BoxFit.scaleDown,
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        const _LoadingSquares(),
                                        const SizedBox(width: 12),
                                        Text(
                                          'Menyiapkan portal nasabah...',
                                          style: const TextStyle(
                                            fontSize: 12.5,
                                            fontWeight: FontWeight.w700,
                                            color: AppTheme.ink,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 18),
                                const FittedBox(
                                  fit: BoxFit.scaleDown,
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        Icons.verified_user_outlined,
                                        size: 14,
                                        color: AppTheme.muted,
                                      ),
                                      SizedBox(width: 6),
                                      Text(
                                        'Sesi Anda dilindungi enkripsi',
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w500,
                                          color: AppTheme.muted,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _PaperPill extends StatelessWidget {
  const _PaperPill({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
      decoration: BoxDecoration(
        color: AppTheme.lime,
        borderRadius: BorderRadius.circular(AppTheme.radiusPill),
        border: Border.all(color: AppTheme.ink, width: 1.5),
        boxShadow: AppTheme.hardShadowSm,
      ),
      child: Text(
        label,
        style: const TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w800,
          letterSpacing: 0.9,
          color: AppTheme.ink,
        ),
      ),
    );
  }
}

class _WordmarkLockup extends StatelessWidget {
  const _WordmarkLockup();

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        const Text(
          'BIS',
          style: TextStyle(
            fontSize: 44,
            fontWeight: FontWeight.w900,
            height: 1,
            letterSpacing: -1.8,
            color: AppTheme.ink,
          ),
        ),
        const SizedBox(width: 10),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            color: AppTheme.lime,
            borderRadius: BorderRadius.circular(13),
            border: Border.all(color: AppTheme.ink, width: 2),
            boxShadow: const [
              BoxShadow(color: AppTheme.ink, offset: Offset(4, 4)),
            ],
          ),
          child: const Text(
            'Mobile',
            style: TextStyle(
              fontSize: 23,
              fontWeight: FontWeight.w800,
              height: 1,
              letterSpacing: -0.6,
              color: AppTheme.ink,
            ),
          ),
        ),
      ],
    );
  }
}

class _BrandCard extends StatelessWidget {
  const _BrandCard({required this.compact});

  final bool compact;

  @override
  Widget build(BuildContext context) {
    final size = compact ? 92.0 : 108.0;
    return SizedBox(
      width: size + 52,
      height: size + 52,
      child: Stack(
        alignment: Alignment.center,
        children: [
          Transform.rotate(
            angle: 0.14,
            child: Container(
              width: size,
              height: size,
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(size * 0.3),
                border: Border.all(color: AppTheme.ink, width: 2),
              ),
            ),
          ),
          Transform.rotate(
            angle: -0.08,
            child: Container(
              width: size,
              height: size,
              decoration: BoxDecoration(
                color: AppTheme.lime,
                borderRadius: BorderRadius.circular(size * 0.3),
                border: Border.all(color: AppTheme.ink, width: 2.5),
                boxShadow: const [
                  BoxShadow(color: AppTheme.ink, offset: Offset(7, 7)),
                ],
              ),
              alignment: Alignment.center,
              child: Text(
                'B',
                style: TextStyle(
                  fontSize: size * 0.56,
                  fontWeight: FontWeight.w900,
                  height: 1,
                  letterSpacing: -2,
                  color: AppTheme.ink,
                ),
              ),
            ),
          ),
          Positioned(
            right: 4,
            top: 2,
            child: Container(
              width: 20,
              height: 20,
              decoration: BoxDecoration(
                color: AppTheme.pink,
                shape: BoxShape.circle,
                border: Border.all(color: AppTheme.ink, width: 2),
              ),
            ),
          ),
          Positioned(
            left: 2,
            bottom: 14,
            child: Transform.rotate(
              angle: math.pi / 4,
              child: Container(
                width: 14,
                height: 14,
                decoration: BoxDecoration(
                  color: AppTheme.sky,
                  borderRadius: BorderRadius.circular(3),
                  border: Border.all(color: AppTheme.ink, width: 1.75),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _FadeSlide extends StatelessWidget {
  const _FadeSlide({required this.animation, required this.child});

  final Animation<double> animation;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: animation,
      child: SlideTransition(
        position: Tween<Offset>(
          begin: const Offset(0, 0.18),
          end: Offset.zero,
        ).animate(animation),
        child: child,
      ),
    );
  }
}

class _LoadingSquares extends StatefulWidget {
  const _LoadingSquares();

  @override
  State<_LoadingSquares> createState() => _LoadingSquaresState();
}

class _LoadingSquaresState extends State<_LoadingSquares>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  double _pulse(int index) {
    final phase = (_controller.value - index * 0.18) % 1;
    final wave = phase < 0.5 ? phase * 2 : (1 - phase) * 2;
    return wave.clamp(0.0, 1.0);
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (var i = 0; i < 3; i++)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 2.5),
                child: Transform.translate(
                  offset: Offset(0, -3.5 * _pulse(i)),
                  child: Container(
                    width: 9,
                    height: 9,
                    decoration: BoxDecoration(
                      color: i == 1
                          ? AppTheme.pink
                          : i == 2
                          ? AppTheme.sky
                          : AppTheme.lime,
                      borderRadius: BorderRadius.circular(2.5),
                      border: Border.all(color: AppTheme.ink, width: 1.3),
                    ),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}

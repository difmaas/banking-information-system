import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../app/theme.dart';
import '../../core/error/api_exception.dart';
import '../../core/models/models.dart';
import '../../core/utils/formatters.dart';

/// Compact BIS monogram used in headers and authentication surfaces.
class BrandMark extends StatelessWidget {
  const BrandMark({super.key, this.size = 40, this.onDark = false});

  final double size;
  final bool onDark;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(size * 0.28),
        color: onDark ? Colors.white : AppTheme.primary,
        border: Border.all(
          color: onDark ? AppTheme.ink : Colors.transparent,
          width: 1.5,
        ),
      ),
      alignment: Alignment.center,
      child: Text(
        'B',
        style: TextStyle(
          fontSize: size * 0.5,
          fontWeight: FontWeight.w900,
          height: 1,
          letterSpacing: -1.0,
          color: onDark ? AppTheme.primaryDark : Colors.white,
        ),
      ),
    );
  }
}

/// BIS wordmark paired with the rounded-square monogram.
class BrandWordmark extends StatelessWidget {
  const BrandWordmark({super.key, this.onDark = false, this.compact = false});

  final bool onDark;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final size = compact ? 18.0 : 21.0;
    final inkColor = onDark ? Colors.white : AppTheme.ink;
    final accentColor = onDark ? AppTheme.lime : AppTheme.primary;

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        BrandMark(size: compact ? 34 : 40, onDark: onDark),
        SizedBox(width: compact ? 10 : 12),
        RichText(
          text: TextSpan(
            children: [
              TextSpan(
                text: 'BIS',
                style: TextStyle(
                  fontSize: size,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.7,
                  color: inkColor,
                ),
              ),
              TextSpan(
                text: ' Mobile',
                style: TextStyle(
                  fontSize: size,
                  fontWeight: FontWeight.w500,
                  letterSpacing: -0.5,
                  color: accentColor,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

/// Standard white surface used across the app.
class AppCard extends StatelessWidget {
  const AppCard({
    super.key,
    this.title,
    this.subtitle,
    this.trailing,
    this.padding = const EdgeInsets.all(18),
    this.onTap,
    this.elevated = false,
    this.color = AppTheme.surface,
    required this.children,
  });

  final String? title;
  final String? subtitle;
  final Widget? trailing;
  final EdgeInsetsGeometry padding;
  final VoidCallback? onTap;
  final bool elevated;
  final Color color;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final content = Padding(
      padding: padding,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (title != null) ...[
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(title!, style: AppTheme.typeTitle),
                      if (subtitle != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 3),
                          child: Text(subtitle!, style: AppTheme.typeCaption),
                        ),
                    ],
                  ),
                ),
                if (trailing != null) ...[
                  const SizedBox(width: AppTheme.spaceSm),
                  trailing!,
                ],
              ],
            ),
            const SizedBox(height: AppTheme.spaceSm),
          ],
          ...children,
        ],
      ),
    );

    final decorated = Container(
      decoration: AppTheme.cardDecoration(color: color, elevated: elevated),
      child: Material(
        color: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusLg),
        ),
        clipBehavior: Clip.antiAlias,
        child: onTap == null ? content : InkWell(onTap: onTap, child: content),
      ),
    );

    return decorated;
  }
}

class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.action, this.subtitle});

  final String title;
  final Widget? action;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.typeTitle.copyWith(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.2,
                  ),
                ),
                if (subtitle != null) ...[
                  const SizedBox(height: 3),
                  Text(
                    subtitle!,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.typeCaption,
                  ),
                ],
              ],
            ),
          ),
          if (action != null) ...[const SizedBox(width: 8), action!],
        ],
      ),
    );
  }
}

/// Maps a backend status string to a compact, tinted status pill.
class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key, this.onDark = false});

  final String status;
  final bool onDark;

  static String _normalize(String value) => value.toLowerCase();

  static Color toneColor(String status) {
    final normalized = _normalize(status);
    if (normalized.contains('ditolak') ||
        normalized.contains('gagal') ||
        normalized.contains('macet')) {
      return AppTheme.danger;
    }
    if (normalized.contains('lunas') ||
        normalized.contains('aktif') ||
        normalized.contains('disetujui') ||
        normalized.contains('lengkap') ||
        normalized.contains('lancar')) {
      return AppTheme.success;
    }
    if (normalized.contains('diajukan') ||
        normalized.contains('menunggu') ||
        normalized.contains('proses') ||
        normalized.contains('belum')) {
      return AppTheme.warning;
    }
    return AppTheme.info;
  }

  static Color darkDotColor(String status) {
    final normalized = _normalize(status);
    if (normalized.contains('ditolak') ||
        normalized.contains('gagal') ||
        normalized.contains('macet')) {
      return const Color(0xFFFCA5A5);
    }
    if (normalized.contains('lunas') ||
        normalized.contains('aktif') ||
        normalized.contains('disetujui') ||
        normalized.contains('lengkap') ||
        normalized.contains('lancar')) {
      return AppTheme.lime;
    }
    if (normalized.contains('diajukan') ||
        normalized.contains('menunggu') ||
        normalized.contains('proses') ||
        normalized.contains('belum')) {
      return AppTheme.pink;
    }
    return AppTheme.sky;
  }

  @override
  Widget build(BuildContext context) {
    final text = status.isEmpty ? '-' : status;

    if (onDark) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.14),
          borderRadius: BorderRadius.circular(AppTheme.radiusPill),
          border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 6,
              height: 6,
              decoration: BoxDecoration(
                color: darkDotColor(status),
                shape: BoxShape.circle,
              ),
            ),
            const SizedBox(width: 6),
            Text(
              text,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w700,
                height: 1.2,
                color: Colors.white,
              ),
            ),
          ],
        ),
      );
    }

    final color = toneColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(AppTheme.radiusPill),
        border: Border.all(color: color.withValues(alpha: 0.18)),
      ),
      child: Text(
        text,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          height: 1.2,
          color: color,
        ),
      ),
    );
  }
}

/// Simple neutral placeholder block for loading states.
class SkeletonBox extends StatelessWidget {
  const SkeletonBox({
    super.key,
    this.width,
    this.height = 16,
    this.radius = AppTheme.radiusSm,
  });

  final double? width;
  final double height;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: AppTheme.surfaceAlt,
        borderRadius: BorderRadius.circular(radius),
        border: Border.all(color: AppTheme.border),
      ),
    );
  }
}

class LoadingView extends StatelessWidget {
  const LoadingView({super.key, this.message = 'Memuat data...'});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: message,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: AppTheme.spaceXs),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(
              padding: const EdgeInsets.all(AppTheme.spaceMd),
              decoration: AppTheme.cardDecoration(),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SkeletonBox(width: 120, height: 12),
                  SizedBox(height: AppTheme.spaceSm),
                  SkeletonBox(width: 210, height: 28),
                  SizedBox(height: AppTheme.spaceMd),
                  SkeletonBox(height: 12),
                ],
              ),
            ),
            const SizedBox(height: AppTheme.spaceSm),
            Container(
              padding: const EdgeInsets.all(AppTheme.spaceMd),
              decoration: AppTheme.cardDecoration(),
              child: const Column(
                children: [
                  SkeletonBox(height: 14),
                  SizedBox(height: AppTheme.spaceSm),
                  SkeletonBox(height: 14),
                  SizedBox(height: AppTheme.spaceSm),
                  SkeletonBox(height: 14),
                ],
              ),
            ),
            const SizedBox(height: AppTheme.spaceSm),
            Text(
              message,
              style: AppTheme.typeCaption,
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.message, this.onRetry});

  final String message;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 44, horizontal: 24),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 60,
              height: 60,
              decoration: BoxDecoration(
                color: AppTheme.dangerTint,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: AppTheme.ink, width: 1.25),
                boxShadow: AppTheme.hardShadowSm,
              ),
              alignment: Alignment.center,
              child: const Icon(
                Icons.wifi_off_rounded,
                size: 26,
                color: AppTheme.danger,
              ),
            ),
            const SizedBox(height: AppTheme.spaceMd),
            const Text(
              'Belum bisa terhubung',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: AppTheme.ink,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              message,
              textAlign: TextAlign.center,
              style: AppTheme.typeBody,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 18),
              OutlinedButton(
                onPressed: onRetry,
                style: OutlinedButton.styleFrom(
                  minimumSize: const Size(140, 44),
                ),
                child: const Text('Coba lagi'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView({
    super.key,
    required this.title,
    this.message = '',
    this.icon = Icons.inbox_outlined,
  });

  final String title;
  final String message;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 40, horizontal: 24),
      child: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: AppTheme.lime,
                borderRadius: BorderRadius.circular(22),
                border: Border.all(color: AppTheme.ink, width: 1.25),
                boxShadow: AppTheme.hardShadowSm,
              ),
              alignment: Alignment.center,
              child: Icon(icon, size: 28, color: AppTheme.ink),
            ),
            const SizedBox(height: AppTheme.spaceMd),
            Text(title, style: AppTheme.typeTitle),
            if (message.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                message,
                textAlign: TextAlign.center,
                style: AppTheme.typeCaption,
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Renders an AsyncValue with consistent loading / error / empty handling.
class AsyncContent<T> extends StatelessWidget {
  const AsyncContent({
    super.key,
    required this.value,
    required this.builder,
    this.isEmpty,
    this.emptyTitle = 'Belum ada data',
    this.emptyMessage = '',
    this.emptyIcon = Icons.inbox_outlined,
    this.onRetry,
  });

  final AsyncValue<T> value;
  final Widget Function(T data) builder;
  final bool Function(T data)? isEmpty;
  final String emptyTitle;
  final String emptyMessage;
  final IconData emptyIcon;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return value.when(
      loading: () => const LoadingView(),
      error: (error, _) => ErrorView(
        message: error is ApiException ? error.message : 'Gagal memuat data.',
        onRetry: onRetry,
      ),
      data: (data) {
        if (isEmpty?.call(data) ?? false) {
          return EmptyView(
            title: emptyTitle,
            message: emptyMessage,
            icon: emptyIcon,
          );
        }
        return builder(data);
      },
    );
  }
}

class QuickActionTile extends StatelessWidget {
  const QuickActionTile({
    super.key,
    required this.icon,
    required this.label,
    required this.onTap,
    this.color = AppTheme.primary,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppTheme.surface,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        side: const BorderSide(color: AppTheme.ink, width: 1.25),
      ),
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: color.withValues(alpha: 0.14),
                ),
                alignment: Alignment.center,
                child: Icon(icon, color: color, size: 21),
              ),
              const SizedBox(height: AppTheme.spaceXs),
              Text(
                label,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  height: 1.3,
                  color: AppTheme.ink,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class SectionTabs extends StatelessWidget {
  const SectionTabs({
    super.key,
    required this.labels,
    required this.selected,
    required this.onChanged,
  });

  final List<String> labels;
  final int selected;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: AppTheme.surfaceAlt,
        borderRadius: BorderRadius.circular(AppTheme.radiusPill),
        border: Border.all(color: AppTheme.ink, width: 1.25),
      ),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final count = labels.isEmpty ? 1 : labels.length;
          final itemWidth = constraints.maxWidth / count;
          return SizedBox(
            height: 40,
            child: Stack(
              children: [
                AnimatedPositioned(
                  duration: const Duration(milliseconds: 220),
                  curve: Curves.easeOutCubic,
                  left: selected * itemWidth,
                  top: 0,
                  bottom: 0,
                  width: itemWidth,
                  child: Container(
                    decoration: BoxDecoration(
                      color: AppTheme.primary,
                      borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                    ),
                  ),
                ),
                Row(
                  children: [
                    for (var i = 0; i < labels.length; i++)
                      Expanded(
                        child: Semantics(
                          button: true,
                          selected: selected == i,
                          child: Material(
                            color: Colors.transparent,
                            child: InkWell(
                              onTap: () => onChanged(i),
                              borderRadius: BorderRadius.circular(
                                AppTheme.radiusPill,
                              ),
                              child: Center(
                                child: AnimatedDefaultTextStyle(
                                  duration: const Duration(milliseconds: 180),
                                  curve: Curves.easeOut,
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    fontWeight: selected == i
                                        ? FontWeight.w700
                                        : FontWeight.w600,
                                    color: selected == i
                                        ? Colors.white
                                        : AppTheme.muted,
                                  ),
                                  child: Padding(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 4,
                                    ),
                                    child: Text(
                                      labels[i],
                                      textAlign: TextAlign.center,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class InfoRow extends StatelessWidget {
  const InfoRow(this.label, this.value, {super.key});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 9),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 118, child: Text(label, style: AppTheme.typeCaption)),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: AppTheme.ink,
                fontSize: 13.5,
                fontWeight: FontWeight.w600,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Subtle contextual note used for form guidance.
class HintBanner extends StatelessWidget {
  const HintBanner({super.key, required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppTheme.spaceSm),
      decoration: BoxDecoration(
        color: AppTheme.surfaceAlt,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.borderStrong),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 17, color: AppTheme.muted),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: const TextStyle(
                fontSize: 12,
                height: 1.45,
                fontWeight: FontWeight.w500,
                color: AppTheme.muted,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Compact statistic block used inside summaries and profile surfaces.
class MetricTile extends StatelessWidget {
  const MetricTile({
    super.key,
    required this.label,
    required this.value,
    this.icon,
    this.iconColor = AppTheme.primary,
    this.backgroundColor = AppTheme.surfaceAlt,
    this.valueColor = AppTheme.ink,
    this.crossAxisAlignment = CrossAxisAlignment.start,
  });

  final String label;
  final String value;
  final IconData? icon;
  final Color iconColor;
  final Color backgroundColor;
  final Color valueColor;
  final CrossAxisAlignment crossAxisAlignment;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        border: Border.all(color: AppTheme.ink, width: 1.25),
      ),
      child: Column(
        crossAxisAlignment: crossAxisAlignment,
        children: [
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[
                Icon(icon, size: 15, color: iconColor),
                const SizedBox(width: 5),
              ],
              Flexible(
                child: Text(
                  label,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    height: 1.3,
                    color: AppTheme.muted,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 7),
          Text(
            value,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              height: 1.2,
              letterSpacing: -0.3,
              color: valueColor,
              fontFeatures: AppTheme.tabularFigures,
            ),
          ),
        ],
      ),
    );
  }
}

/// Dark gradient summary card shared by dashboard and finance screens.
class SummaryHeroCard extends StatelessWidget {
  const SummaryHeroCard({
    super.key,
    required this.label,
    required this.amount,
    this.icon,
    this.caption,
    this.badge,
    this.footer,
    this.padding = const EdgeInsets.all(20),
  });

  final String label;
  final String amount;
  final IconData? icon;
  final String? caption;
  final Widget? badge;
  final Widget? footer;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppTheme.radiusXl),
        boxShadow: AppTheme.hardShadow,
      ),
      child: Container(
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(AppTheme.radiusXl),
          border: Border.all(color: AppTheme.ink, width: 1.5),
          gradient: const LinearGradient(
            colors: [AppTheme.heroStart, AppTheme.heroEnd],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
        ),
        child: Stack(
          children: [
            Positioned(
              right: -52,
              top: -64,
              child: IgnorePointer(
                child: Container(
                  width: 170,
                  height: 170,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.07),
                      width: 26,
                    ),
                  ),
                ),
              ),
            ),
            Padding(
              padding: padding,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          label,
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                            color: Colors.white.withValues(alpha: 0.7),
                          ),
                        ),
                      ),
                      if (icon != null) ...[
                        const SizedBox(width: AppTheme.spaceXs),
                        Container(
                          width: 38,
                          height: 38,
                          decoration: BoxDecoration(
                            color: AppTheme.lime,
                            borderRadius: BorderRadius.circular(
                              AppTheme.radiusPill,
                            ),
                            border: Border.all(
                              color: AppTheme.ink,
                              width: 1.25,
                            ),
                          ),
                          alignment: Alignment.center,
                          child: Icon(icon, size: 19, color: AppTheme.ink),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: AppTheme.spaceXs),
                  Align(
                    alignment: Alignment.centerLeft,
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Text(amount, style: AppTheme.typeAmountLarge),
                    ),
                  ),
                  if (caption != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      caption!,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w500,
                        color: Colors.white.withValues(alpha: 0.68),
                      ),
                    ),
                  ],
                  if (badge != null) ...[const SizedBox(height: 14), badge!],
                  if (footer != null) ...[const SizedBox(height: 16), footer!],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Small pill used on dark hero surfaces.
class HeroPill extends StatelessWidget {
  const HeroPill({super.key, required this.label, this.highlight = false});

  final String label;
  final bool highlight;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: highlight ? AppTheme.lime : Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(AppTheme.radiusPill),
        border: Border.all(
          color: highlight
              ? AppTheme.ink
              : Colors.white.withValues(alpha: 0.16),
          width: 1,
        ),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          color: highlight ? AppTheme.ink : Colors.white,
        ),
      ),
    );
  }
}

/// Sticky bottom action bar with a neo-brutalist surface.
class BottomActionBar extends StatelessWidget {
  const BottomActionBar({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        child: Center(
          heightFactor: 1,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 640),
            child: Container(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(AppTheme.radiusXl),
                border: Border.all(color: AppTheme.ink, width: 1.5),
                boxShadow: AppTheme.hardShadowSm,
              ),
              child: child,
            ),
          ),
        ),
      ),
    );
  }
}

class ListDivider extends StatelessWidget {
  const ListDivider({super.key, this.indent = 68});

  final double indent;

  @override
  Widget build(BuildContext context) {
    return Divider(
      height: 1,
      thickness: 1,
      indent: indent,
      color: AppTheme.border,
    );
  }
}

class InstallmentRow extends StatelessWidget {
  const InstallmentRow({
    super.key,
    required this.item,
    this.showBreakdown = false,
    this.onPay,
  });

  final Installment item;
  final bool showBreakdown;
  final VoidCallback? onPay;

  @override
  Widget build(BuildContext context) {
    final hasBreakdown =
        showBreakdown && (item.principal > 0 || item.interest > 0);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: item.isPaid ? AppTheme.successTint : AppTheme.surfaceAlt,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: AppTheme.ink, width: 1.1),
            ),
            alignment: Alignment.center,
            child: Text(
              '${item.number}',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w800,
                color: item.isPaid ? AppTheme.success : AppTheme.ink,
              ),
            ),
          ),
          const SizedBox(width: AppTheme.spaceSm),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Angsuran ke-${item.number}',
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.ink,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  item.isPaid && item.paidAt != null
                      ? 'Dibayar ${Formatters.date(item.paidAt)}'
                      : 'Jatuh tempo ${Formatters.date(item.dueDate)}',
                  style: AppTheme.typeCaption,
                ),
                if (item.hasOverdue)
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(
                      item.daysPastDue > 0
                          ? 'Terlambat ${item.daysPastDue} hari'
                          : 'Terlambat',
                      style: AppTheme.typeCaption.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.danger,
                      ),
                    ),
                  ),
                if (!item.isPaid && item.penaltyOutstanding > 0)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      'Denda ${Formatters.currency(item.penaltyOutstanding)}',
                      style: AppTheme.typeCaption.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.danger,
                      ),
                    ),
                  ),
                if (hasBreakdown)
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(
                      'Pokok ${Formatters.currency(item.principal)} · Bunga ${Formatters.currency(item.interest)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.typeCaption.copyWith(fontSize: 12),
                    ),
                  ),
                if (!item.isPaid &&
                    item.payableAmount > 0 &&
                    (item.payableAmount - item.amount).abs() > 0.01)
                  Padding(
                    padding: const EdgeInsets.only(top: 3),
                    child: Text(
                      'Sisa tagihan ${Formatters.currency(item.payableAmount)}',
                      style: AppTheme.typeCaption.copyWith(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.ink,
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                Formatters.currency(item.amount),
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.ink,
                  fontFeatures: AppTheme.tabularFigures,
                ),
              ),
              const SizedBox(height: 5),
              StatusChip(item.status),
              if (onPay != null && item.isPayable) ...[
                const SizedBox(height: 6),
                OutlinedButton(
                  onPressed: onPay,
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(0, 30),
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 3,
                    ),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    visualDensity: VisualDensity.compact,
                    textStyle: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  child: const Text('Bayar'),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

class PaymentRow extends StatelessWidget {
  const PaymentRow({super.key, required this.item});

  final Payment item;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppTheme.successTint,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: AppTheme.ink, width: 1.1),
            ),
            alignment: Alignment.center,
            child: const Icon(
              Icons.check_rounded,
              size: 19,
              color: AppTheme.success,
            ),
          ),
          const SizedBox(width: AppTheme.spaceSm),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Angsuran ke-${item.installmentNumber}',
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.ink,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  item.reference,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.typeCaption,
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                Formatters.currency(item.amount),
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.success,
                  fontFeatures: AppTheme.tabularFigures,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                Formatters.dateTime(item.paidAt),
                style: AppTheme.typeCaption.copyWith(fontSize: 12),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Placeholder used for every feature that is outside the current MVP.
class ComingSoonPage extends StatelessWidget {
  const ComingSoonPage({super.key, required this.title, this.description});

  final String title;
  final String? description;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 68,
                height: 68,
                decoration: BoxDecoration(
                  color: AppTheme.lime,
                  borderRadius: BorderRadius.circular(22),
                  border: Border.all(color: AppTheme.ink, width: 1.25),
                  boxShadow: AppTheme.hardShadowSm,
                ),
                alignment: Alignment.center,
                child: const Icon(
                  Icons.schedule_rounded,
                  size: 30,
                  color: AppTheme.ink,
                ),
              ),
              const SizedBox(height: 20),
              const Text('Segera Hadir', style: AppTheme.typeHeadline),
              const SizedBox(height: 8),
              Text(
                description ??
                    'Fitur $title sedang disiapkan. Nantikan pembaruan berikutnya.',
                textAlign: TextAlign.center,
                style: AppTheme.typeBody,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

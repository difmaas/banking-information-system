import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/theme.dart';
import '../../core/layout/responsive.dart';
import '../../features/auth/data/auth_providers.dart';
import 'ui.dart';

/// Navigation shell shared by all authenticated screens.
///
/// Mobile viewports use the floating bottom navigation, while tablet/web
/// viewports switch to a neo-brutalist sidebar.
class AppShell extends ConsumerWidget {
  const AppShell({super.key, required this.shell});

  final StatefulNavigationShell shell;

  static const _items = <_NavItem>[
    _NavItem(
      icon: Icons.home_outlined,
      active: Icons.home_rounded,
      label: 'Beranda',
    ),
    _NavItem(
      icon: Icons.account_balance_wallet_outlined,
      active: Icons.account_balance_wallet_rounded,
      label: 'Pinjaman',
    ),
    _NavItem(
      icon: Icons.receipt_long_outlined,
      active: Icons.receipt_long_rounded,
      label: 'Angsuran',
    ),
    _NavItem(
      icon: Icons.person_outline_rounded,
      active: Icons.person_rounded,
      label: 'Profil',
    ),
  ];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    if (context.showSidebar) {
      return Scaffold(
        body: Row(
          children: [
            _Sidebar(
              shell: shell,
              expanded: context.showExpandedSidebar,
              onLogout: () async {
                await ref.read(authControllerProvider.notifier).logout();
                if (context.mounted) context.go('/login');
              },
            ),
            Expanded(child: shell),
          ],
        ),
      );
    }

    return Scaffold(
      body: shell,
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 0, 14, 10),
          child: DecoratedBox(
            decoration: BoxDecoration(
              color: AppTheme.surface,
              borderRadius: BorderRadius.circular(AppTheme.radiusPill),
              border: Border.all(color: AppTheme.ink, width: 1.5),
              boxShadow: AppTheme.hardShadowSm,
            ),
            child: SizedBox(
              height: 66,
              child: Row(
                children: [
                  for (var i = 0; i < _items.length; i++)
                    Expanded(
                      child: _NavButton(
                        item: _items[i],
                        selected: shell.currentIndex == i,
                        onTap: () => shell.goBranch(
                          i,
                          initialLocation: i == shell.currentIndex,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _Sidebar extends StatelessWidget {
  const _Sidebar({
    required this.shell,
    required this.expanded,
    required this.onLogout,
  });

  final StatefulNavigationShell shell;
  final bool expanded;
  final VoidCallback onLogout;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: expanded ? 248 : 88,
      decoration: const BoxDecoration(
        color: AppTheme.surface,
        border: Border(
          right: BorderSide(color: AppTheme.ink, width: 1.25),
        ),
      ),
      child: SafeArea(
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            expanded ? 16 : 10,
            20,
            expanded ? 16 : 10,
            16,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (expanded)
                const BrandWordmark()
              else
                const Center(child: BrandMark(size: 42)),
              const SizedBox(height: 28),
              if (expanded)
                Padding(
                  padding: const EdgeInsets.only(left: 8, bottom: 10),
                  child: Text(
                    'MENU UTAMA',
                    style: AppTheme.typeEyebrow.copyWith(color: AppTheme.muted),
                  ),
                ),
              for (var i = 0; i < AppShell._items.length; i++)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: _SidebarButton(
                    item: AppShell._items[i],
                    selected: shell.currentIndex == i,
                    expanded: expanded,
                    onTap: () => shell.goBranch(
                      i,
                      initialLocation: i == shell.currentIndex,
                    ),
                  ),
                ),
              const Spacer(),
              if (expanded) ...[
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: AppTheme.cardDecoration(
                    color: AppTheme.surfaceAlt,
                    borderWidth: 1.1,
                  ),
                  child: Row(
                    children: [
                      Container(
                        width: 36,
                        height: 36,
                        decoration: BoxDecoration(
                          color: AppTheme.lime,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: AppTheme.ink, width: 1.1),
                        ),
                        alignment: Alignment.center,
                        child: const Icon(
                          Icons.verified_user_outlined,
                          size: 18,
                          color: AppTheme.ink,
                        ),
                      ),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Portal Nasabah',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.ink,
                              ),
                            ),
                            SizedBox(height: 2),
                            Text(
                              'Akses aman terenkripsi',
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
                const SizedBox(height: 10),
              ],
              _SidebarLogout(expanded: expanded, onTap: onLogout),
            ],
          ),
        ),
      ),
    );
  }
}

class _SidebarButton extends StatelessWidget {
  const _SidebarButton({
    required this.item,
    required this.selected,
    required this.expanded,
    required this.onTap,
  });

  final _NavItem item;
  final bool selected;
  final bool expanded;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final icon = Icon(
      selected ? item.active : item.icon,
      size: 21,
      color: selected ? AppTheme.ink : AppTheme.muted,
    );

    return Semantics(
      button: true,
      selected: selected,
      label: item.label,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          hoverColor: AppTheme.limeTint,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            curve: Curves.easeOutCubic,
            padding: EdgeInsets.symmetric(
              horizontal: expanded ? 12 : 4,
              vertical: expanded ? 11 : 10,
            ),
            decoration: BoxDecoration(
              color: selected ? AppTheme.lime : Colors.transparent,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(
                color: selected ? AppTheme.ink : Colors.transparent,
                width: 1.25,
              ),
              boxShadow: selected ? AppTheme.hardShadowSm : null,
            ),
            child: expanded
                ? Row(
                    children: [
                      icon,
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          item.label,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 13.5,
                            fontWeight: selected
                                ? FontWeight.w800
                                : FontWeight.w600,
                            color: selected ? AppTheme.ink : AppTheme.muted,
                          ),
                        ),
                      ),
                    ],
                  )
                : Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      icon,
                      const SizedBox(height: 4),
                      Text(
                        item.label,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: selected
                              ? FontWeight.w800
                              : FontWeight.w600,
                          color: selected ? AppTheme.ink : AppTheme.muted,
                        ),
                      ),
                    ],
                  ),
          ),
        ),
      ),
    );
  }
}

class _SidebarLogout extends StatelessWidget {
  const _SidebarLogout({required this.expanded, required this.onTap});

  final bool expanded;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        hoverColor: AppTheme.dangerTint,
        child: Padding(
          padding: EdgeInsets.symmetric(
            horizontal: expanded ? 12 : 4,
            vertical: 11,
          ),
          child: expanded
              ? const Row(
                  children: [
                    Icon(Icons.logout_rounded, size: 19, color: AppTheme.danger),
                    SizedBox(width: 12),
                    Text(
                      'Keluar',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.danger,
                      ),
                    ),
                  ],
                )
              : const Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.logout_rounded, size: 19, color: AppTheme.danger),
                    SizedBox(height: 4),
                    Text(
                      'Keluar',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.danger,
                      ),
                    ),
                  ],
                ),
        ),
      ),
    );
  }
}

class _NavButton extends StatelessWidget {
  const _NavButton({
    required this.item,
    required this.selected,
    required this.onTap,
  });

  final _NavItem item;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final labelColor = selected ? AppTheme.ink : AppTheme.muted;

    return Semantics(
      button: true,
      selected: selected,
      label: item.label,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(AppTheme.radiusPill),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 7),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                AnimatedContainer(
                  duration: const Duration(milliseconds: 220),
                  curve: Curves.easeOutCubic,
                  width: selected ? 52 : 44,
                  height: 30,
                  decoration: BoxDecoration(
                    color: selected ? AppTheme.lime : Colors.transparent,
                    borderRadius: BorderRadius.circular(AppTheme.radiusPill),
                    border: Border.all(
                      color: selected ? AppTheme.ink : Colors.transparent,
                      width: 1.25,
                    ),
                  ),
                  alignment: Alignment.center,
                  child: Icon(
                    selected ? item.active : item.icon,
                    size: 21,
                    color: selected ? AppTheme.ink : AppTheme.muted,
                  ),
                ),
                const SizedBox(height: 3),
                AnimatedDefaultTextStyle(
                  duration: const Duration(milliseconds: 180),
                  curve: Curves.easeOut,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
                    color: labelColor,
                  ),
                  child: Text(
                    item.label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _NavItem {
  const _NavItem({
    required this.icon,
    required this.active,
    required this.label,
  });

  final IconData icon;
  final IconData active;
  final String label;
}

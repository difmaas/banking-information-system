import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/account/presentation/account_page.dart';
import '../core/models/models.dart';
import '../features/auth/data/auth_providers.dart';
import '../features/auth/presentation/forgot_password_page.dart';
import '../features/auth/presentation/login_otp_page.dart';
import '../features/auth/presentation/login_page.dart';
import '../features/auth/presentation/register_page.dart';
import '../features/auth/presentation/splash_page.dart';
import '../features/dashboard/presentation/dashboard_page.dart';
import '../features/installments/presentation/installments_page.dart';
import '../features/loans/presentation/loan_application_page.dart';
import '../features/loans/presentation/loan_detail_page.dart';
import '../features/loans/presentation/loans_page.dart';
import '../features/profile/presentation/credit_history_page.dart';
import '../features/profile/presentation/documents_page.dart';
import '../features/profile/presentation/edit_profile_page.dart';
import '../features/profile/presentation/profile_page.dart';
import '../shared/widgets/app_shell.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final authNotifier = ValueNotifier<AuthState>(
    ref.read(authControllerProvider),
  );
  ref.listen<AuthState>(
    authControllerProvider,
    (_, next) => authNotifier.value = next,
  );
  ref.onDispose(authNotifier.dispose);

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: authNotifier,
    redirect: (context, state) {
      final auth = authNotifier.value;
      final location = state.matchedLocation;

      if (auth.status == AuthStatus.checking) {
        return location == '/splash' ? null : '/splash';
      }

      final isPublic =
          location == '/login' ||
          location == '/login/otp' ||
          location == '/register' ||
          location == '/forgot-password';
      if (!auth.isAuthenticated && !isPublic) return '/login';
      if (auth.isAuthenticated && (isPublic || location == '/splash')) {
        return '/dashboard';
      }
      return null;
    },
    routes: [
      GoRoute(path: '/splash', builder: (context, state) => const SplashPage()),
      GoRoute(path: '/login', builder: (context, state) => const LoginPage()),
      GoRoute(
        path: '/login/otp',
        redirect: (context, state) =>
            state.extra is OtpChallenge ? null : '/login',
        builder: (context, state) =>
            LoginOtpPage(challenge: state.extra! as OtpChallenge),
      ),
      GoRoute(
        path: '/forgot-password',
        builder: (context, state) => const ForgotPasswordPage(),
      ),
      GoRoute(
        path: '/register',
        builder: (context, state) => const RegisterPage(),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) {
          return AppShell(shell: navigationShell);
        },
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/dashboard',
                builder: (context, state) => const DashboardPage(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/loans',
                builder: (context, state) => const LoansPage(),
                routes: [
                  GoRoute(
                    path: 'apply',
                    builder: (context, state) => const LoanApplicationPage(),
                  ),
                  GoRoute(
                    path: ':id',
                    builder: (context, state) => LoanDetailPage(
                      loanId:
                          int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
                    ),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/installments',
                builder: (context, state) => const InstallmentsPage(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/profile',
                builder: (context, state) => const ProfilePage(),
                routes: [
                  GoRoute(
                    path: 'edit',
                    builder: (context, state) => const EditProfilePage(),
                  ),
                  GoRoute(
                    path: 'documents',
                    builder: (context, state) => const DocumentsPage(),
                  ),
                  GoRoute(
                    path: 'credit-history',
                    builder: (context, state) => const CreditHistoryPage(),
                  ),
                  GoRoute(
                    path: 'account',
                    builder: (context, state) => const AccountPage(),
                  ),
                ],
              ),
            ],
          ),
        ],
      ),
    ],
  );
});

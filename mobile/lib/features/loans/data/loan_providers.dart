import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/api/api_providers.dart';
import '../../../core/models/models.dart';
import 'loan_repository.dart';

final loanRepositoryProvider = Provider<LoanRepository>((ref) {
  return LoanRepository(ref.watch(apiClientProvider));
});

final productsProvider = FutureProvider((ref) {
  return ref.watch(loanRepositoryProvider).getProducts();
});

final loansProvider = FutureProvider((ref) {
  return ref.watch(loanRepositoryProvider).getLoans();
});

final loanDetailProvider = FutureProvider.family<Loan, int>((ref, id) {
  return ref.watch(loanRepositoryProvider).getLoan(id);
});

final installmentsProvider = FutureProvider.family<List<Installment>, int>((
  ref,
  id,
) {
  return ref.watch(loanRepositoryProvider).getInstallments(id);
});

final paymentsProvider = FutureProvider.family<List<Payment>, int>((ref, id) {
  return ref.watch(loanRepositoryProvider).getPayments(id);
});

final payoffQuoteProvider = FutureProvider.family<PayoffQuote, int>((
  ref,
  loanId,
) {
  return ref.watch(loanRepositoryProvider).getPayoffQuote(loanId);
});

/// Installments across every loan, flattened for the global schedule screen.
final allInstallmentsProvider = FutureProvider<List<Installment>>((ref) async {
  final loans = await ref.watch(loansProvider.future);
  final lists = await Future.wait(
    loans.map((loan) => ref.read(installmentsProvider(loan.id).future)),
  );
  final items = lists.expand((list) => list).toList();
  items.sort((a, b) => a.dueDate.compareTo(b.dueDate));
  return items;
});

/// Payment history across every loan.
final allPaymentsProvider = FutureProvider<List<Payment>>((ref) async {
  final loans = await ref.watch(loansProvider.future);
  final lists = await Future.wait(
    loans.map((loan) => ref.read(paymentsProvider(loan.id).future)),
  );
  final items = lists.expand((list) => list).toList();
  items.sort((a, b) => b.paidAt.compareTo(a.paidAt));
  return items;
});

/// Installments of the first active loan, used by the dashboard summary.
final nextInstallmentProvider = FutureProvider<Installment?>((ref) async {
  final loans = await ref.watch(loansProvider.future);
  final active = loans.where((loan) => loan.isActive).toList();
  if (active.isEmpty) return null;

  final installments = await ref.watch(
    installmentsProvider(active.first.id).future,
  );
  final unpaid = installments.where((item) => !item.isPaid).toList();
  if (unpaid.isEmpty) return null;

  unpaid.sort((a, b) => a.dueDate.compareTo(b.dueDate));
  return unpaid.first;
});

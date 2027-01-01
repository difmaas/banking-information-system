/// Centralized API endpoint paths for the channel middleware (/api/v1).
class ApiEndpoints {
  const ApiEndpoints._();

  static const String login = '/auth/login';
  static const String verifyLoginOtp = '/auth/login/otp/verify';
  static const String resendLoginOtp = '/auth/login/otp/resend';
  static const String forgotPassword = '/auth/password/forgot';
  static const String resetPassword = '/auth/password/reset';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';
  static const String me = '/auth/me';

  static const String profile = '/me/profile';
  static const String documents = '/me/documents';
  static const String documentRequirements = '/me/documents/requirements';
  static const String creditHistory = '/me/credit-history';
  static const String notifications = '/me/notifications';
  static const String account = '/me/account';

  static const String products = '/products';
  static const String loans = '/loans';

  static String loan(int id) => '/loans/$id';

  static String installments(int loanId) => '/loans/$loanId/installments';

  static String payments(int loanId) => '/loans/$loanId/payments';

  static String paymentOtp(int loanId) => '/loans/$loanId/payments/otp';

  static String payoffOtp(int loanId) => '/loans/$loanId/payoff/otp';

  static String payoffQuote(int loanId) => '/loans/$loanId/payoff-quote';

  static String payoff(int loanId) => '/loans/$loanId/payoff';
}

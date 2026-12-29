/// Data models shared by all features.
///
/// Parsing is deliberately defensive: the core driver (`http`) returns a richer
/// key set than the local `stub` driver, so optional keys must not break the UI.
library;

class _Json {
  const _Json._();

  static String str(dynamic value, [String fallback = '-']) =>
      value == null ? fallback : value.toString();

  static int integer(dynamic value, [int fallback = 0]) =>
      value is num ? value.toInt() : int.tryParse(value.toString()) ?? fallback;

  static double number(dynamic value, [double fallback = 0]) => value is num
      ? value.toDouble()
      : double.tryParse(value.toString()) ?? fallback;

  static List<String> strings(dynamic value) {
    if (value is! List) return const <String>[];
    return value.map((item) => item.toString()).toList();
  }
}

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.nikMasked,
    this.roles = const <String>[],
  });

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: _Json.integer(json['id']),
      name: _Json.str(json['name']),
      email: _Json.str(json['email']),
      phone: _Json.str(json['phone']),
      nikMasked: _Json.str(json['nik_masked']),
      roles: _Json.strings(json['roles']),
    );
  }

  final int id;
  final String name;
  final String email;
  final String phone;
  final String nikMasked;
  final List<String> roles;

  bool get isCustomer => roles.isEmpty || roles.contains('Nasabah');
}

class CustomerProfile {
  const CustomerProfile({
    required this.name,
    required this.email,
    required this.nik,
    this.phone = '',
    this.address = '',
    this.occupation = '',
    this.workDuration,
    this.monthlyIncome = 0,
    this.monthlyExpense = 0,
    this.collectibility = '-',
  });

  factory CustomerProfile.fromJson(Map<String, dynamic> json) {
    return CustomerProfile(
      name: _Json.str(json['name']),
      email: _Json.str(json['email']),
      nik: _Json.str(json['nik']),
      phone: _Json.str(json['phone'], ''),
      address: _Json.str(json['address'], ''),
      occupation: _Json.str(json['occupation'], ''),
      workDuration: json['work_duration'] == null
          ? null
          : _Json.integer(json['work_duration']),
      monthlyIncome: _Json.number(json['monthly_income']),
      monthlyExpense: _Json.number(json['monthly_expense']),
      collectibility: _Json.str(json['collectibility']),
    );
  }

  final String name;
  final String email;
  final String nik;
  final String phone;
  final String address;
  final String occupation;
  final int? workDuration;
  final double monthlyIncome;
  final double monthlyExpense;
  final String collectibility;
}

class CustomerDocument {
  const CustomerDocument({
    required this.id,
    required this.type,
    required this.name,
    this.path = '',
    this.size = 0,
    this.mime = '',
    this.uploadedAt,
  });

  factory CustomerDocument.fromJson(Map<String, dynamic> json) {
    return CustomerDocument(
      id: _Json.integer(json['id']),
      type: _Json.str(json['type']),
      name: _Json.str(json['name']),
      path: _Json.str(json['path'], ''),
      size: _Json.integer(json['size']),
      mime: _Json.str(json['mime'], ''),
      uploadedAt: json['uploaded_at']?.toString(),
    );
  }

  final int id;
  final String type;
  final String name;
  final String path;
  final int size;
  final String mime;
  final String? uploadedAt;
}

class CreditHistoryItem {
  const CreditHistoryItem({
    required this.id,
    required this.institution,
    required this.loanType,
    required this.amount,
    required this.status,
    required this.date,
  });

  factory CreditHistoryItem.fromJson(Map<String, dynamic> json) {
    return CreditHistoryItem(
      id: _Json.integer(json['id']),
      institution: _Json.str(json['institution']),
      loanType: _Json.str(json['loan_type']),
      amount: _Json.number(json['amount']),
      status: _Json.str(json['status']),
      date: _Json.str(json['date']),
    );
  }

  final int id;
  final String institution;
  final String loanType;
  final double amount;
  final String status;
  final String date;
}

class LoanTimelineStep {
  const LoanTimelineStep({
    required this.key,
    required this.label,
    required this.state,
    this.at,
    this.note,
  });

  factory LoanTimelineStep.fromJson(Map<String, dynamic> json) {
    return LoanTimelineStep(
      key: _Json.str(json['key'], ''),
      label: _Json.str(json['label'], ''),
      state: _Json.str(json['state'], 'pending'),
      at: json['at']?.toString(),
      note: json['note']?.toString(),
    );
  }

  final String key;
  final String label;
  final String state;
  final String? at;
  final String? note;

  bool get isDone => state == 'done';
  bool get isCurrent => state == 'current';
  bool get isRejected => state == 'rejected';
}

class Loan {
  const Loan({
    required this.id,
    required this.product,
    required this.amount,
    required this.tenorMonths,
    required this.status,
    required this.outstanding,
    this.productId,
    this.purpose = '',
    this.interestRate = 0,
    this.appliedAt,
    this.approvedAt,
    this.disbursedAt,
    this.createdAt,
    this.rejectionReason,
    this.timeline = const <LoanTimelineStep>[],
  });

  factory Loan.fromJson(Map<String, dynamic> json) {
    final rawTimeline = json['timeline'];
    return Loan(
      id: _Json.integer(json['id']),
      product: _Json.str(json['product'], 'Produk Kredit'),
      amount: _Json.number(json['amount']),
      tenorMonths: _Json.integer(json['tenor_months']),
      status: _Json.str(json['status']),
      outstanding: _Json.number(json['outstanding']),
      productId: json['product_id'] == null
          ? null
          : _Json.integer(json['product_id']),
      purpose: _Json.str(json['purpose'], ''),
      interestRate: _Json.number(json['interest_rate']),
      appliedAt: json['applied_at']?.toString(),
      approvedAt: json['approved_at']?.toString(),
      disbursedAt: json['disbursed_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      timeline: rawTimeline is List
          ? rawTimeline
                .whereType<Map>()
                .map(
                  (item) => LoanTimelineStep.fromJson(
                    Map<String, dynamic>.from(item),
                  ),
                )
                .toList()
          : const <LoanTimelineStep>[],
    );
  }

  final int id;
  final String product;
  final double amount;
  final int tenorMonths;
  final String status;
  final double outstanding;
  final int? productId;
  final String purpose;
  final double interestRate;
  final String? appliedAt;
  final String? approvedAt;
  final String? disbursedAt;
  final String? createdAt;
  final String? rejectionReason;
  final List<LoanTimelineStep> timeline;

  bool get isActive => status.toLowerCase().contains('aktif');
}

class Installment {
  const Installment({
    required this.number,
    required this.dueDate,
    required this.amount,
    required this.status,
    this.principal = 0,
    this.interest = 0,
    this.paidAt,
  });

  factory Installment.fromJson(Map<String, dynamic> json) {
    return Installment(
      number: _Json.integer(json['number']),
      dueDate: _Json.str(json['due_date']),
      amount: _Json.number(json['amount']),
      status: _Json.str(json['status']),
      principal: _Json.number(json['principal']),
      interest: _Json.number(json['interest']),
      paidAt: json['paid_at']?.toString(),
    );
  }

  final int number;
  final String dueDate;
  final double amount;
  final String status;
  final double principal;
  final double interest;
  final String? paidAt;

  bool get isPaid => status.toLowerCase().contains('lunas');
}

class Payment {
  const Payment({
    required this.id,
    required this.installmentNumber,
    required this.amount,
    required this.paidAt,
    required this.reference,
  });

  factory Payment.fromJson(Map<String, dynamic> json) {
    return Payment(
      id: _Json.integer(json['id']),
      installmentNumber: _Json.integer(json['installment_number']),
      amount: _Json.number(json['amount']),
      paidAt: _Json.str(json['paid_at']),
      reference: _Json.str(json['reference']),
    );
  }

  final int id;
  final int installmentNumber;
  final double amount;
  final String paidAt;
  final String reference;
}

class LoanNotification {
  const LoanNotification({
    required this.id,
    required this.loanId,
    required this.status,
    required this.title,
    required this.message,
    required this.createdAt,
    this.readAt,
  });

  factory LoanNotification.fromJson(Map<String, dynamic> json) {
    return LoanNotification(
      id: _Json.integer(json['id']),
      loanId: _Json.integer(json['loan_id']),
      status: _Json.str(json['status']),
      title: _Json.str(json['title']),
      message: _Json.str(json['message']),
      readAt: json['read_at']?.toString(),
      createdAt: _Json.str(json['created_at']),
    );
  }

  final int id;
  final int loanId;
  final String status;
  final String title;
  final String message;
  final String? readAt;
  final String createdAt;

  bool get isUnread => readAt == null || readAt!.isEmpty;
}

class LoanProduct {
  const LoanProduct({
    required this.id,
    required this.code,
    required this.name,
    required this.description,
    required this.minAmount,
    required this.maxAmount,
    required this.minTenorMonths,
    required this.maxTenorMonths,
    required this.interestRate,
  });

  factory LoanProduct.fromJson(Map<String, dynamic> json) {
    return LoanProduct(
      id: _Json.integer(json['id']),
      code: _Json.str(json['code']),
      name: _Json.str(json['name']),
      description: _Json.str(json['description'], ''),
      minAmount: _Json.number(json['min_amount']),
      maxAmount: _Json.number(json['max_amount']),
      minTenorMonths: _Json.integer(json['min_tenor_months'], 1),
      maxTenorMonths: _Json.integer(json['max_tenor_months'], 12),
      interestRate: _Json.number(json['interest_rate']),
    );
  }

  final int id;
  final String code;
  final String name;
  final String description;
  final double minAmount;
  final double maxAmount;
  final int minTenorMonths;
  final int maxTenorMonths;
  final double interestRate;
}

class LoanSimulation {
  const LoanSimulation({
    required this.monthlyInstallment,
    required this.totalInterest,
    required this.totalPayment,
  });

  final double monthlyInstallment;
  final double totalInterest;
  final double totalPayment;

  /// Indicative flat-interest calculation, not a bank offer.
  factory LoanSimulation.calculate({
    required double amount,
    required int tenorMonths,
    required double interestRate,
  }) {
    if (tenorMonths <= 0) {
      return const LoanSimulation(
        monthlyInstallment: 0,
        totalInterest: 0,
        totalPayment: 0,
      );
    }
    final interest = amount * (interestRate / 100) * tenorMonths;
    final total = amount + interest;
    return LoanSimulation(
      monthlyInstallment: total / tenorMonths,
      totalInterest: interest,
      totalPayment: total,
    );
  }
}

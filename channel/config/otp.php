<?php

return [
    'length' => 6,
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'resend_seconds' => (int) env('OTP_RESEND_SECONDS', 60),
    'ttl_minutes' => [
        'login' => (int) env('OTP_LOGIN_TTL_MINUTES', 5),
        'password_reset' => (int) env('OTP_PASSWORD_RESET_TTL_MINUTES', 10),
        'transaction' => (int) env('OTP_TRANSACTION_TTL_MINUTES', 5),
    ],
    'purposes' => [
        'login' => 'Masuk ke akun',
        'password_reset' => 'Atur ulang kata sandi',
        'transaction' => 'Konfirmasi transaksi',
    ],
];

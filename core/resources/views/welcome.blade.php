<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'BIS Core') }} · {{ __('Back-Office') }}</title>

        <style>
            *, *::before, *::after { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                background: #f6f8fb;
                color: #0f172a;
                font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
                font-size: 14px;
                line-height: 1.6;
                color-scheme: light;
            }
            header {
                background: #fff;
                border-bottom: 1px solid #dce4ef;
            }
            .wrap {
                max-width: 960px;
                margin: 0 auto;
                padding: 0 24px;
            }
            .header-inner {
                display: flex;
                align-items: center;
                justify-content: space-between;
                height: 64px;
            }
            .brand {
                display: flex;
                align-items: center;
                gap: 10px;
                font-weight: 600;
                font-size: 16px;
            }
            .mark {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 32px;
                height: 32px;
                border-radius: 6px;
                background: #1e5aa8;
                color: #fff;
                font-size: 13px;
                font-weight: 700;
            }
            a.button {
                display: inline-block;
                padding: 9px 16px;
                border-radius: 6px;
                background: #1e5aa8;
                color: #fff;
                text-decoration: none;
                font-weight: 600;
            }
            main { padding: 72px 0; }
            .lead {
                border-left: 4px solid #1e5aa8;
                padding-left: 24px;
                max-width: 620px;
            }
            .eyebrow {
                margin: 0;
                font-size: 12px;
                font-weight: 600;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: #52637a;
            }
            h1 {
                margin: 14px 0 12px;
                font-size: 30px;
                line-height: 1.25;
                letter-spacing: -0.02em;
            }
            .lead p { margin: 0 0 24px; color: #52637a; }
            .modules {
                margin-top: 56px;
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 1px;
                background: #dce4ef;
                border: 1px solid #dce4ef;
                border-radius: 6px;
                overflow: hidden;
            }
            .module { background: #fff; padding: 20px; }
            .module strong { display: block; font-size: 14px; }
            .module span { display: block; margin-top: 6px; font-size: 13px; color: #52637a; }
        </style>
    </head>
    <body>
        <header>
            <div class="wrap header-inner">
                <div class="brand"><span class="mark">BIS</span><span>{{ config('app.name', 'BIS Core') }}</span></div>
                <a class="button" href="{{ url('/admin') }}">{{ __('Buka Back-Office') }}</a>
            </div>
        </header>

        <main class="wrap">
            <div class="lead">
                <p class="eyebrow">{{ __('Banking Information System') }}</p>
                <h1>{{ __('Sistem inti perbankan dan back-office.') }}</h1>
                <p>{{ __('Pengelolaan data nasabah, persetujuan kredit, pencatatan jurnal, dan pembayaran angsuran.') }}</p>
                <a class="button" href="{{ url('/admin') }}">{{ __('Masuk ke Back-Office') }}</a>
            </div>

            <div class="modules">
                <div class="module"><strong>CIS</strong><span>{{ __('Data nasabah, dokumen, dan riwayat kredit.') }}</span></div>
                <div class="module"><strong>LNS</strong><span>{{ __('Pengajuan, verifikasi, dan persetujuan pinjaman.') }}</span></div>
                <div class="module"><strong>GLS</strong><span>{{ __('Jurnal, buku besar, dan pembayaran angsuran.') }}</span></div>
            </div>
        </main>
    </body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 — Kesalahan Server</title>
    <style>
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: #1D1D1F;
            background: #F6F6F7;
            -webkit-font-smoothing: antialiased;
        }
        .header {
            background: rgba(255, 255, 255, 0.92);
            border-bottom: 1px solid #E6E6EA;
        }
        .header-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 24px;
            height: 60px;
            display: flex;
            align-items: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 16px;
            letter-spacing: -0.01em;
            color: #1D1D1F;
            text-decoration: none;
        }
        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: #0071E3;
            color: #FFFFFF;
        }
        .container {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 32px 24px 64px;
            flex: 1;
        }
        .error-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            margin-top: 60px;
            padding: 44px 24px;
            text-align: center;
            color: #56565C;
            font-size: 14.5px;
            background: #FFFFFF;
            border: 1px dashed #D9D9DF;
            border-radius: 14px;
        }
        .stat-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #86868B;
        }
        .error-code {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.25;
            color: #C03434;
        }
        .error-note {
            font-size: 13.5px;
            color: #56565C;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 8px;
            padding: 9px 18px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.2;
            border-radius: 10px;
            background: #0071E3;
            color: #FFFFFF;
            text-decoration: none;
        }
        .btn-primary:hover {
            background: #0059B3;
        }
        .footer {
            border-top: 1px solid #E6E6EA;
            padding: 20px 24px;
            text-align: center;
            font-size: 13px;
            color: #86868B;
            background: #FFFFFF;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <a href="/" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10 12 5 2 10l10 5 10-5z"/>
                        <path d="M6 12.5V17c0 1.66 2.69 3 6 3s6-1.34 6-3v-4.5"/>
                    </svg>
                </span>
                KampusLMS
            </a>
        </div>
    </header>

    <main class="container">
        <div class="error-box">
            <span class="stat-label">Error</span>
            <p class="error-code">500</p>
            <span><strong>Kesalahan Server.</strong> Terjadi gangguan pada server saat memproses permintaan Anda.</span>
            <span class="error-note">Silakan coba beberapa saat lagi atau kembali ke halaman utama.</span>
            <a href="/" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 12l9-9 9 9"/><path d="M9 21V12h6v9"/><path d="M21 21H3"/>
                </svg>
                Kembali ke Beranda
            </a>
        </div>
    </main>

    <footer class="footer">
        KampusLMS &mdash; Kelompok 06 (Kelas A)
    </footer>
</body>
</html>

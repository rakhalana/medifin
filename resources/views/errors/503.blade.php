<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>503 - medif.in</title>
    <style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
        :root {
            color-scheme: light;
            --bg: #f4f7f6;
            --card: #ffffff;
            --ink: #0f1e1d;
            --muted: #526764;
            --border: #dbe3e1;
            --brand: #0f5c54;
            --brand-hover: #0b4640;
            --brand-ink: #ffffff;
            --focus: #0f5c54;
        }
        [data-theme='dark'] {
            color-scheme: dark;
            --bg: #0a1312;
            --card: #111e1c;
            --ink: #ecf3f1;
            --muted: #8fa5a0;
            --border: #223633;
            --brand: #2fa89b;
            --brand-hover: #43beb0;
            --brand-ink: #071614;
            --focus: #4fd1c2;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .panel {
            max-width: 460px;
            width: 100%;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 36px 28px;
            text-align: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        .brand svg { height: 28px; width: auto; display: block; }
        .brand .ink { fill: var(--ink); }
        .brand .accent { fill: var(--brand); }
        h1 { margin: 0 0 10px; font-size: 1.25rem; line-height: 1.3; letter-spacing: -0.02em; }
        p { margin: 0 0 24px; color: var(--muted); line-height: 1.55; font-size: 0.9375rem; }
        a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 20px;
            border-radius: 10px;
            background: var(--brand);
            color: var(--brand-ink);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            transition: background-color 120ms ease;
        }
        a:hover { background: var(--brand-hover); }
        a:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
    </style>
    <script @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
        try {
            var s = localStorage.getItem('medifin_theme');
            if (s === 'dark' || (!s && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.dataset.theme = 'dark';
            }
        } catch (e) {}
    </script>
</head>
<body>
    <main class="panel">
        <div class="brand">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 368.34 72" fill="none" role="img" aria-label="medif.in">
                <path class="ink" d="M 2 14.5 L 6 10.5 L 11.9 10.5 L 11.9 19.5 C 13.12 12.01 16.25 9.1 20.59 9.1 C 27.06 9.1 30.86 14.05 31.75 23.25 C 33.64 13.06 38.23 9.1 45.25 9.1 C 54.83 9.1 62.6 19.52 62.6 32.38 L 62.6 36.5 L 51.6 36.5 L 51.6 32.38 C 51.6 24.71 48.51 18.5 44.7 18.5 C 40.89 18.5 37.8 24.71 37.8 32.38 L 37.8 65.5 L 26.8 65.5 L 26.8 32.38 C 26.8 24.71 23.71 18.5 19.9 18.5 C 16.09 18.5 13 24.71 13 32.38 L 13 65.5 L 2 65.5 Z M 89.1 25.4 L 92.5 22 L 97.3 22 L 97.3 29.2 C 98.54 23.15 101.72 20.8 106.14 20.8 C 112.24 20.8 115.82 24.79 116.66 32.2 C 118.44 23.99 122.76 20.8 129.38 20.8 C 138.09 20.8 145.15 29.17 145.15 39.5 L 145.15 66 L 135.85 66 L 135.85 39.5 C 135.85 33.65 132.7 28.9 128.81 28.9 C 124.93 28.9 121.78 33.65 121.78 39.5 L 121.78 66 L 112.48 66 L 112.48 39.5 C 112.48 33.65 109.32 28.9 105.44 28.9 C 101.55 28.9 98.4 33.65 98.4 39.5 L 98.4 66 L 89.1 66 Z M 192 57.96 C 185.27 67.4 172.91 69.99 163.3 63.96 C 153.69 57.93 149.9 45.22 154.5 34.44 C 159.1 23.67 170.63 18.28 181.25 21.93 C 191.88 25.58 198.22 37.11 195.96 48.68 L 162.48 48.68 C 164.01 54.31 168.15 58.34 173.06 59 C 177.97 59.67 182.76 56.85 185.31 51.78 Z M 186.98 41.8 C 186.06 34.39 180.75 28.9 174.48 28.9 C 168.22 28.9 162.9 34.39 161.99 41.8 Z M 240.19 29.5 L 239.19 29.5 L 239.19 7.6 L 242.79 4 L 248.49 4 L 248.49 66 L 239.19 66 L 239.19 58.5 L 240.19 58.5 C 237.89 64.76 232.3 67.2 223.75 67.2 C 212.74 67.2 203.81 56.81 203.81 44 C 203.81 31.19 212.74 20.8 223.75 20.8 C 232.3 20.8 237.89 23.24 240.19 29.5 Z M 239.19 44 C 239.19 35.66 233.35 28.9 226.15 28.9 C 218.95 28.9 213.11 35.66 213.11 44 C 213.11 52.34 218.95 59.1 226.15 59.1 C 233.35 59.1 239.19 52.34 239.19 44 Z M 256.49 22 H 265.79 V 66 H 256.49 Z M 256.49 4.8 H 265.79 V 13.54 H 256.49 Z M 276.59 66 L 276.59 17.8 C 276.59 10.18 282.32 4 289.39 4 L 295.69 4 L 292.89 11.78 L 291.09 11.78 C 288.22 11.78 285.89 14.79 285.89 18.5 L 285.89 66 Z M 273.19 22 H 277.09 V 29.61 H 273.19 Z M 288.49 22 H 294.89 L 292.49 29.61 H 288.49 Z M 312.49 22 H 321.79 V 66 H 312.49 Z M 312.49 4.8 H 321.79 V 13.54 H 312.49 Z M 329.59 22 L 337.79 22 L 337.79 29.2 C 339.1 23.15 343.02 20.8 348.69 20.8 C 358.44 20.8 366.34 29.62 366.34 40.5 L 366.34 66 L 357.04 66 L 357.04 40.5 C 357.04 34.09 352.98 28.9 347.97 28.9 C 342.95 28.9 338.89 34.09 338.89 40.5 L 338.89 66 L 329.59 66 Z" fill-rule="evenodd"/>
                <path class="accent" d="M 66.8 57.92 C 65.91 61.51 63.11 64.31 59.52 65.2 L 58.43 60.84 C 60.4 60.34 61.94 58.8 62.44 56.83 Z M 54.68 65.2 C 51.09 64.31 48.29 61.51 47.4 57.92 L 51.76 56.83 C 52.26 58.8 53.8 60.34 55.77 60.84 Z M 47.4 53.08 C 48.29 49.49 51.09 46.69 54.68 45.8 L 55.77 50.16 C 53.8 50.66 52.26 52.2 51.76 54.17 Z M 59.52 45.8 C 63.11 46.69 65.91 49.49 66.8 53.08 L 62.44 54.17 C 61.94 52.2 60.4 50.66 58.43 50.16 Z M 59.85 55.5 C 59.85 57.02 58.62 58.25 57.1 58.25 C 55.58 58.25 54.35 57.02 54.35 55.5 C 54.35 53.98 55.58 52.75 57.1 52.75 C 58.62 52.75 59.85 53.98 59.85 55.5 Z M 305.46 59.76 C 304.72 62.83 302.32 65.23 299.25 65.97 L 298.39 62.37 C 300.1 61.96 301.45 60.62 301.86 58.9 Z M 295.33 65.97 C 292.26 65.23 289.86 62.83 289.12 59.76 L 292.72 58.9 C 293.13 60.62 294.47 61.96 296.19 62.37 Z M 289.12 55.84 C 289.86 52.77 292.26 50.37 295.33 49.63 L 296.19 53.23 C 294.47 53.64 293.13 54.98 292.72 56.7 Z M 299.25 49.63 C 302.32 50.37 304.72 52.77 305.46 55.84 L 301.86 56.7 C 301.45 54.98 300.1 53.64 298.39 53.23 Z M 299.69 57.8 C 299.69 59.13 298.61 60.2 297.29 60.2 C 295.96 60.2 294.89 59.13 294.89 57.8 C 294.89 56.47 295.96 55.4 297.29 55.4 C 298.61 55.4 299.69 56.47 299.69 57.8 Z" fill-rule="evenodd"/>
            </svg>
        </div>
        <h1>Layanan sedang dalam pemeliharaan sementara.</h1>
        <p>Koneksi server atau database sedang dipulihkan. Data transaksi Anda tetap aman.</p>
        <a href="/">Coba Akses Kembali</a>
    </main>
</body>
</html>

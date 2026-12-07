<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#246B4A">
    <meta name="referrer" content="no-referrer">
    <title>{{ $status }} · {{ $title }} | ExploreSumedang</title>
    <style>
        @font-face {
            font-family: Inter;
            src: url('{{ url('/fonts/inter-latin.woff2') }}') format('woff2');
            font-style: normal;
            font-weight: 100 900;
            font-display: swap;
        }

        @font-face {
            font-family: Poppins;
            src: url('{{ url('/fonts/poppins-700-latin.woff2') }}') format('woff2');
            font-style: normal;
            font-weight: 700;
            font-display: swap;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            --green: #246b4a;
            --deep-green: #005234;
            --green-hover: #1b543a;
            --ink: #1f2933;
            --muted: #4b5563;
            --gold: #d9a441;

            display: grid;
            place-items: center;
            min-block-size: 100vh;
            min-block-size: 100svh;
            margin: 0;
            padding: clamp(1rem, 4vw, 3rem);
            background: #f7f8f5;
            color: var(--ink);
            font: 1rem/1.6 Inter, system-ui, sans-serif;
            overflow-wrap: anywhere;
        }

        .error-card {
            display: grid;
            inline-size: min(100%, 66rem);
            border: 1px solid #e5e7e3;
            border-radius: 1.25rem;
            background: #fff;
            box-shadow: 0 1rem 3rem rgb(31 41 51 / .08);
        }

        .error-status {
            display: grid;
            align-content: end;
            min-block-size: clamp(10rem, 32vw, 15rem);
            margin: 0;
            padding: clamp(1.5rem, 5vw, 3rem);
            border-radius: 1.18rem 1.18rem 0 0;
            background: linear-gradient(160deg, rgb(14 49 34 / .65), #0e3122),
                url('{{ url('/images/home/kampung-toga.webp') }}') center 40% / cover, #0e3122;
            color: #fff;
        }

        .error-status::before {
            content: '';
            inline-size: 2.75rem;
            block-size: .25rem;
            margin-block-end: .75rem;
            border-radius: .25rem;
            background: var(--gold);
        }

        .error-status span { font: 700 clamp(4rem, 12vw, 8rem)/1 Poppins, system-ui, sans-serif; }

        .error-content { padding: clamp(1.25rem, 5vw, 3.5rem); }
        .error-logo { display: block; inline-size: 8rem; block-size: auto; margin-block-end: clamp(1.25rem, 4vw, 2rem); }

        h1 {
            margin: 0;
            font: 700 clamp(1.5rem, 4vw, 2.5rem)/1.2 Poppins, system-ui, sans-serif;
            text-wrap: balance;
        }

        .error-description { max-inline-size: 42ch; margin: .75rem 0 0; color: var(--muted); }
        .error-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-block-start: 1.75rem; }

        .error-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-block-size: 2.75rem;
            padding: .625rem 1rem;
            border: 1px solid var(--green);
            border-radius: .75rem;
            background: var(--green);
            color: #fff;
            font-weight: 600;
            line-height: 1.35;
            text-align: center;
            text-decoration: none;
        }

        .error-action:hover { background: var(--green-hover); }
        .error-action--secondary { background: #fff; color: var(--deep-green); }
        .error-action--secondary:hover { background: #eaf5ee; }
        .error-action:focus { outline: 3px solid var(--deep-green); outline-offset: 3px; }

        @media (width < 30rem) {
            .error-actions { flex-direction: column; }
        }

        @media (width >= 48rem) {
            .error-card { grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); }
            .error-status { border-radius: 1.18rem 0 0 1.18rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body>
    <main class="error-card" aria-labelledby="error-title">
        <p class="error-status"><span>{{ $status }}</span></p>
        <div class="error-content">
            <img class="error-logo" src="{{ url('/images/home/logo.png') }}" alt="ExploreSumedang" width="144" height="72">
            <h1 id="error-title">{{ $title }}</h1>
            <p class="error-description">{{ $description ?? $defaultDescription }}</p>
            <nav class="error-actions" aria-label="Tindakan pemulihan">
                <a class="error-action" href="{{ route($actionRoute ?? 'home') }}">{{ $actionLabel ?? 'Kembali ke Beranda' }}</a>
                @isset($secondaryRoute)
                    <a class="error-action error-action--secondary" href="{{ route($secondaryRoute) }}">{{ $secondaryLabel }}</a>
                @endisset
            </nav>
        </div>
    </main>
</body>
</html>

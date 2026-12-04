{{-- [Hisabkitabb feature v1] The HisabKitabb brand landing page: a standalone,
     self-contained page (no SPA, no build step) linked from the app's
     "Powered by HisabKitabb" line. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HisabKitabb — Hisab, Kitab aur Challan, sab ek jagah</title>
    <meta name="description" content="HisabKitabb keeps a transport business in order: lorry receipts, LR receipts, invoice receipts, supplier payments and the books — with PDF receipts and a live dashboard.">
    <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geologica:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --indigo: #5b4be6;
            --indigo-deep: #2a2175;
            --indigo-ink: #231c5c;
            --primary: #4c3cd6;
            --heading: #141a2b;
            --body: #4b5468;
            --muted: #6b7488;
            --surface: #ffffff;
            --surface-2: #f4f3fb;
            --surface-3: #eceafa;
            --line: #e4e2f2;
            --radius: 16px;
            --shadow-card: 0 1px 2px rgba(20,26,43,.05), 0 12px 32px -12px rgba(42,33,117,.18);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Geologica', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--body); background: var(--surface); line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        .container { max-width: 1120px; margin: 0 auto; padding: 0 24px; }
        .nav { position: sticky; top: 0; z-index: 50; background: rgba(255,255,255,.85); backdrop-filter: blur(12px); border-bottom: 1px solid var(--line); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 68px; }
        .brand { display: flex; align-items: center; gap: 11px; }
        .brand svg { width: 34px; height: 34px; }
        .brand-name { font-weight: 700; font-size: 19px; color: var(--heading); letter-spacing: -.02em; }
        .brand-name b { color: var(--primary); font-weight: 700; }
        .nav-links { display: flex; align-items: center; gap: 28px; font-size: 14.5px; font-weight: 500; }
        .nav-links a:not(.btn):hover { color: var(--heading); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 10px 20px; border-radius: 12px; font-weight: 600; font-size: 15px;
            transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .btn:active { transform: translateY(1px); }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 8px 20px -8px rgba(76,60,214,.6); }
        .btn-primary:hover { background: #3d2fbe; }
        .btn-ghost { background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.25); }
        .btn-ghost:hover { background: rgba(255,255,255,.18); }
        .hero { position: relative; overflow: hidden; color: #fff; background: linear-gradient(135deg, var(--indigo) 0%, var(--indigo-deep) 60%, var(--indigo-ink) 100%); }
        .hero::before {
            content: ''; position: absolute; inset: -40% -10% auto auto; width: 720px; height: 720px;
            background: radial-gradient(circle, rgba(255,255,255,.12) 0%, transparent 60%);
            border-radius: 50%; pointer-events: none;
        }
        .hero-inner { position: relative; display: grid; grid-template-columns: 1.1fr .9fr; gap: 56px; align-items: center; padding: 96px 0 88px; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; margin-bottom: 22px;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2);
            font-size: 13px; font-weight: 600; letter-spacing: .01em;
        }
        .eyebrow svg { width: 15px; height: 15px; }
        h1 { font-size: clamp(34px, 5vw, 52px); line-height: 1.12; letter-spacing: -.03em; color: #fff; font-weight: 700; margin-bottom: 20px; }
        h1 em { font-style: normal; color: #cfc9ff; }
        .hero p.lede { font-size: 17.5px; max-width: 520px; color: rgba(255,255,255,.82); margin-bottom: 32px; }
        .hero-ctas { display: flex; gap: 14px; flex-wrap: wrap; }
        .hero-note { margin-top: 26px; font-size: 13.5px; color: rgba(255,255,255,.55); }
        .hero-art { display: flex; justify-content: center; }
        .hero-art svg { width: 100%; max-width: 470px; height: auto; filter: drop-shadow(0 24px 48px rgba(12,8,44,.45)); }
        .stats { border-bottom: 1px solid var(--line); background: var(--surface); }
        .stats-inner { display: grid; grid-template-columns: repeat(4, 1fr); padding: 30px 0; gap: 16px; }
        .stat { text-align: center; padding: 6px 10px; }
        .stat b { display: block; font-size: 22px; color: var(--heading); letter-spacing: -.02em; }
        .stat span { font-size: 13.5px; color: var(--muted); }
        .stat + .stat { border-left: 1px solid var(--line); }
        section { padding: 88px 0; }
        .section-head { text-align: center; max-width: 640px; margin: 0 auto 56px; }
        .kicker { display: inline-block; font-size: 13px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--primary); margin-bottom: 14px; }
        h2 { font-size: clamp(26px, 3.4vw, 36px); color: var(--heading); letter-spacing: -.025em; line-height: 1.2; }
        .section-head p { margin-top: 14px; font-size: 16.5px; }
        .features { background: var(--surface-2); }
        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
        .card {
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius);
            padding: 28px 26px; box-shadow: var(--shadow-card);
            transition: transform .18s ease, border-color .18s ease;
        }
        .card:hover { transform: translateY(-3px); border-color: #cdc6f2; }
        .card .icon {
            width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, var(--indigo), var(--indigo-deep));
            margin-bottom: 18px; box-shadow: 0 8px 18px -8px rgba(76,60,214,.55);
        }
        .card .icon svg { width: 22px; height: 22px; }
        .card h3 { color: var(--heading); font-size: 17px; letter-spacing: -.01em; margin-bottom: 8px; }
        .card p { font-size: 14.5px; }
        .steps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; counter-reset: step; }
        .step { position: relative; padding: 30px 26px 26px; border-radius: var(--radius); background: var(--surface); border: 1px solid var(--line); box-shadow: var(--shadow-card); }
        .step::before {
            counter-increment: step; content: counter(step);
            display: inline-flex; align-items: center; justify-content: center;
            width: 34px; height: 34px; border-radius: 10px; margin-bottom: 16px;
            background: var(--surface-3); color: var(--primary); font-weight: 700; font-size: 16px;
        }
        .step h3 { color: var(--heading); font-size: 16.5px; margin-bottom: 8px; }
        .step p { font-size: 14.5px; }
        .step + .step::after {
            content: ''; position: absolute; top: 46%; left: -17px; width: 12px; height: 12px;
            border-top: 2px solid #cbc5f0; border-right: 2px solid #cbc5f0; transform: rotate(45deg);
        }
        .cta-band { padding: 0 0 88px; }
        .cta-inner { position: relative; overflow: hidden; text-align: center; color: #fff; background: linear-gradient(135deg, var(--indigo), var(--indigo-ink)); border-radius: 24px; padding: 64px 32px; }
        .cta-inner::before {
            content: ''; position: absolute; inset: auto -20% -80% auto; width: 480px; height: 480px;
            background: radial-gradient(circle, rgba(255,255,255,.12) 0%, transparent 60%); border-radius: 50%;
        }
        .cta-inner h2 { color: #fff; position: relative; }
        .cta-inner p { position: relative; margin: 14px auto 30px; max-width: 460px; color: rgba(255,255,255,.82); }
        footer { border-top: 1px solid var(--line); padding: 40px 0 48px; background: var(--surface-2); }
        .footer-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
        .footer-brand { display: flex; align-items: center; gap: 10px; }
        .footer-brand svg { width: 26px; height: 26px; }
        .footer-brand span { font-weight: 600; color: var(--heading); }
        .footer-links { display: flex; gap: 22px; font-size: 14px; font-weight: 500; }
        .footer-links a:hover { color: var(--heading); }
        .copyright { font-size: 13px; color: var(--muted); }
        a:focus-visible, .btn:focus-visible { outline: 3px solid #8f83f0; outline-offset: 2px; border-radius: 12px; }
        @media (max-width: 900px) {
            .hero-inner { grid-template-columns: 1fr; padding: 64px 0 56px; }
            .feature-grid, .steps-grid { grid-template-columns: 1fr 1fr; }
            .stats-inner { grid-template-columns: 1fr 1fr; }
            .stat:nth-child(3) { border-left: none; }
            .step + .step::after { display: none; }
            .nav-links a:not(.btn) { display: none; }
        }
        @media (max-width: 600px) {
            .feature-grid, .steps-grid { grid-template-columns: 1fr; }
            section { padding: 64px 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .card, .btn { transition: none; }
        }
    </style>
</head>
<body>

<nav class="nav">
    <div class="container nav-inner">
        <a class="brand" href="/brand" aria-label="HisabKitabb home">
            <svg viewBox="0 0 48 48" fill="none" role="img" aria-hidden="true">
                <defs><linearGradient id="tg" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#5b4be6"/><stop offset="1" stop-color="#2a2175"/>
                </linearGradient></defs>
                <rect width="48" height="48" rx="11" fill="url(#tg)"/>
                <g transform="translate(23 24) scale(0.8) translate(-24 -24)" fill="none">
                    <path d="M24 15.5 Q19 11.5 12.5 12.3 L12.5 31.8 Q19 31 24 34.2 Q29 31 35.5 31.8 L35.5 12.3 Q29 11.5 24 15.5 Z" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M24 15.5 V34.2" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="33" cy="33" r="11.4" fill="#3c309f"/>
                    <circle cx="33" cy="33" r="9" fill="#fff"/>
                    <path d="M29.2 33.2 l2.6 2.7 l4.6 -5.6" stroke="#5b4be6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <span class="brand-name">Hisab<b>Kitabb</b></span>
        </a>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a class="btn btn-primary" href="/login">Open the App</a>
        </div>
    </div>
</nav>

<header class="hero">
    <div class="container hero-inner">
        <div>
            <span class="eyebrow">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13h4v8H3zM10 5h4v16h-4zM17 9h4v12h-4z"/></svg>
                For transport businesses
            </span>
            <h1>Hisab, Kitab aur Challan —<br><em>sab ek jagah.</em></h1>
            <p class="lede">
                HisabKitabb runs the whole office of a transport business: lorry
                receipts, customer LR receipts, invoice receipts, supplier payments
                and the books — with branded PDF receipts and a live dashboard.
            </p>
            <div class="hero-ctas">
                <a class="btn btn-primary" href="/login">Open the App</a>
                <a class="btn btn-ghost" href="#features">See what's inside</a>
            </div>
            <p class="hero-note">Self-hosted · Your data stays with you · Multi-company</p>
        </div>

        {{-- The settlement at a glance: the challan card and its payment, done. --}}
        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 470 420" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="30" y="24" width="410" height="372" rx="22" fill="#ffffff" opacity="0.07"/>
                <rect x="30" y="24" width="410" height="372" rx="22" stroke="#ffffff" stroke-opacity="0.16"/>
                <rect x="62" y="56" width="286" height="308" rx="16" fill="#ffffff"/>
                <rect x="62" y="56" width="286" height="52" rx="16" fill="#f4f3fb"/>
                <rect x="62" y="92" width="286" height="16" fill="#f4f3fb"/>
                <circle cx="92" cy="82" r="13" fill="#5b4be6"/>
                <path d="M86.5 82 l3.5 3.5 l7 -8" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="116" y="72" width="120" height="9" rx="4.5" fill="#141a2b" opacity="0.85"/>
                <rect x="116" y="86" width="72" height="7" rx="3.5" fill="#6b7488" opacity="0.6"/>
                <rect x="86" y="128" width="104" height="8" rx="4" fill="#2a2175"/>
                <rect x="86" y="152" width="238" height="8" rx="4" fill="#e4e2f2"/>
                <rect x="86" y="170" width="190" height="8" rx="4" fill="#e4e2f2"/>
                <rect x="86" y="188" width="222" height="8" rx="4" fill="#e4e2f2"/>
                <rect x="86" y="206" width="150" height="8" rx="4" fill="#e4e2f2"/>
                <rect x="86" y="240" width="238" height="1.5" fill="#e4e2f2"/>
                <rect x="86" y="258" width="96" height="9" rx="4.5" fill="#6b7488"/>
                <rect x="248" y="256" width="76" height="13" rx="6.5" fill="#141a2b"/>
                <rect x="86" y="284" width="110" height="9" rx="4.5" fill="#6b7488"/>
                <rect x="228" y="282" width="96" height="13" rx="6.5" fill="#4c3cd6"/>
                <rect x="86" y="316" width="140" height="9" rx="4.5" fill="#2a2175" opacity="0.75"/>
                <rect x="196" y="314" width="128" height="13" rx="6.5" fill="#2a2175" opacity="0.85"/>
                <g transform="rotate(-6 356 300)">
                    <rect x="304" y="252" width="118" height="112" rx="16" fill="#ffffff"/>
                    <rect x="304" y="252" width="118" height="40" rx="16" fill="#5b4be6"/>
                    <rect x="304" y="276" width="118" height="16" fill="#5b4be6"/>
                    <rect x="320" y="264" width="64" height="8" rx="4" fill="#ffffff" opacity="0.95"/>
                    <circle cx="362" cy="318" r="21" fill="#f4f3fb"/>
                    <path d="M352 318 l7 7 l13 -15" stroke="#4c3cd6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
        </div>
    </div>
</header>

<div class="stats">
    <div class="container stats-inner">
        <div class="stat"><b>3</b><span>receipt &amp; challan types</span></div>
        <div class="stat"><b>Automatic</b><span>supplier bills from challans</span></div>
        <div class="stat"><b>PDF + email</b><span>branded payment receipts</span></div>
        <div class="stat"><b>Multi-company</b><span>one install, every branch</span></div>
    </div>
</div>

<section id="features">
    <div class="container">
        <div class="section-head">
            <span class="kicker">Features</span>
            <h2>Everything the office does, in one place</h2>
            <p>From the challan a driver brings in to the final payment that settles it — recorded, linked and receipted.</p>
        </div>
        <div class="feature-grid">
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V6H2v11h3M10 15h4"/><path d="M6 6v11"/><circle cx="7.5" cy="16.5" r="2.2"/><circle cx="16.5" cy="16.5" r="2.2"/><path d="M9 16.5h5.5"/></svg></div>
                <h3>Lorry Receipts (Challans)</h3>
                <p>Record bilties, lorry hire, advances and deductions. The net payable is worked out for you, and the supplier bill raises itself.</p>
            </div>
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8h-4V3H6a2 2 0 0 0-2 2Z"/><path d="M16 5l4 4h-4"/><path d="M8 9h4M8 13h6"/></svg></div>
                <h3>LR Receipts</h3>
                <p>Customer-facing lorry receipts with bilty numbers, payment status and what is still due on each one.</p>
            </div>
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-6-3-6 3Z"/><path d="M9.5 9h5M9.5 13h5"/></svg></div>
                <h3>Invoice Receipts</h3>
                <p>Money received from customers, partly-paid tracking and overdue ageing — the receivables side of the books.</p>
            </div>
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="13" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h5"/></svg></div>
                <h3>Supplier Payments</h3>
                <p>Advances and final settlements against every challan, a full payment history per supplier, and edit or delete with the books kept straight.</p>
            </div>
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-8M21 20H3"/></svg></div>
                <h3>Dashboard</h3>
                <p>Receivables and payables at a glance, the cashflow chart, overdue ageing and what every document still owes.</p>
            </div>
            <div class="card">
                <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7l8 6 8-6"/><path d="M9 16h6"/></svg></div>
                <h3>PDF &amp; email receipts</h3>
                <p>Branded payment receipts — advance and final settlement side by side with the reconciliation — sent by email with a delivery log.</p>
            </div>
        </div>
    </div>
</section>

<section class="features" id="how">
    <div class="container">
        <div class="section-head">
            <span class="kicker">How it works</span>
            <h2>Record once, everything follows</h2>
            <p>One challan carries its own bill, payments and receipt — no double entry anywhere.</p>
        </div>
        <div class="steps-grid">
            <div class="step">
                <h3>Record the trip</h3>
                <p>Create the challan: the bilties it carries, the lorry hire, the advance paid and the deductions.</p>
            </div>
            <div class="step">
                <h3>The bill raises itself</h3>
                <p>HisabKitabb turns the challan into a supplier bill for advance plus net payable — and keeps old payments from being counted twice.</p>
            </div>
            <div class="step">
                <h3>Settle &amp; receipt</h3>
                <p>Record the final payment and the settlement is receipted — a branded PDF ready to send to the lorry owner.</p>
            </div>
        </div>
    </div>
</section>

<div class="cta-band">
    <div class="container">
        <div class="cta-inner">
            <h2>Ready to keep your hisab kitab straight?</h2>
            <p>Open the app and pick up where the office left off.</p>
            <a class="btn btn-primary" href="/login" style="background:#fff;color:#2a2175;box-shadow:0 10px 24px -8px rgba(0,0,0,.4)">Open the App</a>
        </div>
    </div>
</div>

<footer>
    <div class="container footer-inner">
        <div class="footer-brand">
            <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <rect width="48" height="48" rx="11" fill="#2a2175"/>
                <g transform="translate(23 24) scale(0.8) translate(-24 -24)" fill="none">
                    <path d="M24 15.5 Q19 11.5 12.5 12.3 L12.5 31.8 Q19 31 24 34.2 Q29 31 35.5 31.8 L35.5 12.3 Q29 11.5 24 15.5 Z" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M24 15.5 V34.2" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="33" cy="33" r="9" fill="#fff"/>
                    <path d="M29.2 33.2 l2.6 2.7 l4.6 -5.6" stroke="#2a2175" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <span>HisabKitabb</span>
        </div>
        <div class="footer-links">
            <a href="/login">Open the App</a>
            <a href="#features">Features</a>
        </div>
        <span class="copyright">© {{ date('Y') }} HisabKitabb · Hisab, Kitab aur Challan, sab ek jagah</span>
    </div>
</footer>

</body>
</html>

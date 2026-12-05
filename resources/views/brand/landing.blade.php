{{-- [Hisabkitabb feature v1] The HisabKitabb sales landing page: a standalone,
     self-contained page (no SPA, no build step) linked from the app's
     "Powered by HisabKitabb" line. One page sells both lanes of the product:
     Hisabkitabb Invoice (billing businesses) and Hisabkitabb Transport
     (transporters) — the hero's lane toggle flips the story. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>HisabKitabb — Hisab, Kitab aur Challan, sab ek jagah</title>
    <meta name="description" content="One app, two lanes: GST invoicing for shops and agencies — and a complete transport suite with challans, LR receipts, advances, POD and party ledgers. Self-hosted, mobile-ready.">
    <meta property="og:title" content="HisabKitabb — Hisab, Kitab aur Challan, sab ek jagah">
    <meta property="og:description" content="GST invoicing for businesses. Challans, LR receipts and party ledgers for transporters. One self-hosted app.">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/svg+xml" href="/favicons/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geologica:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4c3cd6;
            --indigo: #5b4be6; --indigo-deep: #2a2175; --indigo-ink: #171240;
            --heading: #141a2b; --body-c: #4b5468; --muted: #6b7488;
            --surface: #ffffff; --surface-2: #f4f3fb; --surface-3: #eceafa; --line: #e4e2f2;
            --accent: #6d5cff; --accent-2: #b7a9ff;
            --radius: 20px; --radius-sm: 14px;
            --display: 'Space Grotesk', ui-sans-serif, system-ui, sans-serif;
            --shadow-card: 0 1px 2px rgba(20,26,43,.05), 0 12px 32px -12px rgba(42,33,117,.18);
            --ease-spring: cubic-bezier(.22,1.2,.36,1);
        }
        body[data-lane="transport"] { --accent: #ff8a3d; --accent-2: #ffc24b; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Geologica', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            color: var(--body-c); background: var(--surface); line-height: 1.6;
            -webkit-font-smoothing: antialiased; overflow-x: hidden;
        }
        a { color: inherit; text-decoration: none; }
        img, svg { display: block; }
        .container { max-width: 1150px; margin: 0 auto; padding: 0 24px; }
        h1, h2, h3 { font-family: var(--display); color: var(--heading); letter-spacing: -.02em; line-height: 1.12; }
        .reveal { opacity: 0; transform: translateY(26px); transition: opacity .7s ease, transform .7s var(--ease-spring); }
        .reveal.on { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            .ticker-track { animation: none !important; }
            html { scroll-behavior: auto; }
        }

        /* ---------- nav ---------- */
        .nav { position: sticky; top: 0; z-index: 50; background: rgba(255,255,255,.82); backdrop-filter: blur(14px); border-bottom: 1px solid var(--line); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 68px; }
        .brand { display: flex; align-items: center; gap: 11px; }
        .brand svg { width: 34px; height: 34px; }
        .brand-name { font-weight: 700; font-size: 19px; color: var(--heading); letter-spacing: -.02em; font-family: var(--display); }
        .brand-name b { color: var(--primary); }
        .nav-links { display: flex; align-items: center; gap: 26px; font-size: 14.5px; font-weight: 500; }
        .nav-links a:not(.btn):hover { color: var(--heading); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 22px; border-radius: 13px; font-weight: 600; font-size: 15px; cursor: pointer;
            border: 0; font-family: inherit;
            transition: transform .15s var(--ease-spring), box-shadow .15s ease, background .2s ease, color .2s ease;
        }
        .btn:active { transform: translateY(1px) scale(.98); }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 8px 22px -8px rgba(76,60,214,.55); }
        .btn-primary:hover { background: #3d2fbe; }
        .btn-light { background: #fff; color: var(--indigo-deep); box-shadow: 0 10px 26px -10px rgba(0,0,0,.45); }
        .btn-ghost { background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.28); }
        .btn-ghost:hover { background: rgba(255,255,255,.2); }

        /* ---------- hero ---------- */
        .hero {
            position: relative; overflow: hidden; color: #fff;
            background: linear-gradient(160deg, #201a63 0%, var(--indigo-ink) 100%);
        }
        .hero::before, .hero::after {
            content: ''; position: absolute; border-radius: 50%; filter: blur(90px); opacity: .5; pointer-events: none;
            transition: background .6s ease;
        }
        .hero::before { width: 620px; height: 620px; top: -260px; right: -160px; background: var(--accent); }
        .hero::after { width: 460px; height: 460px; bottom: -240px; left: -140px; background: var(--indigo); opacity: .4; }
        .hero-grid { position: relative; z-index: 1; display: grid; gap: 56px; padding: 84px 0 96px; align-items: center; }
        @media (min-width: 960px) { .hero-grid { grid-template-columns: 1.05fr .95fr; padding: 96px 0 110px; } }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600;
            padding: 7px 15px; border-radius: 999px; margin-bottom: 26px;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2); backdrop-filter: blur(6px);
        }
        .hero h1 { color: #fff; font-size: clamp(2.4rem, 5.2vw, 3.9rem); font-weight: 700; }
        .hero h1 .hl { color: var(--accent-2); transition: color .4s ease; }
        .hero .lede { font-size: clamp(1.02rem, 1.6vw, 1.18rem); color: rgba(255,255,255,.78); margin: 20px 0 8px; max-width: 33em; }
        .lane-copy { display: none; animation: laneIn .5s var(--ease-spring); }
        body[data-lane="invoice"] .lane-copy[data-lane="invoice"],
        body[data-lane="transport"] .lane-copy[data-lane="transport"] { display: block; }
        @keyframes laneIn { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        .hero-ctas { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 30px; }

        /* ---------- lane toggle ---------- */
        .lane-toggle {
            position: relative; display: inline-grid; grid-template-columns: 1fr 1fr; gap: 4px;
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22);
            padding: 5px; border-radius: 999px; margin-bottom: 26px; backdrop-filter: blur(8px);
        }
        .lane-toggle .thumb {
            position: absolute; top: 5px; bottom: 5px; left: 5px; width: calc(50% - 8px);
            background: #fff; border-radius: 999px; box-shadow: 0 6px 18px -6px rgba(0,0,0,.45);
            transition: transform .35s var(--ease-spring), background .35s ease;
        }
        body[data-lane="transport"] .lane-toggle .thumb { transform: translateX(calc(100% + 3px)); background: var(--accent); }
        .lane-btn {
            position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 7px; justify-content: center;
            padding: 9px 20px; border: 0; background: none; cursor: pointer; border-radius: 999px;
            font-family: inherit; font-size: 14px; font-weight: 600; color: rgba(255,255,255,.75); white-space: nowrap;
            transition: color .25s ease;
        }
        body[data-lane="invoice"] .lane-btn[data-lane="invoice"],
        body[data-lane="transport"] .lane-btn[data-lane="transport"] { color: var(--indigo-deep); }
        body[data-lane="transport"] .lane-btn[data-lane="transport"] { color: #fff; }

        /* ---------- hero stats ---------- */
        .hero-stats { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        .hero-stat {
            display: flex; flex-direction: column; gap: 2px; padding: 12px 18px; border-radius: var(--radius-sm);
            background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(6px);
        }
        .hero-stat b { font-family: var(--display); font-size: 1.15rem; color: #fff; }
        .hero-stat span { font-size: 12.5px; color: rgba(255,255,255,.65); }

        /* ---------- mock app window ---------- */
        .mock-wrap { position: relative; }
        .mock-window {
            background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.18); border-radius: 22px;
            backdrop-filter: blur(14px); box-shadow: 0 40px 80px -30px rgba(0,0,0,.6); overflow: hidden;
            transform: rotate(1.6deg); transition: transform .5s var(--ease-spring);
        }
        .mock-window:hover { transform: rotate(0deg) translateY(-4px); }
        .mock-bar { display: flex; align-items: center; gap: 6px; padding: 13px 16px; border-bottom: 1px solid rgba(255,255,255,.12); }
        .mock-bar i { width: 11px; height: 11px; border-radius: 50%; background: rgba(255,255,255,.25); }
        .mock-bar i:first-child { background: #ff6b6b; } .mock-bar i:nth-child(2) { background: #ffd43b; } .mock-bar i:nth-child(3) { background: #51cf6e; }
        .mock-bar .mock-title { margin-left: 10px; font-size: 12.5px; font-weight: 600; color: rgba(255,255,255,.72); }
        .mock-body { padding: 18px; display: grid; gap: 12px; }
        .mock-lane { display: none; }
        body[data-lane="invoice"] .mock-lane[data-lane="invoice"],
        body[data-lane="transport"] .mock-lane[data-lane="transport"] { display: grid; gap: 12px; animation: laneIn .5s var(--ease-spring); }
        .mock-row { display: grid; grid-template-columns: 34px 1fr auto; gap: 12px; align-items: center; padding: 13px 14px; border-radius: 13px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1); }
        .mock-ava { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 15px; background: rgba(255,255,255,.12); }
        .mock-row b { display: block; color: #fff; font-size: 13.5px; font-weight: 600; }
        .mock-row small { color: rgba(255,255,255,.55); font-size: 11.5px; }
        .mock-amt { font-family: var(--display); font-weight: 700; color: #fff; font-size: 14px; }
        .mock-amt.neg { color: #ffb08a; }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .pill.ok { background: rgba(81,207,110,.2); color: #8ce99a; }
        .pill.wait { background: rgba(255,196,75,.18); color: #ffd8a8; }
        .pill.new { background: rgba(124,92,255,.25); color: #c3b5ff; }
        .mock-float {
            position: absolute; z-index: 2; padding: 12px 16px; border-radius: 15px;
            background: #fff; color: var(--heading); box-shadow: 0 24px 50px -18px rgba(0,0,0,.55);
            font-size: 12.5px; font-weight: 600; display: flex; align-items: center; gap: 9px;
        }
        .mock-float .fd-ico { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; background: var(--accent); color: #fff; font-size: 14px; }
        .mock-float small { display: block; font-weight: 500; color: var(--muted); font-size: 11px; }
        .mock-float.one { top: -20px; right: 6%; animation: floaty 6s ease-in-out infinite; }
        .mock-float.two { bottom: -18px; left: 4%; animation: floaty 7s ease-in-out infinite reverse; }
        @keyframes floaty { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }

        /* ---------- ticker ---------- */
        .ticker { background: var(--heading); color: #fff; overflow: hidden; padding: 14px 0; border-block: 1px solid #232b42; }
        .ticker-track { display: flex; gap: 0; width: max-content; animation: tick 34s linear infinite; }
        .ticker:hover .ticker-track { animation-play-state: paused; }
        .ticker-track span { display: inline-flex; align-items: center; gap: 14px; padding: 0 17px; font-family: var(--display); font-size: 13.5px; font-weight: 500; letter-spacing: .04em; color: rgba(255,255,255,.85); white-space: nowrap; }
        .ticker-track span::after { content: '✦'; color: var(--accent); font-size: 11px; }
        @keyframes tick { from { transform: translateX(0); } to { transform: translateX(-50%); } }

        /* ---------- sections ---------- */
        section { padding: 92px 0; }
        .section-head { max-width: 640px; margin: 0 auto 54px; text-align: center; }
        .kicker {
            display: inline-block; font-size: 12.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
            color: var(--primary); background: var(--surface-3); padding: 7px 14px; border-radius: 999px; margin-bottom: 18px;
        }
        .kicker.orange { color: #c2620e; background: #fff0e0; }
        .section-head h2 { font-size: clamp(1.8rem, 3.4vw, 2.6rem); font-weight: 700; }
        .section-head p { margin-top: 14px; font-size: 1.06rem; color: var(--muted); }

        /* ---------- lane cards ---------- */
        .lanes-grid { display: grid; gap: 26px; }
        @media (min-width: 900px) { .lanes-grid { grid-template-columns: 1fr 1fr; } }
        .lane-card {
            position: relative; padding: 34px 32px; border-radius: 26px; background: var(--surface);
            border: 1px solid var(--line); box-shadow: var(--shadow-card); overflow: hidden;
            transition: transform .3s var(--ease-spring), box-shadow .3s ease;
        }
        .lane-card:hover { transform: translateY(-6px); box-shadow: 0 24px 54px -18px rgba(42,33,117,.3); }
        .lane-card::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 5px; }
        .lane-card.invoice::before { background: linear-gradient(90deg, var(--indigo), #9f8bff); }
        .lane-card.transport::before { background: linear-gradient(90deg, #ff8a3d, #ffc24b); }
        .lane-emoji { width: 54px; height: 54px; border-radius: 16px; display: grid; place-items: center; font-size: 26px; margin-bottom: 20px; }
        .lane-card.invoice .lane-emoji { background: var(--surface-3); }
        .lane-card.transport .lane-emoji { background: #fff0e0; }
        .lane-card h3 { font-size: 1.5rem; margin-bottom: 8px; }
        .lane-card .who { font-size: 13px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; margin-bottom: 16px; }
        .lane-card.invoice .who { color: var(--primary); }
        .lane-card.transport .who { color: #c2620e; }
        .lane-card ul { list-style: none; display: grid; gap: 11px; margin: 18px 0 26px; }
        .lane-card li { display: flex; gap: 11px; align-items: flex-start; font-size: 15px; }
        .lane-card li::before { content: '✓'; flex: none; width: 22px; height: 22px; margin-top: 2px; border-radius: 50%; display: grid; place-items: center; font-size: 12px; font-weight: 700; color: #fff; }
        .lane-card.invoice li::before { background: var(--indigo); }
        .lane-card.transport li::before { background: #ff8a3d; }

        /* ---------- use-case rows ---------- */
        .uc-row { display: grid; gap: 40px; align-items: center; }
        @media (min-width: 900px) { .uc-row { grid-template-columns: 1fr 1fr; gap: 64px; } .uc-row.flip .uc-visual { order: -1; } }
        .uc-row + .uc-row { margin-top: 86px; }
        .uc-tag { display: inline-flex; align-items: center; gap: 7px; font-size: 12.5px; font-weight: 700; padding: 6px 13px; border-radius: 999px; margin-bottom: 16px; }
        .uc-tag.t-indigo { background: var(--surface-3); color: var(--primary); }
        .uc-tag.t-orange { background: #fff0e0; color: #c2620e; }
        .uc-row h3 { font-size: clamp(1.35rem, 2.4vw, 1.75rem); margin-bottom: 12px; }
        .uc-row p { margin-bottom: 10px; }
        .uc-points { list-style: none; display: grid; gap: 8px; margin-top: 16px; }
        .uc-points li { display: flex; gap: 10px; font-size: 14.5px; }
        .uc-points li::before { content: '→'; color: var(--primary); font-weight: 700; }
        .uc-visual {
            border-radius: 22px; padding: 30px; min-height: 230px; position: relative; overflow: hidden;
            display: grid; gap: 12px; align-content: center;
        }
        .uc-visual.v-indigo { background: linear-gradient(150deg, #efedfd, #e4defc); border: 1px solid #ddd7f8; }
        .uc-visual.v-orange { background: linear-gradient(150deg, #fff4e6, #ffe6cc); border: 1px solid #ffd9ae; }
        .uc-visual.v-dark { background: linear-gradient(160deg, #201a63, var(--indigo-ink)); }
        .chip { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--line); border-radius: 13px; padding: 11px 14px; font-size: 13.5px; font-weight: 500; color: var(--heading); box-shadow: 0 2px 10px -4px rgba(42,33,117,.15); }
        .chip .ci { flex: none; width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; font-size: 14px; }
        .chip .ci.g1 { background: var(--surface-3); } .chip .ci.g2 { background: #fff0e0; } .chip .ci.g3 { background: #e6fcf0; }
        .chip b { font-weight: 600; }
        .chip small { margin-left: auto; font-size: 11.5px; color: var(--muted); font-weight: 600; }

        /* ---------- steps ---------- */
        .steps-grid { display: grid; gap: 22px; }
        @media (min-width: 900px) { .steps-grid { grid-template-columns: repeat(3, 1fr); } }
        .step { padding: 28px 26px; border-radius: 22px; background: var(--surface); border: 1px solid var(--line); box-shadow: var(--shadow-card); position: relative; }
        .step-num {
            font-family: var(--display); font-size: 2.4rem; font-weight: 700; line-height: 1;
            background: linear-gradient(135deg, var(--indigo), #a89bff); -webkit-background-clip: text; background-clip: text; color: transparent;
            margin-bottom: 14px;
        }
        .step.o .step-num { background: linear-gradient(135deg, #ff8a3d, #ffc24b); -webkit-background-clip: text; background-clip: text; }
        .step h3 { font-size: 1.15rem; margin-bottom: 8px; }
        .step p { font-size: 14.5px; }

        /* ---------- bento ---------- */
        .bento { display: grid; gap: 20px; }
        @media (min-width: 640px) { .bento { grid-template-columns: repeat(2, 1fr); } }
        @media (min-width: 1024px) { .bento { grid-template-columns: repeat(4, 1fr); } .b-tall { grid-row: span 2; } .b-wide { grid-column: span 2; } }
        .tile {
            border-radius: 22px; padding: 26px; border: 1px solid var(--line); background: var(--surface);
            box-shadow: var(--shadow-card); transition: transform .3s var(--ease-spring), box-shadow .3s ease;
        }
        .tile:hover { transform: translateY(-5px); }
        .tile.dark { background: linear-gradient(160deg, #201a63, var(--indigo-ink)); border-color: #2e2770; color: #fff; }
        .tile.dark h3 { color: #fff; }
        .tile.dark p { color: rgba(255,255,255,.72); }
        .tile h3 { font-size: 1.1rem; margin: 16px 0 8px; }
        .tile p { font-size: 14px; }
        .tile-ico { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; font-size: 22px; }
        .tile-ico.g1 { background: var(--surface-3); } .tile-ico.g2 { background: #fff0e0; }
        .tile-ico.g3 { background: #e6fcf0; } .tile-ico.g4 { background: #fdeefc; }
        .tile.dark .tile-ico { background: rgba(255,255,255,.12); }

        /* ---------- stats band ---------- */
        .band { background: linear-gradient(160deg, #201a63, var(--indigo-ink)); color: #fff; padding: 96px 0; position: relative; overflow: hidden; }
        .band::before { content: ''; position: absolute; width: 540px; height: 540px; border-radius: 50%; top: -220px; right: -120px; background: var(--accent); filter: blur(110px); opacity: .45; }
        .band .container { position: relative; z-index: 1; }
        .band h2 { color: #fff; font-size: clamp(1.9rem, 3.6vw, 2.7rem); }
        .band .lede { color: rgba(255,255,255,.72); font-size: 1.08rem; margin-top: 12px; }
        .band-stats { display: grid; gap: 18px; margin-top: 48px; }
        @media (min-width: 760px) { .band-stats { grid-template-columns: repeat(4, 1fr); } }
        .band-stat { padding: 24px; border-radius: 18px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.14); backdrop-filter: blur(8px); }
        .band-stat b { display: block; font-family: var(--display); font-size: 2.3rem; font-weight: 700; color: var(--accent-2); }
        .band-stat span { font-size: 13.5px; color: rgba(255,255,255,.7); }

        /* ---------- faq ---------- */
        .faq { max-width: 760px; margin: 0 auto; display: grid; gap: 14px; }
        .faq details { border: 1px solid var(--line); border-radius: 16px; background: var(--surface); padding: 4px 22px; transition: box-shadow .25s ease; }
        .faq details[open] { box-shadow: var(--shadow-card); border-color: #d8d2f5; }
        .faq summary { cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 16px 0; font-weight: 600; color: var(--heading); font-size: 15.5px; font-family: var(--display); }
        .faq summary::-webkit-details-marker { display: none; }
        .faq summary::after { content: '+'; font-size: 20px; color: var(--primary); transition: transform .25s ease; flex: none; }
        .faq details[open] summary::after { transform: rotate(45deg); }
        .faq details p { padding: 0 0 18px; font-size: 14.5px; }

        /* ---------- cta ---------- */
        .cta-band { padding: 110px 0; background: var(--surface-2); }
        .cta-inner { text-align: center; max-width: 640px; margin: 0 auto; }
        .cta-inner h2 { font-size: clamp(2rem, 4.2vw, 3rem); }
        .cta-inner p { margin: 16px 0 34px; font-size: 1.08rem; color: var(--muted); }

        /* ---------- footer ---------- */
        footer { border-top: 1px solid var(--line); padding: 40px 0 34px; background: #fbfaff; }
        .footer-inner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px; }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-family: var(--display); font-weight: 700; color: var(--heading); }
        .footer-brand svg { width: 28px; height: 28px; }
        .footer-links { display: flex; gap: 22px; font-size: 14px; font-weight: 500; }
        .footer-links a:hover { color: var(--heading); }
        .copyright { font-size: 13px; color: var(--muted); }

        /* ---------- responsive ---------- */
        @media (max-width: 860px) {
            .nav-links a.hide-m { display: none; }
            .mock-float.two { display: none; }
            section { padding: 68px 0; }
            .uc-row + .uc-row { margin-top: 60px; }
        }
    </style>
</head>
<body data-lane="invoice">

<nav class="nav">
    <div class="container nav-inner">
        <a class="brand" href="#top" aria-label="HisabKitabb home">
            <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <rect width="48" height="48" rx="11" fill="#4c3cd6"/>
                <g transform="translate(23 24) scale(0.8) translate(-24 -24)" fill="none">
                    <path d="M24 15.5 Q19 11.5 12.5 12.3 L12.5 31.8 Q19 31 24 34.2 Q29 31 35.5 31.8 L35.5 12.3 Q29 11.5 24 15.5 Z" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M24 15.5 V34.2" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="33" cy="33" r="9" fill="#fff"/>
                    <path d="M29.2 33.2 l2.6 2.7 l4.6 -5.6" stroke="#4c3cd6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <span class="brand-name">Hisab<b>Kitabb</b></span>
        </a>
        <div class="nav-links">
            <a class="hide-m" href="#invoice-lane">Invoice</a>
            <a class="hide-m" href="#transport-lane">Transport</a>
            <a class="hide-m" href="#features">Features</a>
            <a class="hide-m" href="#how">How it works</a>
            <a class="hide-m" href="#faq">FAQ</a>
            <a class="btn btn-primary" href="/login">Open App</a>
        </div>
    </div>
</nav>

<header class="hero" id="top">
    <div class="container hero-grid">
        <div>
            <div class="lane-toggle" role="group" aria-label="Choose your lane">
                <span class="thumb" aria-hidden="true"></span>
                <button type="button" class="lane-btn" data-lane="invoice" aria-pressed="true">🧾 Invoice</button>
                <button type="button" class="lane-btn" data-lane="transport" aria-pressed="false">🚛 Transport</button>
            </div>

            <div class="lane-copy" data-lane="invoice">
                <span class="hero-badge">✦ For shops, agencies &amp; freelancers</span>
                <h1>Bill bhejo.<br>Paisa track karo. <span class="hl">Bas.</span></h1>
                <p class="lede">GST invoices, quotations, payments, expenses aur reports — sab ek hi kitab mein. Excel ka jungle, registry ki ghanti — sab khatam.</p>
                <div class="hero-stats">
                    <div class="hero-stat"><b>60 sec</b><span>mein ek invoice</span></div>
                    <div class="hero-stat"><b>100%</b><span>GST-ready PDFs</span></div>
                    <div class="hero-stat"><b>0</b><span>monthly fees</span></div>
                </div>
            </div>

            <div class="lane-copy" data-lane="transport">
                <span class="hero-badge">✦ For transporters &amp; fleet owners</span>
                <h1>Challan likho.<br>Hisaab <span class="hl">khud sambhalega.</span></h1>
                <p class="lede">LR receipts, lorry hire, advance aur final settlement, POD, party ledger — poora transport ka hisaab ek app mein. Bilti se receipt tak, zero double entry.</p>
                <div class="hero-stats">
                    <div class="hero-stat"><b>1 challan</b><span>= bill + receipt</span></div>
                    <div class="hero-stat"><b>0</b><span>double entry</span></div>
                    <div class="hero-stat"><b>POD ✓</b><span>har delivery pe</span></div>
                </div>
            </div>

            <div class="hero-ctas">
                <a class="btn btn-light" href="/login">Open the App →</a>
                <a class="btn btn-ghost" href="#lanes">Pick your lane ↓</a>
            </div>
        </div>

        <div class="mock-wrap" aria-hidden="true">
            <div class="mock-window">
                <div class="mock-bar"><i></i><i></i><i></i><span class="mock-title">HisabKitabb — Dashboard</span></div>
                <div class="mock-body">
                    <div class="mock-lane" data-lane="invoice">
                        <div class="mock-row"><span class="mock-ava">🏪</span><span><b>INV-0042 · Sharma Store</b><small>GST invoice · due in 7 days</small></span><span class="mock-amt">₹18,500</span></div>
                        <div class="mock-row"><span class="mock-ava">⚙️</span><span><b>QUO-0019 · Mehta &amp; Sons</b><small>quotation · sent yesterday</small></span><span class="pill new">Quotation</span></div>
                        <div class="mock-row"><span class="mock-ava">✅</span><span><b>PAY-0107 · Verma Traders</b><small>payment received · today</small></span><span class="pill ok">Paid</span></div>
                        <div class="mock-row"><span class="mock-ava">⏰</span><span><b>INV-0038 · Gupta Agencies</b><small>reminder · overdue 4 days</small></span><span class="pill wait">Due</span></div>
                    </div>
                    <div class="mock-lane" data-lane="transport">
                        <div class="mock-row"><span class="mock-ava">🚛</span><span><b>LR-2214 · Delhi → Jaipur</b><small>challan · lorry hire ₹42,000</small></span><span class="mock-amt neg">−₹12,000 adv</span></div>
                        <div class="mock-row"><span class="mock-ava">📦</span><span><b>LR-2215 · Bilty, 6 cartons</b><small>consignment · on the road</small></span><span class="pill new">Dispatched</span></div>
                        <div class="mock-row"><span class="mock-ava">📷</span><span><b>POD · LR-2209</b><small>proof of delivery attached</small></span><span class="pill ok">Delivered</span></div>
                        <div class="mock-row"><span class="mock-ava">💰</span><span><b>Settlement · owner R. Yadav</b><small>final payment · receipt ready</small></span><span class="pill ok">Settled</span></div>
                    </div>
                </div>
            </div>
            <div class="mock-float one"><span class="fd-ico">⚡</span><span>Bill khud ban gaya<small>challan se — no typing twice</small></span></div>
            <div class="mock-float two"><span class="fd-ico">🧾</span><span>Receipt bhej diya<small>branded PDF, one click</small></span></div>
        </div>
    </div>
</header>

<div class="ticker" aria-hidden="true">
    <div class="ticker-track">
        <span>GST-ready</span><span>Customer portal</span><span>POD capture</span><span>Party autofill</span><span>TDS tracking</span>
        <span>Dispatch board</span><span>Recurring invoices</span><span>Reports</span><span>Self-hosted</span><span>Mobile app</span>
        <span>GST-ready</span><span>Customer portal</span><span>POD capture</span><span>Party autofill</span><span>TDS tracking</span>
        <span>Dispatch board</span><span>Recurring invoices</span><span>Reports</span><span>Self-hosted</span><span>Mobile app</span>
    </div>
</div>

<section id="lanes" style="padding-top:84px">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker">Ek app. Do dhande.</span>
            <h2>Pick your lane</h2>
            <p>Ek hi app, do business ke liye — company banate waqt choose karo. Baaki sab same: login, mobile app, PDFs, reports.</p>
        </div>
        <div class="lanes-grid">
            <div class="lane-card invoice reveal">
                <div class="lane-emoji">🧾</div>
                <h3>Hisabkitabb Invoice</h3>
                <div class="who">Dukaan · Agency · Freelancer</div>
                <ul>
                    <li>GST invoices &amp; credit notes, branded PDF templates</li>
                    <li>Estimates + quotations, apna numbering</li>
                    <li>Payments, partial payments aur reminders</li>
                    <li>Expenses, profit-loss aur tax summary reports</li>
                    <li>Customer portal — customer khud dekhega apne bills</li>
                </ul>
                <button type="button" class="btn btn-primary lane-jump" data-lane="invoice">Explore Invoice →</button>
            </div>
            <div class="lane-card transport reveal">
                <div class="lane-emoji">🚛</div>
                <h3>Hisabkitabb Transport</h3>
                <div class="who">Transporter · Fleet owner · C&amp;F agent</div>
                <ul>
                    <li>Challan — lorry hire, advance, deductions, auto-bill</li>
                    <li>LR receipts + invoice receipts, consignment lookup</li>
                    <li>Final settlement + TDS, party ledger &amp; statement</li>
                    <li>LR dispatch board aur POD capture</li>
                    <li>Lorry party profiles — owner, driver, vehicle autofill</li>
                </ul>
                <button type="button" class="btn btn-primary lane-jump" data-lane="transport" style="background:#e8720c;box-shadow:0 8px 22px -8px rgba(232,114,12,.5)">Explore Transport →</button>
            </div>
        </div>
    </div>
</section>

<section id="invoice-lane" style="background:var(--surface-2)">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker">Lane 1 — Invoice</span>
            <h2>Quotation se payment tak, ek flow mein</h2>
            <p>Billing business ka poora cycle — bina kisi register ke.</p>
        </div>

        <div class="uc-row reveal">
            <div>
                <span class="uc-tag t-indigo">🔹 The billing cycle</span>
                <h3>Quote bhejo, invoice banao, paisa maango</h3>
                <p>Customer ko quotation jao, approve hone pe ek click mein invoice mein badlo. Payment link ke saath bhejo, due date pe reminder nikle — sab automatic.</p>
                <ul class="uc-points">
                    <li>Estimate → invoice, ek click conversion</li>
                    <li>Partial payments aur advance tracking</li>
                    <li>Overdue reminders — bhoolna mana hai</li>
                </ul>
            </div>
            <div class="uc-visual v-indigo">
                <div class="chip"><span class="ci g1">📄</span><b>QUO-0019</b> Mehta &amp; Sons<small>Approved ✓</small></div>
                <div class="chip"><span class="ci g1">🧾</span><b>INV-0042</b> converted invoice<small>Sent ✉️</small></div>
                <div class="chip"><span class="ci g3">💳</span><b>Payment link</b> QR included<small>Paid ₹18,500 ✓</small></div>
            </div>
        </div>

        <div class="uc-row flip reveal">
            <div>
                <span class="uc-tag t-indigo">🔹 For your customers</span>
                <h3>Customer portal — aap chill, wo dekhe</h3>
                <p>Har customer ko apna portal milta hai: invoices, payments aur receipts sab ek jagah. "Bhai bill bhejo" waale messages? History.</p>
                <ul class="uc-points">
                    <li>Online portal, 24×7 accessible</li>
                    <li>Khud download kare PDF, khud dekhe history</li>
                    <li>Aapka brand, aapka logo</li>
                </ul>
            </div>
            <div class="uc-visual v-dark">
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">🌐</span><b>portal.sharmastore.com</b><small style="color:rgba(255,255,255,.55)">Live</small></div>
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">🧾</span><b>3 invoices</b> this month<small style="color:rgba(255,255,255,.55)">2 paid</small></div>
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">📥</span><b>Download PDF</b> one click<small style="color:rgba(255,255,255,.55)">Instant</small></div>
            </div>
        </div>

        <div class="uc-row reveal">
            <div>
                <span class="uc-tag t-indigo">🔹 Numbers jo samajh aayein</span>
                <h3>Reports, boring nahi — kaam ki</h3>
                <p>Profit-loss, tax summary, sales by customer ya item, cashflow — period chuno, PDF download karo. Accountant ko bhejne ke liye ready.</p>
                <ul class="uc-points">
                    <li>Sales report — by customer, by item</li>
                    <li>Tax summary — GST ka hisaab ek jagah</li>
                    <li>Receivables ageing — kaun kitna der se de raha hai</li>
                </ul>
            </div>
            <div class="uc-visual v-indigo">
                <div class="chip"><span class="ci g1">📊</span><b>Profit &amp; Loss</b> this quarter<small>+₹4.2L</small></div>
                <div class="chip"><span class="ci g1">🧮</span><b>Tax Summary</b> GST collected<small>₹64,300</small></div>
                <div class="chip"><span class="ci g1">📅</span><b>Ageing</b> 0–30 · 30–60 · 60+<small>3 buckets</small></div>
            </div>
        </div>
    </div>
</section>

<section id="transport-lane">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker orange">Lane 2 — Transport</span>
            <h2>Bilti se receipt tak, poora hisaab</h2>
            <p>Wahi purana system: challan register, lorry owner ki diary, Excel ka bhoot. Ab sab ek app mein — aur ek baar likha hua dobara nahi likhna padta.</p>
        </div>

        <div class="uc-row reveal">
            <div>
                <span class="uc-tag t-orange">🔸 Ek challan, poora cycle</span>
                <h3>Challan likho — bill khud ban jaata hai</h3>
                <p>Lorry hire, advance paid, deductions, other charges — ek form mein daalo. HisabKitabb challan se supplier bill raise kar deta hai, aur final settlement pe branded receipt bhi.</p>
                <ul class="uc-points">
                    <li>Advance + net payable — bill automatic</li>
                    <li>Purani payments dobara count nahi hote</li>
                    <li>Settlement receipt — lorry owner ko turant PDF</li>
                </ul>
            </div>
            <div class="uc-visual v-orange">
                <div class="chip"><span class="ci g2">🚚</span><b>Challan #2214</b> hire ₹42,000<small>Advance ₹12,000</small></div>
                <div class="chip"><span class="ci g2">🧾</span><b>Bill raised</b> advance + net<small>Auto ✓</small></div>
                <div class="chip"><span class="ci g3">🤝</span><b>Final settlement</b> receipt ready<small>PDF sent ✓</small></div>
            </div>
        </div>

        <div class="uc-row flip reveal">
            <div>
                <span class="uc-tag t-orange">🔸 Road pe kya hai</span>
                <h3>Dispatch board + POD — control mein reho</h3>
                <p>LR dispatch board batata hai kaunsi gaadi kahan hai. Delivery hote hi POD photo attach karo — proof of delivery, date ke saath, dispute khatam.</p>
                <ul class="uc-points">
                    <li>Live board — dispatched, delivered, pending</li>
                    <li>POD photo har LR pe safe</li>
                    <li>Consignment lookup — number se sab mil jaata hai</li>
                </ul>
            </div>
            <div class="uc-visual v-dark">
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">🛣️</span><b>3 lorries</b> on the road<small style="color:rgba(255,255,255,.55)">Live</small></div>
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">📷</span><b>POD attached</b> LR-2209<small style="color:rgba(255,255,255,.55)">Delivered ✓</small></div>
                <div class="chip" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#fff"><span class="ci" style="background:rgba(255,255,255,.14)">🔍</span><b>Consignment lookup</b> by number<small style="color:rgba(255,255,255,.55)">Instant</small></div>
            </div>
        </div>

        <div class="uc-row reveal">
            <div>
                <span class="uc-tag t-orange">🔸 Har party ka hisaab</span>
                <h3>Party profiles, ledger aur TDS — sab clear</h3>
                <p>Lorry owners, drivers, vehicles — ek baar profile banao, challan form mein autofill. Har party ka ledger, statement aur TDS ka hisaab app khud rakhega.</p>
                <ul class="uc-points">
                    <li>Owner · driver · vehicle — autofill forever</li>
                    <li>Party ledger + statement, ready to share</li>
                    <li>TDS on freight — track aur report, dono</li>
                </ul>
            </div>
            <div class="uc-visual v-orange">
                <div class="chip"><span class="ci g2">👤</span><b>R. Yadav</b> 2 lorries, driver Suresh<small>Autofill ✓</small></div>
                <div class="chip"><span class="ci g2">📕</span><b>Party statement</b> this month<small>PDF ready</small></div>
                <div class="chip"><span class="ci g2">🧮</span><b>TDS deducted</b> ₹1,860<small>Reported ✓</small></div>
            </div>
        </div>
    </div>
</section>

<section id="how" style="background:var(--surface-2)">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker">How it works</span>
            <h2>Record once. Everything follows.</h2>
            <p>Jo ek baar likha, wo dobara nahi likhna padta — na aapko, na accountant ko.</p>
        </div>

        <div class="steps-grid reveal" style="margin-bottom:56px">
            <div class="step"><div class="step-num">1</div><h3>📄 Quote ya challan likho</h3><p>Invoice lane: quotation se shuru. Transport lane: challan — bilty, lorry hire, advance, deductions — ek form mein.</p></div>
            <div class="step"><div class="step-num">2</div><h3>⚡ Document khud banta hai</h3><p>Estimate invoice ban jaata hai. Challan se supplier bill aur invoice receipt apne aap — numbers, amounts, sab.</p></div>
            <div class="step"><div class="step-num">3</div><h3>🤝 Settle &amp; receipt bhejo</h3><p>Payment ya final settlement record karo — branded PDF receipt customer ya lorry owner ko email/portal se turant.</p></div>
        </div>
    </div>
</section>

<section id="features">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker">Features</span>
            <h2>Sab kuch, ek hi app mein</h2>
            <p>Dono lanes ka best-of — chuno jo chahiye, baaki already included.</p>
        </div>
        <div class="bento">
            <div class="tile dark b-tall reveal">
                <div class="tile-ico">🛣️</div>
                <h3>LR Dispatch Board</h3>
                <p>Poora transport operation ek nazar mein — kaunsi gaadi road pe, kaunsi delivered, kaunsi pending. Live status, zero confusion.</p>
            </div>
            <div class="tile reveal">
                <div class="tile-ico g2">📷</div>
                <h3>POD Capture</h3>
                <p>Proof of delivery photo har LR pe — date ke saath attach, kabhi bhi nikalo.</p>
            </div>
            <div class="tile reveal">
                <div class="tile-ico g1">⚡</div>
                <h3>Party Autofill</h3>
                <p>Owner, driver, vehicle — ek baar type karo, har challan pe autofill.</p>
            </div>
            <div class="tile reveal">
                <div class="tile-ico g3">📊</div>
                <h3>Dashboard</h3>
                <p>Receivables, payables, cashflow chart — 5 registers ki jagah ek screen.</p>
            </div>
            <div class="tile b-wide reveal">
                <div class="tile-ico g4">🧮</div>
                <h3>Reports &amp; TDS</h3>
                <p>Profit-loss, tax summary, sales by LR number, party statements, TDS withholding — period chuno, PDF download karo, CA ko bhejo. Done.</p>
            </div>
            <div class="tile reveal">
                <div class="tile-ico g1">🌐</div>
                <h3>Customer Portal</h3>
                <p>Customer apne bills, receipts aur status khud dekhe — aapko ping nahi karna padega.</p>
            </div>
            <div class="tile reveal">
                <div class="tile-ico g3">📱</div>
                <h3>Mobile App</h3>
                <p>Android aur iOS — office ke bahar bhi hisaab haath mein.</p>
            </div>
        </div>
    </div>
</section>

<section class="band" id="dashboard">
    <div class="container">
        <div class="reveal">
            <span class="kicker" style="background:rgba(255,255,255,.1);color:var(--accent-2)">The Dashboard</span>
            <h2 style="margin-top:16px">Woh dashboard jo 5 registers ki jagah le</h2>
            <p class="lede">Receivables ageing, payables, cashflow, document counts — dono lanes ka ek hi jagah, live update.</p>
        </div>
        <div class="band-stats">
            <div class="band-stat reveal"><b class="count" data-to="5">0</b><span>registers → 1 app</span></div>
            <div class="band-stat reveal"><b class="count" data-to="0">0</b><span>double entry, anywhere</span></div>
            <div class="band-stat reveal"><b class="count" data-to="24">0</b><span>×7 access, any device</span></div>
            <div class="band-stat reveal"><b>100%</b><span>data aapke paas — self-hosted</span></div>
        </div>
    </div>
</section>

<section id="faq">
    <div class="container">
        <div class="section-head reveal">
            <span class="kicker">FAQ</span>
            <h2>Sawaal jo sab poochte hain</h2>
        </div>
        <div class="faq reveal">
            <details open>
                <summary>HisabKitabb kya hai exactly?</summary>
                <p>Ek self-hosted business app do lanes ke saath: <b>Invoice</b> lane billing businesses ke liye (GST invoices, quotations, payments, expenses, reports) aur <b>Transport</b> lane transporters ke liye (challans, LR receipts, advances, POD, party ledger, TDS). Company banate waqt lane choose hota hai — dono kaafi features share karte hain.</p>
            </details>
            <details>
                <summary>Mera data kahan rehta hai?</summary>
                <p>Aapke paas. HisabKitabb self-hosted hai — aapke server ya cloud pe install hota hai, koi third-party ko aapka data nahi milta. Backup bhi aapke control mein.</p>
            </details>
            <details>
                <summary>Mobile pe chalega?</summary>
                <p>Haan — Android aur iOS dono ke liye native app hai. Office mein desktop, road pe mobile — same data, real-time sync.</p>
            </details>
            <details>
                <summary>Kya main dono lanes use kar sakta hoon?</summary>
                <p>Bilkul — do alag companies bana lo, ek Invoice lane pe, ek Transport lane pe. Ek hi login, ek hi app, alag-alag hisaab.</p>
            </details>
            <details>
                <summary>PDF receipts apne brand ke saath banti hain?</summary>
                <p>Haan — company logo, address, currency aur date format ke saath. Customer ko email bhi hota hai, portal se download bhi kar sakta hai.</p>
            </details>
            <details>
                <summary>Setup kitna mushkil hai?</summary>
                <p>Ek Docker command ya guided installer — 5 minute mein app ready. Demo data ke saath ghumao, phir apna hisaab shuru karo.</p>
            </details>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner reveal">
        <span class="kicker">Shuru karo</span>
        <h2>5 registers band karo.<br>Ek app kholo.</h2>
        <p>Hisab, Kitab aur Challan — sab ek jagah. Setup 5 minute ka, aaram zindagi bhar ka.</p>
        <a class="btn btn-primary" href="/login" style="padding:14px 34px;font-size:16px">Open the App →</a>
    </div>
</section>

<footer>
    <div class="container footer-inner">
        <div class="footer-brand">
            <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <rect width="48" height="48" rx="11" fill="#4c3cd6"/>
                <g transform="translate(23 24) scale(0.8) translate(-24 -24)" fill="none">
                    <path d="M24 15.5 Q19 11.5 12.5 12.3 L12.5 31.8 Q19 31 24 34.2 Q29 31 35.5 31.8 L35.5 12.3 Q29 11.5 24 15.5 Z" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M24 15.5 V34.2" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="33" cy="33" r="9" fill="#fff"/>
                    <path d="M29.2 33.2 l2.6 2.7 l4.6 -5.6" stroke="#4c3cd6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <span>HisabKitabb</span>
        </div>
        <div class="footer-links">
            <a href="/login">Open the App</a>
            <a href="#lanes">Lanes</a>
            <a href="#features">Features</a>
            <a href="#faq">FAQ</a>
        </div>
        <span class="copyright">© {{ date('Y') }} HisabKitabb · Hisab, Kitab aur Challan, sab ek jagah</span>
    </div>
</footer>

<script>
    (function () {
        'use strict';

        // ----- lane toggle: flips the hero story (headline, stats, mock UI,
        // accent color) between the Invoice and Transport products -----
        var body = document.body;
        var laneBtns = document.querySelectorAll('.lane-btn');

        function setLane(lane) {
            body.setAttribute('data-lane', lane);
            laneBtns.forEach(function (btn) {
                btn.setAttribute('aria-pressed', String(btn.dataset.lane === lane));
            });
        }

        laneBtns.forEach(function (btn) {
            btn.addEventListener('click', function () { setLane(btn.dataset.lane); });
        });

        // "Explore Invoice / Transport" lane-card buttons: set the lane in the
        // hero and take the visitor back up to see it flip.
        document.querySelectorAll('.lane-jump').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setLane(btn.dataset.lane);
                document.getElementById('top').scrollIntoView({ behavior: 'smooth' });
            });
        });

        // ----- scroll reveal -----
        var reveals = document.querySelectorAll('.reveal');
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('on');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.14 });
            reveals.forEach(function (el) { io.observe(el); });
        } else {
            reveals.forEach(function (el) { el.classList.add('on'); });
        }

        // ----- count-up stats -----
        function countUp(el) {
            var to = parseInt(el.dataset.to, 10) || 0;
            if (to === 0) { el.textContent = '0'; return; }
            var start = null, dur = 1100;
            function frame(ts) {
                if (start === null) start = ts;
                var p = Math.min((ts - start) / dur, 1);
                el.textContent = String(Math.round(p * to));
                if (p < 1) window.requestAnimationFrame(frame);
            }
            window.requestAnimationFrame(frame);
        }

        var counters = document.querySelectorAll('.count');
        if ('IntersectionObserver' in window) {
            var co = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        countUp(entry.target);
                        co.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.6 });
            counters.forEach(function (el) { co.observe(el); });
        } else {
            counters.forEach(function (el) { el.textContent = el.dataset.to; });
        }
    })();
</script>

</body>
</html>

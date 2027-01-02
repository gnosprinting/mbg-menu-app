<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>BANUR (Banua Nutrition) · Dari Banua untuk Gizi Indonesia · Platform SPPG BGN 2026</title>
<meta name="description" content="BANUR (Banua Nutrition) — Dari Banua untuk Gizi Indonesia. Platform perencanaan menu, gizi TKPI & GGL, belanja BDD, stok/PO, HACCP/SLHS, dan 14+ laporan resmi BGN untuk dapur SPPG.">
<link rel="icon" href="/brand/banur/favicon.ico" sizes="16x16 32x32 48x48 64x64">
<link rel="icon" type="image/svg+xml" href="/brand/banur/favicon.svg" sizes="any">
<link rel="apple-touch-icon" sizes="180x180" href="/brand/banur/apple-touch-icon.png">
<link rel="manifest" href="/brand/banur/site.webmanifest">
<meta name="theme-color" content="#5B3BE8">
<link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<style>
  :root{
    --bg:#F8FAFC; --surface:#FFFFFF; --ink:#0F172A; --ink-2:#334155; --muted:#64748B; --line:#E2E8F0;
    --primary:#5B3BE8; --primary-2:#7B4DFF; --primary-soft:#F3F0FF; --primary-border:#DDD6FE;
    --emerald:#059669; --emerald-soft:#ECFDF5;
    --amber:#B45309; --amber-soft:#FFFBEB; --amber-border:#FDE68A;
    --navy:#0F172A; --navy-2:#1E293B;
  }
  *{box-sizing:border-box}
  html{scroll-behavior:smooth}
  body{margin:0;font-family:'Plus Jakarta Sans','Inter',system-ui,-apple-system,'Segoe UI',sans-serif;background:var(--bg);color:var(--ink);line-height:1.6;-webkit-font-smoothing:antialiased}
  a{color:inherit;text-decoration:none}
  .wrap{max-width:1160px;margin:0 auto;padding:0 22px}

  /* Buttons */
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 20px;border-radius:12px;font:inherit;font-size:14px;font-weight:700;border:1.5px solid transparent;cursor:pointer;transition:.16s;white-space:nowrap}
  .btn-primary{background:linear-gradient(135deg,#7B4DFF,#5B3BE8);color:#fff;box-shadow:0 12px 26px rgba(91,59,232,.26)}
  .btn-primary:hover{transform:translateY(-1px);box-shadow:0 16px 32px rgba(91,59,232,.34)}
  .btn-outline{background:#fff;border-color:var(--line);color:var(--ink)}
  .btn-outline:hover{border-color:#CBD5E1;background:#F1F5F9}
  .btn-dark{background:var(--navy);color:#fff}
  .btn-dark:hover{background:#1E293B}
  .btn-light{background:#fff;color:var(--navy)}
  .btn-light:hover{background:#F1F5F9}
  .btn-wa{background:#16A34A;color:#fff;box-shadow:0 10px 22px rgba(22,163,74,.24)}
  .btn-wa:hover{background:#15803D;transform:translateY(-1px)}
  .btn-sm{padding:8px 15px;font-size:13px;border-radius:10px}

  /* Navbar */
  .navbar{position:sticky;top:0;z-index:50;background:rgba(248,250,252,.92);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
  .nav-in{display:flex;align-items:center;justify-content:space-between;gap:18px;height:70px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:17.5px;letter-spacing:-.02em}
  .brand-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#7B4DFF,#4F46E5);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:17px;box-shadow:0 8px 18px rgba(91,59,232,.26)}
  .brand-badge{font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:99px;background:var(--primary-soft);color:var(--primary);border:1px solid var(--primary-border)}
  .nav-links{display:flex;align-items:center;gap:24px;font-size:13.8px;font-weight:600;color:var(--ink-2)}
  .nav-links a:hover{color:var(--primary)}
  .nav-cta{display:flex;align-items:center;gap:10px}
  .mob-toggle{display:none;width:40px;height:40px;border-radius:10px;border:1px solid var(--line);background:#fff;color:var(--ink);cursor:pointer;font-size:16px;align-items:center;justify-content:center}
  .mob-menu{display:none;padding:14px 22px 20px;border-top:1px solid var(--line);background:#fff}
  .mob-menu.open{display:block}
  .mob-menu a{display:block;padding:10px 0;font-weight:600;color:var(--ink-2);border-bottom:1px solid #F1F5F9}
  .mob-menu .mob-btns{display:flex;gap:10px;margin-top:14px}
  .mob-menu .mob-btns .btn{flex:1}

  /* Hero */
  .hero{padding:56px 0 64px;background:
    radial-gradient(880px 380px at 10% -5%, #EDE9FE 0, transparent 62%),
    radial-gradient(700px 360px at 95% 20%, #D1FAE5 0, transparent 58%),
    var(--bg)}
  .hero-grid{display:grid;grid-template-columns:1.08fr .92fr;gap:42px;align-items:center}
  .eyebrow{display:inline-flex;align-items:center;gap:8px;padding:6px 13px;border-radius:99px;background:#fff;border:1px solid var(--primary-border);color:var(--primary);font-size:12px;font-weight:700;box-shadow:0 4px 12px rgba(91,59,232,.08);margin-bottom:18px}
  .eyebrow .dot{width:7px;height:7px;border-radius:50%;background:#10B981;box-shadow:0 0 0 4px rgba(16,185,129,.2)}
  .hero h1{margin:0 0 16px;font-size:clamp(30px,4vw,46px);line-height:1.12;letter-spacing:-.035em;color:var(--navy)}
  .hero h1 span{background:linear-gradient(120deg,#5B3BE8,#2563EB);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
  .hero-sub{margin:0 0 26px;font-size:15.5px;color:var(--ink-2);line-height:1.7;max-width:560px}
  .hero-ctas{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:24px}
  .trust-row{display:flex;align-items:center;gap:18px;flex-wrap:wrap;font-size:12.8px;font-weight:600;color:var(--muted)}
  .trust-row span{display:inline-flex;align-items:center;gap:6px}
  .trust-row i{color:var(--emerald)}

  /* Interactive Hero Mockup */
  .preview{background:var(--navy);border-radius:24px;padding:16px;color:#E2E8F0;box-shadow:0 28px 64px rgba(15,23,42,.22);border:1px solid #1E293B}
  .preview-top{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:2px 6px 12px;border-bottom:1px solid rgba(255,255,255,.08)}
  .dots{display:flex;gap:6px}
  .dots i{width:9px;height:9px;border-radius:50%;display:block}
  .preview-url{font-size:11.5px;color:#94A3B8;background:rgba(255,255,255,.06);padding:4px 12px;border-radius:99px;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
  .preview-tabs{display:flex;gap:6px;margin:12px 0;background:rgba(255,255,255,.06);padding:4px;border-radius:11px}
  .p-tab{flex:1;border:0;background:transparent;color:#94A3B8;padding:7px 10px;border-radius:8px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;transition:.15s}
  .p-tab.on{background:#5B3BE8;color:#fff}
  .p-panel{display:none;background:#111827;border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:16px}
  .p-panel.on{display:block}
  .kpi-mini{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:12px}
  .kpi-box{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:11px 12px}
  .kpi-box small{display:block;font-size:11px;color:#94A3B8}
  .kpi-box b{display:block;font-size:18px;color:#fff;margin-top:2px;letter-spacing:-.02em}
  .kpi-box em{font-style:normal;font-size:11px;color:#34D399;font-weight:600}
  .bar-row{margin-top:9px}
  .bar-row-top{display:flex;justify-content:space-between;font-size:11.5px;color:#CBD5E1;margin-bottom:4px}
  .bar-track{height:7px;background:rgba(255,255,255,.1);border-radius:99px;overflow:hidden}
  .bar-fill{height:100%;border-radius:99px}
  .preview-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px;padding:10px 12px;border-radius:12px;background:rgba(123,77,255,.14);border:1px solid rgba(167,139,250,.28);font-size:12px}
  .preview-foot a{color:#DDD6FE;font-weight:700}
  .preview-foot a:hover{color:#fff}

  /* Sections */
  section.sec{padding:68px 0}
  section.sec-alt{background:#fff;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
  .sec-tag{display:inline-block;font-size:11.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--primary);margin-bottom:8px}
  .sec-title{margin:0 0 10px;font-size:clamp(24px,3vw,34px);line-height:1.18;letter-spacing:-.03em;color:var(--navy)}
  .sec-desc{margin:0;max-width:650px;color:var(--muted);font-size:15px}
  .sec-head{margin-bottom:34px}
  .sec-head.center{text-align:center}
  .sec-head.center .sec-desc{margin:0 auto}

  /* 3 Feature Cards */
  .feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
  .feat-card{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;box-shadow:0 8px 26px rgba(15,23,42,.04);transition:.16s}
  .feat-card:hover{transform:translateY(-2px);box-shadow:0 16px 34px rgba(15,23,42,.08)}
  .feat-ico{width:46px;height:46px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:18px;margin-bottom:16px}
  .feat-card h3{margin:0 0 8px;font-size:18px;letter-spacing:-.015em}
  .feat-card p{margin:0 0 14px;font-size:13.8px;color:var(--muted);line-height:1.65}
  .feat-list{list-style:none;padding:0;margin:0;display:grid;gap:7px;font-size:13px;color:var(--ink-2)}
  .feat-list li{display:flex;align-items:flex-start;gap:8px}
  .feat-list i{color:var(--emerald);margin-top:4px;font-size:12px}

  /* Workflow 01-03 */
  .work-grid{display:grid;grid-template-columns:.88fr 1.12fr;gap:42px;align-items:start}
  .work-note{margin-top:22px;padding:18px 20px;border-radius:16px;background:var(--primary-soft);border:1px solid var(--primary-border);font-size:13.5px;color:#3B1D8F}
  .work-note b{display:block;margin-bottom:4px}
  .steps{display:grid;gap:14px}
  .step-card{display:flex;gap:18px;align-items:flex-start;background:var(--bg);border:1px solid var(--line);border-radius:18px;padding:20px}
  .step-num{flex:none;width:44px;height:44px;border-radius:12px;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;letter-spacing:.02em}
  .step-card h3{margin:0 0 4px;font-size:16.5px}
  .step-card p{margin:0;font-size:13.6px;color:var(--muted);line-height:1.6}

  /* Role Cards (Lembar Suara colored top border style) */
  .role-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
  .r-card{background:#fff;border:1px solid var(--line);border-top:4px solid var(--c,#5B3BE8);border-radius:16px;padding:18px 16px;display:flex;flex-direction:column;gap:8px;box-shadow:0 6px 20px rgba(15,23,42,.04)}
  .r-badge{align-self:flex-start;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:99px;background:var(--bgc,#EDE9FE);color:var(--c,#5B3BE8)}
  .r-card h3{margin:2px 0 0;font-size:15.5px}
  .r-card p{margin:0;font-size:12.6px;color:var(--muted);line-height:1.55;flex:1}
  .r-card a{font-size:12.3px;font-weight:700;color:var(--c,#5B3BE8);margin-top:4px}
  .r-card a:hover{text-decoration:underline}

  /* Pricing / Penawaran (Lembar Suara 3-tier blueprint) */
  .price-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;align-items:stretch}
  .p-card{border-radius:22px;padding:26px 24px;display:flex;flex-direction:column;border:1.5px solid var(--line);background:#fff;position:relative;box-shadow:0 10px 28px rgba(15,23,42,.05)}
  .p-card.popular{border:2px solid var(--primary);background:linear-gradient(180deg,#FAF8FF 0%,#FFFFFF 45%);box-shadow:0 18px 42px rgba(91,59,232,.14)}
  .p-card.dark{background:linear-gradient(160deg,#0F172A 0%,#17203A 100%);border-color:#1E293B;color:#F8FAFC;box-shadow:0 20px 44px rgba(15,23,42,.22)}
  .p-tier{display:inline-flex;align-items:center;gap:6px;align-self:flex-start;font-size:11px;font-weight:800;padding:4px 10px;border-radius:99px;margin-bottom:14px;background:#F1F5F9;color:#334155}
  .p-card.popular .p-tier{background:var(--primary);color:#fff}
  .p-card.dark .p-tier{background:rgba(167,139,250,.2);color:#DDD6FE;border:1px solid rgba(196,181,253,.3)}
  .p-card h3{margin:0 0 6px;font-size:21px;letter-spacing:-.02em}
  .p-sub{margin:0 0 18px;font-size:13.2px;color:var(--muted);line-height:1.55}
  .p-card.dark .p-sub{color:#94A3B8}
  .p-price{margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--line)}
  .p-card.dark .p-price{border-color:rgba(255,255,255,.12)}
  .p-price b{font-size:31px;letter-spacing:-.035em;line-height:1.1}
  .p-price span{display:block;font-size:12.3px;color:var(--muted);margin-top:4px;font-weight:600}
  .p-card.dark .p-price span{color:#94A3B8}
  .p-feats{list-style:none;padding:0;margin:0 0 18px;display:grid;gap:9px;font-size:13.2px;flex:1}
  .p-feats li{display:flex;align-items:flex-start;gap:9px;color:var(--ink-2)}
  .p-card.dark .p-feats li{color:#CBD5E1}
  .p-feats i{color:var(--emerald);margin-top:4px;font-size:12px;flex:none}
  .p-card.dark .p-feats i{color:#34D399}
  .p-feats code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;padding:1px 6px;border-radius:6px;white-space:nowrap}
  .p-card.dark .p-feats code{background:rgba(255,255,255,.12);color:#E2E8F0}
  .credit-note{background:var(--primary-soft);border:1px solid var(--primary-border);color:#3B1D8F;border-radius:12px;padding:10px 12px;font-size:12px;line-height:1.5;margin-bottom:16px}
  .p-card .btn{width:100%}

  /* Terms Accordion & Dark CTA Banner */
  .terms{margin-top:20px;background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden}
  .terms summary{padding:15px 20px;font-size:13.8px;font-weight:700;cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;color:var(--ink)}
  .terms summary::-webkit-details-marker{display:none}
  .terms summary::after{content:"\f078";font-family:"Font Awesome 6 Free";font-weight:900;font-size:11px;color:var(--muted);transition:.16s}
  .terms[open] summary::after{transform:rotate(180deg)}
  .terms-body{padding:0 20px 18px;font-size:13px;color:var(--muted);border-top:1px solid #F1F5F9;display:grid;grid-template-columns:repeat(2,1fr);gap:14px;padding-top:14px}
  .cta-banner{margin-top:24px;background:linear-gradient(135deg,#0F172A 0%,#1E1B4B 60%,#312E81 100%);color:#fff;border-radius:22px;padding:30px 28px;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;box-shadow:0 20px 44px rgba(15,23,42,.18)}
  .cta-banner h3{margin:0 0 6px;font-size:22px;letter-spacing:-.02em}
  .cta-banner p{margin:0;color:#CBD5E1;font-size:13.8px;max-width:600px}
  .cta-contact{margin-top:10px;font-size:12.2px;color:#C4B5FD;font-weight:600}
  .cta-btns{display:flex;gap:10px;flex-wrap:wrap}

  /* FAQ */
  .faq-grid{display:grid;grid-template-columns:.82fr 1.18fr;gap:38px;align-items:start}
  .faq-list{display:grid;gap:10px}
  .faq-item{background:#fff;border:1px solid var(--line);border-radius:15px;overflow:hidden}
  .faq-item summary{padding:16px 18px;font-size:14.5px;font-weight:700;cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px}
  .faq-item summary::-webkit-details-marker{display:none}
  .faq-item summary::after{content:"\f067";font-family:"Font Awesome 6 Free";font-weight:900;font-size:11px;color:var(--primary);flex:none}
  .faq-item[open] summary::after{content:"\f068"}
  .faq-item p{margin:0;padding:0 18px 16px;font-size:13.6px;color:var(--muted);line-height:1.65}

  /* Footer */
  footer{background:#fff;border-top:1px solid var(--line);padding:36px 0 42px;color:var(--muted);font-size:13px}
  .foot-in{display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap}
  .foot-links{display:flex;gap:18px;flex-wrap:wrap;font-weight:600;color:var(--ink-2)}
  .foot-links a:hover{color:var(--primary)}
  .foot-dev{margin-top:18px;padding-top:18px;border-top:1px solid #F1F5F9;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:12.5px}
  .foot-dev a{color:var(--primary);font-weight:700}
  .foot-by{display:inline-flex;align-items:center;gap:8px}
  .foot-by a{display:inline-flex;align-items:center;transition:opacity .16s}
  .foot-by a:hover{opacity:.8}
  .foot-by img{height:21px;width:auto;display:block;transform:translateY(-3px)}

  @media (max-width:1024px){
    .hero-grid,.work-grid,.faq-grid{grid-template-columns:1fr}
    .feat-grid,.price-grid{grid-template-columns:1fr}
    .role-grid{grid-template-columns:repeat(2,1fr)}
    .terms-body{grid-template-columns:1fr}
  }
  @media (max-width:820px){
    .nav-links,.nav-cta{display:none}
    .mob-toggle{display:inline-flex}
  }
  @media (max-width:560px){
    .role-grid{grid-template-columns:1fr}
    .hero{padding:36px 0 46px}
    section.sec{padding:48px 0}
    .cta-banner{padding:24px 20px}
    .kpi-mini{grid-template-columns:1fr}
  }
</style>
</head>
<body>
@php
  $waText = fn (string $pesan) => 'https://wa.me/'.$wa.'?text='.rawurlencode($pesan);
@endphp

<header class="navbar">
  <div class="wrap nav-in">
    <a class="brand" href="/home" aria-label="BANUR — Banua Nutrition">
      <img src="/brand/banur/BANUR-Horizontal-Ungu.svg" alt="BANUR — Banua Nutrition" style="height:36px;width:auto;display:block">
      <span class="brand-badge">BGN 2026</span>
    </a>
    <nav class="nav-links" aria-label="Navigasi utama">
      <a href="#fitur">Fitur</a>
      <a href="#cara-kerja">Cara Kerja</a>
      <a href="#peran">Peran SPPG</a>
      <a href="#penawaran">Penawaran</a>
      <a href="#faq">FAQ</a>
    </nav>
    <div class="nav-cta">
      <a class="btn btn-outline btn-sm" href="/login">Masuk</a>
      <a class="btn btn-primary btn-sm" href="/demo"><i class="fa-solid fa-play"></i> Coba Demo</a>
    </div>
    <button class="mob-toggle" id="mob-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
      <i class="fa-solid fa-bars"></i>
    </button>
  </div>
  <div class="mob-menu" id="mob-menu">
    <a href="#fitur">Fitur Utama</a>
    <a href="#cara-kerja">Cara Kerja</a>
    <a href="#peran">Peran SPPG</a>
    <a href="#penawaran">Penawaran &amp; Harga</a>
    <a href="#faq">Pertanyaan Umum</a>
    <div class="mob-btns">
      <a class="btn btn-outline btn-sm" href="/login">Masuk</a>
      <a class="btn btn-primary btn-sm" href="/demo"><i class="fa-solid fa-play"></i> Coba Demo</a>
    </div>
  </div>
</header>

<main>
  {{-- HERO --}}
  <section class="hero">
    <div class="wrap hero-grid">
      <div>
        <div class="eyebrow">
          <span class="dot"></span>
          BANUR · Banua Nutrition · Dari Banua untuk Gizi Indonesia
        </div>
        <h1>Satu Aplikasi untuk <span>Siklus Menu, Gizi TKPI, Belanja</span> &amp; Laporan Resmi BGN.</h1>
        <p class="hero-sub">
          <b>BANUR (Banua Nutrition)</b> membantu dapur SPPG merancang siklus menu 5/10 atau 6/12 hari, memvalidasi 30% AKG &amp; ambang GGL, menghitung belanja BDD &amp; pagu 2 tingkat, menjaga keamanan pangan HACCP/SLHS, hingga mencetak 14+ laporan PDF &amp; Excel siap audit.
        </p>
        <div class="hero-ctas">
          <a class="btn btn-primary" href="/demo"><i class="fa-solid fa-play"></i> Coba Demo Interaktif</a>
          <a class="btn btn-outline" href="#penawaran"><i class="fa-solid fa-tags"></i> Lihat Penawaran</a>
        </div>
        <div class="trust-row">
          <span><i class="fa-solid fa-circle-check"></i> {{ number_format($totalBahan) }}+ Bahan TKPI &amp; DBMP</span>
          <span><i class="fa-solid fa-circle-check"></i> Mode BGN 2026 &amp; Mode Lama</span>
          <span><i class="fa-solid fa-circle-check"></i> Demo Reset Otomatis {{ $resetLabel }}</span>
        </div>
      </div>

      {{-- Interactive Live Preview Widget --}}
      <div class="preview" aria-label="Pratinjau antarmuka BANUR (Banua Nutrition)">
        <div class="preview-top">
          <div class="dots">
            <i style="background:#EF4444"></i>
            <i style="background:#F59E0B"></i>
            <i style="background:#10B981"></i>
          </div>
          <span class="preview-url">banur.teknobara.co.id · SPPG</span>
        </div>

        <div class="preview-tabs" role="tablist">
          <button class="p-tab on" type="button" data-tab="gizi">Beranda Gizi</button>
          <button class="p-tab" type="button" data-tab="pagu">Pagu 2026</button>
          <button class="p-tab" type="button" data-tab="haccp">HACCP &amp; 3B</button>
        </div>

        <div class="p-panel on" id="panel-gizi">
          <div class="kpi-mini">
            <div class="kpi-box">
              <small>Capaian Energi Harian</small>
              <b>31,4% AKG</b>
              <em>✓ Memenuhi target ≥ 30%</em>
            </div>
            <div class="kpi-box">
              <small>Cek GGL (Perban 5/2026)</small>
              <b>Aman</b>
              <em>✓ Gula, Garam, Lemak terjaga</em>
            </div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Energi (kkal)</span><b>104% target</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:94%;background:linear-gradient(90deg,#7B4DFF,#38BDF8)"></div></div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Protein Hewani &amp; Nabati</span><b>108% target</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:98%;background:#10B981"></div></div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Alergen Terdeteksi &amp; Menu Pengganti</span><b>100% tertangani</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:100%;background:#A78BFA"></div></div>
          </div>
        </div>

        <div class="p-panel" id="panel-pagu">
          <div class="kpi-mini">
            <div class="kpi-box">
              <small>Pagu Porsi Kecil (PAUD–SD 3)</small>
              <b>Rp 8.000</b>
              <em>✓ Estimasi Rp 7.640 / porsi</em>
            </div>
            <div class="kpi-box">
              <small>Pagu Porsi Besar (SD 4–SMA/3B)</small>
              <b>Rp 10.000</b>
              <em>✓ Estimasi Rp 9.480 / porsi</em>
            </div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Komponen Banper: Bahan + Ops (Rp 3.000) + Insentif (Rp 2.000)</span><b>SPJ Siap</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:92%;background:#38BDF8"></div></div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Konversi Belanja BDD &amp; Pengajuan PO</span><b>Otomatis</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:88%;background:#34D399"></div></div>
          </div>
        </div>

        <div class="p-panel" id="panel-haccp">
          <div class="kpi-mini">
            <div class="kpi-box">
              <small>Status SLHS &amp; HACCP</small>
              <b>Terverifikasi</b>
              <em>✓ 0 deviasi kritis terbuka</em>
            </div>
            <div class="kpi-box">
              <small>Jadwal 3B (Ibu Hamil/Menyusui/Balita)</small>
              <b>2× / Pekan</b>
              <em>✓ Senin &amp; Kamis aktif</em>
            </div>
          </div>
          <div class="bar-row">
            <div class="bar-row-top"><span>Laporan Resmi BGN (Harian, BAST, SPJ, Lampiran XVI)</span><b>14+ Ekspor</b></div>
            <div class="bar-track"><div class="bar-fill" style="width:100%;background:linear-gradient(90deg,#10B981,#7B4DFF)"></div></div>
          </div>
        </div>

        <div class="preview-foot">
          <span>
            @if($demoAktif)
              <i class="fa-solid fa-rotate" style="color:#FCD34D"></i> Demo aktif · reset dalam <b>{{ $remaining }}</b>
            @else
              <i class="fa-solid fa-sparkles" style="color:#FCD34D"></i> Tersedia 5 peran SPPG siap uji coba
            @endif
          </span>
          <a href="/demo">Buka Demo ↗</a>
        </div>
      </div>
    </div>
  </section>

  {{-- FITUR --}}
  <section class="sec sec-alt" id="fitur">
    <div class="wrap">
      <div class="sec-head">
        <span class="sec-tag">Fitur Utama</span>
        <h2 class="sec-title">Dirancang Khusus untuk Alur Kerja Dapur SPPG</h2>
        <p class="sec-desc">Tidak perlu lagi puluhan file spreadsheet terpisah. Semua data gizi, belanja, stok, keamanan pangan, dan laporan BGN saling terhubung secara otomatis.</p>
      </div>

      <div class="feat-grid">
        <article class="feat-card">
          <div class="feat-ico" style="background:#EDE9FE;color:#5B3BE8"><i class="fa-solid fa-utensils"></i></div>
          <h3>Siklus Menu, 30% AKG &amp; Cek GGL</h3>
          <p>Susun siklus menu 5/10 atau 6/12 hari dengan kalkulasi gizi otomatis dari database TKPI 2018 &amp; DBMP edisi 5.</p>
          <ul class="feat-list">
            <li><i class="fa-solid fa-check"></i> Hitung Energi, Protein, Lemak, Karbohidrat, Serat, Vit A &amp; B</li>
            <li><i class="fa-solid fa-check"></i> Validasi ambang Gula, Garam &amp; Lemak (Perban BGN 5/2026)</li>
            <li><i class="fa-solid fa-check"></i> Mode Admin untuk beralih antara Regulasi BGN 2026 &amp; Mode Lama</li>
          </ul>
        </article>

        <article class="feat-card">
          <div class="feat-ico" style="background:#ECFDF5;color:#059669"><i class="fa-solid fa-cart-flatbed"></i></div>
          <h3>Belanja BDD, Stok/PO &amp; Pagu 2 Tingkat</h3>
          <p>Dari resep porsi langsung berubah menjadi daftar belanja berat kotor (BDD), kontrol pagu biaya, dan PO terukur.</p>
          <ul class="feat-list">
            <li><i class="fa-solid fa-check"></i> Pagu bahan 2 tingkat (Rp 8.000 kecil / Rp 10.000 besar)</li>
            <li><i class="fa-solid fa-check"></i> Rekap Banper 3 komponen (Bahan, Operasional, Insentif)</li>
            <li><i class="fa-solid fa-check"></i> Peringatan stok minimum &amp; alur persetujuan PO berjenjang</li>
          </ul>
        </article>

        <article class="feat-card">
          <div class="feat-ico" style="background:#EFF6FF;color:#2563EB"><i class="fa-solid fa-file-shield"></i></div>
          <h3>Alergi, HACCP/SLHS &amp; 14+ Laporan BGN</h3>
          <p>Pantau keselamatan penerima manfaat, kelengkapan SLHS, hingga pencetakan berkas pertanggungjawaban dalam satu klik.</p>
          <ul class="feat-list">
            <li><i class="fa-solid fa-check"></i> Deteksi alergen per menu &amp; pencatatan menu pengganti PM</li>
            <li><i class="fa-solid fa-check"></i> Checklist HACCP, tindakan korektif deviasi &amp; catatan sisa pangan</li>
            <li><i class="fa-solid fa-check"></i> Ekspor PDF &amp; Excel: Harian SPPG, BAST, SPJ Keuangan &amp; Lampiran XVI</li>
          </ul>
        </article>
      </div>
    </div>
  </section>

  {{-- CARA KERJA --}}
  <section class="sec" id="cara-kerja">
    <div class="wrap work-grid">
      <div>
        <span class="sec-tag">Cara Kerja</span>
        <h2 class="sec-title">Tiga Langkah Rapi dari Perencanaan hingga SPJ</h2>
        <p class="sec-desc">Setiap peran bekerja di halaman yang ringkas dan cepat—baik dari komputer ruang gizi maupun ponsel petugas dapur.</p>
        <div class="work-note">
          <b><i class="fa-solid fa-wifi"></i> Ringan &amp; Siap di Kondisi Lapangan</b>
          Halaman ringan tanpa beban skrip berlebih, mendukung mode gelap/terang, pencarian cepat <code>Ctrl+K</code>, serta antrean offline saat sinyal dapur tidak stabil.
        </div>
      </div>

      <div class="steps">
        <div class="step-card">
          <div class="step-num">01</div>
          <div>
            <h3>Susun Siklus &amp; Resep Induk</h3>
            <p>Ahli gizi memilih siklus 5/10 atau 6/12 hari, menetapkan jumlah penerima per kategori (termasuk 3B 2×/pekan), lalu menyusun resep dari {{ number_format($totalBahan) }}+ bahan TKPI.</p>
          </div>
        </div>
        <div class="step-card">
          <div class="step-num">02</div>
          <div>
            <h3>Validasi Gizi, Alergi &amp; Belanja BDD</h3>
            <p>Sistem otomatis mengecek capaian 30% AKG, batas GGL, pagu biaya bahan per kategori, menandai alergen penerima manfaat, serta menghasilkan daftar belanja &amp; PO.</p>
          </div>
        </div>
        <div class="step-card">
          <div class="step-num">03</div>
          <div>
            <h3>Eksekusi Dapur, HACCP &amp; Cetak Laporan BGN</h3>
            <p>Dapur &amp; pengawas mencatat mutasi stok, titik kendali HACCP, dan sisa makanan. Akuntan &amp; Admin mencetak Laporan Harian SPPG, BAST, SPJ, dan Lampiran XVI.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- PERAN --}}
  <section class="sec sec-alt" id="peran">
    <div class="wrap">
      <div class="sec-head center">
        <span class="sec-tag">Hak Akses Berjenjang</span>
        <h2 class="sec-title">Lima Peran SPPG dengan Tugas yang Jelas</h2>
        <p class="sec-desc">Setiap akun hanya melihat dan mengubah menu sesuai kewenangannya, dilengkapi jejak Audit Log untuk transparansi penuh.</p>
      </div>

      <div class="role-grid">
        <article class="r-card" style="--c:#5B3BE8;--bgc:#EDE9FE">
          <span class="r-badge">Admin SPPG</span>
          <h3>Kendali Penuh</h3>
          <p>Kelola pengguna, pengaturan SPPG &amp; SLHS, beralih Mode Regulasi BGN 2026 / Lama, serta pantau Audit Log.</p>
          <a href="/demo">Coba peran ini →</a>
        </article>
        <article class="r-card" style="--c:#059669;--bgc:#D1FAE5">
          <span class="r-badge">Ahli Gizi</span>
          <h3>Menu &amp; AKG</h3>
          <p>Susun siklus menu, cek capaian 30% AKG &amp; GGL, kelola master bahan TKPI, alergi, dan jadwal 3B.</p>
          <a href="/demo">Coba peran ini →</a>
        </article>
        <article class="r-card" style="--c:#D97706;--bgc:#FEF3C7">
          <span class="r-badge">Petugas Dapur</span>
          <h3>Stok &amp; Produksi</h3>
          <p>Catat mutasi bahan masuk/keluar, terima barang PO, input suhu HACCP harian, dan pantau sisa makanan.</p>
          <a href="/demo">Coba peran ini →</a>
        </article>
        <article class="r-card" style="--c:#E11D48;--bgc:#FFE4E6">
          <span class="r-badge">Pengawas HACCP</span>
          <h3>Keamanan Pangan</h3>
          <p>Verifikasi titik kendali kritis, catat &amp; tutup deviasi HACCP, serta audit tingkat sisa makanan harian.</p>
          <a href="/demo">Coba peran ini →</a>
        </article>
        <article class="r-card" style="--c:#0284C7;--bgc:#E0F2FE">
          <span class="r-badge">Akuntan</span>
          <h3>PO &amp; SPJ Banper</h3>
          <p>Setujui atau tolak PO pembelian bahan, awasi pagu 2 tingkat, cetak SPJ 3 komponen, &amp; tinjau Audit Log.</p>
          <a href="/demo">Coba peran ini →</a>
        </article>
      </div>
    </div>
  </section>

  {{-- FILOSOFI BANUR --}}
  <section class="sec" style="padding:44px 0">
    <div class="wrap">
      <div style="background:linear-gradient(135deg,#0F172A 0%,#1E1B4B 58%,#312E81 100%);border-radius:24px;padding:34px 36px;color:#F8FAFC;border:1px solid rgba(196,181,253,.28);box-shadow:0 24px 48px rgba(15,23,42,.16);display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:28px;align-items:center">
        <div>
          <img src="/brand/banur/BANUR-Horizontal-Gelap.svg" alt="BANUR — Banua Nutrition" style="height:52px;width:auto;display:block;margin-bottom:14px">
          <div style="font-size:15px;font-weight:700;color:#C4B5FD;margin-bottom:8px">Dari Banua untuk Gizi Indonesia.</div>
          <p style="margin:0;font-size:13.8px;color:#CBD5E1;line-height:1.65">
            Identitas <b>BANUR (Banua Nutrition)</b> memadukan simbol bulir padi (karbohidrat) dan siluet paha ayam (protein) dalam huruf B—melambangkan keseimbangan gizi lokal yang terukur dan higienis untuk setiap dapur SPPG di Indonesia.
          </p>
        </div>
        <div style="display:grid;gap:12px">
          <div style="background:rgba(255,255,255,.07);border:1px solid rgba(196,181,253,.22);border-radius:16px;padding:15px 18px">
            <div style="font-size:12px;font-weight:800;letter-spacing:.06em;color:#C4B5FD;text-transform:uppercase;margin-bottom:3px">BA — Banua</div>
            <div style="font-size:13.5px;color:#F1F5F9;line-height:1.55">Lahir dari semangat kedaerahan dan keberpihakan pada kualitas pangan lokal yang siap melayani generasi bangsa di seluruh Nusantara.</div>
          </div>
          <div style="background:rgba(255,255,255,.07);border:1px solid rgba(196,181,253,.22);border-radius:16px;padding:15px 18px">
            <div style="font-size:12px;font-weight:800;letter-spacing:.06em;color:#C4B5FD;text-transform:uppercase;margin-bottom:3px">NUR — Nutrition &amp; Cahaya</div>
            <div style="font-size:13.5px;color:#F1F5F9;line-height:1.55">Penggalan kreatif dari <i>Nutrition</i> sekaligus bermakna <b>cahaya</b>—penerang standar gizi, transparansi, dan keamanan pangan menuju generasi yang lebih sehat.</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- PENAWARAN --}}
  <section class="sec" id="penawaran">
    <div class="wrap">
      <div class="sec-head center">
        <span class="sec-tag">Penawaran Implementasi</span>
        <h2 class="sec-title">Paket Transparan untuk SPPG &amp; Yayasan</h2>
        <p class="sec-desc">Mulai cepat terima beres untuk satu dapur SPPG, berlangganan cloud terkelola dengan update Juknis otomatis, atau pasang mandiri di domain yayasan Anda.</p>
      </div>

      <div class="price-grid">
        {{-- Card 1: White Starter --}}
        <article class="p-card">
          <span class="p-tier">1 · Mulai Cepat</span>
          <h3>Setup SPPG Starter</h3>
          <p class="p-sub">Cocok untuk 1 dapur SPPG yang ingin langsung operasional rapi tanpa repot teknis.</p>
          <div class="p-price">
            <b>Rp 2.550.000</b>
            <span>per tahun · sudah termasuk setup awal (≈ Rp 213 rb/bln)</span>
          </div>
          <ul class="p-feats">
            <li><i class="fa-solid fa-check"></i><span>Subdomain siap pakai &amp; SSL aktif</span></li>
            <li><i class="fa-solid fa-check"></i><span>Impor data penerima, bahan &amp; profil SPPG awal</span></li>
            <li><i class="fa-solid fa-check"></i><span>5 peran pengguna (Admin, Gizi, Dapur, Pengawas, Akuntan)</span></li>
            <li><i class="fa-solid fa-check"></i><span>Sesi orientasi online 60 menit &amp; dukungan 30 hari</span></li>
          </ul>
          <div class="credit-note">
            <b><i class="fa-solid fa-arrow-up-right-dots"></i> Upgrade Fleksibel:</b> Dapat ditingkatkan ke paket SPPG Pro atau Custom kapan saja tanpa kehilangan data, dengan penyesuaian selisih biaya secara prorata.
          </div>
          <a class="btn btn-outline" href="{{ $waText('Halo Teknobara, saya tertarik dengan paket Setup SPPG Starter (1 Tahun) untuk aplikasi BANUR (Banua Nutrition).') }}" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Pesan Setup Starter
          </a>
        </article>

        {{-- Card 2: Highlighted Most Popular --}}
        <article class="p-card popular">
          <span class="p-tier"><i class="fa-solid fa-star"></i> 2 · Paling Diminati</span>
          <h3>Langganan SPPG Pro</h3>
          <p class="p-sub">Layanan cloud terkelola penuh dengan pembaruan Juknis BGN otomatis &amp; backup harian.</p>
          <div class="p-price">
            <b>Rp 5.500.000</b>
            <span>per tahun · cloud terkelola penuh (≈ Rp 458 rb/bln)</span>
          </div>
          <ul class="p-feats">
            <li><i class="fa-solid fa-check"></i><span>Semua fitur Starter + Mode Regulasi BGN 2026 &amp; Mode Lama</span></li>
            <li><i class="fa-solid fa-check"></i><span>14+ ekspor PDF &amp; Excel resmi (Harian, BAST, SPJ, Lampiran XVI)</span></li>
            <li><i class="fa-solid fa-check"></i><span>Update otomatis setiap ada revisi Juknis/Perban BGN</span></li>
            <li><i class="fa-solid fa-check"></i><span>Backup database harian &amp; dukungan prioritas via WhatsApp</span></li>
            <li><i class="fa-solid fa-check"></i><span>Kop surat, logo SPPG &amp; penandatangan resmi</span></li>
          </ul>
          <a class="btn btn-primary" href="{{ $waText('Halo Teknobara, saya ingin berlangganan paket SPPG Pro (1 Tahun) untuk aplikasi BANUR (Banua Nutrition).') }}" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Pilih SPPG Pro
          </a>
        </article>

        {{-- Card 3: Dark Navy Mandiri --}}
        <article class="p-card dark">
          <span class="p-tier">3 · Multi-SPPG &amp; Mandiri</span>
          <h3>Yayasan / Custom Domain</h3>
          <p class="p-sub">Untuk yayasan/mitra pengelola 1 hingga banyak dapur atau instalasi penuh di server &amp; domain sendiri.</p>
          <div class="p-price">
            <b>Rp 13.900.000</b>
            <span>per tahun · 1 SPPG utama + domain sendiri &amp; white-label (≈ Rp 1,16 jt/bln)</span>
          </div>
          <ul class="p-feats">
            <li><i class="fa-solid fa-check"></i><span>Termasuk <b>1 SPPG utama</b> dengan domain sendiri (mis. <code>mbg.yayasananda.id</code>) &amp; white-label penuh</span></li>
            <li><i class="fa-solid fa-check"></i><span>Akun pengguna tak terbatas &amp; opsi deploy di cPanel, VPS, atau Docker milik yayasan</span></li>
            <li><i class="fa-solid fa-check"></i><span>Penyesuaian format kop/BAST/SPJ sesuai kebutuhan daerah</span></li>
            <li><i class="fa-solid fa-check"></i><span>Pendampingan migrasi data, pelatihan tim inti &amp; dukungan langsung engineer {{ $companyName }}</span></li>
          </ul>
          <div class="credit-note" style="background:rgba(255,255,255,.09);border-color:rgba(167,139,250,.45);color:#E2E8F0">
            <b style="color:#C4B5FD"><i class="fa-solid fa-layer-group"></i> Add-on Cabang Multi-SPPG:</b> Dapur SPPG ke-2, ke-3, dst. di bawah yayasan yang sama cukup <b style="color:#fff">Rp 3.500.000 – Rp 4.500.000 / tahun per dapur</b> (subdomain &amp; database terisolasi penuh).
          </div>
          <a class="btn btn-light" href="{{ $waText('Halo Teknobara, saya ingin berdiskusi mengenai paket Yayasan / Custom Domain (1 Tahun) dan skema cabang Multi-SPPG untuk aplikasi BANUR (Banua Nutrition).') }}" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Diskusikan Paket Mandiri
          </a>
        </article>
      </div>

      {{-- Expandable Terms --}}
      <details class="terms">
        <summary>Ketentuan Implementasi, Pembaruan Juknis &amp; Layanan</summary>
        <div class="terms-body">
          <div>
            <b>Aktivasi &amp; Migrasi Data</b><br>
            Aktivasi lingkungan SPPG dilakukan maksimal 1–2 hari kerja setelah data profil SPPG dan daftar penerima diterima. Tim kami membantu impor data awal dari Excel Anda.
          </div>
          <div>
            <b>Pembaruan Regulasi, Multi-SPPG &amp; Pajak</b><br>
            Paket Pro &amp; Mandiri mendapatkan pembaruan penyesuaian Juknis BGN selama masa aktif. Untuk yayasan pengelola lebih dari 1 dapur, setiap cabang SPPG tambahan dikenakan biaya add-on Rp 3,5–4,5 jt/tahun dengan database terisolasi penuh. Faktur pajak/PPN dapat diterbitkan sesuai kebutuhan administrasi yayasan.
          </div>
        </div>
      </details>

      {{-- Dark Navy Demo & Consultation Banner --}}
      <div class="cta-banner">
        <div>
          <h3>Uji Coba Langsung Sebelum Memutuskan</h3>
          <p>Masuk ke versi demo dengan 5 peran SPPG tanpa registrasi. Seluruh inputan pengunjung dibatasi wajar dan otomatis kembali ke setelan awal setiap {{ $resetLabel }}.</p>
          <div class="cta-contact">{{ $companyName }} · {{ $contactName }} · {{ $contactEmail }}</div>
        </div>
        <div class="cta-btns">
          <a class="btn btn-light" href="/demo"><i class="fa-solid fa-play"></i> Buka Demo Interaktif</a>
          <a class="btn btn-wa" href="{{ $waText('Halo '.$contactName.' ('.$companyName.'), saya ingin konsultasi mengenai aplikasi BANUR (Banua Nutrition).') }}" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Konsultasi WhatsApp
          </a>
        </div>
      </div>
    </div>
  </section>

  {{-- FAQ --}}
  <section class="sec sec-alt" id="faq">
    <div class="wrap faq-grid">
      <div>
        <span class="sec-tag">FAQ</span>
        <h2 class="sec-title">Pertanyaan yang Sering Diajukan</h2>
        <p class="sec-desc">Masih ada pertanyaan seputar regulasi BGN, keamanan data, atau instalasi di server SPPG Anda? Tim kami siap membantu lewat WhatsApp.</p>
        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
          <a class="btn btn-primary btn-sm" href="/demo">Coba Demo Sekarang</a>
          <a class="btn btn-outline btn-sm" href="{{ $waText('Halo Teknobara, saya ingin bertanya mengenai aplikasi BANUR (Banua Nutrition).') }}" target="_blank" rel="noopener">Tanya via WhatsApp</a>
        </div>
      </div>

      <div class="faq-list">
        <details class="faq-item" open>
          <summary>Bagaimana cara kerja versi Demo dan reset 1 siklus (10 hari)?</summary>
          <p>Anda bisa langsung memilih salah satu dari 5 peran (Admin SPPG, Ahli Gizi, Petugas Dapur, Pengawas HACCP, atau Akuntan) di halaman <a href="/demo" style="color:#5B3BE8;font-weight:700">Demo Interaktif</a>. Anda dapat mencoba simulasi 1 siklus menu penuh (5–10 hari); jumlah inputan dibatasi wajar, akun bawaan dilindungi, dan seluruh data otomatis dikembalikan ke setelan awal setiap {{ $resetLabel }}.</p>
        </details>
        <details class="faq-item">
          <summary>Apa beda Mode Regulasi BGN 2026 dan Mode Lama di Pengaturan?</summary>
          <p>Admin SPPG dapat memilih mode regulasi langsung di halaman Pengaturan. Mode <b>BGN 2026</b> mengaktifkan pagu 2 tingkat (Rp 8.000 porsi kecil &amp; Rp 10.000 porsi besar), komponen Banper Operasional &amp; Insentif, pemeriksaan GGL (Perban 5/2026), jadwal 3B 2×/pekan, pengingat SLHS, serta 4 format laporan resmi terbaru. Mode <b>Lama</b> mempertahankan alur pagu tunggal bagi SPPG yang masih memakai format sebelumnya.</p>
        </details>
        <details class="faq-item">
          <summary>Laporan apa saja yang bisa diunduh dalam format PDF dan Excel?</summary>
          <p>Tersedia lebih dari 14 laporan siap cetak/olah: Komposisi Menu, Capaian Gizi, Kebutuhan Belanja BDD, Daftar Alergi &amp; Menu Pengganti, Stok &amp; PO, Log HACCP, Sisa Makanan, plus paket format BGN terbaru (Laporan Harian SPPG, BAST Distribusi, SPJ Keuangan 3 Komponen PDF/Excel, dan Laporan Pelaksanaan Lampiran XVI).</p>
        </details>
        <details class="faq-item">
          <summary>Apakah bisa dipakai dari HP petugas dapur saat sinyal lemah?</summary>
          <p>Ya. Tampilan responsif untuk ponsel dan tablet, ringan saat berpindah halaman, dan dilengkapi mekanisme antrean offline untuk pencatatan operasional agar pekerjaan dapur tidak terhenti ketika koneksi internet sempat terputus.</p>
        </details>
        <details class="faq-item">
          <summary>Bisakah dipasang di hosting cPanel atau server milik yayasan sendiri?</summary>
          <p>Bisa. Pada paket Yayasan / Custom Domain, aplikasi siap dideploy di cPanel (PHP 8.4 + MySQL/MariaDB dengan Git Version Control) maupun VPS/Docker milik yayasan sendiri, lengkap dengan pendampingan setup awal oleh tim {{ $companyName }}.</p>
        </details>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">
    <div class="foot-in">
      <a class="brand" href="/home" aria-label="BANUR — Banua Nutrition">
        <img src="/brand/banur/BANUR-Horizontal-Ungu.svg" alt="BANUR — Banua Nutrition" style="height:34px;width:auto;display:block">
      </a>
      <div class="foot-links">
        <a href="#fitur">Fitur</a>
        <a href="#cara-kerja">Cara Kerja</a>
        <a href="#peran">Peran SPPG</a>
        <a href="#penawaran">Penawaran</a>
        <a href="/demo">Demo Interaktif</a>
        <a href="/login">Masuk</a>
      </div>
    </div>
    <div class="foot-dev">
      <span>© {{ date('Y') }} BANUR (Banua Nutrition) · Dari Banua untuk Gizi Indonesia.</span>
      <span class="foot-by">
        <span>Dikembangkan oleh</span>
        <a href="{{ $companyUrl }}" target="_blank" rel="noopener" title="Kunjungi {{ $companyName }}">
          <img src="/img/teknobara-logo.svg" alt="{{ $companyName }}">
        </a>
      </span>
    </div>
  </div>
</footer>

<script>
  (function () {
    // Tab interaktif pada kartu pratinjau hero
    var tabs = document.querySelectorAll('.p-tab');
    tabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab');
        tabs.forEach(function (t) { t.classList.toggle('on', t === btn); });
        document.querySelectorAll('.p-panel').forEach(function (p) {
          p.classList.toggle('on', p.id === 'panel-' + target);
        });
      });
    });

    // Menu mobile
    var toggle = document.getElementById('mob-toggle');
    var menu = document.getElementById('mob-menu');
    if (toggle && menu) {
      toggle.addEventListener('click', function () {
        var open = menu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      menu.querySelectorAll('a').forEach(function (a) {
        a.addEventListener('click', function () {
          menu.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
        });
      });
    }
  })();
</script>
</body>
</html>

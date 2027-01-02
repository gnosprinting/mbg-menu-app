<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akses Ditolak (403) · BANUR (Banua Nutrition)</title>
<style>
  body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;font-family:"Inter","Segoe UI",system-ui,sans-serif;background:#F5F7FF;color:#0F172A}
  .box{max-width:460px;width:100%;background:#fff;border:1px solid #E2E8F0;border-radius:22px;padding:32px 28px;text-align:center;box-shadow:0 18px 44px rgba(15,23,42,.08)}
  .code{display:inline-block;padding:5px 14px;border-radius:99px;background:#FFEBEF;color:#C2273C;font-size:12px;font-weight:800;letter-spacing:.06em;margin-bottom:14px}
  h1{margin:0 0 8px;font-size:22px;letter-spacing:-.02em}
  p{margin:0 0 22px;color:#64748B;font-size:14px;line-height:1.6}
  .btns{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
  a{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:11px;font-size:13.5px;font-weight:700;text-decoration:none}
  .primary{background:linear-gradient(120deg,#7B4DFF,#5B3BE8);color:#fff}
  .ghost{background:#F8FAFC;color:#334155;border:1px solid #CBD5E1}
</style>
</head>
<body>
  <div class="box">
    <span class="code">403 · AKSES TERBATAS</span>
    <h1>Akses Tidak Diizinkan</h1>
    <p>{{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki izin untuk membuka halaman atau tindakan ini.' }}</p>
    <div class="btns">
      <a class="primary" href="/beranda">← Kembali ke Beranda</a>
      <a class="ghost" href="/home">Halaman Utama</a>
    </div>
  </div>
</body>
</html>

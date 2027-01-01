# Panduan Deploy & Onboarding Klien SPPG Baru (Menu MBG — Teknobara)

Satu repository GitHub (`gnosprinting/mbg-menu-app`) dipakai bersama untuk **Server Demo** maupun **seluruh klien produksi** (Starter, Pro, dan Yayasan/Custom Domain). Tidak perlu membuat ulang aplikasi untuk setiap pembeli.

---

## 1. Perbedaan Konfigurasi `.env`

| Variabel `.env` | Server Demo (`mbg.teknobara.co.id`) | Paket Starter | Paket SPPG Pro | Paket Yayasan / Custom |
|---|---|---|---|---|
| `APP_ENV` | `production` | `production` | `production` | `production` |
| `APP_DEBUG` | `false` | `false` | `false` | `false` |
| `APP_DEMO` | `true` | `false` | `false` | `false` |
| `APP_SHOW_LANDING` | `true` | `false` | `false` | `false` |
| `APP_PLAN` | `pro` *(otomatis full saat demo)* | `starter` | `pro` | `custom` |
| `APP_WHITE_LABEL` | `false` | `false` | `false` | `true` |
| `APP_BRAND_NAME` | `"Menu MBG"` | `"Menu MBG"` | `"Menu MBG"` | `"Menu MBG Yayasan X"` |

### Ringkasan Kapabilitas per Paket (`APP_PLAN`)
- **`starter`** (Setup SPPG Starter — Rp 2.550.000/thn):
  - Maksimal **5 akun pengguna aktif** (Admin, Ahli Gizi, Petugas Dapur, Pengawas, Akuntan).
  - Seluruh fitur inti harian: Siklus Menu, Komposisi TKPI, Capaian AKG, Kebutuhan Belanja BDD, Alergi, Stok & PO, HACCP + Penerimaan Bahan Modul 1 + Suhu Harian/Ruang/Kalibrasi, Sisa Makanan, dan ekspor PDF/Excel inti.
- **`pro`** (Langganan SPPG Pro — Rp 5.500.000/thn):
  - Maksimal **25 akun pengguna aktif**.
  - Membuka **Saklar Mode Regulasi BGN 2026 / Mode Lama** di Pengaturan.
  - Membuka paket **Laporan Resmi BGN 2026**: Laporan Harian SPPG, BAST, SPJ Keuangan 3 Komponen (PDF & Excel), Laporan Pelaksanaan Lampiran XVI, dan PDF Rencana HACCP 12 Langkah.
- **`custom`** (Yayasan / Custom Domain — Rp 13.900.000/thn untuk 1 SPPG utama; Add-on Cabang SPPG ke-2 dst. Rp 3.500.000 – Rp 4.500.000/thn per dapur):
  - Jumlah akun pengguna **tak terbatas** per SPPG.
  - Seluruh fitur Pro + **White-Label penuh** (halaman penawaran `/home` & `/demo` otomatis dialihkan ke `/login`, nama aplikasi bebas lewat `APP_BRAND_NAME`, siap dipasang di domain & cPanel/VPS milik yayasan).
  - Untuk yayasan pengelola banyak dapur, setiap cabang SPPG dipasang pada subdomain & database terisolasi sendiri (mis. `dapur2.yayasananda.id`) agar audit BGN/SLHS/SPJ tidak tercampur.

---

## 2. Langkah Setup Klien SPPG Baru (±10 Menit)

### Langkah 1 — Siapkan Domain/Subdomain & Database Kosong
1. Di cPanel, buat subdomain baru (mis. `sppg-harapan.teknobara.co.id`) atau domain klien, arahkan **Document Root** ke folder `.../public`.
2. Buat 1 database MySQL baru + user DB khusus untuk klien tersebut (agar data antar-SPPG terisolasi total).

### Langkah 2 — Clone Repository GitHub
1. Buka **Git™ Version Control** di cPanel → **Create** → Clone `https://github.com/gnosprinting/mbg-menu-app.git` ke folder aplikasi klien (mis. `/home/teknoba1/sppg-harapan`).
2. Pastikan PHP versi **8.4** aktif di **MultiPHP Manager** untuk domain klien.

### Langkah 3 — Atur File `.env` Klien
Salin `.env.example` menjadi `.env`, isi kredensial DB klien, dan sesuaikan paket:
```dotenv
APP_NAME="Menu MBG"
APP_ENV=production
APP_KEY=base64:...   # jalankan: php artisan key:generate
APP_DEBUG=false
APP_URL=https://sppg-harapan.teknobara.co.id

APP_DEMO=false
APP_SHOW_LANDING=false
APP_PLAN=pro
APP_WHITE_LABEL=false
APP_BRAND_NAME="Menu MBG"

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_db_klien
DB_USERNAME=user_db_klien
DB_PASSWORD=password_kuat_db
```

### Langkah 4 — Instalasi & Inisialisasi Data Produksi Bersih (Tanpa Data Dummy Demo)
Jalankan sekali lewat Terminal / SSH (atau Cron Job sekali jalan bila hosting tidak memiliki menu Terminal):
```bash
cd /home/teknoba1/sppg-harapan
/usr/local/bin/ea-php84 /home/teknoba1/composer.phar install --no-dev --optimize-autoloader --no-interaction
/usr/local/bin/ea-php84 artisan key:generate --force
/usr/local/bin/ea-php84 artisan migrate --force
/usr/local/bin/ea-php84 artisan storage:link

/usr/local/bin/ea-php84 artisan mbg:setup-klien \
  --sppg="SPPG Harapan Bangsa" \
  --yayasan="Yayasan Harapan Bangsa" \
  --sppg-id="SPPG-6372-002" \
  --admin-nama="Budi Santoso" \
  --admin-email="admin@harapanbangsa.id" \
  --admin-password="GantiPasswordKuat123!" \
  --gizi-nama="Siti Rahma, S.Gz" \
  --gizi-email="gizi@harapanbangsa.id" \
  --gizi-password="GantiPasswordGizi123!"

/usr/local/bin/ea-php84 artisan config:cache
/usr/local/bin/ea-php84 artisan route:cache
/usr/local/bin/ea-php84 artisan view:cache
```

### Langkah 5 — Serah Terima ke Klien
1. Buka `https://sppg-harapan.teknobara.co.id` → otomatis diarahkan ke `/login` (tanpa halaman jualan/penawaran).
2. Login dengan akun Admin SPPG klien → unggah logo yayasan & lengkapi nomor SLHS di `/pengaturan`.
3. Saat upgrade paket di kemudian hari (mis. dari Starter ke Pro/Custom), cukup ubah `APP_PLAN=pro` di `.env` lalu jalankan `php artisan config:cache` — **tanpa migrasi ulang atau kehilangan data**.

---

## 3. Update Berkala Semua Klien (Saat Ada Revisi Juknis BGN)
Karena seluruh klien memakai satu repository yang sama, cukup klik **Update from Remote** → **Deploy HEAD Commit** di cPanel klien. Skrip `.cpanel.yml` akan otomatis menjalankan `migrate --force` dan `mbg:deploy-seed` (yang pada `APP_DEMO=false` hanya menyinkronkan master/template SOP BGN tanpa pernah menyuntikkan data contoh demo ke database klien).

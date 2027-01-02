# Strategi Distribusi, Hosting & Skala Multi-Klien SPPG (BANUR — Banua Nutrition · Teknobara)

Dokumen arsitektur bisnis & teknis internal untuk pembagian aplikasi **BANUR (Banua Nutrition)** saat sudah memiliki beberapa klien SPPG dan Yayasan secara bersamaan.

---

## 1. Prinsip Arsitektur: 1 Repo GitHub → Banyak Instance & DB Terpisah

Aplikasi menggunakan pola **Isolated Single-Tenant**:
- **1 kode sumber** (`gnosprinting/mbg-menu-app`, ubah menjadi **Private** sebelum komersial penuh).
- **1 dapur SPPG = 1 folder aplikasi + 1 database MySQL terpisah + 1 file `.env` sendiri**.
- **Keunggulan:** Data sensitif (alergi siswa, SPJ Banper, stok, HACCP, SLHS) terisolasi 100% antar-klien, siap audit BGN/BPOM per ID SPPG, backup/restore mandiri, dan mudah di-suspend bila masa sewa berakhir.

---

## 2. Contoh Peta Pembagian Klien (Skenario 8–9 SPPG + 1 Demo)

| Kelompok Klien | Contoh Alamat Akses | Lokasi Hosting | Database | Setting `.env` Kunci |
| :--- | :--- | :--- | :--- | :--- |
| **Server Demo** | `mbg.teknobara.co.id` | Server Teknobara | `db_mbg_demo` | `APP_DEMO=true`, `APP_SHOW_LANDING=true`, `APP_PLAN=pro` |
| **3 SPPG Starter** | `sppg-a.teknobara.co.id`<br>`sppg-b.teknobara.co.id`<br>`sppg-c.teknobara.co.id` | Server Teknobara (Subdomain) | `db_sppg_a`, `db_sppg_b`, `db_sppg_c` | `APP_DEMO=false`, `APP_SHOW_LANDING=false`, `APP_PLAN=starter` |
| **2 SPPG Pro** | `sppg-d.teknobara.co.id`<br>`sppg-e.teknobara.co.id` | Server Teknobara (Subdomain) | `db_sppg_d`, `db_sppg_e` | `APP_DEMO=false`, `APP_SHOW_LANDING=false`, `APP_PLAN=pro` |
| **1 SPPG Custom Domain** | `mbg.sppgf.id` | Server Teknobara (Addon Domain — disarankan) / Server Klien | `db_sppg_f` | `APP_DEMO=false`, `APP_SHOW_LANDING=false`, `APP_PLAN=custom`, `APP_WHITE_LABEL=true`, `APP_BRAND_NAME="Menu MBG SPPG F"` |
| **1 Yayasan (2–3 SPPG)** | `dapur1.yayasanx.id`<br>`dapur2.yayasanx.id`<br>`dapur3.yayasanx.id`<br>*(+ portal opsional `mbg.yayasanx.id`)* | Server Teknobara / Server Yayasan | `db_yx_1`, `db_yx_2`, `db_yx_3` | `APP_DEMO=false`, `APP_SHOW_LANDING=false`, `APP_PLAN=custom`, `APP_WHITE_LABEL=true`, `APP_BRAND_NAME="Sistem MBG Yayasan X"` |

---

## 3. Strategi Harga Resmi (Multi-SPPG Yayasan)

- **Setup SPPG Starter:** **Rp 2.550.000 / tahun** (1 SPPG, maks. 5 akun aktif).
- **Langganan SPPG Pro:** **Rp 5.500.000 / tahun** (1 SPPG, maks. 25 akun aktif, Mode Regulasi BGN 2026/Lama, 14+ laporan resmi, Backup DB Harian).
- **Yayasan / Custom Domain:** **Rp 13.900.000 / tahun** — termasuk **1 SPPG utama + Custom Domain + White-Label penuh** (akun tak terbatas, opsi cloud Teknobara atau self-hosted cPanel/VPS/Docker).
- **Add-on Cabang SPPG (ke-2, ke-3, dst. di bawah Yayasan yang sama):** **Rp 3.500.000 – Rp 4.500.000 / tahun per dapur tambahan** — mendapat subdomain dapur terpisah (mis. `dapur2.yayasanx.id`), database terisolasi penuh, dan white-label yayasan.
  - *Catatan:* Permintaan Dashboard Konsolidasi Pusat (gabungan angka multi-SPPG dalam 1 layar) ditawarkan sebagai proyek pengembangan add-on terpisah.

---

## 4. Rencana Eksekusi Saat Klien Real Mulai Masuk

1. **Ubah repo GitHub menjadi Private** dan gunakan *Deploy Key* (read-only) di server.
2. **Skala 1–5 SPPG:** cPanel hosting saat ini masih mencukupi; gunakan `php artisan mbg:setup-klien` per klien baru (lihat `docs/DEPLOY_KLIEN_SPPG.md`).
3. **Skala 6–10+ SPPG:** Pindahkan klien produksi ke **1 VPS khusus (4 vCPU / 8 GB RAM, CloudPanel/CyberPanel/WHM)** agar:
   - Bisa menjalankan skrip update massal (`deploy-all-clients.sh`) untuk semua klien sekaligus dalam <1 menit.
   - Bebas batas CPU shared hosting pada jam sibuk dapur pagi (04:00–08:00 WITA).
   - Backup harian (`mbg:backup-db`) & SSL AutoSSL berjalan otomatis untuk seluruh domain.
4. **Upgrade & Perpanjangan:**
   - Upgrade Starter → Pro/Custom cukup ubah `APP_PLAN` di `.env` + `php artisan config:cache` (nol data hilang).
   - Masa sewa habis/tertunda: aktifkan `php artisan down` sementara hingga perpanjangan selesai.
5. **Portal Yayasan (Opsional):** Saat ada klien Yayasan multi-SPPG, siapkan 1 halaman HTML ringan di domain utama yayasan (`mbg.yayasanx.id`) berisi tombol masuk ke masing-masing subdomain SPPG.

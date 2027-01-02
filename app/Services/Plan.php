<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan — pengendali paket implementasi klien (Starter / Pro / Custom) dari satu basis kode.
 *
 * Diatur melalui .env pada tiap instalasi klien:
 * - APP_PLAN=starter|pro|custom
 * - APP_WHITE_LABEL=true|false (otomatis true pada paket custom)
 * - APP_BRAND_NAME="BANUR"
 *
 * Saat APP_DEMO=true, seluruh fitur otomatis dibuka agar pengunjung demo
 * dapat mencoba seluruh fitur tanpa terhalang batas paket.
 */
class Plan
{
    public const STARTER = 'starter';

    public const PRO = 'pro';

    public const CUSTOM = 'custom';

    /** Matriks kapabilitas per paket komersial Teknobara. */
    public const MATRIX = [
        self::STARTER => [
            'label' => 'Setup SPPG Starter',
            'max_users' => 5,
            'regulasi_toggle' => false,
            'laporan_bgn_resmi' => false,
            'backup_harian' => false,
            'white_label' => false,
        ],
        self::PRO => [
            'label' => 'Langganan SPPG Pro',
            'max_users' => 25,
            'regulasi_toggle' => true,
            'laporan_bgn_resmi' => true,
            'backup_harian' => true,
            'white_label' => false,
        ],
        self::CUSTOM => [
            'label' => 'Yayasan / Custom Domain',
            'max_users' => null, // tak terbatas
            'regulasi_toggle' => true,
            'laporan_bgn_resmi' => true,
            'backup_harian' => true,
            'white_label' => true,
        ],
    ];

    /** Kode paket aktif (starter | pro | custom). */
    public static function current(): string
    {
        $raw = strtolower(trim((string) config('plan.active', self::PRO)));

        return array_key_exists($raw, self::MATRIX) ? $raw : self::PRO;
    }

    /** Metadata lengkap paket aktif. */
    public static function meta(): array
    {
        return self::MATRIX[self::current()];
    }

    /** Label paket yang tampil di UI. */
    public static function label(): string
    {
        return (string) (self::meta()['label'] ?? 'Langganan SPPG Pro');
    }

    /** Cek apakah fitur tertentu terbuka pada paket aktif (selalu true pada mode demo). */
    public static function allows(string $feature): bool
    {
        if (Demo::enabled()) {
            return true;
        }

        return (bool) (self::meta()[$feature] ?? false);
    }

    /** Batas maksimal akun pengguna aktif (null = tak terbatas). */
    public static function maxUsers(): ?int
    {
        if (Demo::enabled()) {
            return null;
        }

        return self::meta()['max_users'] ?? null;
    }

    /** Hitung jumlah akun pengguna aktif saat ini. */
    public static function activeUserCount(): int
    {
        if (! Schema::hasTable('users')) {
            return 0;
        }

        return (int) DB::table('users')->where('aktif', true)->count();
    }

    /** Cek apakah admin masih dapat menambah/mengaktifkan pengguna baru. */
    public static function canAddUser(): bool
    {
        $max = self::maxUsers();
        if ($max === null) {
            return true;
        }

        return self::activeUserCount() < $max;
    }

    /** Apakah instalasi ini memakai mode white-label (menyembunyikan halaman penawaran Teknobara). */
    public static function isWhiteLabel(): bool
    {
        if (Demo::enabled()) {
            return false;
        }
        $override = config('plan.white_label');
        if ($override !== null && $override !== '') {
            return filter_var($override, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) (self::meta()['white_label'] ?? false);
    }

    /** Nama aplikasi di sidebar, judul, & halaman login (bisa dikustomisasi pada paket Custom). */
    public static function brandName(): string
    {
        $custom = trim((string) config('plan.brand_name', 'BANUR'));

        return $custom !== '' ? $custom : 'BANUR';
    }

    public static function brandSubtitle(): string
    {
        if (self::isWhiteLabel()) {
            return '';
        }

        return (string) config('plan.brand_subtitle', 'Banua Nutrition');
    }

    public static function brandTagline(): string
    {
        if (self::isWhiteLabel()) {
            return '';
        }

        return (string) config('plan.brand_tagline', 'Dari Banua untuk Gizi Indonesia.');
    }
}

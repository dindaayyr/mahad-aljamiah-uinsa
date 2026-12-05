<?php

declare(strict_types=1);

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Jam sistem untuk SEMUA aturan bisnis berbasis tanggal (periode, tenggat, pembatalan H-3,
 * penutupan periode, batas usia). Bila DEMO_TANGGAL di .env diisi (format YYYY-MM-DD),
 * tanggalnya dipakai sedangkan jam-menit-detik tetap jam sebenarnya. Kosongkan untuk memakai tanggal asli.
 *
 * Catatan: waktu yang dikirim ke Midtrans (masa berlaku VA) tetap memakai jam asli.
 */
final class Waktu
{
    public static function tanggalDemo(): ?string
    {
        $nilai = trim((string) env('DEMO_TANGGAL', ''), " \t\n\r\0\x0B'\"");
        if ($nilai === '') {
            return null;
        }
        $tgl = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai, new DateTimeZone('Asia/Jakarta'));

        return ($tgl && $tgl->format('Y-m-d') === $nilai) ? $nilai : null;
    }

    public static function modeDemo(): bool
    {
        return self::tanggalDemo() !== null;
    }

    public static function sekarang(): DateTimeImmutable
    {
        $zona = new DateTimeZone('Asia/Jakarta');
        $asli = new DateTimeImmutable('now', $zona);
        $demo = self::tanggalDemo();
        if ($demo === null) {
            return $asli;
        }

        return new DateTimeImmutable($demo . ' ' . $asli->format('H:i:s'), $zona);
    }

    public static function hariIni(): string
    {
        return self::sekarang()->format('Y-m-d');
    }

    public static function stempel(): string
    {
        return self::sekarang()->format('Y-m-d H:i:s');
    }

    public static function timestamp(): int
    {
        return self::sekarang()->getTimestamp();
    }
}

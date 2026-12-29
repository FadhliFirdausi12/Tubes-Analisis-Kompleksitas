<?php

namespace App\Services;

/**
 * INTI TUGAS: dua cara menghitung proyeksi penduduk
 *
 *   P(t) = P0 * (1 + r)^t
 *
 *   P0 = jumlah penduduk awal (dari CSV BPS)
 *   r  = laju pertumbuhan per tahun, dalam desimal (0,87% -> 0.0087)
 *   t  = berapa tahun ke depan
 *
 * Masalah utamanya: menghitung (1 + r) pangkat t.
 *   - Cara naif (iteratif)  -> t ka  li perkalian        -> O(t)
 *   - Perpangkatan cepat    -> sekitar log2(t) perkalian -> O(log t)
 */
class PopulationProjection
{
    /**
     * CARA NAIF, O(t).
     * Melakukan perkalian sebanyak t kali.
     * Memori O(1).
     */
    public function iterative(float $p0, float $r, int $t): float
    {
        $faktor = 1.0;

        for ($i = 0; $i < $t; $i++) {
            $faktor *= 1 + $r;

            // Periksa overflow pada faktor.
            if (! is_finite($faktor)) {
                return INF;
            }
        }

        // Periksa overflow setelah dikalikan populasi awal.
        $hasil = $p0 * $faktor;

        return is_finite($hasil) ? $hasil : INF;
    }

    /**
     * CARA CEPAT, O(log t).
     * Perhitungan dilakukan oleh fungsi power().
     */
    public function fast(float $p0, float $r, int $t): float
    {
        $faktor = $this->power(1 + $r, $t);

        if (! is_finite($faktor)) {
            return INF;
        }

        $hasil = $p0 * $faktor;

        return is_finite($hasil) ? $hasil : INF;
    }

    /**
     * FAST EXPONENTIATION / EXPONENTIATION BY SQUARING.
     *
     * t genap  : x^t = (x^(t/2))^2
     * t ganjil : x^t = x * (x^((t-1)/2))^2
     * t = 0    : x^0 = 1
     *
     * Kompleksitas waktu : O(log t)
     * Kompleksitas ruang : O(log t)
     */
    private function power(float $basis, int $t): float
    {
        if ($t === 0) {
            return 1.0;
        }

        $separuh = $this->power($basis, intdiv($t, 2));

        return $t % 2 === 0
            ? $separuh * $separuh
            : $separuh * $separuh * $basis;
    }

    /**
     * MENGUKUR WAKTU EKSEKUSI.
     * Hasil dalam milidetik (ms).
     */
    private function measure(callable $fn, int $reps): float
    {
        $start = hrtime(true);

        for ($i = 0; $i < $reps; $i++) {
            $hasil = $fn();
        }

        return (hrtime(true) - $start) / $reps / 1e6;
    }

    /**
     * BENCHMARK SATU UKURAN INPUT.
     */
    public function benchmark(
        float $p0,
        float $r,
        int $t,
        bool $iter,
        bool $fast,
        int $reps = 1000
    ): array {

        // Hitung hasil kedua algoritma untuk pemeriksaan kebenaran.
        $a = $this->iterative($p0, $r, $t);
        $b = $this->fast($p0, $r, $t);

        // Hanya bandingkan jika keduanya menghasilkan angka valid.
        $sama = is_finite($a) && is_finite($b)
            ? abs($a - $b) <= 1e-9 * max(abs($b), 1.0)
            : false;

        return [
            't'        => $t,
            'iteratif' => $iter
                ? $this->measure(
                    fn () => $this->iterative($p0, $r, $t),
                    $reps
                )
                : null,

            'rekursif' => $fast
                ? $this->measure(
                    fn () => $this->fast($p0, $r, $t),
                    $reps
                )
                : null,

            // INF tidak dikirim sebagai hasil proyeksi JSON.
            'proyeksi' => is_finite($b) ? $b : null,

            'sama'     => $sama,
        ];
    }
}
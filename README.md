# PowRace: Perbandingan Efisiensi Algoritma Iteratif $O(n)$ dan Perpangkatan Cepat Rekursif $O(\log n)$

Aplikasi web berbasis Laravel 13 dan PHP 8.3 untuk memenuhi **Tugas Besar Analisis Kompleksitas Algoritma (Semester Ganjil 2026/2027)** di Telkom University.

## Anggota Kelompok
1. **Fadhli Firdausi** – 103012680017
2. **Aufa Riza Zaki Pradana** – 103012680042

*(Program Studi S1 Informatika, Telkom University, 2026)*

## Studi Kasus
Aplikasi ini mengangkat studi kasus **proyeksi jumlah penduduk Kota Bandung** berbasis data **BPS Kota Bandung (2026)** dengan model pertumbuhan eksponensial:

$$P(t) = P_0 \times (1 + r)^t$$

* **$P_0$**: jumlah penduduk awal (`2.569.102` jiwa untuk Kota Bandung; tersedia pula data per kecamatan)
* **$r$**: laju pertumbuhan penduduk per tahun (`0,87%` per tahun)
* **$t$**: jumlah tahun proyeksi (ukuran input yang diuji dari `1` hingga `10.000` untuk melihat skalabilitas)

Fokus pengujian adalah membandingkan performa perhitungan pangkat $(1 + r)^t$ menggunakan pendekatan **iteratif naif** ($O(t)$) dan **perpangkatan cepat rekursif / *exponentiation by squaring*** ($O(\log t)$).

## Screenshot Aplikasi

### 1. Dashboard
![Dashboard PowRace](screenshoots/dashboard.png)
*Penjelasan singkat:* Menampilkan ringkasan umum model pertumbuhan eksponensial, perbandingan singkat $O(t)$ vs $O(\log t)$, serta navigasi ke analisis dan dokumentasi algoritma.

### 2. Analisis
![Analisis PowRace](screenshoots/analisis.png)
*Penjelasan singkat:* Menampilkan form benchmark (wilayah, preset/input manual `t`, checkbox algoritma) beserta tabel dan grafik perbandingan *running time* iteratif vs rekursif.

### 3. Tentang Algoritma
![Tentang Algoritma PowRace](screenshoots/tentang-algoritma.png)
*Penjelasan singkat:* Menampilkan ringkasan cara kerja, *pseudocode* versi iteratif dan rekursif, serta asal parameter data BPS.
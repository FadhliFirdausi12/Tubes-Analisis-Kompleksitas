{{--
    HALAMAN ANALISIS (VIEW)
    ------------------------------------------------------------------
    Alur halaman:
      1. BenchmarkController@index mengirim data wilayah dan default.
      2. Blade menampilkan form parameter, tabel, dan grafik.
      3. JavaScript mengirim input pengguna melalui POST /benchmark.
      4. Controller meneruskan perhitungan ke PopulationProjection.
      5. Hasil JSON diterima JavaScript untuk memperbarui tabel dan grafik.

    CATATAN:
    - Perhitungan proyeksi dan benchmark dilakukan di PHP.
    - JavaScript hanya menangani input, pengiriman data, tabel, dan grafik.
    - Ukuran input tidak dibatasi secara khusus sampai 10.000.
--}}

<x-layouts.app title="Analisis">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">

        {{-- ===== JUDUL HALAMAN ===== --}}
        <p class="flex items-center gap-2 font-mono text-xs text-gray-600">
            <span class="w-3 h-3 bg-brand inline-block"></span> Benchmark
        </p>

        <h1 class="text-4xl font-bold tracking-tight mt-3">
            Jalankan Benchmark
        </h1>

        <p class="font-mono text-xs leading-5 text-gray-700 mt-3 max-w-md">
            Pilih wilayah, ukuran input, dan algoritma yang ingin diuji.
            Iteratif dan rekursif dijalankan pada ukuran input yang sama
            agar hasilnya bisa dibandingkan secara adil.
        </p>


        {{-- ===== PANEL PARAMETER PENGUJIAN ===== --}}
        <section class="mt-8 border border-ink bg-paper p-5">

            <h2 class="font-bold text-lg">Parameter Pengujian</h2>

            <div class="mt-4 flex flex-wrap items-end gap-x-10 gap-y-5">

                {{-- Pilihan wilayah.
                     Data wilayah berasal dari CSV melalui PopulationDataReader.
                     Wilayah menentukan P0 dan r pada rumus proyeksi. --}}
                <div>
                    <p class="text-xs mb-2">Wilayah</p>

                    <select id="wilayah" class="w-44 border border-ink bg-gray-200 px-3 py-2 font-mono text-sm">

                        @foreach ($wilayah as $w)
                            <option value="{{ $w['nama'] }}">
                                {{ $w['nama'] }}
                            </option>
                        @endforeach

                    </select>
                </div>


                {{-- Pengalih metode ukuran input.
                     Preset = memilih ukuran dari dropdown.
                     Manual = memasukkan ukuran sendiri. --}}
                <div>
                    <p class="text-xs mb-2">Metode Ukuran Input</p>

                    <div class="flex border border-ink font-mono text-xs">

                        <button id="mode-preset" type="button" class="px-4 py-2 bg-ink text-white">
                            Dropdown Preset
                        </button>

                        <button id="mode-manual" type="button" class="px-4 py-2 bg-gray-300">
                            Input Manual
                        </button>

                    </div>
                </div>


                {{-- Ukuran input t.
                     Dropdown menyediakan ukuran standar.
                     Input manual menerima bilangan bulat positif.
                     Tidak ada atribut max=10000. --}}
                <div>
                    <p class="text-xs mb-2">Ukuran Input (t)</p>

                    <select id="size-select" class="w-40 border border-ink bg-gray-200 px-3 py-2 font-mono text-sm">

                        @foreach ([1, 10, 100, 1000, 5000, 10000] as $n)
                            <option value="{{ $n }}" @selected($n === 10000)>
                                {{ number_format($n, 0, ',', '.') }}
                            </option>
                        @endforeach

                    </select>

                    <input id="size-input" type="number" min="1" step="1" value="10000"
                        placeholder="Masukkan nilai t"
                        class="hidden w-40 border border-ink bg-gray-200 px-3 py-2 font-mono text-sm">
                </div>


                {{-- Pilihan algoritma.
                     Warna biru = iteratif.
                     Warna oranye = rekursif. --}}
                <div>
                    <p class="text-xs mb-2">Algoritma diuji</p>

                    <label class="flex items-center gap-2 font-mono text-xs mb-1">
                        <input id="chk-iter" type="checkbox" checked class="w-4 h-4 accent-ink">

                        <span class="w-3.5 h-3.5 bg-iter inline-block"></span>
                        Iteratif
                    </label>

                    <label class="flex items-center gap-2 font-mono text-xs">
                        <input id="chk-rec" type="checkbox" checked class="w-4 h-4 accent-ink">

                        <span class="w-3.5 h-3.5 bg-rec inline-block"></span>
                        Rekursif
                    </label>
                </div>


                {{-- Tombol menjalankan benchmark.
                     Tombol dinonaktifkan sementara server menghitung. --}}
                <div class="ml-auto text-right">

                    <p class="text-xs mb-3">
                        t = tahun proyeksi (input manual)
                    </p>

                    <button id="run" type="button"
                        class="bg-brand hover:opacity-90 disabled:opacity-50 text-white font-mono px-8 py-2.5">
                        Jalankan Benchmark
                    </button>

                </div>

            </div>

            {{-- Tempat menampilkan pesan kesalahan. --}}
            <p id="error" class="hidden mt-3 font-mono text-xs text-brand"></p>

        </section>



        {{-- ===== PANEL HASIL PERBANDINGAN ===== --}}
        <section class="mt-8 border border-ink bg-paper p-6 sm:p-10">

            <div class="flex flex-wrap justify-between items-baseline gap-2">

                <h2 class="font-bold text-xl">
                    Hasil Perbandingan
                </h2>

                {{-- Informasi populasi awal dan laju pertumbuhan wilayah. --}}
                <p id="info" class="font-mono text-[10px] text-gray-500">

                    P₀ = {{ number_format($default['populasi'], 0, ',', '.') }}
                    · r = {{ number_format($default['laju'], 2, ',', '.') }}% /thn
                    ({{ $default['nama'] }}, BPS 2026)

                </p>

            </div>


            <div class="mt-6 grid gap-8 lg:grid-cols-2">

                {{-- ===== TABEL HASIL BENCHMARK =====
                     Isi tabel dibuat secara dinamis berdasarkan
                     ukuran input yang dikirim dari server. --}}
                <div class="overflow-x-auto">

                    <table class="w-full font-mono text-[11px]">

                        <thead>
                            <tr class="text-left border-b-2 border-ink">

                                <th class="py-2 font-bold">t (input)</th>
                                <th class="font-bold">Iteratif (ms)</th>
                                <th class="font-bold">Rekursif (ms)</th>
                                <th class="font-bold">Selisih</th>

                            </tr>
                        </thead>

                        <tbody id="rows"></tbody>

                    </table>

                    {{-- Informasi jumlah pengulangan dan validasi hasil. --}}
                    <p id="meta" class="mt-3 font-mono text-[10px] text-gray-500"></p>

                </div>


                {{-- ===== GRAFIK PERBANDINGAN =====
                     Grafik menggunakan SVG buatan sendiri.
                     Sumbu X logaritmik dan sumbu Y linear.
                     Semua titik data tetap ditampilkan.
                     Label sumbu X disesuaikan agar tidak bertumpuk. --}}
                <div class="border border-gray-400 bg-canvas p-2">

                    <svg id="chart" viewBox="0 0 420 290" class="w-full">
                    </svg>

                </div>

            </div>


            {{-- Legenda warna dan kompleksitas teoritis algoritma. --}}
            <p class="mt-6 font-mono text-[11px] flex gap-6">

                <span>
                    <span class="inline-block w-2.5 h-2.5 bg-iter mr-1"></span>
                    Iteratif — O(t)
                </span>

                <span>
                    <span class="inline-block w-2.5 h-2.5 bg-rec mr-1"></span>
                    Rekursif — O(log t)
                </span>

            </p>

        </section>

    </div>


    {{-- ===== JAVASCRIPT HALAMAN ANALISIS =====
         Script ditempatkan pada stack scripts di layout utama. --}}
    @push('scripts')
        <script>
            // Daftar ukuran input standar untuk mode dropdown.
            const PRESETS = [1, 10, 100, 1000, 5000, 10000];


            // Singkatan untuk document.getElementById.
            const $ = id => document.getElementById(id);


            // Format angka waktu dengan 4 angka desimal.
            const fmt = n => n.toFixed(4).replace('.', ',');

            // Format angka input menggunakan pemisah ribuan Indonesia.
            const fmtT = n => n.toLocaleString('id-ID');


            // ==================================================
            // 1. PENGALIH MODE INPUT (PRESET / MANUAL)
            // ==================================================

            let manual = false;

            function setMode(m) {

                manual = m;

                // Tampilkan input yang sesuai dengan mode pilihan.
                $('size-select').classList.toggle('hidden', m);
                $('size-input').classList.toggle('hidden', !m);

                // Atur warna tombol mode aktif.
                $('mode-preset').className =
                    'px-4 py-2 ' + (m ? 'bg-gray-300' : 'bg-ink text-white');

                $('mode-manual').className =
                    'px-4 py-2 ' + (m ? 'bg-ink text-white' : 'bg-gray-300');

            }

            // Hubungkan tombol pengalih mode.
            $('mode-preset').onclick = () => setMode(false);
            $('mode-manual').onclick = () => setMode(true);



            // ==================================================
            // 2. MENGGAMBAR TABEL HASIL BENCHMARK
            // ==================================================

            // Menerima array hasil benchmark dari server.
            // Setiap elemen berisi:
            // t, iteratif, rekursif, proyeksi, dan sama.
            //
            // Nilai null berarti algoritma tidak dipilih.

            function renderTable(rows) {

                $('rows').innerHTML = rows.map(d => `

                    <tr class="border-b border-gray-300">

                        <td class="py-2.5">
                            ${fmtT(d.t)}
                        </td>

                        <td class="font-bold text-iter">
                            ${d.iteratif == null ? '—' : fmt(d.iteratif)}
                        </td>

                        <td class="font-bold text-rec">
                            ${d.rekursif == null ? '—' : fmt(d.rekursif)}
                        </td>

                        <td class="text-gray-500">
                            ${
                                d.iteratif == null || d.rekursif == null
                                ? '—'
                                : fmt(Math.abs(d.iteratif - d.rekursif)) + ' ms'
                            }
                        </td>

                    </tr>

                `).join('');

            }



            // ==================================================
            // 3. MENGGAMBAR GRAFIK PERBANDINGAN
            // ==================================================

            function renderChart(rows) {

                // Ukuran kanvas SVG dan margin grafik.
                const W = 420,
                    H = 310,
                    L = 48,
                    Rt = 22,
                    T = 14,
                    Bt = 65;


                // Sumbu X menggunakan skala logaritmik.
                // Posisi setiap titik dihitung berdasarkan log10(t).
                // Rentang mengikuti ukuran input terbesar.

                const xMax = Math.max(
                    ...rows.map(d => Math.log10(d.t)),
                    1
                );


                // Sumbu Y menggunakan skala linear.
                // Nilai maksimum mengikuti waktu eksekusi terbesar.

                const vals = rows
                    .flatMap(d => [d.iteratif, d.rekursif])
                    .filter(v => v != null && Number.isFinite(v));

                const yMax = Math.max(...vals, 0.0001) * 1.15;


                // Fungsi konversi data menjadi koordinat SVG.
                const X = t =>
                    L + (Math.log10(t) / xMax) * (W - L - Rt);

                const Y = v =>
                    H - Bt - (v / yMax) * (H - T - Bt);


                // Variabel untuk menyimpan seluruh elemen SVG.
                let s = '';



                // --------------------------------------------------
                // 3A. GARIS BANTU HORIZONTAL DAN LABEL SUMBU Y
                // --------------------------------------------------

                for (let k = 0; k <= 5; k++) {

                    const v = yMax * k / 5;
                    const y = Y(v);

                    s += `
                        <line
                            x1="${L}"
                            x2="${W - Rt}"
                            y1="${y}"
                            y2="${y}"
                            stroke="#c9cec6"
                        />

                        <text
                            x="${L - 6}"
                            y="${y + 3}"
                            font-size="9"
                            text-anchor="end"
                            fill="#666"
                            font-family="monospace"
                        >${v.toFixed(3)}</text>
                    `;

                }



                // --------------------------------------------------
                // 3B. MENGATUR LABEL SUMBU X AGAR TIDAK BERTUMPUK
                // --------------------------------------------------

                // Semua data tetap digunakan untuk menggambar titik.
                // Namun, label hanya ditampilkan jika jaraknya cukup.
                //
                // minGap = jarak minimum antarpusat label dalam piksel.
                // Jika dua label terlalu dekat, label sebelumnya diganti
                // dengan label yang lebih besar.

                const minGap = 43;

                const xLabels = [];

                rows.forEach(d => {

                    s += `
        <line
            y1="${T}"
            y2="${H - Bt}"
            x1="${X(d.t)}"
            x2="${X(d.t)}"
            stroke="#c9cec6"
        />
        <text
            x="${X(d.t)}"
            y="${H - Bt + 18}"
            font-size="9"
            text-anchor="end"
            fill="#666"
            font-family="monospace"
            transform="rotate(-45 ${X(d.t)} ${H - Bt + 18})"
        >${fmtT(d.t)}</text>
        `;

                });


                // Gambar garis bantu untuk setiap ukuran input.
                // Label angka hanya muncul pada titik yang terpilih.

                rows.forEach(d => {

                    s += `
                        <line
                            y1="${T}"
                            y2="${H - Bt}"
                            x1="${X(d.t)}"
                            x2="${X(d.t)}"
                            stroke="#c9cec6"
                        />
                    `;

                });


                // Gambar label sumbu X yang sudah diseleksi.
                xLabels.forEach(d => {

                    s += `
                        <text
                            x="${X(d.t)}"
                            y="${H - Bt + 14}"
                            font-size="9"
                            text-anchor="middle"
                            fill="#666"
                            font-family="monospace"
                        >${fmtT(d.t)}</text>
                    `;

                });



                // --------------------------------------------------
                // 3C. MENGGAMBAR GARIS DATA ALGORITMA
                // --------------------------------------------------

                // key menentukan data algoritma yang digambar.
                // Titik dengan nilai null atau bukan angka valid dilewati.

                const line = (key, color) => {

                    const pts = rows.filter(d =>
                        d[key] != null && Number.isFinite(d[key])
                    );

                    if (!pts.length) return '';

                    return `

                        <polyline
                            fill="none"
                            stroke="${color}"
                            stroke-width="2"
                            points="${
                                pts.map(d => X(d.t) + ',' + Y(d[key])).join(' ')
                            }"
                        />

                    ` + pts.map(d => `

                        <circle
                            cx="${X(d.t)}"
                            cy="${Y(d[key])}"
                            r="3"
                            fill="${color}"
                        />

                    `).join('');

                };


                // Biru = iteratif.
                // Oranye = rekursif.

                s += line('iteratif', '#3a6f96');
                s += line('rekursif', '#d4892a');



                // --------------------------------------------------
                // 3D. JUDUL SUMBU GRAFIK
                // --------------------------------------------------

                s += `

                    <text
                        x="${(L + W - Rt) / 2}"
                        y="${H - 8}"
                        font-size="9"
                        text-anchor="middle"
                        fill="#444"
                        font-family="monospace"
                    >
                        t (tahun proyeksi)
                    </text>

                    <text
                        transform="translate(10 ${(T + H - Bt) / 2}) rotate(-90)"
                        font-size="9"
                        text-anchor="middle"
                        fill="#444"
                        font-family="monospace"
                    >
                        waktu (ms)
                    </text>

                `;


                // Masukkan seluruh elemen SVG ke dalam grafik.
                $('chart').innerHTML = s;

            }



            // ==================================================
            // 4. FUNGSI UTAMA MENJALANKAN BENCHMARK
            // ==================================================

            async function run() {

                const err = $('error');
                const btn = $('run');

                // Bersihkan pesan kesalahan sebelumnya.
                err.classList.add('hidden');


                // --------------------------------------------------
                // 4A. VALIDASI PILIHAN ALGORITMA
                // --------------------------------------------------

                if (!$('chk-iter').checked && !$('chk-rec').checked) {

                    err.textContent = 'Pilih minimal satu algoritma.';
                    err.classList.remove('hidden');

                    return;

                }



                // --------------------------------------------------
                // 4B. MEMBACA DAN MEMVALIDASI UKURAN INPUT
                // --------------------------------------------------

                // Ambil nilai dari dropdown atau input manual.
                const max = manual ?
                    Number($('size-input').value) :
                    Number($('size-select').value);


                // Pastikan input berupa bilangan bulat positif
                // yang masih aman direpresentasikan JavaScript.

                if (!Number.isSafeInteger(max) || max < 1) {

                    err.textContent =
                        'Masukkan bilangan bulat positif yang valid.';

                    err.classList.remove('hidden');

                    return;

                }



                // --------------------------------------------------
                // 4C. MENYUSUN DAFTAR UKURAN INPUT
                // --------------------------------------------------

                // Ambil seluruh preset yang tidak melebihi input pengguna.
                // Tambahkan input pengguna sebagai titik pengujian terakhir.
                // Set menghilangkan angka duplikat.
                // Sort mengurutkan angka dari kecil ke besar.

                const sizes = [...new Set([
                    ...PRESETS.filter(n => n <= max),
                    max
                ])].sort((a, b) => a - b);



                // --------------------------------------------------
                // 4D. MENJALANKAN REQUEST KE SERVER
                // --------------------------------------------------

                btn.disabled = true;
                btn.textContent = 'Menghitung…';

                try {

                    // Kirim data ke route benchmark.run.
                    // CSRF Token diperlukan untuk keamanan request Laravel.

                    const res = await fetch(
                        "{{ route('benchmark.run') }}", {
                            method: 'POST',

                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            },

                            body: JSON.stringify({

                                wilayah: $('wilayah').value,

                                sizes: sizes,

                                iteratif: $('chk-iter').checked,

                                rekursif: $('chk-rec').checked,

                            }),

                        }
                    );


                    const data = await res.json();


                    // Periksa status respons server.
                    if (!res.ok) {

                        throw new Error(
                            data.message || 'Terjadi kesalahan di server.'
                        );

                    }



                    // --------------------------------------------------
                    // 4E. MEMPERBARUI INFORMASI WILAYAH
                    // --------------------------------------------------

                    const w = data.wilayah;

                    $('info').textContent =
                        `P₀ = ${fmtT(w.populasi)} · r = ${
                            w.laju.toString().replace('.', ',')
                        }% /thn (${w.nama}, BPS 2026)`;



                    // --------------------------------------------------
                    // 4F. MEMPERBARUI INFORMASI BENCHMARK
                    // --------------------------------------------------

                    $('meta').textContent =

                        `Rata-rata dari ${fmtT(data.reps)} kali eksekusi per ukuran input, diukur di server (PHP).`

                        +
                        (
                            data.rows.every(r => r.sama) ?
                            ' Hasil kedua algoritma identik ✓' :
                            ' Peringatan: hasil kedua algoritma berbeda atau tidak dapat dibandingkan!'
                        );



                    // --------------------------------------------------
                    // 4G. MENAMPILKAN TABEL DAN GRAFIK TERBARU
                    // --------------------------------------------------

                    renderTable(data.rows);

                    renderChart(data.rows);


                } catch (e) {

                    // Tampilkan pesan jika request atau perhitungan gagal.
                    err.textContent = e.message;
                    err.classList.remove('hidden');

                } finally {

                    // Aktifkan kembali tombol setelah proses selesai.
                    btn.disabled = false;
                    btn.textContent = 'Jalankan Benchmark';

                }

            }



            // ==================================================
            // 5. MENGHUBUNGKAN TOMBOL DAN INISIALISASI HALAMAN
            // ==================================================

            // Jalankan benchmark saat tombol diklik.
            $('run').onclick = run;

            // Jalankan benchmark pertama kali saat halaman dibuka.
            run();
        </script>
    @endpush

</x-layouts.app>

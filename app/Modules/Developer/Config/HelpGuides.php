<?php

namespace Modules\Developer\Config;

final class HelpGuides
{
    /** Catalog hierarchy, including denied entries as documentation (never as launch links). */
    public static function menuTree(array $catalog, array $state): array
    {
        $byId = [];
        foreach ($catalog as $row) $byId[(string) $row['modules_id']] = $row;
        $children = [];
        foreach ($catalog as $row) {
            $id = (string) $row['modules_id'];
            $parent = (string) ($row['modules_header_id'] ?? '');
            // Invalid ancestry must not hide a menu or recurse indefinitely.
            $seen = [$id => true];
            $cursor = $parent;
            while (isset($byId[$cursor]) && !isset($seen[$cursor])) {
                $seen[$cursor] = true;
                $cursor = (string) ($byId[$cursor]['modules_header_id'] ?? '');
            }
            if (!isset($byId[$parent]) || isset($seen[$cursor])) $parent = '';
            $children[$parent][] = $row;
        }
        $build = function (string $parent) use (&$build, $children, $state): array {
            $nodes = [];
            foreach ($children[$parent] ?? [] as $row) {
                $row['canOpen'] = \App\Libraries\ModuleAccess::moduleAllowed($row, $state);
                $row['children'] = $build((string) $row['modules_id']);
                $nodes[] = $row;
            }
            return $nodes;
        };
        return $build('');
    }

    /** Explanations verified against the owning models; examples contain synthetic numbers. */
    public static function analytics(): array
    {
        return [
            'qi' => [
                'Sumber dan pengambilan data' => 'Penilaian indikator unit berasal dari input numerator dan denominator PIC pada periode pelaporan organisasi. Pilih periode yang sama di Indikator Unit dan Summary. Master nonaktif dikecualikan dari operasional; akses tetap mengikuti group, organisasi, serta departemen/PIC yang berwenang.',
                'Grain dan agregasi' => 'Satu pengukuran mengikuti frekuensi master: tanggal, bulan, triwulan, semester, atau tahun. Rekap harian menjumlahkan numerator dan denominator pada bulan yang sama. Summary menghitung rerata capaian record yang dinilai; jangan menggantinya dengan rasio jumlah numerator terhadap jumlah denominator karena hasilnya dapat berbeda.',
                'Rumus capaian detail' => 'Jika numerator atau denominator kosong, status Belum diisi. Nilai capaian tersimpan dipakai bila tersedia. Jika belum tersimpan: N = 0 dan D = 0 menghasilkan 100%; D = 0 dan N ≠ 0 menghasilkan 0%; selain itu min(100, N ÷ D × 100). Contoh sintetis: 95 ÷ 100 × 100 = 95%. Tampilan dua desimal; evaluasi target memakai nilai sebelum pembulatan.',
                'Evaluasi target' => 'Operator L berarti capaian ≤ target; H berarti capaian ≥ target, termasuk target nol. Contoh: 0,82% terhadap ≤ 0% belum tercapai. Operator kosong atau selain L/H diberi informasi dan tidak diasumsikan tercapai. Summary mengecualikannya dari denominator evaluasi target.',
                'Kepatuhan waktu' => 'Tepat waktu ÷ (tepat waktu + terlambat) × 100%. Gunakan waktu submit pertama, bukan waktu edit. Harian memiliki toleransi H+1 di Asia/Jakarta; frekuensi lain mengikuti batas organisasi. Periode kosong yang sudah lewat tenggat dihitung terlambat. Timestamp lama yang tidak tersedia dan periode yang masih dibuka dikecualikan. Contoh sintetis: 8 tepat waktu dan 2 terlambat menghasilkan 80%.',
                'Pemeriksaan hasil' => 'Samakan periode, frekuensi, departemen, status master, dan kelengkapan penilaian sebelum membandingkan. Bedakan capaian pengukuran, persentase indikator memenuhi target, dan kepatuhan waktu: ketiganya memakai denominator berbeda.',
            ],
            'pe' => [
                'Sumber dan pengambilan data' => 'Data berasal dari jawaban formulir SKM, PREM, dan PROM yang tersimpan sebagai header pengisian dan detail jawaban. Laporan SKM memilih cohort menurut tanggal submit SKM; PREM terkait mengikuti tanggal dan jenis layanan SKM. Query dibatasi group/organisasi dan respons aktif. Pilih dashboard SKM atau PREM/PROM, lalu samakan periode dan instrumen sebelum membandingkan.',
                'Laporan SKM dan PREM' => 'Pada laporan SKM, skor valid berada pada skala 1–4; PREM pada 1–5. Rerata setiap responden = jumlah skor jawaban valid ÷ jumlah jawaban valid responden. Rerata ringkasan dihitung dari rerata responden yang memiliki skor. Rerata pertanyaan/domain dihitung dari skor jawaban pada kelompok tersebut. Karena bobotnya berbeda, angka domain tidak selalu sama dengan rerata ringkasan.',
                'Persentase dan kelengkapan' => 'Jawaban tinggi pada laporan adalah dua skor teratas: SKM 3–4, PREM 4–5. Persentase tinggi = jumlah jawaban tinggi ÷ jumlah jawaban valid × 100%. Kelengkapan PREM terkait = jumlah SKM unik dengan PREM terkait ÷ jumlah SKM cohort × 100%; cohort kosong menghasilkan null. Contoh sintetis: 30 SKM terkait dari 40 SKM = 75%.',
                'Analisis perubahan PROM' => 'Hanya pasangan PRE–POST valid dengan nomor rekam medis, instrumen, layanan, dan urutan waktu yang sesuai masuk analisis perubahan. Perubahan domain = rerata (skor domain POST − skor domain PRE) pada pasangan valid. Periksa daftar eksklusi; jumlah pengisian bukan jumlah pasangan. Tren bulanan memakai respons pasangan valid dan mengikuti bulan pengisian masing-masing; bulan tanpa nilai tetap kosong.',
                'Membaca grafik domain PREM' => 'Panjang progress bar = rerata skor domain ÷ 5 × 100%. Ini berbeda dari persentase jawaban positif. Contoh sintetis: rerata 4 menghasilkan panjang bar 80%, tanpa berarti 80% responden memberi jawaban positif.',
            ],
            'ur' => [
                'Sumber dan pengambilan data' => 'Data episode berasal dari impor e-Klaim. Periksa ringkasan baris berhasil/gagal sesudah impor. Analisis CMI mengambil episode menurut kode rumah sakit dan discharge date pada tahun terpilih, lalu mencocokkan kode INA-CBG serta jenis layanan dengan master cost weight.',
                'Rumus CMI INA-CBG bulanan' => 'CMI = Σ(jumlah episode kelompok × cost weight kelompok) ÷ Σ(jumlah episode kelompok yang cocok master). Bulan mengikuti tanggal pulang. Contoh sintetis: 10 episode berbobot 1 dan 5 episode berbobot 2 memberi (10 × 1 + 5 × 2) ÷ 15 = 1,3333. Jangan membagi dengan seluruh episode bila sebagian tidak cocok master.',
                'Kelengkapan bobot dan interpretasi' => 'Bobot iDRG positif dihitung terpisah pada agregasi rawat inap; jangan menyamakan metrik ini dengan CMI INA-CBG. Periksa cakupan mapping, jenis layanan, tahun, dan episode sebelum menafsirkan perubahan. Temuan audit adalah bahan review petugas; bukan keputusan otomatis atas klaim.',
            ],
            'klaim' => [
                'Sumber dan pengambilan data' => 'Analitik Pending menggunakan snapshot data pengajuan yang dimuat pada halaman sesuai filter. Status sumber dipertahankan; data tidak diasumsikan sudah dibayar atau selesai. Tinjau periode dan layanan yang dipilih sebelum membandingkan jumlah dan nominal.',
                'Jumlah, nominal, dan perubahan' => 'Jumlah adalah banyak record pada kelompok status/bulan; nominal adalah penjumlahan pengajuan numerik yang tersedia. Nominal kosong tetap berbeda dari nol. Perubahan jumlah = jumlah bulan terbaru − jumlah bulan kalender sebelumnya. Persentase = selisih ÷ jumlah bulan sebelumnya × 100%; persentase null jika pembanding nol atau bulan pembanding tidak tersedia. Contoh sintetis: 12 dibanding 10 berarti +2 atau +20%.',
            ],
            'ca' => [
                'Sumber dan pengambilan data' => 'Dashboard mengambil pengisian skrining aktif dalam group/organisasi, menggabungkannya dengan instrumen yang sama, dan memfilter screened_at dari awal tanggal mulai sampai sebelum hari setelah tanggal akhir. Instrumen dan domisili mengikuti filter; domisili tidak diketahui mencakup null/kosong.',
                'Jumlah, rerata, dan klasifikasi' => 'Total = jumlah pengisian; dinilai = jumlah pengisian dengan total_score tidak null. Rerata per instrumen = jumlah total_score yang tersedia ÷ jumlah pengisian dengan skor. Kategori risiko mengikuti rentang pada konfigurasi instrumen; jangan memakai satu ambang untuk semua instrumen. Skor di luar rentang dapat tidak terklasifikasi. Contoh sintetis: skor 2, 4, dan null menghasilkan 3 pengisian, 2 dinilai, dan rerata 3.',
            ],
            'risk' => [
                'Sumber dan pengambilan data' => 'Penilaian berasal dari register risiko dan monitoring sesuai tahun serta unit yang dipilih. Kemungkinan dan dampak masing-masing bernilai 1–5. Gunakan baseline register dan skor monitoring yang sesuai saat membaca tren.',
                'Skor dan tren' => 'Skor diambil dari tabel matriks RiskMatrix, bukan perkalian langsung kemungkinan × dampak. Warna: skor ≤5 biru, 6–11 hijau, 12–15 kuning, 16–19 oranye, dan ≥20 merah. Skor ≥12 memerlukan tindakan pada implementasi. Tren Menurun bila skor monitoring lebih kecil dari baseline, Meningkat bila lebih besar, dan Tetap bila sama.',
            ],
            'farmasi' => [
                'Sumber dan pengambilan data' => 'Master Obat membaca obat aktif dan agregat keluar stok aktif per obat. Tahun yang digunakan adalah tahun berjalan menurut database, bukan pilihan tahun browser.',
                'Pemakaian bulanan dan tahunan' => 'Pemakaian bulan = jumlah kolom keluar stok bulan terkait per obat. Total tahun berjalan = jumlah pemakaian Januari–Desember. Query menampilkan agregat yang tidak tersedia sebagai nol, sehingga nol di halaman ini perlu dikonfirmasi terhadap pencatatan stok. Contoh sintetis: Januari 10 dan Februari 15, bulan lain nol, menghasilkan total 25.',
            ],
        ];
    }

    public static function visuals(string $id): array
    {
        $shots = [
            'qi' => [['qi-period.jpg', 'Periksa periode sebelum membaca ringkasan', 'Panah menunjuk pemilih Periode di toolbar. Pilih periode pelaporan yang ingin ditinjau. Label periode pada banner membantu memastikan cakupan; Belum dinilai tidak berarti capaian nol.', 635, 280, 'M 52 30 L 24 10 M 24 10 L 34 12 M 24 10 L 27 20']],
            'pe' => [['pe-filter.jpg', 'Terapkan cakupan analisis terlebih dahulu', 'Isi tanggal mulai dan akhir, lalu pilih jenis pelayanan serta instrumen. Panah menunjuk Terapkan untuk memuat analisis sesuai pilihan. Laporan PDF berada di bawah filter; pastikan periode laporan sama saat membandingkan hasil.', 635, 315, 'M 75 47 L 83 68 M 83 68 L 75 63 M 83 68 L 85 58']],
            'farmasi' => [['farmasi-search.jpg', 'Cari obat sebelum membaca pemakaian', 'Panah menunjuk Cari obat pada Master Obat. Cari nama obat, kemudian baca pemakaian bulanan serta total tahun berjalan pada baris obat yang sama. Tahun mengikuti database; kolom harga dan jumlah pemakaian mempunyai arti berbeda.', 635, 140, 'M 65 25 L 30 75 M 30 75 L 35 60 M 30 75 L 46 71']],
            'ur' => [['ur-year.jpg', 'Tahun analisis mengikuti tanggal pulang', 'Panah menunjuk Discharge Years pada toolbar. Pilih tahun, kemudian batasi bulan pulang serta jenis layanan pada Filter casemix. Impor E-Klaim menyediakan sumber episode; jangan menjalankan impor hanya untuk mengubah periode analisis.', 635, 475, 'M 52 18 L 33 6 M 33 6 L 37 14 M 33 6 L 43 7']],
            'ca' => [['ca-filter.jpg', 'Samakan tahun, instrumen, dan domisili', 'Panah menunjuk filter Instrumen. Pilih instrumen yang ingin ditinjau dan batasi domisili bila diperlukan. Tahun skrining berada pada toolbar. Rentang skor risiko mengikuti instrumen, sehingga kategori antar-instrumen tidak dapat dianggap setara.', 635, 357, 'M 43 65 L 25 89 M 25 89 L 28 79 M 25 89 L 36 85']],
            'klaim' => [['klaim-filter.jpg', 'Batasi snapshot klaim yang dibaca', 'Panah menunjuk Status klaim. Kombinasikan bulan pulang, pelayanan, dan status sumber; tahun mengikuti toolbar. Gunakan Reset filter untuk menghapus batasan pada kartu. Nilai pengajuan menggambarkan snapshot, bukan bukti pembayaran.', 635, 260, 'M 64 47 L 38 84 M 38 84 L 40 72 M 38 84 L 49 80']],
            'risk' => [['risk-filter.jpg', 'Pilih tahun dan unit sebelum menampilkan register', 'Panah menunjuk Tampilkan. Pilih Tahun register dan Unit kerja, lalu tampilkan cakupan yang dibutuhkan. Tambah risiko digunakan untuk pencatatan baru; tidak diperlukan untuk sekadar membaca register. Skor mengikuti matriks aplikasi.', 635, 208, 'M 35 58 L 10 86 M 10 86 L 14 74 M 10 86 L 23 84']],
            'satusehat' => [['satusehat-environment.jpg', 'Pilih Environment sebelum menjalankan aksi', 'Panah menunjuk Environment bersama di toolbar Location. Perbarui memuat daftar, Sync mengambil resource, dan Tambah Location membuka form. Periksa tujuan environment sebelum mengirim; screenshot ini belum memilih environment dan tidak menjalankan sinkronisasi.', 635, 170, 'M 46 60 L 32 15 M 32 15 L 31 28 M 32 15 L 40 24']],
        ];
        $result = [];
        foreach ($shots[$id] ?? [] as $shot) {
            [$file, $title, $caption, $width, $height, $arrow] = $shot;
            $result[] = ['image' => 'assets/media/help/' . $file, 'title' => $title,
                'caption' => $caption, 'alt' => $title . '. ' . $caption,
                'width' => $width, 'height' => $height, 'arrow' => $arrow];
        }
        return $result;
    }

    public static function modules(): array
    {
        return [
        [
            'id' => 'additional',
            'name' => 'Beranda dan referensi',
            'module' => 'Additional',
            'description' => 'Beranda akun, informasi organisasi, dan referensi MDC.',
            'route' => 'additional/welcomepage',
            'steps' => [
                'Buka Welcome untuk melihat tanggal, organisasi, dan profil akun.',
                'Pilih Modul di header (ikon kisi pada ponsel). Ketik nama modul atau kelompok. Gunakan Tab atau tombol panah lalu Enter untuk membuka, atau Esc untuk menutup. Tanda centang menunjukkan halaman aktif.',
                'Ikon lonceng menampilkan peringatan jaringan dari browser. Koneksi server tetap perlu diperiksa saat permintaan gagal.',
                'Untuk meninjau aktivitas pribadi, buka Profile → Logs lalu pilih View Timeline pada tanggal yang diinginkan.',
                'Saat pencarian berlangsung, halaman tetap terlihat samar di belakang animasi dan nama proses. Halaman aktif kembali setelah pencarian selesai atau gagal.',
                'Buka Referensi MDC. Muat ulang halaman jika daftar gagal dimuat.',
            ],
            'filters' => 'Pencarian modul hanya menyaring daftar pada layar. Riwayat per tanggal tersedia di Profile → Logs.',
            'question' => 'Di mana riwayat aktivitas pribadi sekarang?',
            'answer' => 'Riwayat aktivitas dipindahkan ke Profile → Logs dengan tabel Aktivitas saya dan Timeline aktivitas yang sama. Welcome tidak lagi memuat log aktivitas.',
            'access' => 'Welcome tersedia setelah login. Daftar Modul mengikuti izin akun pada organisasi aktif. Hubungi pengelola akses jika modul yang diperlukan belum tersedia.',
        ],
        [
            'id' => 'auth',
            'name' => 'Akun dan sesi',
            'module' => 'Auth',
            'description' => 'Masuk, mengganti kata sandi, dan keluar dari aplikasi.',
            'route' => 'auth/login',
            'steps' => [
                'Di beranda publik, gunakan Jelajahi ekosistem atau pilih bidang di sekitar simbol Infinite untuk membaca panduan modul. Pada ponsel, buka menu navigasi untuk memilih Masuk.',
                'Isi username dan password akun organisasi lalu pilih Masuk ke workspace. Gunakan ikon mata untuk memeriksa password. Jika koneksi terputus, periksa jaringan sebelum mencoba lagi.',
                'Tombol jeda di samping simbol Infinite menghentikan gerak 3D. Pada perangkat tanpa WebGL, ilustrasi statis tetap menyertai halaman. Di ponsel, halaman masuk memprioritaskan formulir dan tautan Hubungi Administrator.',
                'Klik foto akun untuk membuka Ganti Password atau Keluar. Konfirmasikan logout untuk mengakhiri sesi.',
            ],
            'filters' => 'Tidak memakai filter periode.',
            'question' => 'Apa yang dilakukan saat sesi berakhir?',
            'answer' => 'Formulir publik SKM, PREM, dan PROM tidak memerlukan login atau session login. Perlindungan CSRF memakai cookie keamanan tersendiri; cookie yang diperbarui setelah data responden disimpan ikut dibawa ke halaman kuesioner. Pesan Token keamanan berakhir berkaitan dengan pemeriksaan cookie/token keamanan, bukan batas sesi login. Izinkan cookie situs saat mengisi. Tautan pengisian berlaku 24 jam sejak data kunjungan disimpan; jika tautan tidak valid, buka kembali tautan awal dari petugas. Jika sesi berakhir, masuk kembali lalu periksa apakah perubahan terakhir sudah tersimpan. Pada Connection Lost, sistem memeriksa koneksi secara berkala. Pilih Try Again untuk mencoba manual atau Continue setelah Connection Restored untuk kembali langsung. Jika dialog Internal Server Error tampil saat masuk, tutup dialog dan kirim formulir kembali ketika siap. Pada halaman Error 500, countdown 10 detik mencoba kembali secara otomatis saat tab aktif. Try Again membuka kembali halaman atau menuju halaman pemulihan setelah pengiriman formulir. Periksa apakah perubahan sudah tersimpan sebelum mengirim ulang. Pada Page Not Found (404), gunakan Back to Home atau Go Back. Go Back membuka halaman asal yang memenuhi pemeriksaan navigasi, atau beranda jika tidak tersedia. Back to Home membuka beranda. Hubungi administrator jika gangguan berlanjut.',
            'access' => 'Login tersedia dari halaman masuk. Perubahan password memerlukan sesi aktif.',
        ],
        [
            'id' => 'ca',
            'name' => 'Skrining kanker',
            'module' => 'Ca',
            'description' => 'Instrumen skrining, pengisian jawaban, dan pemantauan hasil.',
            'route' => 'ca/dashboard',
            'steps' => ['Kelola instrumen dan pertanyaan pada Master Kuesioner sesuai izin.', 'Buka formulir skrining dan lengkapi jawaban sebelum mengirim.', 'Tinjau hasil pada dashboard menggunakan filter yang sesuai.'],
            'filters' => 'Rentang tanggal, instrumen, dan domisili pada dashboard.',
            'question' => 'Mengapa kategori hasil dapat berbeda?',
            'answer' => 'Periksa instrumen dan rentang skor yang berlaku. Hubungi pengelola jika hasil perlu ditinjau.',
            'access' => 'Formulir skrining tertentu tersedia publik. Dashboard dan master memerlukan izin.',
        ],
        [
            'id' => 'developer',
            'name' => 'Administrasi aplikasi',
            'module' => 'Developer',
            'description' => 'Katalog modul, organisasi, User Log, backup, dan pemeliharaan.',
            'route' => 'developer/mastermodules',
            'steps' => ['Pilih fitur administrasi sesuai tanggung jawab.', 'Tinjau detail dan pratinjau sebelum menerapkan perubahan yang menyediakannya.', 'Gunakan User Log untuk meninjau aktivitas organisasi.', 'Buka Backup Database untuk melihat daftar salinan sesuai izin.', 'Di Testing Page, buka Status dan modal lalu pilih Simulasi pencarian untuk melihat contoh pemuatan selama lima detik.'],
            'filters' => 'Tanggal aktivitas dan pilihan cakupan sesuai halaman.',
            'question' => 'Bagaimana cara memindahkan modul ke induk lain?',
            'answer' => 'Dengan izin Master Modules, buka Developer → Master Modules, pilih Actions → Edit pada modul, pilih Modules Header lalu klik Simpan perubahan. Pilih Tanpa induk (modul utama) untuk memindahkan modul ke tingkat teratas. Modul beserta submodulnya ditempatkan di akhir grup tujuan. Pengaturan ini tidak memakai filter atau periode. Jika tindakan tidak tersedia, minta pengelola memeriksa izin.',
            'access' => 'Memerlukan izin modul terkait. Beberapa tindakan memiliki pemeriksaan tambahan.',
        ],
        [
            'id' => 'developer-syncqi',
            'name' => 'Sinkronisasi QI dari IMUT',
            'module' => 'Developer',
            'description' => 'Sinkronisasi indikator, penilaian, alasan, dan rencana tindak lanjut per unit dan periode. Database IMUT dan Infinite dapat berada pada IP yang sama.',
            'route' => 'developer/syncqi',
            'steps' => ['Pilih Unit IMUT, Unit Infinite, Periode Infinite, dan PIC tujuan, lalu klik Muat indikator. Tahun sumber mengikuti periode Infinite; pemetaan unit dipilih secara eksplisit.', 'Centang indikator yang akan disinkronkan. Pilih master Infinite yang sesuai atau Buat indikator baru. Isi target numerik secara manual karena target IMUT berupa teks bebas. Daftar tujuan menampilkan frekuensi master. Pemetaan menampilkan periode pengumpulan/analisis kamus IMUT serta jumlah catatan, tanggal, dan bulan pengisian. Rekomendasi frekuensi dipilih bila kamus memiliki satu makna yang jelas. Setelah memilih indikator tujuan existing, pilih Frekuensi laporan: pilihan langsung memperbarui master indikator pada halaman Sync QI yang sama, tanpa membuka tab baru atau menjalankan sinkronisasi penilaian. Dapat mengisi frekuensi kosong maupun mengganti frekuensi existing; perubahan berlaku untuk seluruh unit/periode pemakai master. Preview lama dibatalkan dan harus dibuat ulang. Pilihan dipulihkan jika penyimpanan gagal. Untuk indikator baru, frekuensi baru disimpan saat Eksekusi sinkronisasi. Untuk master baru, pilih jenis, frekuensi, satuan, dan arah target. Definisi sumber yang hilang/ganda hanya dapat dipetakan ke master yang sudah ada.', 'Klik Preview sinkronisasi. Buka rincian untuk memeriksa nilai sebelum dan sesudah. Data tujuan nonaktif ditandai Nonaktif · diblokir. Agar data tetap masuk, centang Aktifkan kembali data tujuan nonaktif lalu buat preview ulang; periksa perubahan active dari 0 ke 1 sebelum Eksekusi. Jika nilai penilaian juga berbeda, centang Izinkan pembaruan nilai tujuan. Alternatifnya klik Lewati indikator ini untuk mengeluarkannya. Reaktivasi hanya berlaku pada record indikator yang dipilih. Default memblokir nilai tujuan yang berbeda. Jika pembaruan memang diperlukan, centang Izinkan pembaruan lalu buat preview ulang. Definisi master yang sudah ada tetap dikelola melalui Master Indikator.', 'Klik Eksekusi sinkronisasi setelah preview ditinjau. Progres mengikuti jumlah indikator yang selesai disimpan. Preview berlaku 20 menit dan memakai snapshot sumber. Data tujuan yang berubah setelah preview menghentikan batch.', 'Jika proses terputus, buat preview baru. Indikator yang telah selesai tetap tersimpan; batch gagal dibatalkan. Pengulangan dengan pemetaan yang sama mempertahankan ID dan tidak menambah duplikat.'],
            'filters' => 'Unit IMUT, unit Infinite, periode Infinite, dan PIC tujuan dalam organisasi login.',
            'question' => 'Bagaimana hasil penilaian dan alasan/RTL dipindahkan?',
            'answer' => 'Numerator/denominator dijumlahkan mengikuti frekuensi tujuan yang didukung QI, dengan nilai null tetap dibedakan dari nol. Harian mempertahankan setiap tanggal dan rekap bulanan; alasan/RTL IMUT tetap pada rekap bulanan. Alasan/RTL yang digabung diberi label periode. Analisa triwulan tidak ditempatkan ke bulanan/harian secara asumtif. Tanggal tidak valid, duplikasi analisa, serta data harian tujuan di luar sumber memerlukan rekonsiliasi. Capaian dihitung Infinite, lampiran tidak disalin, dan waktu submit pertama tidak dibuat dari waktu impor. Pengajuan baru berstatus Submitted dan mengikuti approval QI.',
            'access' => 'Memerlukan login dan grant Sync Quality Improvement (developer/syncqi). Seluruh endpoint mengikuti izin modul dan scope group/organisasi sesi; eksekusi memerlukan preview serta CSRF yang valid.',
        ],
        [
            'id' => 'educations',
            'name' => 'Edukasi MRMIK',
            'module' => 'Educations',
            'description' => 'Materi manajemen rekam medik dan informasi kesehatan untuk petugas rumah sakit.',
            'route' => 'educations/mrmik',
            'steps' => ['Buka alamat /educations/mrmik secara langsung atau gunakan tombol Buka modul dari FAQ.', 'Pilih kelompok pada Daftar isi, lalu baca poin dan acuan MRMIK pada kartu topik. Gunakan Ke daftar isi untuk berpindah ke kelompok lain.'],
            'filters' => 'Daftar isi menautkan empat kelompok materi. Seluruh topik dapat dibaca tanpa memilih periode.',
            'question' => 'Di mana acuan untuk setiap topik?',
            'answer' => 'Acuan MRMIK, termasuk elemen penilaian bila tercantum dalam materi, tersedia di bagian bawah setiap kartu.',
            'access' => 'Halaman publik yang dapat dibuka tanpa login atau izin modul.',
        ],
        [
            'id' => 'farmasi',
            'name' => 'Obat dan pemakaian',
            'module' => 'Farmasi',
            'description' => 'Daftar obat aktif, harga, dan pemakaian bulanan.',
            'route' => 'farmasi/masterobat',
            'steps' => ['Buka Master Obat.', 'Gunakan Cari obat lalu tinjau harga dan total pemakaian tahun berjalan. Muat ulang halaman jika daftar gagal dimuat.'],
            'filters' => 'Pemakaian memakai tahun berjalan pada data aplikasi.',
            'question' => 'Mengapa pemakaian obat bernilai nol?',
            'answer' => 'Periksa pencatatan stok keluar aktif untuk tahun berjalan bersama pengelola farmasi.',
            'access' => 'Memerlukan login dan izin Master Obat.',
        ],
        [
            'id' => 'profile',
            'name' => 'Profil dan log aktivitas pribadi',
            'module' => 'Profile',
            'description' => 'Identitas akun, organisasi aktif, dan riwayat aktivitas pribadi dalam satu halaman.',
            'route' => 'profile/logsprofile',
            'steps' => ['Buka Profile → Logs. Header menampilkan identitas akun dan ringkasan aktivitas.', 'Tabel Aktivitas saya menampilkan aktivitas terakhir setiap tanggal dalam 30 hari terakhir, seperti tampilan sebelumnya pada Welcome.', 'Klik View Timeline pada tanggal yang ingin ditinjau. Timeline aktivitas di sebelah kanan menampilkan seluruh catatan hari tersebut; pada ponsel timeline berada di bawah tabel.', 'Klik Lihat detail pada catatan timeline untuk membaca rincian pencatatan. Status HTTP menjelaskan hasil permintaan, bukan persetujuan proses bisnis.'],
            'filters' => 'Tanggal dipilih melalui View Timeline pada tabel Aktivitas saya. Tanggal terbaru dengan aktivitas dipilih saat pertama dibuka. Log dibatasi group, organisasi, dan akun login dengan retensi 30 hari.',
            'question' => 'Mengapa aktivitas tidak lagi ada di Welcome?',
            'answer' => 'Tabel Aktivitas saya dan Timeline aktivitas telah dipindahkan utuh ke Profile → Logs. Halaman ini hanya menampilkan akun login dalam organisasi aktif, berbeda dari Developer User Log yang mencakup organisasi. Jika log gagal dimuat, halaman menampilkan pesan gagal; bukan dianggap tidak ada aktivitas.',
            'access' => 'Memerlukan login dan grant modul Profile Logs (profile/logsprofile). Pengelola mengatur grant melalui HR → Access. Header profil memuat tab dari katalog Profile yang dapat diakses akun.',
        ],
        [
            'id' => 'hr',
            'name' => 'Pengguna dan hak akses',
            'module' => 'Hr',
            'description' => 'Pengelolaan akun serta izin modul dalam organisasi.',
            'route' => 'hr/users',
            'steps' => ['Buka Users sesuai izin. Pilih pengguna yang ingin diedit, perbarui data pada formulir, lalu simpan.', 'Pengelola akses membuka Access dan memilih pengguna.', 'Sesuaikan modul yang diberikan lalu simpan perubahan.'],
            'filters' => 'Daftar pengguna dan pilihan modul pada organisasi. Pengguna tanpa foto tampil dengan avatar bawaan.',
            'question' => 'Mengapa penyimpanan akses ditolak setelah lama membuka halaman?',
            'answer' => 'Muat ulang detail pengguna untuk mengambil perubahan terbaru, lalu ulangi penyesuaian.',
            'access' => 'Users mengikuti izin modul. Access memerlukan status pengelola akses organisasi.',
        ],
        [
            'id' => 'ics',
            'name' => 'MDC dan aturan coding',
            'module' => 'Ics',
            'description' => 'Pemeliharaan master MDC, section, aturan, dan catatan coding.',
            'route' => 'ics/mastermdc',
            'steps' => ['Buka Master MDC.', 'Pilih data MDC atau section untuk melihat rincian.', 'Ubah aturan atau catatan sesuai kewenangan lalu simpan.'],
            'filters' => 'Pilihan master dan section sesuai halaman.',
            'question' => 'Bagaimana memastikan aturan coding yang digunakan?',
            'answer' => 'Tinjau sumber dokumen dan catatan aturan bersama penanggung jawab coding.',
            'access' => 'Memerlukan login dan izin Master MDC.',
        ],
        [
            'id' => 'claim-intelligence',
            'name' => 'Claim Intelligence',
            'module' => 'Klaim',
            'description' => 'Satu menu untuk melihat utilisasi, tarif, kelompok klinis, profil DPJP dan hasil verifikasi BAHV.',
            'route' => 'klaim/intelligence',
            'steps' => [
                'Buka Claim Intelligence melalui menu jika terdaftar atau melalui tautan pada panduan ini sesuai akses. Laporan & impor memuat halaman sumber dan tombol impor. Setiap laporan khusus memakai filter sendiri. Analisis tarif tersedia melalui menu Selisih Tarif di ur/tarif, dengan tab Positif dan Negatif. Halaman langsung menampilkan tab dan filter tanpa pageheader tambahan. Tabel per dokter memakai tab Rawat Jalan dan Rawat Inap agar hanya satu tabel tampil. Filter layanan memilih tab yang sesuai dan menonaktifkan layanan lainnya; pilih Semua layanan untuk berpindah tab. Pencarian dan pagination tetap tersedia per tabel. Pilih tahun pulang, bulan, serta layanan, lalu buka Daftar kasus untuk rincian episode. Positif berarti TOTAL_TARIF lebih besar dari TARIF_RS; negatif berarti lebih kecil. Rumus tidak berubah. Administrator perlu memberikan izin modul Selisih Tarif melalui HR Akses; modul tarif lama dan grant aksesnya sudah dihapus. Pengguna yang sebelumnya memiliki akses Tarif Positif atau Tarif Negatif telah diberikan akses Selisih Tarif dari cadangan, sesuai group dan organisasi asal, tanpa grant ganda. Akses pengguna tambahan diatur melalui HR Akses. Tautan lama diarahkan ke modul baru setelah pemeriksaan izin.',
                'Pilih tahun pulang, bulan dan layanan. Kartu membandingkan dengan periode kalender yang sama tahun sebelumnya. Pastikan cakupan impor kedua periode setara.',
                'Di DPJP pilih Bandingkan pada paling banyak dua nama. Perhatikan jumlah episode, LOS terisi dan kompleksitas kasus. Angka finansial tidak mengukur kualitas klinis.',
                'Di Explorer pilih sumber, dimensi, ukuran dan agregasi. Dimensi kedua membuka matriks. Untuk dua kategori selain bulan, coba Ruang 3D atau Jejaring untuk jumlah. Klik kelompok untuk menyaring, lalu lepas filter dengan tombol silang.',
                'CSV kelompok mengunduh maksimal 50 kelompok pada halaman analisis aktif. Favorit menyimpan satu konfigurasi visual di tab ini tanpa nama, filter kelompok atau hasil.',
            ],
            'filters' => 'Tanggal pulang tahun 2014 hingga sekarang, bulan dan layanan. Filter status hanya berlaku pada snapshot BAHV. Ringkasan dapat tersimpan hingga dua menit. Tekan Perbarui untuk membaca ulang sumber. Pagination Data E-Klaim memakai kelompok hingga 100 baris yang sudah dimuat selama dua menit. Ganti tab untuk memulai lagi dari filter global.',
            'question' => 'Mengapa jumlah pending per DPJP berbeda dari jumlah baris BAHV?',
            'answer' => 'Satu episode dapat muncul beberapa kali di BAHV. Analisis terkait menghitung sekali setiap kunci episode unik dengan SEP terisi, tanggal pulang dan jenis layanan yang sama. Pembaginya semua kunci episode unik yang memenuhi filter, termasuk yang tanpa padanan. Nominal tetap mencakup baris pending berulang. Tidak layak dan dispute dipisahkan. Tanda pisah pada dispute berarti status DISPUTE eksplisit tidak ditemukan.',
            'access' => 'Akses mengikuti halaman sumber. Ringkasan memakai Dashboard UR, Data e-Klaim atau Pending sesuai kode organisasi. Profil DPJP memerlukan Data e-Klaim. Analisis lintas sumber juga memerlukan Pending.',
        ],
        [
            'id' => 'klaim',
            'name' => 'Analisis klaim',
            'module' => 'Klaim',
            'description' => 'Buka menu Klaim BPJS sesuai akses untuk melihat snapshot pending, kasus berulang, dan prosedur Slitlamp.',
            'route' => 'klaim/pending',
            'steps' => ['Pilih periode dan filter layanan atau status pada Pending.', 'Buka rincian kasus untuk meninjau informasi sumber.', 'Gunakan halaman Berulang atau Slitlamp untuk penelusuran terkait.', 'Setelah impor BAHV selesai, periksa jumlah baris berhasil dan gagal.'],
            'filters' => 'Tahun, bulan, layanan, dan status pada Pending.',
            'question' => 'Apakah angka pengajuan menunjukkan pembayaran?',
            'answer' => 'Angka mengikuti snapshot data pengajuan yang diimpor. Konfirmasikan status pembayaran melalui sumber yang berwenang.',
            'access' => 'Memerlukan izin halaman Klaim. Impor BAHV tersedia sesuai akses.',
        ],
        [
            'id' => 'nti',
            'name' => 'Monitoring lingkungan',
            'module' => 'Nti',
            'description' => 'Pembacaan kelompok sensor internal, eksternal, dan digital.',
            'route' => 'nti/nti',
            'steps' => ['Buka halaman monitoring.', 'Tinjau kelompok sensor serta waktu pembacaan terakhir.', 'Jika pembacaan gagal, periksa koneksi perangkat bersama pengelola.'],
            'filters' => 'Kelompok sensor dan pembaruan berkala pada halaman aktif.',
            'question' => 'Mengapa sebagian sensor kosong?',
            'answer' => 'Satu kelompok sensor dapat gagal dibaca sementara kelompok lain tetap tersedia. Periksa konektivitas perangkat.',
            'access' => 'Halaman monitoring dan endpoint baca tertentu tersedia publik.',
        ],
        [
            'id' => 'organization',
            'name' => 'Unit dan persetujuan',
            'module' => 'Organization',
            'description' => 'Master unit, persetujuan indikator, serta batas waktu input.',
            'route' => 'organization/department',
            'steps' => ['Di Department, buka Actions → Tambah anggota pada departemen aktif. Pilih pengguna aktif dari organisasi yang sama lalu simpan. Pengguna muncul sebagai anggota tambahan dan tetap memiliki departemen utama di HR.', 'Tinjau pengajuan indikator pada halaman persetujuan.', 'Atur tenggat atau perpanjangan input melalui Setting sesuai kewenangan.'],
            'filters' => 'Persetujuan Indikator memakai Periode pada toolbar dan filter Semua, Submitted, Approve, Decline. Indikator yang sudah disetujui dapat ditolak melalui Actions → Decline. Pilihan unit dan pengaturan periode input mengikuti halaman. Foto yang tidak tersedia memakai avatar bawaan.',
            'question' => 'Mengapa input indikator sudah tertutup?',
            'answer' => 'Periksa batas waktu dan perpanjangan yang diberikan organisasi.',
            'access' => 'Memerlukan izin halaman terkait dalam organisasi.',
        ],
        [
            'id' => 'pe',
            'name' => 'Pengalaman dan luaran pasien',
            'module' => 'Pe',
            'description' => 'Survei SKM, PREM, PROM, dashboard, dan laporan. Pada tambah/edit instrumen PROM, pilih minimal satu layanan. Pasien memilih dari layanan yang diaktifkan; satu layanan terpilih otomatis.',
            'route' => 'pe/dashboard',
            'steps' => ['Dengan izin Master Kuesioner, pilih instrumen PREM dan buka Edit instrumen. Di Gabungkan dengan SKM, centang SKM IGD, Rawat Jalan (RJ), atau Rawat Inap (RI), lalu simpan. Awalnya ketiga layanan tertaut ke PREM_RS. Untuk memindahkan tautan, lepaskan dari instrumen lama lalu centang pada instrumen tujuan. Layanan tanpa tautan selesai setelah SKM. Pengaturan ini tidak memakai filter atau periode.', 'Buka formulir survei yang sesuai dan lengkapi jawaban. Pada bagian terakhir SKM, tekan Simpan dan lanjutkan tanpa tahap Periksa jawaban Anda. Sistem menyimpan SKM lalu langsung menampilkan PREM yang terhubung; lanjutkan sampai PREM berhasil dikirim. Layanan tanpa tautan PREM selesai setelah SKM. Sidebar progres menampilkan domain SKM dan seluruh domain PREM terhubung sesuai urutan instrumen, dengan nomor bagian berkelanjutan. Domain PREM mulai dapat diisi setelah SKM tersimpan. Progres pengisian menghitung seluruh pertanyaan SKM dan PREM terhubung, dan mempertahankan jumlah SKM terisi saat masuk PREM. Pada pemeriksaan akhir PREM, data responden, jawaban serta saran SKM yang tersimpan ditampilkan bersama jawaban PREM. SKM ditampilkan sebagai ringkasan tersimpan; bagian PREM masih dapat disunting. Pengisian dinyatakan selesai setelah kedua bagian tersimpan. PREM mandiri dan PROM tetap menampilkan pemeriksaan jawaban masing-masing. Di akhir formulir PREM, isi Yang paling membuat puas dan Yang perlu kami perbaiki bila ada masukan. Dashboard PREM menampilkan word cloud terpisah untuk kedua isian sesuai periode dan layanan. Word cloud menghitung kata dari kolom jawaban masing-masing. Kata umum diabaikan dan kata berulang dalam satu jawaban dihitung sekali. Isi nomor rekam medis pasien dan pilih lantai 3 sampai 11 sebelum melanjutkan ke kuesioner PROM PRE atau POST. Pada Master Kuesioner, pilih Jenis pelayanan SKM IGD, Rawat Inap, atau Rawat Jalan pada instrumen. Formulir SKM memakai layanan master secara otomatis. Pada tahap Data Responden SKM IGD, Rawat Jalan (RJ), dan Rawat Inap (RI), nama responden wajib diisi, maksimal 200 karakter, sebelum melanjutkan ke kuesioner. Nama kosong atau hanya spasi akan ditolak. Kolom No. HP di bagian Data Responden boleh dikosongkan. Untuk SKM Rawat Inap, pilih kelas perawatan dan lantai 3 sampai 11 sebelum melanjutkan.', 'Dengan izin Dashboard PE, gunakan navigasi SKM, PREM, atau PROM. Buka pe/dashboard lalu pilih tab SKM, PREM, atau PROM. Pergantian tab mempertahankan periode. Filter layanan tersedia pada PREM dan PROM; reset mempertahankan tab aktif. Laporan tahunan PDF tersedia melalui pe/dashboard/annualreport. Halaman dashboard PREM dan PROM yang terpisah sudah dihapus. Entri modul lama yang ditemukan beserta grant aksesnya sudah dibersihkan; akses menggunakan izin Dashboard PE. Dashboard SKM merangkum semua pelayanan dan instrumen. Ubah tanggal untuk langsung memperbarui periode. Dashboard PREM dan PROM merangkum seluruh instrumen di tiga kategori layanan. Perubahan tanggal langsung memperbarui periode. Pilih IGD, Rawat Jalan (RJ), atau Rawat Inap (RI) untuk melihat rincian masing-masing layanan. Lihat Lantai pelayanan Rawat Inap untuk rerata skor per lantai dari tertinggi ke terendah beserta jumlah respons. SKM memakai skala 1–4 dan PREM skala 1–5. PREM mengambil lantai dari SKM aktif yang tertaut. Di Dashboard PROM, lihat batang Kelengkapan PROM per lantai yang diurutkan dari pasangan lengkap terbanyak. Jumlah PRE, POST, dan pengisian tanpa pasangan ditampilkan di bawah setiap batang. Pasangan lengkap dihitung menurut lantai PRE. Periksa kolom Lantai dan Tahap pada tabel eksklusi untuk menelusuri pengisian. Respons lama tanpa lantai masuk Belum tercatat. Laporan tahunan PDF tetap merangkum PREM dan PROM. Tren nilai bulanan PROM hanya menghitung pasangan valid; bulan tanpa nilai ditampilkan kosong. Perubahan PROM memerlukan pasangan PRE dan POST dengan nomor rekam medis, instrumen, dan layanan yang sama. Periksa bagian Eksklusi analisis perubahan PROM. Dashboard menampilkan MR, nilai PRE/POST, dan alasan per pengisian; laporan tahunan menampilkan ringkasannya. Penilaian domain PREM memakai progress bar di sebelah kiri distribusi PREM. Tabel domain PROM menampilkan semua instrumen sesuai periode dan layanan. Kolom Perubahan menunjukkan rerata selisih POST–PRE pasangan valid.'],
            'filters' => 'Rentang tanggal, layanan, dan instrumen sesuai laporan.',
            'question' => 'Mengapa PREM terkait belum masuk laporan SKM?',
            'answer' => 'Periksa keterkaitan dengan SKM dan tanggal pengisian pada periode laporan.',
            'access' => 'Formulir tertentu tersedia publik. Master dan dashboard memerlukan izin.',
        ],
        [
            'id' => 'qi',
            'name' => 'Indikator mutu',
            'module' => 'Qi',
            'description' => 'Indikator unit, periode, capaian, Fishbone, PDSA, dan laporan.',
            'route' => 'qi/summary',
            'steps' => ['Pada Master Indikator, gunakan filter status Semua, Aktif, atau Nonaktif dengan tombol teal seperti Navigasi ringkasan. Pilihan langsung menyaring tabel, dapat digunakan bersama pencarian kode/nama/jenis, dan bertahan saat daftar diperbarui. Keterangan filter menampilkan jumlah hasil. Tabel menampilkan definisi pengukuran, informasi pembaruan, dan kolom Status: Aktif memakai badge teal soft, Nonaktif memakai badge merah soft. Halaman pengelolaan master menampilkan kedua status; indikator nonaktif tetap dikecualikan dari halaman operasional QI. Pilih Detail, lalu gunakan tab Profil, Klasifikasi, Definisi, Pengukuran, dan Cakupan untuk membaca rincian indikator. Pilih Tambah indikator untuk melengkapi form definisi, dimensi mutu, cakupan, serta klasifikasi pelaporan. Gunakan Actions untuk edit atau mengubah status, dan Perbarui untuk memuat ulang daftar.', 'Master indikator nonaktif tidak ditampilkan pada pilihan indikator, Indikator Unit, Summary, grafik, analisis terkait, dan laporan. Halaman pengelolaan Master Indikator menampilkan master aktif dan nonaktif beserta badge Status. Data penilaian tetap disimpan; PDF tersimpan dibuat ulang jika status master berubah. Siapkan periode pelaporan.', 'Kolom target menampilkan ≤ untuk arah lebih rendah dan ≥ untuk arah lebih tinggi sesuai master indikator. Jika operator belum diisi, kolom Target menampilkan badge Operator target belum ditentukan; operator yang belum didukung diberi keterangan tersendiri. Pada daftar/detail Indikator Unit, Summary, perbandingan, dan laporan, status capaian mengikuti operator master; operator kosong atau belum didukung diinformasikan dan tidak dianggap tercapai. Pada tabel Indikator Unit, warna capaian mengikuti operator tersebut termasuk target nol: 0,82% terhadap ≤ 0% berwarna merah. Pada Indikator Unit, pilih Periode di toolbar untuk menyaring daftar otomatis. Pilihan periode bersumber dari master periode aktif dalam organisasi dan tetap tersedia saat daftar indikator kosong. Tahun berjalan dipilih otomatis jika tersedia, atau periode terbaru. Pengelola unit dapat melihat indikator unit kelolaannya. PIC dapat melihat indikator yang ditugaskan kepadanya bila departemen akun sama dengan departemen indikator, dalam group/organisasi yang sama. PIC tersebut memiliki hak pengelolaan pada indikator yang ditugaskan, termasuk input/submit penilaian dan perubahan PIC sesuai status periode/persetujuan. Tenggat input dan izin khusus organisasi tetap berlaku. PIC tidak dapat memindahkan indikator ke departemen lain yang tidak dikelolanya. Pengajuan indikator baru tetap melalui pengelola unit. Pada tabel Indikator Unit, lihat kolom Frekuensi pelaporan untuk mengetahui jadwal pengisian. Klik Definisi indikator untuk membuka atau menutup penjelasan pada baris terkait. Definisi tertutup saat daftar dimuat. Ajukan indikator unit, tetapkan PIC, lalu isi penilaian sesuai frekuensi master. Harian diisi per tanggal melalui tab Januari–Desember bergaris bawah teal seperti REST API Collection. Pilih tab bulan untuk mencari tanggal pengisian, Bulanan per bulan, Triwulanan per tiga bulan, Semester per enam bulan, dan Tahunan satu kali. Grafik tren mengikuti frekuensi pelaporan. Pada Harian, pilih tab bulan untuk melihat capaian setiap tanggal. Periode yang belum dinilai tampil sebagai jeda. Tabel selain Harian menampilkan seluruh periode sekaligus tanpa batas 10 baris. Saat memuat atau menyimpan, tunggu modal progres selesai. Jika penyimpanan gagal, periksa pesan yang ditampilkan dan coba kembali. Input mengikuti tenggat organisasi. Rekap harian menjumlahkan numerator dan denominator per bulan. Bulan dengan data bulanan lama memerlukan rekonsiliasi sebelum input harian.', 'Pilih periode pada Summary untuk meninjau capaian, keterlambatan, agregat, dan rincian departemen. Kolom Kepatuhan menampilkan persentase dan progress bar: di bawah 50% merah, 50% sampai kurang dari 90% kuning, dan mulai 90% teal. Tabel Kepatuhan ketepatan waktu unit memakai waktu submit pertama dengan toleransi H+1 khusus Harian. Input tanggal kemarin pada hari ini masih tepat waktu. Frekuensi lainnya mengikuti batas penginputan organisasi. Periode yang belum diisi sesudah batas waktu langsung dihitung terlambat. Data tanpa waktu submit pertama dikecualikan dari persentase kepatuhan. Periode terisi mengikuti frekuensi master: tanggal untuk Harian, 12 bulan, 4 triwulan, 2 semester, atau 1 tahun. Tren mengelompokkan tanggal harian pada bulannya dan periode lain pada bulan akhir pelaporannya. Kartu jenis indikator menampilkan persentase ketercapaian dan progress bar teal, dengan jumlah indikator serta jumlah yang sudah dinilai di bagian bawah. Kartu ringkasan, grafik, dan tabel memakai padding sejajar yang menyesuaikan layar. Ringkasan dan grafik memakai tipografi Poppins bersama. Grafik tren tampil penuh dengan dua seri departemen dan nasional. Arahkan penunjuk ke bulan untuk melihat persentasenya. Peringkat dimensi mutu dan enam departemen teratas menampilkan batang serta persentase ketercapaian target. Pada card Navigasi ringkasan, pilihan aktif ditandai teal seperti filter PE Master Kuesioner. Gunakan tombol untuk menuju jenis indikator, analisis, keterlambatan, agregat, atau detail. Pada card informasi Agregat indikator, pilih jenis pada tombol filter yang mengikuti seluruh master jenis indikator aktif untuk menampilkan tabel terkait. Kolom Jumlah departemen adalah jumlah UUID departemen unik, bukan ID departemen. Klik Lihat departemen untuk nama unit dan rincian kontribusinya. Pilihan filter aktif memakai latar teal dan teks putih. Status di bawah tombol menunjukkan pilihan aktif. Gunakan pencarian pada tabel Detail indikator per departemen untuk mencari indikator atau departemen. Pada Summary dan Summary Departemen, jumlah penilaian tersedia di Periode terisi. Progress berwarna merah soft jika capaian belum memenuhi target dan teal jika terpenuhi, sesuai arah target. Klik Compare untuk membuka modal grafik perbandingan capaian indikator pada departemen yang sama di seluruh periode pelaporan aktif dan selesai. Pada rincian kontribusi unit, gunakan Cari departemen untuk menyaring baris departemen. Tabel keterlambatan, agregat, dan detail departemen menampilkan 10 baris per halaman. Klik jumlah pada kolom Periode belum diisi untuk membuka modal rincian tanggal atau periode yang terlambat. Tanggal harian dikelompokkan per bulan dengan jumlah keterlambatan pada setiap kartu. Header keterlambatan menampilkan jumlah indikator/departemen pada periode terpilih dan mengecualikan izin khusus yang masih berlaku. Muat ulang halaman jika pemuatan gagal.', 'Tindak lanjuti analisis melalui Fishbone atau PDSA.', 'Buat laporan berdasarkan periode yang dipilih.'],
            'filters' => 'Tahun, periode, indikator, dan unit sesuai halaman. Summary Departemen di qi/summarydept menampilkan indikator aktif yang disetujui pada unit terpilih. Pilih Periode dan Departemen pada toolbar. Pilihan unit mengikuti departemen utama, keanggotaan tambahan, dan penugasan kepala departemen akun pengguna. Tren menampilkan seri setiap indikator unit, peringkat disusun per indikator dengan enam baris per halaman dan navigasi halaman teal, dan Status pengisian penilaian indikator menampilkan seluruh periode pada unit terpilih. Klik badge status belum diisi untuk membuka seluruh periode. Kotak tanggal memakai checklist teal jika sudah diisi, merah soft jika belum diisi, dan kuning soft jika belum waktu pengisian. Legenda menjelaskan warna; arahkan penunjuk ke tanggal untuk status lengkap. Hitungan badge mengecualikan periode mendatang. Agregat menampilkan seluruh unit dalam organisasi untuk perbandingan. Gunakan filter Semua, Tercapai, atau Tidak tercapai pada tabel detail; indikator tanpa capaian tersedia pada Semua. Memerlukan grant Summary Departemen. Akun tanpa departemen aktif menampilkan data kosong. Kolom target menampilkan ≤ untuk arah lebih rendah dan ≥ untuk arah lebih tinggi sesuai master indikator. Jika operator belum diisi, kolom Target menampilkan badge Operator target belum ditentukan; operator yang belum didukung diberi keterangan tersendiri. Pada daftar/detail Indikator Unit, Summary, perbandingan, dan laporan, status capaian mengikuti operator master; operator kosong atau belum didukung diinformasikan dan tidak dianggap tercapai. Pada tabel Indikator Unit, warna capaian mengikuti operator tersebut termasuk target nol: 0,82% terhadap ≤ 0% berwarna merah. Pada Indikator Unit, pilih Periode di toolbar dan Departemen pada kartu filter. Pilihan Semua departemen mencakup unit yang dapat diakses akun sebagai kepala unit, PIC, atau anggota tambahan aktif. Anggota tambahan aktif dapat melihat dan mengisi penilaian unit selama jadwal pengisian terbuka. Tambah indikator tersedia bagi kepala departemen dan anggota departemen utama maupun tambahan yang aktif, hanya pada departemen dalam group/organisasi yang sama. Pengelolaan pengajuan existing dan PIC tetap mengikuti penugasan kepala unit/PIC. Grafik tren capaian detail memakai skala otomatis sesuai rentang nilai yang tersedia. Data penilaian lama tetap disimpan. Sumber capaian pada Indikator Unit, Summary, Summary Departemen, dan laporan mengikuti frekuensi pelaporan master: Harian dari penilaian harian dan Bulanan dari penilaian bulanan. Tanpa data harian, capaian indikator Harian tetap kosong meskipun rekap bulanan lama tersedia. Pada detail penilaian, status mengikuti operator master termasuk target nol: capaian 0% memenuhi ≤ 0%, sedangkan 0,82% tidak memenuhi. Filter status menyediakan Semua, Pending, Approve, dan Decline dengan Approve sebagai pilihan awal. Achievement dan jumlah Indicator menghitung indikator Approve pada periode serta departemen terpilih.',
            'question' => 'Mengapa PIC tidak dapat mengisi nilai?',
            'answer' => 'Periksa penugasan PIC, keterkaitan unit, status indikator, serta tenggat input. Summary dan laporan hanya menghitung pengajuan aktif yang sudah Approve dengan master indikator aktif. Submitted, Decline, dan pengajuan nonaktif dikeluarkan dari ringkasan serta detail.',
            'access' => 'Memerlukan izin modul. Data dan tindakan mengikuti organisasi serta unit atau PIC.',
        ],
        [
            'id' => 'restapi',
            'name' => 'Workspace integrasi',
            'module' => 'RestAPI',
            'description' => 'Collections, Environment, dan evaluasi ClaimGuard.',
            'route' => 'restapi/collection',
            'steps' => ['Pilih Environment yang sesuai sebelum menggunakan Collections.', 'Tinjau metode, tujuan, dan isi request sebelum mengirim.', 'Baca status serta hasil respons untuk menilai langkah berikutnya.'],
            'filters' => 'Environment dan collection yang dipilih.',
            'question' => 'Apa yang diperiksa ketika pengiriman gagal?',
            'answer' => 'Periksa environment, kelengkapan request, dan status respons bersama pengelola integrasi.',
            'access' => 'Workspace memerlukan login dan izin terkait. Pengaturan integrasi dikelola petugas berwenang.',
        ],
        [
            'id' => 'risk',
            'name' => 'Manajemen risiko',
            'module' => 'Risk',
            'description' => 'Register, matriks, peta, monitoring risiko, dan ekspor.',
            'route' => 'risk/register',
            'steps' => ['Pilih tahun dan unit untuk meninjau register.', 'Catat risiko beserta kemungkinan dan dampak sesuai pilihan yang tersedia.', 'Isi monitoring triwulan dan tinjau tren atau peta.', 'Gunakan ekspor CSV untuk pemantauan sesuai cakupan.'],
            'filters' => 'Tahun, unit, dan triwulan pada pemantauan.',
            'question' => 'Mengapa skor berbeda dari perkalian sederhana?',
            'answer' => 'Skor mengikuti matriks penilaian yang digunakan aplikasi. Tinjau matriks bersama penanggung jawab risiko.',
            'access' => 'Memerlukan izin modul dan cakupan unit yang sesuai.',
        ],
        [
            'id' => 'satusehat',
            'name' => 'Integrasi SATUSEHAT',
            'module' => 'Satusehat',
            'description' => 'Patient, Organization, Location, Encounter, dan workspace kelahiran.',
            'route' => 'satusehat/encounter',
            'steps' => ['Pastikan Environment yang dipilih sesuai tujuan integrasi.', 'Siapkan master pasien, organisasi, dan lokasi sesuai fitur. Pada Location, pilih Environment di toolbar; Sync mengambil lokasi organisasi utama dan suborganisasi dari master. Daftar mengikuti hierarki induk lokasi. Gunakan Tambah Location atau Actions → Update untuk mengisi status, tipe fisik, managing organization, induk lokasi opsional, kontak, alamat, dan koordinat. Pada Tambah dan Update Location, kontak/alamat otomatis memakai default RSUD Pasar Minggu, menggantikan nilai tersimpan yang berbeda di form; tetap dapat diedit sebelum menyimpan. Pengiriman POST/PUT menampilkan tab Request body dan Response body JSON bernomor baris; bila gagal, form dapat diperbaiki setelah modal hasil ditutup. Pada Organization, pilih Environment di toolbar untuk memuat hierarki master. Sync mengambil suborganisasi hingga tingkat terdalam. Pada Actions, pilih Update untuk mengubah nama, kode, status aktif, jenis, induk, kontak, dan alamat; Simpan ke SATUSEHAT mengirim PUT lalu menyimpan hasil ke master lokal. Setiap pengiriman Tambah/Update membuka modal Response SATUSEHAT dengan tab Request body dan Response body JSON bernomor baris serta status HTTP, termasuk saat ditolak. Jika gagal, menutup modal hasil mengembalikan form untuk diperbaiki. Induk tidak boleh menunjuk ke diri sendiri atau turunannya. Kontak dan alamat yang kosong otomatis terisi default RSUD Pasar Minggu, termasuk kode administratif yang dikonfigurasi; periksa dan sesuaikan sebelum menyimpan. Nilai yang sudah tersimpan tetap dipakai. Pada Add New Born, nomor KK wajib 16 digit dan otomatis diambil dari master ibu jika tersedia; lengkapi nomor sebenarnya jika kosong. Form dummy Sandbox mengisi KK uji otomatis. Nomor KK dikirim ke SATUSEHAT dan tampil pada daftar pasien. Pilih Environment di toolbar. Pada Actions daftar pasien, pilih GET Search NIK mother untuk mencari bayi memakai NIK ibu dan tanggal lahir. Aksi ini tersedia bagi pasien yang memiliki NIK ibu. Modal Response SATUSEHAT menampilkan status HTTP dan JSON bernomor baris.', 'Pada Episode Of Care, pilih Environment di toolbar lalu klik Tambah episode. Pilih pasien dari dropdown master dalam form modal. Daftar episode organisasi otomatis disinkronkan dan disimpan lokal saat Environment dipilih. Saat sinkronisasi gagal, data lokal tetap ditampilkan dengan peringatan; pasien dalam modal digunakan untuk membuat episode. Untuk membuat episode, nomor EOC dibuat acak otomatis. Pilih Neonate atau ANC dan waktu mulai, lalu Simpan ke SATUSEHAT. Periksa hasil pada modal Response SATUSEHAT yang menampilkan status HTTP dan JSON dengan nomor baris. Jika koneksi terputus, cari episode sebelum mengirim ulang.', 'Pada Encounter, pilih pasien untuk mencari EpisodeOfCare berstatus aktif tanpa pembatasan jenis (termasuk ANC dan Neonate) pada modal. Pilih satu episode untuk menampilkan ID episode di Tambah Encounter. Modal menampilkan ID, status, jenis, serta periode episode pada environment terpilih. Simpan draft lalu tinjau sebelum mengirim. Daftar kunjungan menampilkan tanggal dan waktu kedatangan dalam WIB serta kolom EOC berisi ID EpisodeOfCare terpilih. ID Encounter dan EOC ditampilkan lengkap dalam label yang membungkus mengikuti lebar kolom. Aksi Masuk ruang rawat inap tersedia hanya pada kunjungan Inpatient. Modal memakai episode aktif yang telah dipilih; buka Pilih/ganti episode aktif jika ingin menggantinya. Episode diverifikasi sebelum pengiriman. Saat pindah ruang, lokasi lama diakhiri pada waktu mulai lokasi baru.', 'Pada Actions, pilih Cek Encounter untuk mengambil response terbaru dari SATUSEHAT dan membacanya sebagai JSON bernomor baris. Periksa hasil bridging dan gunakan rekonsiliasi bila status perlu dipastikan.'],
            'filters' => 'Environment, pencarian master, dan transaksi sesuai halaman.',
            'question' => 'Apa yang dilakukan saat hasil pengiriman belum pasti?',
            'answer' => 'Periksa detail transaksi dan hasil bridging. Pastikan status resource melalui pencarian atau rekonsiliasi sebelum mengulangi tindakan.',
            'access' => 'Memerlukan login dan izin halaman terkait dalam organisasi.',
        ],
        [
            'id' => 'ur-dataeklaim',
            'name' => 'Data E-Klaim dan perbandingan tarif',
            'module' => 'Ur',
            'description' => 'Lihat episode E-Klaim beserta selisih INA-CBG dan iDRG terhadap Tarif RS, lalu simpan hasil perbandingan data lama melalui Sync.',
            'route' => 'ur/dataeklaim',
            'steps' => ['Buka UR → Data E-Klaim, pilih Discharge Years pada toolbar, lalu bulan pulang dan jenis layanan pada filter.', 'Baca Selisih INA-CBG = INA-CBG − Tarif RS dan Selisih iDRG = iDRG − Tarif RS. Flag Sama berarti selisih nol, Lebih tinggi berarti tarif tersebut di atas Tarif RS, dan Lebih rendah berarti di bawah Tarif RS. Nilai nol tetap dibandingkan; jika salah satu tarif kosong, selisih tampil — dan flag Belum tersedia.', 'Tekan Sync pada toolbar untuk menghitung dan menyimpan empat kolom hasil perbandingan pada data lama rumah sakit akun. Sync mencakup seluruh baris sesuai tahun, bulan pulang, dan layanan aktif, termasuk baris di luar pencarian atau halaman tabel. Modal Sync menampilkan satu progress bar, tanggal batch aktif, jumlah baris diproses/total, persentase, dan jumlah diperbarui berdasarkan batch tanggal pulang yang selesai di server. Tekan Tutup setelah selesai. Jika terhenti, batch sebelumnya tetap tersimpan; Sync dapat diulang. Sync berulang hanya memperbarui hasil yang berbeda.', 'Impor TXT berikutnya otomatis menghitung hasil perbandingan saat menyimpan baris setelah kolom penyimpanan tersedia. Tarif sumber tetap mengikuti berkas impor. Jika muncul pesan kolom belum tersedia, hubungi administrator untuk menjalankan migrasi perbandingan tarif.'],
            'filters' => 'Tahun dan bulan berdasarkan tanggal pulang, serta rawat inap/rawat jalan. Pencarian hanya membatasi tabel; tidak membatasi cakupan Sync.',
            'question' => 'Apakah Sync memperbarui tarif dari aplikasi e-Klaim?',
            'answer' => 'Sync menghitung dan menyimpan selisih serta flag dari tarif yang sudah tersimpan di Infinite. Untuk memperbarui tarif sumber, impor kembali TXT E-Klaim yang sesuai. Jika waktu tunggu Sync berakhir, muat ulang untuk memeriksa hasil sebelum mencoba lagi.',
            'access' => 'Memerlukan login, izin Data E-Klaim, dan kode rumah sakit pada sesi. Sync hanya mencakup rumah sakit sesi dan memerlukan token keamanan yang valid. Impor mengikuti izin package UR dan kode RS dalam berkas harus sesuai rumah sakit akun.',
        ],
        [
            'id' => 'ur',
            'name' => 'Analisis e-Klaim',
            'module' => 'Ur',
            'description' => 'Buka menu UR sesuai katalog organisasi untuk dashboard, review episode, audit coding/medik, biaya, LOS, dan case mix. Dashboard langsung menampilkan filter dan grafik. Ringkasan tersimpan hingga dua menit. Tekan Perbarui untuk membaca ulang sumber.',
            'route' => 'ur/dashboard',
            'steps' => ['Impor data e-Klaim sesuai format lalu periksa jumlah baris berhasil dan gagal.', 'Pilih tahun dan cakupan analisis. Saat memuat data, tunggu hingga animasi layar penuh tertutup. Jika gagal, pilih Perbarui untuk mencoba lagi.', 'Tinjau ringkasan lalu buka rincian episode atau hasil audit.', 'Gunakan temuan sebagai bahan peninjauan oleh petugas berwenang.'],
            'filters' => 'Tahun dan filter analisis sesuai halaman, dengan cakupan rumah sakit akun.',
            'question' => 'Mengapa angka antarhalaman berbeda?',
            'answer' => 'Periksa periode, filter, kelengkapan impor, dan kriteria episode masing-masing analisis.',
            'access' => 'Memerlukan izin halaman UR. Impor mengikuti akses package UR.',
        ],
        ];
    }
}

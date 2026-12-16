<?php

return [
    [
        'id' => 'pencatatan',
        'title' => 'Identitas dan pencatatan',
        'topics' => [
            1 => [
                'title' => 'Satu Pasien, Satu Nomor Rekam Medik',
                'description' => 'Identitas yang tepat membantu menjaga kesinambungan riwayat pelayanan pasien.',
                'points' => [
                    'Tunjukkan identitas resmi' => 'Pasien menyerahkan identitas resmi untuk diperiksa saat pendaftaran.',
                    'Periksa data yang sudah ada' => 'Jika pasien sudah terdaftar, gunakan nomor rekam medik yang tersedia. Jika belum, buat nomor baru sesuai prosedur.',
                    'Verifikasi data ganda' => 'Jika ditemukan dugaan duplikasi, petugas memeriksa ulang identitas. Setelah dipastikan milik pasien yang sama, data digabungkan ke identitas awal sesuai prosedur.',
                ],
                'reference' => 'Acuan MRMIK 6 EP a.',
            ],
            2 => [
                'title' => 'Apa Saja Isi Rekam Medik?',
                'description' => 'Rekam medik menggambarkan kondisi pasien, pelayanan yang diberikan, dan rencana selanjutnya.',
                'points' => [
                    'Identitas dan kondisi pasien' => 'Catat identitas, keluhan, riwayat kesehatan, serta hasil pemeriksaan yang relevan.',
                    'Pelayanan yang diberikan' => 'Dokumentasikan diagnosis, tindakan, terapi, dan hasil pemeriksaan penunjang sesuai pelayanan.',
                    'Rencana tindak lanjut' => 'Catat perkembangan kondisi, edukasi, dan rencana pelayanan berikutnya sesuai kebutuhan pasien.',
                ],
                'reference' => 'Acuan MRMIK 6–7.',
            ],
            3 => [
                'title' => 'Setiap Catatan Punya Penanggung Jawab',
                'description' => 'Setiap catatan harus dapat ditelusuri siapa pengisinya serta kapan dibuat.',
                'points' => [
                    'Siapa yang mengisi?' => 'Identitas pemberi asuhan tercantum dengan jelas pada catatan.',
                    'Tanggal berapa?' => 'Tanggal pencatatan dapat diidentifikasi.',
                    'Pukul berapa?' => 'Waktu pencatatan dapat ditelusuri untuk memahami urutan pelayanan.',
                ],
                'reference' => 'Acuan MRMIK 8 EP a–b.',
            ],
            4 => [
                'title' => 'Kalau Catatan Perlu Dikoreksi',
                'description' => 'Koreksi dilakukan sesuai prosedur agar perubahan catatan dapat ditelusuri.',
                'points' => [
                    'Temukan kekeliruan' => 'Periksa bagian catatan yang perlu diperbaiki.',
                    'Lakukan koreksi' => 'Petugas berwenang memperbaiki catatan sesuai prosedur rekam medik elektronik atau kertas.',
                    'Telusuri perubahan' => 'Pastikan catatan awal dan hasil koreksi dapat dikenali sesuai mekanisme yang ditetapkan.',
                ],
                'reference' => 'Acuan MRMIK 8 EP c–d.',
            ],
            5 => [
                'title' => 'Satu Bahasa dalam Rekam Medik',
                'description' => 'Kode, singkatan, dan simbol yang seragam membantu petugas memahami informasi pelayanan.',
                'points' => [
                    'Kode diagnosis' => 'Gunakan kode diagnosis sesuai acuan yang ditetapkan.',
                    'Kode prosedur' => 'Gunakan kode tindakan dan prosedur sesuai dokumentasi pelayanan.',
                    'Singkatan dan simbol' => 'Gunakan daftar yang disahkan rumah sakit dan evaluasi penggunaannya secara berkala.',
                ],
                'reference' => 'Acuan MRMIK 9.',
            ],
        ],
    ],
    [
        'id' => 'keamanan',
        'title' => 'Akses dan perlindungan informasi',
        'topics' => [
            6 => [
                'title' => 'Siapa Boleh Membuka Rekam Medik?',
                'description' => 'Hak akses mengikuti peran, tugas, dan kewenangan petugas.',
                'points' => [
                    'Melihat informasi' => 'Petugas berwenang membuka informasi sesuai kebutuhan tugasnya.',
                    'Mengisi catatan' => 'Pengisian dilakukan oleh petugas yang memiliki kewenangan sesuai tanggung jawabnya.',
                    'Menjaga akun' => 'Gunakan akun sendiri, jaga kata sandi, dan akhiri akses setelah selesai digunakan.',
                ],
                'reference' => 'Acuan MRMIK 2.1 dan 10.',
            ],
            7 => [
                'title' => 'Bagaimana Informasi Rekam Medik Dilepas?',
                'description' => 'Pelepasan informasi dilakukan melalui pemeriksaan kewenangan dan otorisasi sesuai prosedur.',
                'points' => [
                    'Ajukan permintaan' => 'Pemohon menyampaikan permintaan beserta dokumen pendukung yang diperlukan.',
                    'Verifikasi kewenangan' => 'Petugas memeriksa identitas, dasar permintaan, dan persetujuan atau otorisasi yang diperlukan.',
                    'Serahkan dan dokumentasikan' => 'Informasi diberikan kepada pihak yang berhak, dengan cakupan sesuai otorisasi dan bukti penyerahan.',
                ],
                'reference' => 'Acuan MRMIK 10 EP b.',
            ],
            8 => [
                'title' => 'Bagaimana Kerahasiaan Pasien Dijaga?',
                'description' => 'Informasi pasien digunakan secara bertanggung jawab sepanjang proses pelayanan.',
                'points' => [
                    'Jaga kerahasiaan' => 'Gunakan informasi sesuai kewenangan dan kebutuhan tugas.',
                    'Pantau kepatuhan' => 'Tinjau penerapan prosedur kerahasiaan, keamanan, dan integritas data.',
                    'Tindak lanjuti pelanggaran' => 'Laporkan dugaan pelanggaran melalui alur yang ditetapkan dan dokumentasikan tindak lanjutnya.',
                ],
                'reference' => 'Acuan MRMIK 2.1 dan 10 EP c.',
            ],
            9 => [
                'title' => 'Melindungi Rekam Medik dari Kehilangan',
                'description' => 'Perlindungan mencakup ruang penyimpanan, perangkat, dan data rekam medik.',
                'points' => [
                    'Amankan ruang' => 'Batasi akses ke ruang rekam medik dan ruang server sesuai kewenangan.',
                    'Cadangkan data' => 'Lakukan pencadangan sesuai prosedur untuk mendukung pemulihan ketika diperlukan.',
                    'Pantau keamanan' => 'Periksa kondisi penyimpanan dan pengamanan, lalu tindak lanjuti temuan.',
                ],
                'reference' => 'Acuan MRMIK 2.2.',
            ],
            10 => [
                'title' => 'Berapa Lama Rekam Medik Disimpan?',
                'description' => 'Masa penyimpanan dan pemusnahan mengikuti ketentuan yang berlaku serta ketetapan rumah sakit.',
                'points' => [
                    'Tetapkan masa simpan' => 'Kelola rekam medik kertas dan elektronik sesuai jadwal penyimpanan yang berlaku.',
                    'Simpan dokumen bernilai guna' => 'Dokumen tertentu disimpan permanen sesuai ketetapan rumah sakit.',
                    'Lakukan pemusnahan secara aman' => 'Setelah memenuhi ketentuan, pemusnahan dilaksanakan sesuai prosedur dan didokumentasikan dengan menjaga kerahasiaan.',
                ],
                'reference' => 'Acuan MRMIK 11.',
            ],
        ],
    ],
    [
        'id' => 'simrs',
        'title' => 'Pengelolaan informasi dan SIMRS',
        'topics' => [
            11 => [
                'title' => 'Dokumen yang Tepat, Versi yang Tepat',
                'description' => 'Dokumen yang terkendali membantu petugas menggunakan pedoman kerja yang berlaku.',
                'points' => [
                    'Tetapkan dokumen' => 'Susun, tinjau, dan sahkan dokumen sesuai kewenangan.',
                    'Distribusikan dokumen' => 'Pastikan dokumen yang berlaku tersedia bagi unit yang membutuhkan.',
                    'Perbarui versi' => 'Tinjau secara berkala dan kendalikan penggunaan dokumen yang sudah digantikan.',
                ],
                'reference' => 'Acuan MRMIK 3.',
            ],
            12 => [
                'title' => 'Informasi untuk Siapa dan Kapan Dibutuhkan?',
                'description' => 'Informasi tersedia tepat waktu sesuai kebutuhan dan kewenangan penggunanya.',
                'points' => [
                    'Saat pelayanan' => 'Pemberi asuhan membutuhkan informasi pasien untuk mendukung pemeriksaan, tindakan, dan kesinambungan asuhan.',
                    'Saat evaluasi' => 'Unit dan pimpinan membutuhkan laporan untuk menilai pelayanan dan mengambil keputusan.',
                    'Saat pelaporan' => 'Informasi disampaikan kepada pihak eksternal yang berwenang sesuai jadwal dan ketentuan.',
                ],
                'reference' => 'Acuan MRMIK 1 dan 4.',
            ],
            13 => [
                'title' => 'Dari Data ke Keputusan Pelayanan',
                'description' => 'Data pelayanan menjadi dasar evaluasi ketika diolah dan digunakan sesuai kebutuhan.',
                'points' => [
                    'Kumpulkan dan periksa data' => 'Pastikan data yang digunakan sesuai periode, definisi, dan sumbernya.',
                    'Olah menjadi informasi' => 'Sajikan laporan yang mudah dipahami, misalnya jumlah kunjungan atau sepuluh diagnosis terbanyak.',
                    'Gunakan untuk keputusan' => 'Unit dan pimpinan menelaah laporan untuk merencanakan kebutuhan serta perbaikan pelayanan.',
                ],
                'reference' => 'Acuan MRMIK 2 EP b dan 13 EP d.',
            ],
            14 => [
                'title' => 'Bagaimana SIMRS Menghubungkan Layanan?',
                'description' => 'Informasi mendukung proses pelayanan dari pendaftaran hingga pelaporan.',
                'points' => [
                    'Pendaftaran' => 'Identitas dan data kunjungan menjadi awal pencatatan pelayanan.',
                    'Pelayanan dan penunjang' => 'Catatan asuhan serta hasil pemeriksaan digunakan oleh petugas sesuai kewenangan.',
                    'Pelaporan dan integrasi' => 'Data diolah untuk kebutuhan internal dan pertukaran informasi melalui integrasi yang diterapkan rumah sakit.',
                ],
                'reference' => 'Acuan MRMIK 2 EP b dan 13 EP b, d.',
            ],
            15 => [
                'title' => 'Siapa Mengelola SIMRS?',
                'description' => 'Pembagian peran membantu menjaga kelancaran sistem dan pelayanan.',
                'points' => [
                    'Pengelola SIMRS' => 'Menangani pengelolaan teknologi, pemeliharaan sistem, serta dukungan teknis sesuai penugasan.',
                    'Unit rekam medik' => 'Mengelola penyelenggaraan rekam medik sesuai tugas dan kewenangan.',
                    'Unit layanan' => 'Menggunakan sistem sesuai prosedur serta melaporkan kebutuhan dan kendala melalui alur dukungan.',
                ],
                'reference' => 'Acuan MRMIK 13 EP a–c.',
            ],
            16 => [
                'title' => 'Bagaimana Petugas Belajar Menggunakan RME?',
                'description' => 'Pelatihan disesuaikan dengan peran dan tanggung jawab pengguna.',
                'points' => [
                    'Pelajari sesuai peran' => 'Materi mencakup pengelolaan dan penggunaan informasi yang dibutuhkan petugas.',
                    'Praktik penggunaan' => 'Latih pencatatan, pemanfaatan informasi, dan penerapan keamanan akses.',
                    'Dokumentasikan pelatihan' => 'Simpan materi, daftar hadir, dan bukti pelaksanaan sesuai ketentuan rumah sakit.',
                ],
                'reference' => 'Acuan MRMIK 2 EP a.',
            ],
        ],
    ],
    [
        'id' => 'evaluasi',
        'title' => 'Evaluasi dan kesinambungan layanan',
        'topics' => [
            17 => [
                'title' => 'Empat Hal yang Dikaji Tim Rekam Medik',
                'description' => 'Pengkajian menggunakan sampel yang mewakili pasien yang masih dirawat dan yang sudah pulang.',
                'points' => [
                    'Ketepatan waktu' => 'Apakah pencatatan dilakukan sesuai waktu yang ditetapkan?',
                    'Keterbacaan' => 'Apakah tulisan pada rekam medik kertas dapat dibaca dengan jelas?',
                    'Kelengkapan' => 'Apakah bagian yang diwajibkan sudah terisi?',
                    'Isi rekam medik' => 'Apakah isi catatan sesuai ketentuan yang berlaku?',
                ],
                'reference' => 'Acuan MRMIK 12 EP b–c.',
            ],
            18 => [
                'title' => 'Dari Temuan Reviu ke Tindak Lanjut',
                'description' => 'Hasil pengkajian rekam medik digunakan untuk menyusun upaya perbaikan.',
                'points' => [
                    'Identifikasi temuan' => 'Tim merangkum hasil pengkajian dan bagian yang perlu diperbaiki.',
                    'Laporkan hasil' => 'Sampaikan hasil pengkajian kepada pimpinan rumah sakit.',
                    'Laksanakan tindak lanjut' => 'Susun upaya perbaikan dan dokumentasikan pelaksanaannya.',
                ],
                'reference' => 'Acuan MRMIK 12 EP d.',
            ],
            19 => [
                'title' => 'Bagaimana Efektivitas RME Dinilai?',
                'description' => 'Evaluasi membantu rumah sakit memahami dukungan RME terhadap kebutuhan pelayanan.',
                'points' => [
                    'Pantau penggunaan' => 'Tinjau bagaimana RME digunakan dalam proses pelayanan.',
                    'Evaluasi kendala' => 'Kumpulkan masukan pengguna dan identifikasi masalah yang ditemukan.',
                    'Rencanakan perbaikan' => 'Susun tindak lanjut berdasarkan hasil evaluasi dan dokumentasikan upaya perbaikannya.',
                ],
                'reference' => 'Acuan MRMIK 13 EP e.',
            ],
            20 => [
                'title' => 'Saat SIMRS Terganggu, Pelayanan Tetap Berjalan',
                'description' => 'Petugas memahami perannya dalam menghadapi downtime terencana maupun tidak terencana.',
                'points' => [
                    'Informasikan gangguan' => 'Sampaikan pemberitahuan melalui alur yang ditetapkan rumah sakit.',
                    'Lanjutkan pelayanan' => 'Terapkan prosedur sementara sesuai SPO dan dokumentasikan pelayanan yang diberikan.',
                    'Pulihkan dan evaluasi' => 'Setelah sistem pulih, tindak lanjuti pencatatan, evaluasi kejadian, dan susun perbaikan sesuai prosedur.',
                ],
                'reference' => 'Acuan MRMIK 13.1.',
            ],
        ],
    ],
];

# Publikasi versi SKM

Di modal Edit instrumen SKM, pilih **Jenis pelayanan SKM** IGD, Rawat Inap (RI), atau Rawat Jalan (RJ). Formulir publik menggunakan layanan master secara otomatis. Instrumen yang belum memiliki layanan perlu dikonfigurasi sebelum dibuka. Kolom disiapkan oleh `app/Database/Scripts/pe_skm_service.sql`.

Master Kuesioner menyediakan checkbox **Tampilkan di halaman SKM & PREM** untuk instrumen SKM. Halaman publik menampilkan seluruh instrumen organisasi yang dipublikasikan, aktif, dan memiliki pertanyaan aktif.

Jalankan satu kali skrip `app/Database/Scripts/pe_skm_publication.sql` untuk menambahkan kolom `skm_published`. Skrip disiapkan untuk dijalankan administrator. Kolom baru bernilai awal 0 sehingga administrator menentukan versi yang dipublikasikan. Sebelum kolom tersedia, pemilihan lama tetap berlaku dan penyimpanan penanda publikasi ditolak dengan pesan penerapan skrip.

Nama dan kode instrumen bebas sesuai validasi format dan keunikan per organisasi. Publikasi mengikuti instrument_id, type SKM, skm_published, status aktif dan pertanyaan aktif. Tautan langsung serta proses kunjungan dan submit memakai pencarian berdasarkan ID, organisasi, status aktif, dan publikasi sehingga kode versi baru dapat dibuka. Beberapa versi boleh dipublikasikan bersamaan. Masing-masing memiliki ID, pertanyaan dan respons tersendiri. Pilihan pelayanan responden menentukan tautan PREM lanjutan. Kode layanan lama tetap dikenali untuk kompatibilitas data yang sudah ada.

Validasi implementasi mencakup sintaks PHP dan JavaScript. Penerapan kolom, penyimpanan ke database, dan tampilan browser memerlukan verifikasi pada lingkungan pengguna.

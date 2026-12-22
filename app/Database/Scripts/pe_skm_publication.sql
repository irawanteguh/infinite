-- Jalankan satu kali setelah memeriksa kolom belum tersedia.
-- Nilai awal 0: pilih kuesioner yang ingin ditampilkan melalui Master Kuesioner.
ALTER TABLE dt01_pe_instrument_ms
    ADD COLUMN skm_published CHAR(1) NOT NULL DEFAULT '0';

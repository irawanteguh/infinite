<?php
// Isolated test connections only. No production bootstrap or external requests.
function seedAnalytics($db): void
{
    if ($db->DBDriver === 'SQLite3' && $db->getDatabase() === ':memory:') {
        $db->initialize();
        $db->connID->createFunction('MONTH', static fn($d) => (int)substr($d, 5, 2), 1);
        $db->connID->createFunction('LPAD', static fn($s,$n,$c) => str_pad($s,$n,$c,STR_PAD_LEFT), 3);
    } elseif ($db->DBDriver !== 'MySQLi' || $db->getDatabase() !== 'infinite_claim_fixture' || $db->hostname !== '127.0.0.1') {
        throw new RuntimeException('Test database required.');
    }
    $fees = implode(' DECIMAL(14,2), ', \Modules\Klaim\Services\ClaimAnalytics::COMPONENTS) . ' DECIMAL(14,2)';
    $db->query("CREATE TABLE dt01_bpjs_ur_dt (kode_rs VARCHAR(8),discharge_date DATE,ptd VARCHAR(2),sep VARCHAR(32),
        dpjp VARCHAR(100),diaglist VARCHAR(50),proclist VARCHAR(50),inacbg VARCHAR(16),sl VARCHAR(8),los INTEGER,
        tarif_rs DECIMAL(14,2),total_tarif DECIMAL(14,2),idrg_total_tarif DECIMAL(14,2),
        selisih_inacbg DECIMAL(19,2),selisih_idrg DECIMAL(19,2),flag_inacbg VARCHAR(20),$fees)");
    $db->query("CREATE TABLE dt01_bpjs_pending_klaim (KODEPPK VARCHAR(8),TGLPULANG DATE,JNSPEL VARCHAR(2),NOSEP VARCHAR(32),
        STATUS VARCHAR(24),PENGAJUAN DECIMAL(14,2),ALGORITMA_TYPE VARCHAR(100),KDINACBG VARCHAR(16),SL VARCHAR(8))");
    $db->query("CREATE INDEX fixture_rs ON dt01_bpjs_ur_dt(kode_rs, discharge_date, ptd)");
    $db->query("CREATE INDEX fixture_ppk ON dt01_bpjs_pending_klaim(KODEPPK, TGLPULANG, JNSPEL)");
    $year = (int)date('Y');
    $prior = $year - 1;
    $db->query("INSERT INTO dt01_bpjs_ur_dt (kode_rs,discharge_date,ptd,sep,dpjp,diaglist,proclist,inacbg,sl,los,tarif_rs,total_tarif,idrg_total_tarif,obat)
        VALUES ('RS','$year-01-01','1','S1','Alpha','A01;B03','01;02','G1','I',9,120,100,80,20),
        ('RS','$year-01-01','1','S2','Beta','B02','02','G2','III',1,150,180,NULL,NULL),
        ('RS','$year-03-15','2','S3','Alpha','A01','01','G1','0',0,0,10,0,0),
        ('RS','$year-03-15','2','S3','Beta','C03','02','G2','0',0,50,30,40,2),
        ('RS','$year-12-31','1','S4','Beta','C03','03','G3','II',NULL,30,40,20,5),
        ('RS','$year-12-31','1','','Gamma',NULL,NULL,NULL,NULL,2,10,10,NULL,4),
        ('RS','$prior-01-01','1','OLD','Alpha','A01','01','G1','I',1,40,50,NULL,0),
        ('X','$year-01-01','1','S1','Outside','Z99','99','GX','III',10,50000,50000,50000,50000)");
    // Synthetic stored results mirror the fixture's baseline financial inputs.
    $db->query("UPDATE dt01_bpjs_ur_dt SET selisih_inacbg = total_tarif - tarif_rs,
        flag_inacbg = CASE WHEN total_tarif IS NULL OR tarif_rs IS NULL THEN NULL
        WHEN total_tarif < tarif_rs THEN 'Lebih rendah' WHEN total_tarif > tarif_rs THEN 'Lebih tinggi' ELSE 'Sama' END");
    $db->query("INSERT INTO dt01_bpjs_pending_klaim VALUES
        ('PPK','$year-01-01','1','S1','PENDING',90,'Medis.','G1','I'),
        ('PPK','$year-01-01','1','S1',' pending ',NULL,'Medis.','G1','I'),
        ('PPK','$year-01-01','1','S1','TIDAK LAYAK',0,'Administrasi','G1','I'),
        ('PPK','$year-01-01','2','S2','PENDING',10,'Layanan','G2','III'),
        ('PPK','$year-01-02','1','S2','PENDING',5,'Waktu','G2','III'),
        ('PPK','$year-03-15','2','S3','PENDING',7,'Duplikat','G1','0'),
        ('PPK','$year-12-31','1','S4','DISPUTE',8,'Medis','G3','II'),
        ('X','$year-01-01','1','S2','PENDING',3000,'Outside','GX','III')");
}

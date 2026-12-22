# Katalog modul

Inventaris berdasarkan direktori [app/Modules](../../app/Modules/). Nama pada menu dan status aktif deployment berasal dari katalog database. Route di halaman modul adalah titik masuk yang terlihat dari sumber.

| Folder | Fungsi yang terlihat dari kode |
| --- | --- |
| [Additional](modules/additional.md) | Welcome, informasi akun dan organisasi, pembaca master MDC |
| [Auth](modules/auth.md) | Landing, login, penggantian password, logout |
| [Ca](modules/ca.md) | Skrining kanker, master instrumen, dashboard |
| [Developer](modules/developer.md) | Katalog modul, organisasi, maintenance, User Log, Testing Page |
| [Educations](modules/educations.md) | Materi edukasi MRMIK |
| [Farmasi](modules/farmasi.md) | Master obat, harga, agregasi pemakaian |
| [Hr](modules/hr.md) | Master pengguna dan hak akses modul |
| [Ics](modules/ics.md) | Master MDC, section, aturan coding |
| [Klaim](modules/klaim.md) | [Claim Intelligence](../audit/phase-02.md), snapshot klaim pending, kasus berulang, Slitlamp |
| [Nti](modules/nti.md) | Monitoring sensor lingkungan |
| [Organization](modules/organization.md) | Master unit, persetujuan indikator, pengaturan input |
| [Pe](modules/pe.md) | Survei SKM, PREM, PROM dan laporan |
| [Profile](modules/profile.md) | Profil akun dan log aktivitas pribadi |
| [Qi](modules/qi.md) | Indikator mutu, periode, Fishbone, PDSA, laporan |
| [RestAPI](modules/restapi.md) | Collections, Environment, ClaimGuard |
| [Risk](modules/risk.md) | Master, register, peta dan pemantauan risiko |
| [Satusehat](modules/satusehat.md) | Workspace kelahiran, master FHIR, EOC dan bridging Encounter |
| [Ur](modules/ur.md) | [Claim Intelligence](../audit/phase-02.md), analisis e-Klaim, review episode, audit dan case mix |

## Jalur implementasi representatif

Folder mengikuti kolom katalog di atas. Nama controller, model dan view relatif ke Controllers, Models dan Views pada folder tersebut. **S** berarti shell bersama, login dan grant controller aktif. Kecuali yang disebut, tidak teridentifikasi panggilan eksternal langsung pada titik masuk yang dicontohkan. Nama tabel di bawah memakai awalan dt01_ yang dihilangkan. Lihat tautan per modul untuk route tambahan, service, aksi dan filter data.

| Modul dan route | Controller → model atau layanan → view | Akses, data dan integrasi |
| --- | --- | --- |
| Additional · additional/welcomepage | Welcomepage → session → v_welcomepage | Shell setelah login tanpa grant. ViewMDC memakai layout blank dan ics_mdc sesuai izin. |
| Auth · / dan auth/login, auth/sign | Auth → SignModel → v_landing, v_sign | Publik, blank. gen_user_data dan gen_organization_ms. Sesi aktif diarahkan ke Welcome. |
| Ca · ca/dashboard | Dashboard → DashboardModel → v_dashboard | S, ca_response_hd/dt. Caskrining memiliki jalur publik terbatas. |
| Developer · developer/mastermodules | Mastermodules → MastermodulesModel → v_mastermodules | S, gen_modules_ms. FAQ tersedia untuk sesi login. Syncqi dan backup memiliki ketentuan terpisah. |
| Educations · educations/mrmik | Mrmik → MrmikMaterials → v_mrmik | Publik mandiri, materi lokal dan banner bersama. |
| Farmasi · farmasi/masterobat | Masterobat → MasterobatModel → v_masterobat | S, frm_obat_ms, harga dan stock_out. |
| Hr · hr/access | Access → AccessModel → v_access | Shell khusus manager, gen_access_manager dan gen_user_module_access beserta log. |
| Ics · ics/mastermdc | Mastermdc → MastermdcModel → v_mastermdcdetail | S, ics_mdc, ics_ch3_section dan aturan koding. |
| Klaim · klaim/pending | Pending → PendingModel, PendingAnalytics → v_pending | S, bpjs_pending_klaim, impor BAHV berbasis berkas. |
| Nti · nti/nti | Nti → NtiClient → monitoring | Jalur baca publik yang tercantum pada Filters, perangkat melalui client. |
| Organization · organization/department | Department → DepartmentModel → v_department | S dan header organisasi, gen_department_ms dan gen_department_member. |
| Pe · pe/dashboard | Dashboard → DashboardModel → v_dashboard | S, pe_skm_response_hd/dt, grafik dan PDF. Form publik memakai pengecualian khusus. |
| Profile · profile/logsprofile | Logsprofile → UserActivityModel milik Developer → v_logsprofile | S dan header Profile, gen_user_activity milik akun. |
| Qi · qi/indikatorunit | Indikatorunit → IndikatorunitModel → v_indikatorunit | S, qi_indikator_hd/it, cakupan unit/PIC dan periode. |
| RestAPI · restapi/collection | Collection → WorkspaceStorage → v_collection | S, file workspace, cURL dan BPJS. API ClaimGuard terpisah dari shell, lihat routing. |
| Risk · risk/register | Register → RegisterModel, RiskMatrix → register | S, risk_register, risk_monitor dan matriks. |
| Satusehat · satusehat/encounter | Encounter → EncounterModel, EncounterRegistration → v_encounter | S, toolbar environment, satusehat_encounter_tx, bridging log, FHIR. |
| Ur · ur/casemixindex | Casemixindex → CasemixindexModel → v_casemixindex | S, bpjs_ur_dt dan cost weight INA-CBG, impor e-Klaim berbasis berkas. |

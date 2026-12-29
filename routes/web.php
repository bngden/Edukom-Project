<?php

use App\Domain\Admin\AdminMenu;
use App\Http\Controllers\Web\ActivationController;
use App\Http\Controllers\Web\Admin;
use App\Http\Controllers\Web\BerandaController;
use App\Http\Controllers\Web\Kurir;
use App\Http\Controllers\Web\Lapangan;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\Owner;
use App\Http\Controllers\Web\PasswordController;
use App\Http\Controllers\Web\PerangkatController;
use App\Http\Controllers\Web\Teknisi;
use App\Http\Controllers\Web\Tentor;
use Illuminate\Support\Facades\Route;

// Halaman profil perusahaan: pintu pertama untuk semua pengunjung; portal dimulai dari tombol "Masuk Portal".
Route::view('/', 'landing')->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    // Undangan aktivasi akun Tentor (AD-05).
    Route::get('/aktivasi/{token}', [ActivationController::class, 'create'])->name('aktivasi');
    Route::post('/aktivasi', [ActivationController::class, 'store'])->middleware('throttle:login')->name('aktivasi.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/beranda', BerandaController::class)->name('beranda');
    Route::get('/akun/kata-sandi', [PasswordController::class, 'edit'])->name('akun.kata-sandi');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])->name('akun.kata-sandi.update');
    // Proxy peta Geoapify (key tetap di server); dibatasi per pengguna untuk menjaga kuota harian.
    Route::middleware('throttle:30,1')->prefix('geo')->name('geo.')->controller(\App\Http\Controllers\Web\GeoController::class)->group(function () {
        Route::get('/cari', 'cari')->name('cari');
        Route::get('/alamat', 'alamat')->name('alamat');
        Route::get('/rute', 'rute')->name('rute');
    });
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.baca-semua');
    // Profil perangkat dari label QR (KR-05): hanya setelah masuk.
    Route::get('/p/{code}', [PerangkatController::class, 'show'])->where('code', '[^/]+')->name('perangkat.profil');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifikasi.baca');
});

// Irisan Tentor (TT0.1): hanya data milik tentor yang sedang masuk.
Route::middleware(['auth', 'role:tentor', 'tutor.scope'])->prefix('tentor')->name('tentor.')->group(function () {
    Route::get('/', Tentor\BerandaController::class)->name('beranda');
    Route::get('/jadwal', [Tentor\JadwalController::class, 'index'])->name('jadwal');
    Route::get('/jadwal/unduh', [Tentor\JadwalController::class, 'download'])->name('jadwal.unduh');
    Route::get('/jadwal/{meeting}', [Tentor\JadwalController::class, 'show'])->whereNumber('meeting')->name('jadwal.show');
    Route::get('/presensi', [Tentor\PresensiController::class, 'index'])->name('presensi');
    Route::prefix('siswa')->name('siswa')->controller(Tentor\SiswaController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/absen', 'absen')->name('.absen');
        Route::get('/nilai', 'nilai')->name('.nilai');
        Route::post('/nilai', 'simpanNilai')->name('.nilai.simpan');
        Route::get('/nilai/rekap', 'rekapNilai')->name('.nilai.rekap');
        Route::get('/portofolio', 'portofolio')->name('.portofolio');
        Route::post('/portofolio', 'unggahPortofolio')->name('.portofolio.unggah');
        Route::get('/portofolio/siswa/{student}', 'portofolioSiswa')->whereNumber('student')->name('.portofolio.siswa');
        Route::get('/portofolio/{portfolio}/berkas', 'berkas')->whereNumber('portfolio')->name('.portofolio.berkas');
        Route::post('/portofolio/{portfolio}/ganti', 'gantiPortofolio')->whereNumber('portfolio')->name('.portofolio.ganti');
        Route::delete('/portofolio/{portfolio}', 'hapusPortofolio')->whereNumber('portfolio')->name('.portofolio.hapus');
    });
    Route::get('/presensi/koreksi', [Tentor\KoreksiController::class, 'index'])->name('koreksi');
    Route::get('/dokumen', [Tentor\DokumenController::class, 'index'])->name('dokumen');
    Route::get('/honorarium', [Tentor\HonorariumController::class, 'index'])->name('honorarium');
    Route::get('/honorarium/{slip}', [Tentor\HonorariumController::class, 'show'])->whereNumber('slip')->name('honorarium.show');
    Route::get('/rekap', [Tentor\RekapController::class, 'index'])->name('rekap');
    Route::get('/kendala-perangkat', [Tentor\KendalaController::class, 'index'])->name('kendala');
    Route::get('/kurikulum', [Tentor\KurikulumController::class, 'index'])->name('kurikulum');
    Route::get('/izin', [Tentor\IzinController::class, 'index'])->name('izin');
    Route::get('/permintaan-pengganti', [Tentor\PermintaanPenggantiController::class, 'index'])->name('permintaan-pengganti');
    Route::get('/izin/riwayat', [Tentor\IzinController::class, 'riwayat'])->name('izin.riwayat');
    Route::get('/izin/{leave}/calon', [Tentor\IzinController::class, 'calon'])->whereNumber('leave')->name('izin.calon');
    Route::get('/ketersediaan', [Tentor\KetersediaanController::class, 'index'])->name('ketersediaan');
    Route::post('/ketersediaan', [Tentor\KetersediaanController::class, 'store'])->name('ketersediaan.store');
    Route::get('/jadwal/{meeting}/laporan', [Tentor\LaporanController::class, 'show'])->whereNumber('meeting')->name('jadwal.laporan');
    Route::put('/jadwal/{meeting}/materi', [Tentor\JadwalController::class, 'saveLessonPlan'])->whereNumber('meeting')->name('jadwal.materi');
    Route::get('/akun', [Tentor\AkunController::class, 'show'])->name('akun');
    Route::put('/akun', [Tentor\AkunController::class, 'update'])->name('akun.update');
    Route::get('/notifikasi', [Tentor\AkunController::class, 'notifications'])->name('notifikasi');
});

// Irisan Kurir: layout ponsel, akun, notifikasi (KR-06), tugas dan riwayat (KR-01), pindai (KR-05). Serah terima menyusul di TKR3-TKR5.
Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::get('/', Lapangan\BerandaController::class)->name('beranda');
    Route::get('/akun', [Lapangan\AkunController::class, 'show'])->name('akun');
    Route::put('/akun', [Lapangan\AkunController::class, 'update'])->name('akun.update');
    Route::get('/notifikasi', [Lapangan\AkunController::class, 'notifications'])->name('notifikasi');
    Route::get('/tugas', [Kurir\TugasController::class, 'index'])->name('tugas');
    Route::get('/tugas/{distributionAssignment}', [Kurir\TugasController::class, 'show'])->whereNumber('distributionAssignment')->name('tugas.show');
    Route::get('/riwayat', [Kurir\TugasController::class, 'riwayat'])->name('riwayat');
    Route::get('/tugas/{distributionAssignment}/serah-terima', [Kurir\SerahTerimaController::class, 'show'])->whereNumber('distributionAssignment')->name('serah-terima');
    Route::post('/tugas/{distributionAssignment}/serah-terima/pindai', [Kurir\SerahTerimaController::class, 'scan'])->whereNumber('distributionAssignment')->name('serah-terima.pindai');
    Route::post('/tugas/{distributionAssignment}/serah-terima', [Kurir\SerahTerimaController::class, 'deliver'])->whereNumber('distributionAssignment')->name('serah-terima.kirim');
    Route::get('/tugas/{distributionAssignment}/penjemputan', [Kurir\PenjemputanController::class, 'show'])->whereNumber('distributionAssignment')->name('penjemputan');
    Route::post('/tugas/{distributionAssignment}/penjemputan/pindai', [Kurir\PenjemputanController::class, 'scan'])->whereNumber('distributionAssignment')->name('penjemputan.pindai');
    Route::post('/tugas/{distributionAssignment}/penjemputan', [Kurir\PenjemputanController::class, 'pickup'])->whereNumber('distributionAssignment')->name('penjemputan.kirim');
    Route::post('/tugas/{distributionAssignment}/penjemputan/unit/{unit}/tidak-ditemukan', [Kurir\PenjemputanController::class, 'notFound'])->whereNumber(['distributionAssignment', 'unit'])->scopeBindings()->name('penjemputan.tidak-ditemukan');
    Route::post('/tugas/{distributionAssignment}/penjemputan/selesai', [Kurir\PenjemputanController::class, 'finish'])->whereNumber('distributionAssignment')->name('penjemputan.selesai');
    Route::get('/laporan-kendala', [Kurir\LaporanKendalaController::class, 'index'])->name('laporan');
    Route::get('/laporan-kendala/baru', [Kurir\LaporanKendalaController::class, 'create'])->name('laporan.baru');
    Route::post('/laporan-kendala', [Kurir\LaporanKendalaController::class, 'store'])->name('laporan.kirim');
    Route::get('/pindai', [Lapangan\PindaiController::class, 'show'])->name('pindai');
    Route::post('/pindai', [Lapangan\PindaiController::class, 'find'])->name('pindai.cari');
});

// Irisan Teknisi: layout, akun, notifikasi, pindai (TK-04), daftar dan rincian tiket (TK-01). Penanganan (TK-02) dan penyelesaian (TK-03).
Route::middleware(['auth', 'role:teknisi'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/', Lapangan\BerandaController::class)->name('beranda');
    Route::get('/akun', [Lapangan\AkunController::class, 'show'])->name('akun');
    Route::put('/akun', [Lapangan\AkunController::class, 'update'])->name('akun.update');
    Route::get('/notifikasi', [Lapangan\AkunController::class, 'notifications'])->name('notifikasi');
    Route::get('/tiket', [Teknisi\TiketController::class, 'index'])->name('tiket');
    Route::get('/tiket/{repairTicket}', [Teknisi\TiketController::class, 'show'])->whereNumber('repairTicket')->name('tiket.show');
    Route::post('/tiket/{repairTicket}/mulai', [Teknisi\TiketController::class, 'start'])->whereNumber('repairTicket')->name('tiket.mulai');
    Route::put('/tiket/{repairTicket}', [Teknisi\TiketController::class, 'update'])->whereNumber('repairTicket')->name('tiket.update');
    Route::post('/tiket/{repairTicket}/tindakan', [Teknisi\TiketController::class, 'addAction'])->whereNumber('repairTicket')->name('tiket.tindakan');
    Route::delete('/tiket/{repairTicket}/tindakan/{action}', [Teknisi\TiketController::class, 'removeAction'])->whereNumber(['repairTicket', 'action'])->name('tiket.tindakan.hapus');
    Route::post('/tiket/{repairTicket}/suku-cadang', [Teknisi\TiketController::class, 'addPart'])->whereNumber('repairTicket')->name('tiket.suku');
    Route::delete('/tiket/{repairTicket}/suku-cadang/{part}', [Teknisi\TiketController::class, 'removePart'])->whereNumber(['repairTicket', 'part'])->name('tiket.suku.hapus');
    Route::post('/tiket/{repairTicket}/selesai', [Teknisi\TiketController::class, 'complete'])->whereNumber('repairTicket')->name('tiket.selesai');
    Route::post('/tiket/{repairTicket}/tidak-dapat-diperbaiki', [Teknisi\TiketController::class, 'unrepairable'])->whereNumber('repairTicket')->name('tiket.tidak');
    Route::get('/tiket/{repairTicket}/foto', [Teknisi\TiketController::class, 'photo'])->whereNumber('repairTicket')->name('tiket.foto');
    Route::get('/pindai', [Lapangan\PindaiController::class, 'show'])->name('pindai');
    Route::post('/pindai', [Lapangan\PindaiController::class, 'find'])->name('pindai.cari');
});

Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', Owner\BerandaController::class)->name('beranda');
    Route::get('/pengaturan/riwayat', Owner\RiwayatController::class)->name('riwayat');

    // Izin mendesak di luar jam layanan Admin dan kasus tanpa pengganti (OW-04, OW-05).
    Route::prefix('eskalasi')->name('eskalasi')->controller(Owner\EskalasiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/{replacementCase}/sahkan', 'approve')->name('.approve');
        Route::post('/{replacementCase}/tolak', 'reject')->name('.reject');
        Route::post('/{replacementCase}/putuskan', 'decide')->name('.decide');
        Route::get('/izin/{leave}/lampiran', 'attachment')->whereNumber('leave')->name('.attachment');
    });

    // Pemantauan pembelajaran dan pembukaan kembali laporan (OW-06).
    Route::prefix('pembelajaran')->name('pembelajaran')->controller(Owner\PembelajaranController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ringkasan', 'ringkasan')->name('.ringkasan');
        Route::get('/laporan/{meetingReport}', 'show')->name('.show');
        Route::post('/laporan/{meetingReport}/buka-kembali', 'reopen')->name('.reopen');
    });

    // Pemantauan aset dan perangkat (OW-11), hanya baca.
    Route::prefix('aset')->name('aset')->controller(Owner\AsetController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
        Route::get('/cari', 'find')->name('.find');
        Route::get('/unit/{device}', 'unit')->whereNumber('device')->name('.unit');
    });

    // Rekap izin dan penggantian (OW-12), hanya baca.
    Route::prefix('izin')->name('izin')->controller(Owner\IzinController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
    });

    // Persetujuan honorarium periode (OW-07).
    Route::prefix('honorarium')->name('honorarium')->controller(Owner\HonorariumController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{month}', 'show')->name('.show');
        Route::get('/{month}/tentor/{tutor}', 'tutor')->name('.tutor');
        Route::post('/{month}/setujui', 'approve')->name('.approve');
        Route::post('/{month}/setujui-tentor', 'approveTutors')->name('.approve-tutors');
        Route::post('/{month}/tentor/{tutor}/batalkan', 'revoke')->name('.revoke');
        Route::post('/{month}/tolak', 'reject')->name('.reject');
    });

    // Keputusan usulan penyesuaian honorarium (OW-08).
    Route::prefix('penyesuaian')->name('penyesuaian')->controller(Owner\PenyesuaianController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{objection}', 'show')->name('.show');
        Route::post('/{objection}/putuskan', 'decide')->name('.decide');
    });

    // Pemantauan pembayaran honorarium, hanya baca (OW-13).
    Route::get('/pembayaran', Owner\PembayaranController::class.'@index')->name('pembayaran');

    // Keputusan pengadaan aset (OW-09).
    Route::prefix('pengadaan')->name('pengadaan')->controller(Owner\PengadaanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{procurementRequest}', 'show')->name('.show');
        Route::post('/{procurementRequest}/setujui', 'approve')->name('.approve');
        Route::post('/{procurementRequest}/tolak', 'reject')->name('.reject');
        Route::post('/{procurementRequest}/batalkan-keputusan', 'revoke')->name('.revoke');
        Route::get('/{procurementRequest}/lampiran/{attachment}', 'attachment')->name('.attachment');
    });

    Route::scopeBindings()->prefix('kebijakan/parameter')->name('parameter')->controller(Owner\ParameterController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{policyParameter:key}', 'show')->name('.show');
        Route::post('/{policyParameter:key}/versi', 'storeVersion')->name('.versions.store');
        Route::post('/{policyParameter:key}/versi/{version}/batal', 'cancelVersion')->name('.versions.cancel');
    });

    Route::scopeBindings()->prefix('kebijakan/komponen-honor')->name('komponen-honor')->controller(Owner\KomponenHonorController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::get('/{honorComponent}', 'show')->name('.show');
        Route::patch('/{honorComponent}', 'update')->name('.update');
        Route::post('/{honorComponent}/besaran', 'storeRate')->name('.rates.store');
        Route::post('/{honorComponent}/besaran/{rate}/batal', 'cancelRate')->name('.rates.cancel');
        Route::post('/{honorComponent}/tingkatan', 'storeTierSet')->name('.tier-sets.store');
        Route::post('/{honorComponent}/tingkatan/{tierSet}/batal', 'cancelTierSet')->name('.tier-sets.cancel');
        Route::post('/{honorComponent}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/{honorComponent}/batal-nonaktif', 'cancelDeactivation')->name('.cancel-deactivation');
    });

    Route::prefix('kebijakan/alasan-penolakan')->name('alasan-penolakan')->controller(Owner\AlasanPenolakanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::patch('/{leaveRejectionReason}', 'update')->name('.update');
        Route::post('/{leaveRejectionReason}/naik', 'moveUp')->name('.up');
        Route::post('/{leaveRejectionReason}/turun', 'moveDown')->name('.down');
        Route::post('/{leaveRejectionReason}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/{leaveRejectionReason}/aktifkan', 'activate')->name('.activate');
        Route::delete('/{leaveRejectionReason}', 'destroy')->name('.destroy');
    });

    Route::get('/kebijakan/masa-simpan', [Owner\MasaSimpanController::class, 'index'])->name('masa-simpan');
    Route::post('/kebijakan/masa-simpan/uji', [Owner\MasaSimpanController::class, 'dryRun'])->name('masa-simpan.dry-run');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Saran sekolah dari API Indonesia (key di server); dibatasi per pengguna untuk menjaga kuota.
    Route::middleware('throttle:30,1')->prefix('sekolah-ref')->name('sekolah-ref.')->controller(Admin\SchoolLookupController::class)->group(function () {
        Route::get('/cari', 'cari')->name('cari');
        Route::get('/{npsn}', 'detail')->name('detail');
    });

    Route::get('/', Admin\BerandaController::class)->name('beranda');

    // Sekolah Mitra (AD-01).
    Route::scopeBindings()->prefix('sekolah-mitra')->name('sekolah-mitra')->controller(Admin\SekolahMitraController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::get('/{school}', 'show')->name('.show');
        Route::patch('/{school}', 'update')->name('.update');
        Route::post('/{school}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/{school}/aktifkan', 'activate')->name('.activate');
        Route::post('/{school}/kerja-sama', 'storeCooperation')->name('.cooperations.store');
        Route::patch('/{school}/kerja-sama/{cooperation}', 'updateCooperation')->name('.cooperations.update');
        Route::post('/{school}/kerja-sama/{cooperation}/mou', 'storeMou')->name('.mous.store');
        Route::get('/{school}/kerja-sama/{cooperation}/mou/{mou}', 'downloadMou')->name('.mous.download');
        Route::delete('/{school}', 'destroy')->name('.destroy');
    });

    // Peserta & Kelas (AD-02).
    Route::scopeBindings()->prefix('peserta-kelas')->name('peserta-kelas')->controller(Admin\PesertaKelasController::class)->group(function () {
        Route::get('/', 'index')->middleware('remember.term')->name('');
        Route::post('/{school}/kelas', 'storeClass')->name('.classes.store');
        Route::post('/{school}/formulir', 'storeForm')->name('.forms.store');
        Route::get('/templat-siswa.csv', 'importTemplate')->name('.students.template');
        Route::post('/{school}/siswa/impor', 'importStudents')->name('.students.import');
        Route::post('/{school}/siswa/{class}', 'storeStudent')->name('.students.store');
        Route::patch('/{school}/kelas/{class}', 'updateClass')->name('.classes.update');
        Route::delete('/{school}/kelas/{class}', 'destroyClass')->name('.classes.destroy');

        // Perubahan keikutsertaan siswa (AC-ADM-02.13, 02.17).
        Route::patch('/keikutsertaan/{enrollment}/siswa', 'updateStudent')->name('.enrollments.update-student');
        Route::post('/keikutsertaan/{enrollment}/pindah', 'transferClass')->name('.enrollments.transfer');
        Route::post('/keikutsertaan/{enrollment}/keluar', 'withdrawStudent')->name('.enrollments.withdraw');
        Route::post('/keikutsertaan/{enrollment}/aktifkan', 'reactivateStudent')->name('.enrollments.reactivate');
    });

    // Program (AD-03).
    Route::scopeBindings()->prefix('program')->name('program')->controller(Admin\ProgramController::class)->group(function () {
        Route::get('/', 'index')->middleware('remember.term')->name('');
        Route::post('/', 'store')->name('.store');
        Route::post('/{program}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/{program}/aktifkan', 'activate')->name('.activate');
        Route::patch('/{program}', 'update')->name('.update');
        Route::delete('/{program}', 'destroy')->name('.destroy');
    });

    Route::get('/program/kurikulum/{attachment}/berkas', [Admin\ProgramController::class, 'curriculumFile'])->whereNumber('attachment')->name('program.kurikulum');

    // Tentor (AD-05).
    Route::scopeBindings()->prefix('tentor')->name('tentor')->controller(Admin\TentorController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::get('/{tutor}', 'show')->name('.show');
        Route::patch('/{tutor}', 'update')->name('.update');
        Route::post('/{tutor}/status', 'changeStatus')->name('.status.store');
        Route::post('/{tutor}/undangan', 'resendInvitation')->name('.invitation');
        Route::post('/{tutor}/jarak', 'setDistance')->name('.distances.store');
        Route::delete('/{tutor}', 'destroy')->name('.destroy');
    });

    // Kesepakatan & Kalender (AD-06). Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::prefix('kesepakatan-kalender')->name('kesepakatan-kalender')->controller(Admin\KesepakatanKalenderController::class)->group(function () {
        Route::get('/', 'index')->middleware('remember.term')->name('');
        Route::post('/libur', 'storeHoliday')->name('.holidays.store');
        Route::post('/libur/sinkron', 'syncHolidays')->name('.holidays.sync');
        Route::delete('/libur/{holiday}', 'destroyHoliday')->name('.holidays.destroy');
        Route::post('/{school}/kesepakatan', 'storeAgreement')->name('.agreements.store');
        Route::patch('/{school}/kesepakatan/{agreement}', 'updateAgreement')->name('.agreements.update');
        Route::post('/{school}/kesepakatan/{agreement}/revisi', 'reviseAgreement')->name('.agreements.revise');
        Route::get('/{school}/kesepakatan/{agreement}/blanko', 'downloadBlanko')->name('.agreements.blanko');
        Route::put('/{school}/jam-sekolah', 'replaceHours')->name('.hours.replace');
        Route::post('/{school}/tidak-efektif', 'storeNonEffective')->name('.non-effective.store');
        Route::delete('/{school}/tidak-efektif/{date}', 'destroyNonEffective')->name('.non-effective.destroy');
    });

    // Kelompok dan rencana sesi (AD-04). Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::prefix('kelompok')->name('kelompok')->controller(Admin\KelompokController::class)->group(function () {
        Route::get('/', 'index')->middleware('remember.term')->name('');
        Route::post('/{school}', 'store')->name('.store');
        Route::patch('/{school}/{division}', 'update')->name('.update');
        Route::put('/{school}/{division}/draf', 'saveDraft')->name('.draft');
        Route::post('/{school}/{division}/final', 'finalize')->name('.finalize');
        Route::post('/{school}/{division}/anggota', 'changeMembership')->name('.membership');
        Route::patch('/{school}/{division}/kelompok/{group}', 'renameGroup')->name('.rename');
        Route::post('/{school}/rencana-sesi', 'calculatePlan')->name('.plan');
    });

    // Daftar Tindak Lanjut (AD-15).
    Route::prefix('tindak-lanjut')->name('tindak-lanjut')->controller(Admin\TindakLanjutController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/{followUp}/selesai', 'resolve')->name('.resolve');
    });

    // Verifikasi laporan Pertemuan (AD-14).
    Route::prefix('verifikasi-laporan')->name('verifikasi-laporan')->controller(Admin\VerifikasiLaporanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/tidak-terlaksana', 'notHeld')->name('.not-held');
        Route::post('/{meetingReport}/keputusan', 'decide')->name('.decide');
    });

    // Pengesahan pengganti (AD-16).
    Route::prefix('pengesahan-pengganti')->name('pengesahan-pengganti')->controller(Admin\PengesahanPenggantiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/sahkan', 'approve')->name('.approve');
        Route::post('/permintaan', 'sendRequest')->name('.request');
        Route::post('/{replacementCase}/tolak-izin', 'rejectLeave')->name('.reject-leave');
        Route::post('/{replacementCase}/tolak-calon', 'rejectCandidate')->name('.reject-candidate');
        Route::post('/{replacementCase}/langsung', 'assignDirect')->name('.assign-direct');
        Route::post('/{replacementCase}/batalkan', 'cancel')->name('.cancel');
    });

    // Izin tanpa pengganti (AD-18).
    Route::prefix('tanpa-pengganti')->name('tanpa-pengganti')->controller(Admin\TanpaPenggantiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/{replacementCase}/teruskan', 'escalate')->name('.escalate');
        Route::post('/{replacementCase}/catat', 'applyDecision')->name('.apply');
    });

    // Periode dan rekap presensi (AD-23).
    Route::prefix('periode-rekap')->name('periode-rekap')->controller(Admin\PeriodeRekapController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
        Route::post('/tutup', 'close')->name('.close');
        Route::post('/buka-kembali', 'reopen')->name('.reopen');
    });

    // Pembayaran honorarium (AD-27).
    Route::prefix('pembayaran')->name('pembayaran')->controller(Admin\PembayaranController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
        Route::post('/', 'store')->name('.store');
        Route::post('/massal', 'bulk')->name('.bulk');
        Route::post('/rencana', 'plan')->name('.plan');
        Route::post('/{payment}/batalkan', 'void')->name('.void');
    });

    // Sanggahan honorarium (AD-26).
    Route::prefix('sanggahan')->name('sanggahan')->controller(Admin\SanggahanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{objection}', 'show')->name('.show');
        Route::post('/{objection}/tanggapi', 'respond')->name('.respond');
    });

    // Perhitungan honorarium (AD-24).
    Route::prefix('honorarium')->name('honorarium')->controller(Admin\HonorariumController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/tentor/{tutor}', 'show')->name('.show');
        Route::post('/hitung', 'calculate')->name('.calculate');
        Route::post('/jarak', 'fillDistance')->name('.distance');
        Route::post('/penyesuaian', 'adjust')->name('.adjust');
        Route::post('/ajukan', 'submit')->name('.submit');
        Route::post('/tarik', 'withdraw')->name('.withdraw');
        Route::get('/slip', 'slips')->name('.slips');
        Route::get('/slip/{slip}/unduh', 'slipDownload')->name('.slip-download');
    });

    // Koreksi presensi (AD-21).
    Route::prefix('koreksi-presensi')->name('koreksi-presensi')->controller(Admin\KoreksiPresensiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/{correction}', 'show')->name('.show');
        Route::post('/{correction}/putuskan', 'decide')->name('.decide');
    });

    // Presensi harian (AD-20).
    Route::prefix('presensi')->name('presensi')->controller(Admin\PresensiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/sahkan-otomatis', 'autoValidate')->name('.auto-validate');
        Route::post('/putuskan-massal', 'bulkDecide')->name('.bulk-decide');
        Route::get('/{attendance}', 'show')->name('.show');
        Route::post('/{attendance}/putuskan', 'decide')->name('.decide');
    });

    // Pencarian dan ekspor laporan rinci (AD-35).
    Route::prefix('laporan-ekspor')->name('laporan-ekspor')->controller(Admin\LaporanEksporController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
        Route::post('/siapkan', 'prepare')->name('.prepare');
        Route::get('/berkas/{reportExport}', 'download')->name('.download');
    });

    // Rekap izin dan penggantian (AD-19).
    Route::prefix('rekap-izin')->name('rekap-izin')->controller(Admin\RekapIzinController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/ekspor', 'export')->name('.export');
    });

    // Verifikasi dokumen (AD-12).
    Route::prefix('verifikasi-dokumen')->name('verifikasi-dokumen')->controller(Admin\VerifikasiDokumenController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/{documentSubmission}/keputusan', 'decide')->name('.decide');
        Route::get('/{documentSubmission}/berkas', 'download')->name('.download');
    });

    // Kegiatan penilaian (AD-13).
    Route::prefix('kegiatan-penilaian')->name('kegiatan-penilaian')->controller(Admin\KegiatanPenilaianController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/kelompok/{group}', 'monitor')->whereNumber('group')->name('.kelompok');
        Route::get('/kelompok/{group}/unduh', 'unduh')->whereNumber('group')->name('.kelompok.unduh');
        Route::get('/portofolio/{portfolio}/berkas', 'berkas')->whereNumber('portfolio')->name('.portofolio-berkas');
        Route::post('/', 'store')->name('.store');
        Route::patch('/{assessmentActivity}', 'update')->name('.update');
        Route::post('/{assessmentActivity}/alih', 'toggle')->name('.toggle');
    });

    // Kewajiban dokumen dan kelengkapan administrasi (AD-11).
    Route::prefix('kewajiban-dokumen')->name('kewajiban-dokumen')->controller(Admin\KewajibanDokumenController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/bentuk', 'sync')->name('.sync');
        Route::post('/koreksi', 'correct')->name('.correct');
        Route::patch('/jenis/{documentType}', 'updateType')->name('.type');
        Route::post('/{documentObligation}/batalkan', 'cancel')->name('.cancel');
    });

    // Rekap kelengkapan administrasi tentor (AD-11), halaman sendiri terpisah dari Kewajiban Dokumen.
    Route::prefix('kelengkapan-administrasi')->name('kelengkapan-administrasi')->controller(Admin\KewajibanDokumenController::class)->group(function () {
        Route::get('/', 'completeness')->name('');
    });

    // Laporan kendala perangkat (AD-33).
    Route::prefix('laporan-kendala')->name('laporan-kendala')->controller(Admin\LaporanKendalaController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::post('/tiket/{repairTicket}/tidak-dapat-diperbaiki', 'confirmUnrepairable')->name('.unrepairable');
        Route::get('/{deviceIssueReport}', 'show')->name('.show');
        Route::get('/{deviceIssueReport}/foto', 'photo')->name('.photo');
        Route::post('/{deviceIssueReport}/tolak', 'reject')->name('.reject');
        Route::post('/{deviceIssueReport}/konfirmasi', 'confirm')->name('.confirm');
        Route::post('/{deviceIssueReport}/tutup', 'close')->name('.close');
    });

    // Distribusi perangkat (AD-31, AD-32).
    Route::prefix('distribusi')->name('distribusi')->controller(Admin\DistribusiController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/buat', 'create')->name('.create');
        Route::post('/', 'store')->name('.store');
        Route::get('/{distributionAssignment}', 'show')->name('.show');
        Route::patch('/{distributionAssignment}', 'update')->name('.update');
        Route::post('/{distributionAssignment}/kurir', 'changeCourier')->name('.courier');
        Route::post('/{distributionAssignment}/batalkan', 'cancel')->name('.cancel');
        Route::post('/{distributionAssignment}/unit', 'addUnit')->name('.units.add');
        Route::post('/{distributionAssignment}/unit/{unit}/keluarkan', 'removeUnit')->name('.units.remove');
        Route::post('/{distributionAssignment}/unit/{unit}/hilang', 'confirmLost')->name('.units.lost');
        Route::post('/{distributionAssignment}/jadwal-ditinjau', 'acknowledgeScheduleChange')->name('.schedule');
    });

    // Pengajuan pengadaan aset (AD-29).
    Route::prefix('pengadaan')->name('pengadaan')->controller(Admin\PengadaanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::patch('/{procurementRequest}', 'update')->name('.update');
        Route::post('/{procurementRequest}/batalkan', 'cancel')->name('.cancel');
        Route::post('/{procurementRequest}/salin', 'copy')->name('.copy');
        Route::get('/{procurementRequest}/lampiran/{attachment}', 'attachment')->name('.attachment');
    });

    // Inventaris perangkat dan label QR (AD-30).
    Route::prefix('inventaris')->name('inventaris')->controller(Admin\InventarisController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::get('/templat', 'importTemplate')->name('.template');
        Route::post('/impor', 'import')->name('.import');
        Route::get('/label', 'labels')->name('.labels');
        Route::patch('/{device}', 'update')->name('.update');
        Route::post('/{device}/status', 'status')->name('.status');
        Route::post('/{device}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/{device}/aktifkan', 'activate')->name('.activate');
    });

    // Profil dan notifikasi Admin (AD-40).
    Route::get('/akun/profil', [Admin\AkunSayaController::class, 'profile'])->name('profil');
    Route::put('/akun/profil', [Admin\AkunSayaController::class, 'updateProfile'])->name('profil.update');
    Route::get('/notifikasi', [Admin\AkunSayaController::class, 'notifications'])->name('notifikasi');

    // Akun pengguna (AD-36) dan riwayat perubahan operasional (AD-39).
    Route::prefix('pengaturan')->name('pengaturan.')->controller(Admin\AkunPenggunaController::class)->group(function () {
        Route::get('/akun', 'index')->name('akun');
        Route::post('/akun', 'store')->name('akun.store');
        Route::post('/akun/{user}/nonaktifkan', 'deactivate')->name('akun.deactivate');
        Route::post('/akun/{user}/aktifkan', 'reactivate')->name('akun.reactivate');
        Route::post('/akun/{user}/atur-ulang', 'resetPassword')->name('akun.reset');
        Route::get('/riwayat', 'history')->name('riwayat');
    });

    // Peninjauan komponen honorarium dan parameter kebijakan, hanya baca (AD-28).
    Route::prefix('pengaturan')->name('pengaturan.')->controller(Admin\PengaturanKebijakanController::class)->group(function () {
        Route::get('/parameter', 'parameters')->name('parameter');
        Route::get('/parameter/{policyParameter:key}', 'parameter')->name('parameter.show');
        Route::get('/komponen-honor', 'components')->name('komponen');
        Route::get('/komponen-honor/{honorComponent}', 'component')->name('komponen.show');
    });

    // Pengaturan: daftar rujukan perangkat (AD-34). {kind} = jenis-perangkat | kategori-kendala.
    Route::prefix('pengaturan')->name('pengaturan')->controller(Admin\PengaturanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/rujukan/{kind}', 'store')->name('.store');
        Route::patch('/rujukan/butir/{item}', 'update')->name('.update');
        Route::post('/rujukan/butir/{item}/geser/{arah}', 'move')->whereIn('arah', ['naik', 'turun'])->name('.move');
        Route::post('/rujukan/butir/{item}/nonaktifkan', 'deactivate')->name('.deactivate');
        Route::post('/rujukan/butir/{item}/aktifkan', 'activate')->name('.activate');
        Route::delete('/rujukan/butir/{item}', 'destroy')->name('.destroy');
    });

    // Kesiapan operasional dan kendala nonperangkat (AD-10).
    Route::prefix('kesiapan-operasional')->name('kesiapan-operasional')->controller(Admin\KesiapanController::class)->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/pertemuan/{meeting}/koreksi', 'correct')->name('.correct');
        Route::post('/kendala', 'storeIssue')->name('.issues.store');
        Route::post('/kendala/{issue}', 'updateIssue')->name('.issues.update');
    });

    // Penyusunan (AD-07) dan penerbitan (AD-08) jadwal. Kepemilikan objek per sekolah diperiksa di controller (404).
    Route::prefix('jadwal')->name('jadwal')->controller(Admin\JadwalController::class)->group(function () {
        Route::get('/', 'index')->middleware('remember.term')->name('');
        Route::post('/{school}', 'store')->name('.store');
        Route::put('/{school}/{schedule}/baris', 'assignRow')->name('.rows.assign');
        Route::delete('/{school}/{schedule}/baris/{row}', 'clearRow')->name('.rows.clear');
        Route::post('/{school}/{schedule}/selesaikan', 'complete')->name('.complete');
        Route::post('/{school}/{schedule}/kembalikan', 'returnToDraft')->name('.return');
        Route::post('/{school}/{schedule}/terbitkan', 'publish')->name('.publish');
        Route::post('/{school}/{schedule}/pertemuan/{meeting}/jadwal-ulang', 'rescheduleMeeting')->name('.meetings.reschedule');
        Route::post('/{school}/{schedule}/pertemuan/{meeting}/batalkan', 'cancelMeeting')->name('.meetings.cancel');
        Route::put('/{school}/{schedule}/kurir/{weekday}', 'saveCourierDay')->whereNumber('weekday')->name('.courier.day');
        Route::put('/{school}/{schedule}/pertemuan/{meeting}/kurir', 'saveMeetingCourier')->name('.courier.meeting');
    });

    // Menu yang modulnya belum dibangun: satu halaman kerangka, rute dibuat dari AdminMenu agar
    // daftar rute tidak dapat berbeda dari sidebar. Ganti dengan controller sendiri per modul.
    foreach (AdminMenu::placeholderSlugs() as $slug) {
        Route::get("/{$slug}", Admin\PlaceholderController::class)->defaults('slug', $slug)->name($slug);
    }
});

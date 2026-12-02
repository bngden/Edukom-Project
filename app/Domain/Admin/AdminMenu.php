<?php

namespace App\Domain\Admin;

/**
 * Satu-satunya sumber menu Admin: dipakai sidebar layout, pendaftaran rute, dan halaman kerangka,
 * agar urutan menu dan daftar halaman tidak dapat berbeda.
 *
 * Urutan grup dan butir mengikuti design.md bagian 8 (menu terkunci: tidak ditambah, dihapus, atau
 * diurutkan ulang) dan urutan data-path pada ekspor Stitch. Kolom `srs` memuat kode kebutuhan Admin
 * dari docs/srs/SRS_Edukom_Revisi.md; `waiting` menyebut modul yang harus aktif lebih dulu.
 */
class AdminMenu
{
    /**
     * @return array<string, list<array{slug: string, label: string, icon: string, srs: string, title: string, waiting: string|null}>>
     */
    public static function groups(): array
    {
        return [
            'Utama' => [
                self::item('beranda', 'Beranda', 'home', '', 'Beranda', null),
                self::item('tindak-lanjut', 'Tindak Lanjut', 'notifications_active', 'AD-14', 'Daftar Tindak Lanjut', 'penanda Perlu Ditinjau dari modul Penjadwalan, Presensi, dan Aset'),
            ],
            'Data Induk' => [
                self::item('sekolah-mitra', 'Sekolah Mitra', 'domain', 'AD-01', 'Data Sekolah Mitra dan Kerja Sama', 'modul Administrasi Pembelajaran'),
                self::item('peserta-kelas', 'Peserta & Kelas', 'description', 'AD-02', 'Formulir, Kelas, dan Peserta', 'modul Administrasi Pembelajaran'),
                self::item('program', 'Program', 'co_present', 'AD-03', 'Program Pembelajaran', 'modul Administrasi Pembelajaran'),
                self::item('kelompok', 'Kelompok', 'swap_horiz', 'AD-04', 'Pembagian Kelompok dan Perencanaan Sesi', 'data peserta (AD-02) dan program (AD-03)'),
                self::item('tentor', 'Tentor', 'person', 'AD-05', 'Data dan Status Keaktifan Tentor', 'modul Administrasi Pembelajaran'),
            ],
            'Penjadwalan' => [
                self::item('kesepakatan-kalender', 'Kesepakatan & Kalender', 'event_available', 'AD-06', 'Kesepakatan Jadwal, Jam Sekolah, dan Tanggal Tidak Efektif', 'data sekolah mitra (AD-01)'),
                self::item('jadwal', 'Jadwal', 'event_available', 'AD-07, AD-08', 'Penyusunan, Penerbitan, dan Penjadwalan Ulang Jadwal', 'kelompok (AD-04), tentor (AD-05), dan kesepakatan jadwal (AD-06)'),
                self::item('kesiapan-operasional', 'Kesiapan Operasional', 'pin_drop', 'AD-09', 'Pemantauan Kesiapan Operasional', 'jadwal terbit (AD-07) dan inventaris perangkat (AD-29)'),
            ],
            'Administrasi' => [
                self::item('kewajiban-dokumen', 'Kewajiban Dokumen', 'description', 'AD-10', 'Kewajiban Dokumen dan Status Kelengkapan Administrasi', 'data tentor (AD-05) dan program (AD-03)'),
                self::item('verifikasi-dokumen', 'Verifikasi Dokumen', 'check_circle', 'AD-11', 'Verifikasi Dokumen Administrasi Tentor', 'unggahan dokumen tentor (TN) dan kewajiban dokumen (AD-10)'),
                self::item('kegiatan-penilaian', 'Kegiatan Penilaian', 'edit_note', 'AD-12', 'Pengelolaan Kegiatan Penilaian', 'program (AD-03) dan kelompok (AD-04)'),
                self::item('verifikasi-laporan', 'Verifikasi Laporan', 'content_paste', 'AD-13', 'Verifikasi Laporan Pertemuan', 'laporan pertemuan dari tentor (TN-07)'),
            ],
            'Izin & Pengganti' => [
                self::item('pengesahan-pengganti', 'Pengesahan Pengganti', 'published_with_changes', 'AD-15, AD-16', 'Peninjauan Izin dan Pengesahan Tentor Pengganti', 'pengajuan izin tentor (TN-09 sampai TN-12)'),
                self::item('tanpa-pengganti', 'Tanpa Pengganti', 'warning', 'AD-17', 'Penanganan Izin tanpa Pengganti', 'pengajuan izin tentor (TN-09 sampai TN-12)'),
                self::item('rekap-izin', 'Rekap Izin', 'format_list_bulleted', 'AD-18', 'Pemantauan Rekap Izin dan Penggantian', 'riwayat izin dan penggantian (AD-15 sampai AD-17)'),
            ],
            'Presensi & Honor' => [
                self::item('presensi-harian', 'Presensi Harian', 'pin_drop', 'AD-19', 'Pemantauan Presensi Harian', 'presensi tentor (TN-13) dan jadwal terbit (AD-07)'),
                self::item('koreksi-presensi', 'Koreksi Presensi', 'edit_note', 'AD-20', 'Peninjauan Koreksi Presensi', 'pengajuan koreksi dari tentor (TN-13)'),
                self::item('validasi-presensi', 'Validasi Presensi', 'check_circle', 'AD-21', 'Validasi Presensi', 'presensi harian (AD-19)'),
                self::item('periode-rekap', 'Periode & Rekap', 'history', 'AD-22', 'Rekap Presensi dan Penutupan Periode', 'presensi tervalidasi (AD-21)'),
                self::item('honorarium', 'Honorarium', 'toll', 'AD-23, AD-24', 'Perhitungan Honorarium, Pengajuan, dan Pemantauan Slip', 'rekap periode (AD-22); komponen honor dan parameter sudah tersedia dari irisan Owner'),
                self::item('sanggahan', 'Sanggahan', 'balance', 'AD-25', 'Penanganan Sanggahan Honorarium', 'slip honorarium terbit (AD-24)'),
                self::item('pembayaran', 'Pembayaran', 'payments', 'AD-26', 'Pencatatan Pembayaran Honorarium', 'honorarium disetujui Owner (OW-07)'),
            ],
            'Aset' => [
                self::item('inventaris', 'Inventaris', 'inventory_2', 'AD-29', 'Inventaris Perangkat dan Label QR', 'daftar rujukan perangkat (AD-33)'),
                self::item('pengadaan', 'Pengadaan', 'shopping_cart', 'AD-28', 'Pengajuan Pengadaan Aset', 'daftar rujukan perangkat (AD-33); keputusan oleh Owner (OW-09)'),
                self::item('distribusi', 'Distribusi', 'laptop_chromebook', 'AD-30, AD-31', 'Penugasan Distribusi dan Pemantauan Serah Terima', 'inventaris (AD-29) dan jadwal terbit (AD-07)'),
                self::item('laporan-kendala', 'Laporan Kendala', 'warning', 'AD-32', 'Verifikasi Laporan Kendala Perangkat', 'laporan kendala dari tentor atau kurir (AD-29)'),
            ],
            'Lainnya' => [
                self::item('laporan-ekspor', 'Laporan & Ekspor', 'ios_share', 'AD-34', 'Pencarian dan Ekspor Laporan Administrasi', 'data operasional dari modul di atas'),
                self::item('pengaturan', 'Pengaturan', 'tune', 'AD-33, AD-27', 'Daftar Rujukan Perangkat serta Peninjauan Komponen Honor dan Parameter', 'modul Aset untuk daftar rujukan perangkat (AD-33)'),
            ],
        ];
    }

    /**
     * Ikon tiap grup, dipakai sidebar saat grupnya tertutup (mengikuti ekspor Stitch).
     *
     * @return array<string, string>
     */
    public static function groupIcons(): array
    {
        return [
            'Utama' => 'home',
            'Data Induk' => 'domain',
            'Penjadwalan' => 'event_available',
            'Administrasi' => 'description',
            'Izin & Pengganti' => 'published_with_changes',
            'Presensi & Honor' => 'pin_drop',
            'Aset' => 'inventory_2',
            'Lainnya' => 'more_horiz',
        ];
    }

    /**
     * Isi tombol aksi utama "+ Buat Baru" di atas sidebar (design.md bagian 8).
     *
     * Tiap butir menunjuk slug menu; yang halamannya belum ada tampil redup, sehingga daftar ini
     * ikut lengkap sendiri saat modulnya dibangun. `fragment` membuka dialog tambah di halaman tujuan.
     *
     * @return list<array{label: string, slug: string, icon: string, fragment: string|null}>
     */
    public static function createActions(): array
    {
        return [
            ['label' => 'Sekolah mitra', 'slug' => 'sekolah-mitra', 'icon' => 'domain', 'fragment' => 'tambah-sekolah'],
            ['label' => 'Siswa', 'slug' => 'peserta-kelas', 'icon' => 'person', 'fragment' => 'tambah-siswa'],
            ['label' => 'Kelas', 'slug' => 'peserta-kelas', 'icon' => 'description', 'fragment' => 'tambah-kelas'],
            ['label' => 'Jadwal', 'slug' => 'jadwal', 'icon' => 'event_available', 'fragment' => null],
            ['label' => 'Tentor', 'slug' => 'tentor', 'icon' => 'person', 'fragment' => null],
            ['label' => 'Pengajuan pengadaan', 'slug' => 'pengadaan', 'icon' => 'shopping_cart', 'fragment' => null],
        ];
    }

    /**
     * Navigasi bawah di layar HP (design.md bagian 8): Beranda, Tindak Lanjut, Jadwal, lalu Menu.
     * Butir "Menu" membuka drawer dan ditangani langsung di layout.
     *
     * @return list<array{label: string, slug: string, icon: string}>
     */
    public static function bottomNav(): array
    {
        $items = self::items();

        return array_map(
            fn (string $slug) => ['label' => $items[$slug]['label'], 'slug' => $slug, 'icon' => $items[$slug]['icon']],
            ['beranda', 'tindak-lanjut', 'jadwal'],
        );
    }

    /**
     * Butir menu per slug, untuk pendaftaran rute dan halaman kerangka.
     *
     * @return array<string, array{slug: string, label: string, icon: string, srs: string, title: string, waiting: string|null}>
     */
    public static function items(): array
    {
        return array_column(array_merge(...array_values(self::groups())), null, 'slug');
    }

    /**
     * Slug yang sudah punya halaman sendiri (rutenya didaftarkan terpisah di routes/web.php).
     * Modul baru menambah slug-nya di sini agar keluar dari daftar kerangka.
     *
     * @var list<string>
     */
    public const IMPLEMENTED = ['beranda', 'sekolah-mitra', 'peserta-kelas', 'program', 'kelompok', 'tentor', 'kesepakatan-kalender'];

    /**
     * Slug yang halamannya masih berupa kerangka.
     *
     * @return list<string>
     */
    public static function placeholderSlugs(): array
    {
        return array_values(array_diff(array_keys(self::items()), self::IMPLEMENTED));
    }

    /**
     * @return array{slug: string, label: string, icon: string, srs: string, title: string, waiting: string|null}
     */
    private static function item(string $slug, string $label, string $icon, string $srs, string $title, ?string $waiting): array
    {
        return compact('slug', 'label', 'icon', 'srs', 'title', 'waiting');
    }
}

<?php

namespace App\Domain\Admin;

/**
 * Satu-satunya sumber menu Admin: dipakai sidebar layout, pendaftaran rute, dan halaman kerangka,
 * agar urutan menu dan daftar halaman tidak dapat berbeda.
 *
 * Urutan grup dan butir mengikuti design.md bagian 8 dan ekspor Stitch v2 (menu tidak ditambah atau
 * dihapus; revisi desain v2 memindahkan Kelompok dari Data Induk ke Penjadwalan dan menamai butir
 * `program` sebagai "Modul Siswa", slug dan rute tidak berubah). Kolom `srs` memuat kode kebutuhan Admin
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
                self::item('tindak-lanjut', 'Tindak Lanjut', 'notifications_active', 'AD-15', 'Daftar Tindak Lanjut', 'penanda Perlu Ditinjau dari modul Penjadwalan, Presensi, dan Aset'),
            ],
            'Data Induk' => [
                self::item('sekolah-mitra', 'Sekolah Mitra', 'domain', 'AD-01', 'Data Sekolah Mitra dan Kerja Sama', 'modul Administrasi Pembelajaran'),
                self::item('peserta-kelas', 'Peserta & Kelas', 'description', 'AD-02', 'Formulir, Kelas, dan Peserta', 'modul Administrasi Pembelajaran'),
                self::item('program', 'Modul Siswa', 'co_present', 'AD-03', 'Katalog Program dan Pemantauan Target', 'modul Administrasi Pembelajaran'),
                self::item('tentor', 'Tentor', 'person', 'AD-05', 'Data dan Status Keaktifan Tentor', 'modul Administrasi Pembelajaran'),
            ],
            'Penjadwalan' => [
                self::item('kelompok', 'Kelompok', 'swap_horiz', 'AD-04', 'Pembagian Kelompok dan Perencanaan Sesi', 'data peserta (AD-02) dan program (AD-03)'),
                self::item('kesepakatan-kalender', 'Kesepakatan & Kalender', 'event_available', 'AD-06', 'Kesepakatan Jadwal, Jam Sekolah, dan Tanggal Tidak Efektif', 'data sekolah mitra (AD-01)'),
                self::item('jadwal', 'Jadwal', 'event_available', 'AD-07, AD-08, AD-09', 'Penyusunan, Penerbitan, dan Penjadwalan Ulang Jadwal', 'kelompok (AD-04), tentor (AD-05), dan kesepakatan jadwal (AD-06)'),
                self::item('kesiapan-operasional', 'Kesiapan Operasional', 'pin_drop', 'AD-10', 'Pemantauan Kesiapan Operasional', 'jadwal terbit (AD-08) dan inventaris perangkat (AD-30)'),
            ],
            'Administrasi' => [
                self::item('kewajiban-dokumen', 'Kewajiban Dokumen', 'description', 'AD-11', 'Kewajiban Dokumen dan Status Kelengkapan Administrasi', 'data tentor (AD-05) dan program (AD-03)'),
                self::item('kelengkapan-administrasi', 'Kelengkapan Administrasi', 'fact_check', 'AD-11', 'Rekap Kelengkapan Administrasi Tentor', 'kewajiban dokumen (AD-11) dan verifikasi dokumen (AD-12)'),
                self::item('verifikasi-dokumen', 'Verifikasi Dokumen', 'check_circle', 'AD-12', 'Verifikasi Dokumen Administrasi Tentor', 'unggahan dokumen tentor (TN) dan kewajiban dokumen (AD-11)'),
                self::item('kegiatan-penilaian', 'Kegiatan Penilaian', 'edit_note', 'AD-13', 'Pengelolaan Kegiatan Penilaian', 'program (AD-03) dan kelompok (AD-04)'),
                self::item('verifikasi-laporan', 'Verifikasi Laporan', 'content_paste', 'AD-14', 'Verifikasi Laporan Pertemuan', 'laporan pertemuan dari tentor (TN-07)'),
            ],
            'Izin & Pengganti' => [
                self::item('pengesahan-pengganti', 'Pengesahan Pengganti', 'published_with_changes', 'AD-16, AD-17', 'Peninjauan Izin dan Pengesahan Tentor Pengganti', 'pengajuan izin tentor (TN-09 sampai TN-12)'),
                self::item('tanpa-pengganti', 'Tanpa Pengganti', 'warning', 'AD-18', 'Penanganan Izin tanpa Pengganti', 'pengajuan izin tentor (TN-09 sampai TN-12)'),
                self::item('rekap-izin', 'Rekap Izin', 'format_list_bulleted', 'AD-19', 'Pemantauan Rekap Izin dan Penggantian', 'riwayat izin dan penggantian (AD-16 sampai AD-18)'),
            ],
            'Presensi & Honor' => [
                self::item('presensi-harian', 'Presensi Harian', 'pin_drop', 'AD-20', 'Pemantauan Presensi Harian', 'presensi tentor (TN-13) dan jadwal terbit (AD-08)'),
                self::item('koreksi-presensi', 'Koreksi Presensi', 'edit_note', 'AD-21', 'Peninjauan Koreksi Presensi', 'pengajuan koreksi dari tentor (TN-13)'),
                self::item('validasi-presensi', 'Validasi Presensi', 'check_circle', 'AD-22', 'Validasi Presensi', 'presensi harian (AD-20)'),
                self::item('periode-rekap', 'Periode & Rekap', 'history', 'AD-23', 'Rekap Presensi dan Penutupan Periode', 'presensi tervalidasi (AD-22)'),
                self::item('honorarium', 'Honorarium', 'toll', 'AD-24, AD-25', 'Perhitungan Honorarium, Pengajuan, dan Pemantauan Slip', 'rekap periode (AD-23); komponen honor dan parameter sudah tersedia dari irisan Owner'),
                self::item('sanggahan', 'Sanggahan', 'balance', 'AD-26', 'Penanganan Sanggahan Honorarium', 'slip honorarium terbit (AD-25)'),
                self::item('pembayaran', 'Pembayaran', 'payments', 'AD-27', 'Pencatatan Pembayaran Honorarium', 'honorarium disetujui Owner (OW-07)'),
            ],
            'Aset' => [
                self::item('inventaris', 'Inventaris', 'inventory_2', 'AD-30', 'Inventaris Perangkat dan Label QR', 'daftar rujukan perangkat (AD-34)'),
                self::item('pengadaan', 'Pengadaan', 'shopping_cart', 'AD-29', 'Pengajuan Pengadaan Aset', 'daftar rujukan perangkat (AD-34); keputusan oleh Owner (OW-09)'),
                self::item('distribusi', 'Distribusi', 'laptop_chromebook', 'AD-31, AD-32', 'Penugasan Distribusi dan Pemantauan Serah Terima', 'inventaris (AD-30) dan jadwal terbit (AD-08)'),
                self::item('laporan-kendala', 'Laporan Kendala', 'warning', 'AD-33', 'Verifikasi Laporan Kendala Perangkat', 'laporan kendala dari tentor atau kurir (AD-30)'),
            ],
            'Lainnya' => [
                self::item('laporan-ekspor', 'Laporan & Ekspor', 'ios_share', 'AD-35', 'Pencarian dan Ekspor Laporan Administrasi', 'data operasional dari modul di atas'),
                self::item('pengaturan', 'Pengaturan', 'tune', 'AD-34, AD-28', 'Daftar Rujukan Perangkat serta Peninjauan Komponen Honor dan Parameter', 'modul Aset untuk daftar rujukan perangkat (AD-34)'),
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
    public const IMPLEMENTED = ['beranda', 'sekolah-mitra', 'peserta-kelas', 'program', 'kelompok', 'tentor', 'kesepakatan-kalender', 'jadwal', 'tindak-lanjut', 'kesiapan-operasional', 'pengaturan', 'inventaris', 'pengadaan', 'distribusi', 'laporan-kendala', 'kewajiban-dokumen', 'kelengkapan-administrasi', 'kegiatan-penilaian', 'verifikasi-dokumen', 'verifikasi-laporan', 'pengesahan-pengganti', 'tanpa-pengganti', 'rekap-izin', 'presensi', 'koreksi-presensi', 'periode-rekap', 'honorarium', 'sanggahan', 'pembayaran', 'laporan-ekspor'];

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

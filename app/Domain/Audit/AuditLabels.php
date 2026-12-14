<?php

namespace App\Domain\Audit;

use Illuminate\Support\Str;

/**
 * Label bahasa Indonesia untuk kode aksi dan jenis objek riwayat perubahan. Kode tak dikenal ditampilkan apa adanya.
 */
class AuditLabels
{
    private const ACTIONS = [
        'policy_parameter.version_created' => 'Menetapkan nilai',
        'policy_parameter.version_cancelled' => 'Membatalkan nilai terjadwal',
        'honor_component.created' => 'Menambah komponen',
        'honor_component.updated' => 'Mengubah komponen',
        'honor_component.deactivated' => 'Menonaktifkan komponen',
        'honor_component.deactivation_cancelled' => 'Membatalkan penonaktifan',
        'honor_component.version_created' => 'Menetapkan tarif',
        'honor_component.version_cancelled' => 'Membatalkan tarif terjadwal',
        'transport_tier_set.version_created' => 'Menetapkan tingkatan jarak',
        'transport_tier_set.version_cancelled' => 'Membatalkan tingkatan jarak terjadwal',
        'leave_rejection_reason.created' => 'Menambah alasan',
        'leave_rejection_reason.updated' => 'Mengubah alasan',
        'leave_rejection_reason.reordered' => 'Mengubah urutan alasan',
        'leave_rejection_reason.deactivated' => 'Menonaktifkan alasan',
        'leave_rejection_reason.activated' => 'Mengaktifkan alasan',
        'leave_rejection_reason.deleted' => 'Menghapus alasan',
        'device_reference.created' => 'Menambah butir rujukan perangkat',
        'device_reference.renamed' => 'Mengubah nama butir rujukan perangkat',
        'device_reference.reordered' => 'Mengubah urutan rujukan perangkat',
        'device_reference.deactivated' => 'Menonaktifkan butir rujukan perangkat',
        'device_reference.activated' => 'Mengaktifkan butir rujukan perangkat',
        'device_reference.deleted' => 'Menghapus butir rujukan perangkat',
        'procurement_request.submitted' => 'Mengajukan pengadaan aset',
        'procurement_request.updated' => 'Mengubah pengajuan pengadaan',
        'procurement_request.cancelled' => 'Membatalkan pengajuan pengadaan',
        'procurement_request.approved' => 'Menyetujui pengajuan pengadaan',
        'procurement_request.rejected' => 'Menolak pengajuan pengadaan',
        'procurement_request.revoked' => 'Membatalkan keputusan pengadaan',
        'distribution.created' => 'Membuat penugasan distribusi',
        'distribution.updated' => 'Mengubah penugasan distribusi',
        'distribution.courier_changed' => 'Mengganti Kurir penugasan',
        'distribution.cancelled' => 'Membatalkan penugasan distribusi',
        'distribution.unit_added' => 'Menambah unit penugasan',
        'distribution.unit_removed' => 'Mengeluarkan unit penugasan',
        'distribution.schedule_changed' => 'Jadwal penugasan berubah',
        'distribution.schedule_change_acknowledged' => 'Meninjau perubahan jadwal penugasan',
        'distribution.started' => 'Penugasan distribusi dimulai',
        'distribution.unit_scanned' => 'Unit dipindai',
        'distribution.unit_rejected' => 'Unit ditolak saat pemindaian',
        'distribution.unit_not_found' => 'Unit dilaporkan tidak ditemukan',
        'distribution.unit_lost_confirmed' => 'Menyatakan unit hilang',
        'device_issue.reported' => 'Membuat laporan kendala perangkat',
        'device_issue.rejected' => 'Menolak laporan kendala',
        'device_issue.confirmed' => 'Mengonfirmasi kerusakan perangkat',
        'device_issue.closed' => 'Menutup laporan kendala',
        'repair_ticket.unrepairable_proposed' => 'Tiket diajukan tidak dapat diperbaiki',
        'repair_ticket.unrepairable_confirmed' => 'Mengonfirmasi tidak dapat diperbaiki',
        'assessment_activity.created' => 'Membuat kegiatan penilaian',
        'assessment_activity.updated' => 'Mengubah kegiatan penilaian',
        'assessment_activity.activated' => 'Mengaktifkan kegiatan penilaian',
        'assessment_activity.deactivated' => 'Menonaktifkan kegiatan penilaian',
        'meeting_report.reviewed' => 'Memutuskan verifikasi laporan Pertemuan',
        'meeting_report.reopened' => 'Membuka kembali laporan Pertemuan',
        'meeting_report.not_held' => 'Mencatat Pertemuan Tidak Terlaksana',
        'substitute_request.sent' => 'Mengirim permintaan kesediaan pengganti',
        'substitute_request.cancelled' => 'Membatalkan permintaan kesediaan',
        'replacement.escalated' => 'Meneruskan izin tanpa pengganti kepada Owner',
        'replacement.escalated_auto' => 'Eskalasi otomatis izin tanpa pengganti',
        'replacement.owner_decided' => 'Owner memutuskan izin tanpa pengganti',
        'replacement.decision_applied' => 'Mencatat keputusan Owner pada jadwal',
        'user.created' => 'Membuat akun',
        'user.invitation_sent' => 'Mengirim undangan aktivasi',
        'user.activated' => 'Mengaktifkan akun',
        'user.deactivated' => 'Menonaktifkan akun',
        'user.reactivated' => 'Mengaktifkan kembali akun',
        'user.profile_updated' => 'Mengubah profil',
        'user.password_reset' => 'Mengatur ulang kata sandi',
        'report.exported' => 'Mengekspor laporan rinci',
        'report.prepared' => 'Menyiapkan berkas ekspor laporan rinci',
        'leave_recap.exported' => 'Mengekspor rekap izin dan penggantian',
        'asset.exported' => 'Mengekspor daftar aset dan perangkat',
        'payroll_objection.request_info' => 'Meminta informasi tambahan sanggahan',
        'payroll_objection.reject' => 'Menolak sanggahan honorarium',
        'payroll_objection.accept' => 'Menerima sanggahan dan mengusulkan penyesuaian',
        'payroll_objection.withdrawn' => 'Tentor menarik sanggahan honorarium',
        'payroll_objection.submitted' => 'Tentor mengajukan sanggahan honorarium',
        'payroll_objection.owner_decided' => 'Owner memutuskan usulan penyesuaian',
        'payroll_slip.receipt_confirmed' => 'Tentor mengonfirmasi penerimaan honorarium',
        'payroll_payment.recorded' => 'Mencatat pembayaran honorarium',
        'payroll_payment.voided' => 'Membatalkan catatan pembayaran honorarium',
        'payroll_payment.planned' => 'Menetapkan rencana tanggal pembayaran',
        'payroll.submitted' => 'Mengajukan honorarium kepada Owner',
        'payroll.withdrawn' => 'Menarik pengajuan honorarium',
        'payroll.rejected' => 'Owner menolak honorarium',
        'payroll.approved' => 'Owner menyetujui honorarium',
        'payroll.slips_issued' => 'Menerbitkan slip honorarium',
        'payroll.slip_revised' => 'Merevisi slip honorarium',
        'payroll.calculated' => 'Menghitung honorarium',
        'payroll.recalculated' => 'Menghitung ulang honorarium',
        'payroll.adjusted' => 'Menyesuaikan honorarium',
        'payroll_period.closed' => 'Menutup periode penggajian',
        'payroll_period.reopened' => 'Membuka kembali periode penggajian',
        'period_recap.exported' => 'Mengekspor rekap presensi periode',
        'attendance.invalidated_on_close' => 'Menandai presensi tidak sah saat periode ditutup',
        'attendance.auto_validated' => 'Mengesahkan presensi otomatis',
        'attendance.marked_absent' => 'Menandai Tidak Hadir',
        'attendance.decided' => 'Menetapkan status presensi',
        'attendance_correction.accepted' => 'Menerima koreksi presensi',
        'attendance_correction.rejected' => 'Menolak koreksi presensi',
        'attendance_correction.info_requested' => 'Meminta informasi tambahan koreksi presensi',
        'replacement.approved' => 'Mengesahkan tentor pengganti',
        'replacement.corrected' => 'Mengoreksi pengesahan tentor pengganti',
        'replacement.leave_rejected' => 'Menolak izin tentor',
        'replacement.candidate_rejected' => 'Menolak calon pengganti',
        'replacement.assigned_directly' => 'Menetapkan pengganti langsung',
        'replacement.leave_cancelled' => 'Membatalkan izin yang disetujui',
        'document_submission.submitted' => 'Mengunggah dokumen',
        'curriculum_attachment.uploaded' => 'Mengunggah lampiran kurikulum',
        'document_submission.reviewed' => 'Memutuskan verifikasi dokumen',
        'document_type.updated' => 'Mengubah pengaturan jenis dokumen',
        'document_obligation.cancelled' => 'Membatalkan kewajiban dokumen',
        'administration.corrected' => 'Mengoreksi status kelengkapan administrasi',
        'distribution.completed' => 'Penugasan distribusi selesai',
        'device.created' => 'Mendaftarkan perangkat',
        'device.updated' => 'Mengubah data perangkat',
        'device.status_changed' => 'Mengubah status perangkat',
        'device.deactivated' => 'Menonaktifkan perangkat',
        'device.activated' => 'Mengaktifkan perangkat',
        'device.label_printed' => 'Mencetak label perangkat',
        'device_import.completed' => 'Mengunggah berkas perangkat',
        'retention.purged' => 'Membersihkan data lama',
        'tutor.contact_updated' => 'Mengubah kontak tentor',
        'attendance_correction.withdrawn' => 'Menarik pengajuan koreksi presensi',
        'leave.submitted' => 'Mengajukan izin',
        'leave.withdrawn' => 'Menarik pengajuan izin',
        'substitute_request.withdrawn' => 'Calon membatalkan kesediaan',
        'leave.no_substitute_marked' => 'Menandai tanpa pengganti',
        'attendance.clarified' => 'Mengisi klarifikasi sesi',
        'assessment_entry.changed' => 'Mengubah nilai/portofolio siswa',
        'meeting_report.submitted' => 'Mengirim laporan Pertemuan',
        'lesson_plan.saved' => 'Menyimpan materi rencana',
        'attendance.checked_in' => 'Presensi masuk tentor',
        'attendance.checked_out' => 'Presensi pulang tentor',
        'tutor.availability_confirmed' => 'Mengonfirmasi ketersediaan tentor',
        'audit.purged' => 'Menghapus riwayat lama',
        'access.denied' => 'Akses ditolak',
        'auth.account_locked' => 'Akun terkunci',
    ];

    public const SUBJECT_TYPES = [
        'policy_parameter' => 'Parameter kebijakan',
        'honor_component' => 'Komponen honor',
        'leave_rejection_reason' => 'Alasan penolakan',
        'device_reference' => 'Rujukan perangkat',
        'device' => 'Perangkat',
        'assessment_activity' => 'Kegiatan penilaian',
        'document_type' => 'Jenis dokumen',
        'curriculum_attachment' => 'Lampiran kurikulum',
        'payroll_slip' => 'Slip honorarium',
        'meeting_report' => 'Laporan Pertemuan',
        'meeting_lesson_plan' => 'Materi rencana',
        'replacement_case' => 'Kasus penggantian',
        'substitute_request' => 'Permintaan kesediaan',
        'leave_request' => 'Pengajuan izin',
        'document_obligation' => 'Kewajiban dokumen',
        'device_issue_report' => 'Laporan kendala',
        'repair_ticket' => 'Tiket perbaikan',
        'distribution_assignment' => 'Penugasan distribusi',
        'procurement_request' => 'Pengajuan pengadaan',
        'retention_run' => 'Pembersihan data',
        'payroll_period' => 'Periode penggajian',
    ];

    private const FIELDS = [
        'value' => 'Nilai', 'amount' => 'Nominal', 'name' => 'Nama', 'description' => 'Deskripsi',
        'effective_from' => 'Berlaku mulai', 'tiers' => 'Tingkatan', 'sort_order' => 'Urutan', 'is_active' => 'Aktif',
        'deactivated_from' => 'Nonaktif mulai', 'cancelled_at' => 'Dibatalkan', 'basis' => 'Dasar perhitungan',
        'counts' => 'Jumlah', 'kind' => 'Jenis daftar', 'asset_code' => 'Kode aset', 'number' => 'Nomor pengajuan', 'items' => 'Kebutuhan', 'attachments' => 'Lampiran', 'device_type_id' => 'Jenis perangkat', 'brand' => 'Merek', 'model_name' => 'Tipe', 'serial_number' => 'Nomor seri', 'acquired_on' => 'Tanggal perolehan', 'condition' => 'Kondisi', 'school_id' => 'Lokasi', 'notes' => 'Catatan', 'note' => 'Catatan', 'codes' => 'Kode aset', 'file' => 'Berkas', 'saved' => 'Tersimpan', 'rejected' => 'Ditolak', 'status' => 'Status', 'ids' => 'Urutan',
    ];

    public static function action(string $code): string
    {
        return self::ACTIONS[$code] ?? $code;
    }

    public static function subjectType(?string $type): ?string
    {
        return $type === null ? null : (self::SUBJECT_TYPES[$type] ?? Str::of(class_basename($type))->snake(' ')->ucfirst()->toString());
    }

    public static function field(string $key): string
    {
        return self::FIELDS[$key] ?? Str::of($key)->replace('_', ' ')->ucfirst()->toString();
    }

    public static function value(mixed $value): string
    {
        return match (true) {
            $value === null => '—',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }
}

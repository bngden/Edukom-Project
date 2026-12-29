<?php

namespace App\Domain\Reporting;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Policy\PolicyParameters;
use App\Exceptions\ApiException;
use App\Jobs\PrepareReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Facades\Storage;

/**
 * Pencarian dan ekspor laporan rinci Admin (AD-35). Ekspor langsung dibatasi `export_row_limit` (K6); di atas batas,
 * pengguna mempersempit penyaring atau menyiapkan berkas di latar belakang dan diberi tahu saat siap.
 */
class ReportExports
{
    public const PREVIEW_ROWS = 50;

    public const FILTERS = ['from', 'to', 'school_id', 'class_id', 'group_id', 'tutor_id', 'status', 'academic_year'];

    public static function title(string $type): string
    {
        return ReportCatalog::TYPES[$type];
    }

    /** @return array{title: string, headers: list<string>, total: int, rows: list<list<string|int>>, empty: bool} */
    public static function preview(string $type, array $filters): array
    {
        $data = ReportCatalog::build($type, $filters);

        return ['title' => self::title($type), 'headers' => $data['headers'], 'total' => count($data['rows']),
            'rows' => array_slice($data['rows'], 0, self::PREVIEW_ROWS), 'empty' => $data['rows'] === []];
    }

    public static function limit(): ?int
    {
        $v = app(PolicyParameters::class)->getOrNull('export_row_limit');

        return $v === null ? null : (int) $v;
    }

    /**
     * Ekspor langsung. Melebihi batas → 409 EXPORT_TOO_LARGE.
     *
     * @return array{title: string, filters: list<array{0: string, 1: string}>, exporter: string, at: string, headers: list<string>, rows: list<list<string|int>>}
     */
    public static function export(string $type, array $filters, User $user): array
    {
        $data = ReportCatalog::build($type, $filters);
        $limit = self::limit();

        if ($limit !== null && count($data['rows']) > $limit) {
            throw ApiException::conflict('Hasil '.count($data['rows'])." baris melebihi batas ekspor langsung {$limit} baris. Persempit penyaring atau siapkan berkas ekspor.", [], 'EXPORT_TOO_LARGE');
        }

        return self::document($type, $filters, $user, $data, 'report.exported');
    }

    /** @return array{title: string, filters: list<array{0: string, 1: string}>, exporter: string, at: string, headers: list<string>, rows: list<list<string|int>>} */
    private static function document(string $type, array $filters, User $user, array $data, string $action): array
    {
        $doc = ['title' => self::title($type), 'filters' => ReportCatalog::filterLines($filters), 'exporter' => $user->name, 'at' => now()->format('d/m/Y H:i'),
            'headers' => $data['headers'], 'rows' => $data['rows']];

        // Laporan nilai dan portofolio membawa semester, header berkelompok, dan baris ringkasan untuk cetak sesuai template.
        if (isset($data['term'])) {
            $doc['filters'] = [...$doc['filters'], ['Semester', $data['term'][1]->label().', tahun ajaran '.$data['term'][0]]];
        }
        foreach (['groups', 'summary'] as $extra) {
            if (isset($data[$extra])) {
                $doc[$extra] = $data[$extra];
            }
        }

        Audit::record($action, ['type' => 'report', 'label' => $doc['title']], null, ['Baris' => count($data['rows']), 'Penyaring' => collect($doc['filters'])->map(fn ($f) => $f[0].': '.$f[1])->join('; ')]);

        return $doc;
    }

    /** Baris CSV: judul, penyaring, pengekspor, waktu, lalu tabel (AC-AD-35.6). @return list<list<string|int>> */
    public static function csvLines(array $doc): array
    {
        return [[$doc['title']], ...$doc['filters'], ['Diekspor oleh', $doc['exporter']], ['Waktu ekspor', $doc['at']], [], $doc['headers'], ...$doc['rows']];
    }

    public static function printHtml(array $doc): string
    {
        return view('admin.laporan-cetak', ['doc' => $doc])->render();
    }

    public static function prepare(string $type, string $format, array $filters, User $user): ReportExport
    {
        $export = ReportExport::query()->create(['user_id' => $user->id, 'type' => $type, 'format' => $format, 'filters' => $filters, 'status' => 'pending']);
        PrepareReportExport::dispatch($export->id);

        return $export;
    }

    /** Dipanggil job: bangun berkas, simpan, lalu beri tahu pengguna. */
    public static function generate(ReportExport $export): void
    {
        $user = User::query()->findOrFail($export->user_id);

        try {
            $data = ReportCatalog::build($export->type, $export->filters);
            $doc = self::document($export->type, $export->filters, $user, $data, 'report.prepared');

            if ($export->format === 'print') {
                $path = "exports/{$export->id}.html";
                Storage::disk('local')->put($path, self::printHtml($doc));
            } else {
                $path = "exports/{$export->id}.csv";
                $h = fopen('php://temp', 'w+');
                fwrite($h, "\xEF\xBB\xBF");
                foreach (self::csvLines($doc) as $l) {
                    fputcsv($h, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $l), ';');
                }
                rewind($h);
                Storage::disk('local')->put($path, stream_get_contents($h));
                fclose($h);
            }

            $export->update(['status' => 'ready', 'file_path' => $path, 'row_count' => count($data['rows']), 'ready_at' => now()]);
            Notifier::send($user, new EdukomNotification('report.export_ready', 'Berkas ekspor siap diunduh', $doc['title'].' ('.count($data['rows']).' baris) siap diunduh.', 'report_export', $export->id));
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            Notifier::send($user, new EdukomNotification('report.export_failed', 'Ekspor gagal disiapkan', self::title($export->type).' gagal disiapkan. Coba lagi atau persempit penyaring.', 'report_export', $export->id));
        }
    }

    /** Hanya pemilik ekspor yang dapat mengunduh (AC-AD-35.7). */
    public static function file(ReportExport $export, User $user): array
    {
        if ($export->user_id !== $user->id) {
            throw ApiException::forbidden('Berkas ekspor ini bukan milik Anda.');
        }

        if ($export->status !== 'ready' || ! Storage::disk('local')->exists((string) $export->file_path)) {
            throw ApiException::conflict('Berkas ekspor belum siap diunduh.', [], 'EXPORT_NOT_READY');
        }

        return ['content' => Storage::disk('local')->get($export->file_path), 'name' => str($export->type)->slug().'-'.now()->format('Ymd-His').($export->format === 'print' ? '.html' : '.csv'), 'format' => $export->format];
    }
}

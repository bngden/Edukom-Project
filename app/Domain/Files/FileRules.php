<?php

namespace App\Domain\Files;

use App\Domain\Policy\PolicyParameters;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Aturan umum berkas unggahan (AD-38): jenis dan ukuran mengikuti parameter kebijakan (`evidence_file_rule`)
 * atau pengaturan jenis dokumen; berkas yang tidak sesuai ditolak beserta alasannya.
 */
class FileRules
{
    /** Peran yang boleh membuka berkas data kesehatan, mis. surat keterangan sakit (AC-AD-38.4). */
    public const HEALTH_VIEWERS = [Role::Admin, Role::Owner];

    /** @return array{extensions: list<string>, max_size_mb: int, max_files: int} */
    public static function evidence(): array
    {
        $rule = app(PolicyParameters::class)->getOrNull('evidence_file_rule');

        return is_array($rule) ? $rule : ['extensions' => ['jpg', 'png', 'pdf'], 'max_size_mb' => 5, 'max_files' => 5];
    }

    /** @param array{extensions: list<string>, max_size_mb: int}|null $rule Null = aturan berkas bukti. */
    public static function reject(UploadedFile $file, ?array $rule = null): ?string
    {
        $rule ??= self::evidence();
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = array_map('strtolower', $rule['extensions']);
        $allowed = in_array('jpg', $allowed, true) ? [...$allowed, 'jpeg'] : $allowed;

        if (! in_array($ext, $allowed, true)) {
            return 'Jenis berkas .'.($ext ?: '?').' tidak diterima. Gunakan: '.implode(', ', $rule['extensions']).'.';
        }

        if ($file->getSize() > $rule['max_size_mb'] * 1024 * 1024) {
            return 'Ukuran berkas melebihi batas '.$rule['max_size_mb'].' MB.';
        }

        return null;
    }

    /** Berkas data kesehatan hanya untuk Admin dan Owner; berkas lain mengikuti wewenang atas data terkait. */
    public static function canOpenHealthFile(User $user): bool
    {
        return in_array($user->role, self::HEALTH_VIEWERS, true);
    }
}

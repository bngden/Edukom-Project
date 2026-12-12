<?php

namespace App\Enums;

/**
 * Jenis daftar rujukan perangkat (AD-34): jenis perangkat dan kategori kendala perangkat.
 */
enum DeviceReferenceKind: string
{
    case DeviceType = 'device_type';
    case IssueCategory = 'issue_category';

    public function label(): string
    {
        return match ($this) {
            self::DeviceType => 'Jenis perangkat',
            self::IssueCategory => 'Kategori kendala perangkat',
        };
    }

    /**
     * Segmen URL halaman dan API.
     */
    public function slug(): string
    {
        return match ($this) {
            self::DeviceType => 'jenis-perangkat',
            self::IssueCategory => 'kategori-kendala',
        };
    }

    /**
     * Segmen URL API (`/api/v1/device-references/{kind}`).
     */
    public function apiSlug(): string
    {
        return match ($this) {
            self::DeviceType => 'device-types',
            self::IssueCategory => 'issue-categories',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $case) {
            if (in_array($slug, [$case->slug(), $case->apiSlug(), $case->value], true)) {
                return $case;
            }
        }

        return null;
    }
}

<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Leader = 'leader';
    case PicKonten = 'pic_konten';
    case PicIklan = 'pic_iklan';
    case PicArtikel = 'pic_artikel';
    case PicVideo = 'pic_video';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin/Manager',
            self::Leader => 'Team Leader',
            self::PicKonten => 'PIC Konten',
            self::PicIklan => 'PIC Iklan',
            self::PicArtikel => 'PIC Artikel',
            self::PicVideo => 'PIC Video',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Akses penuh: semua jadwal, pengguna, laporan, audit log.',
            self::Leader => 'Semua jadwal semua PIC, buat/edit/hapus, kelola pengguna.',
            self::PicKonten => 'Semua tipe jadwal (artikel, iklan, video) — buat/edit/hapus.',
            self::PicIklan => 'Hanya jadwal iklan — buat/edit/hapus.',
            self::PicArtikel => 'Hanya jadwal artikel — buat/edit/hapus.',
            self::PicVideo => 'Hanya jadwal video — buat/edit/hapus.',
        };
    }

    /**
     * Content types this role may open and edit. Admin and leader get everything.
     * PIC Konten covers every stream; the other PIC roles are locked to one type each.
     *
     * @return list<ContentType>
     */
    public function types(): array
    {
        return match ($this) {
            self::PicArtikel => [ContentType::Artikel],
            self::PicIklan => [ContentType::Iklan],
            self::PicVideo => [ContentType::Video],
            default => ContentType::cases(),
        };
    }

    /** Only these roles see rows assigned to other PICs, and manage accounts/reports. */
    public function isManager(): bool
    {
        return $this === self::Admin || $this === self::Leader;
    }
}

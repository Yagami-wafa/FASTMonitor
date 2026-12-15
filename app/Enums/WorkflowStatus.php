<?php

namespace App\Enums;

enum WorkflowStatus: string
{
    case Belum = 'BELUM BUAT';
    case Proses = 'PROSES';
    case Sudah = 'SUDAH';

    public function label(): string
    {
        return $this->value;
    }

    /** Badge token used by resources/views/partials/badge.blade.php */
    public function token(): string
    {
        return match ($this) {
            self::Belum => 'belum',
            self::Proses => 'proses',
            self::Sudah => 'sudah',
        };
    }

    public function isDone(): bool
    {
        return $this === self::Sudah;
    }
}

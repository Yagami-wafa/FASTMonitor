<?php

namespace App\Enums;

enum ImagePosition: string
{
    case Atas = 'atas';
    case Bawah = 'bawah';
    case Kiri = 'kiri';
    case Kanan = 'kanan';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}

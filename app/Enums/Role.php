<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Leader = 'leader';
    case Pic = 'pic';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin/Manager',
            self::Leader => 'Team Leader',
            self::Pic => 'PIC',
        };
    }

    public function canManageSchedule(): bool
    {
        return $this !== self::Pic;
    }
}

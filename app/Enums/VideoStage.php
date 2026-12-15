<?php

namespace App\Enums;

enum VideoStage: string
{
    case Ide = 'ide';
    case Script = 'script';
    case Shooting = 'shooting';
    case Editing = 'editing';
    case Upload = 'upload';
    case Tayang = 'tayang';

    public function label(): string
    {
        return match ($this) {
            self::Ide => 'Ide',
            self::Script => 'Script',
            self::Shooting => 'Shooting',
            self::Editing => 'Editing',
            self::Upload => 'Upload',
            self::Tayang => 'Tayang',
        };
    }

    public function weight(): int
    {
        return array_search($this, self::cases(), true);
    }
}

<?php

namespace App\Models;

use App\Enums\ImagePosition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetLink extends Model
{
    /** @use HasFactory<\Database\Factories\AssetLinkFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'image_position' => ImagePosition::class,
        ];
    }

    public function contentItem(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return $this->preview_path !== null && (bool) preg_match('/\.(jpe?g|png|gif|webp|avif)$/i', $this->preview_path);
    }
}

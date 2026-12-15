<?php

namespace App\Http\Controllers;

use App\Enums\ImagePosition;
use App\Models\AssetLink;
use App\Models\ContentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function store(Request $request, ContentItem $item): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->seesAllContent() || $item->pic === $user->name, 403);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:2048', 'required_without:preview'],
            'preview' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096', 'required_without:url'],
            'image_position' => ['nullable', Rule::enum(ImagePosition::class)],
        ]);

        $path = $request->hasFile('preview')
            ? $request->file('preview')->store('uploads', 'public')
            : null;

        $item->assets()->create([
            'label' => $data['label'] ?? null,
            'url' => $data['url'] ?? Storage::disk('public')->url($path),
            'preview_path' => $path,
            'image_position' => $data['image_position'] ?? $item->image_position,
            'uploaded_by' => $user->id,
        ]);

        return back()->with('ok', 'Bukti/link tersimpan.');
    }

    public function destroy(Request $request, AssetLink $asset): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->canManageSchedule() || $asset->uploaded_by === $user->id,
            403
        );

        if ($asset->preview_path) {
            Storage::disk('public')->delete($asset->preview_path);
        }

        $asset->delete();

        return back()->with('ok', 'Bukti dihapus.');
    }
}
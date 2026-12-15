<?php

namespace App\Http\Controllers;

use App\Models\Keyword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeywordController extends Controller
{
    public function index(Request $request): View
    {
        return view('keywords.index', [
            'keywords' => Keyword::query()
                ->when($request->filled('bank'), fn ($q) => $q->where('bank', $request->string('bank')))
                ->when($request->filled('q'), fn ($q) => $q->where('keyword', 'like', '%'.$request->string('q').'%'))
                ->orderBy('bank')
                ->orderBy('keyword')
                ->paginate(50)
                ->withQueryString(),
            'banks' => Keyword::query()->distinct()->orderBy('bank')->pluck('bank'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:50'],
            'keyword' => ['required', 'string', 'max:255'],
            'theme' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        Keyword::updateOrCreate(
            ['bank' => $data['bank'], 'keyword' => $data['keyword']],
            ['theme' => $data['theme'] ?? null, 'notes' => $data['notes'] ?? null]
        );

        return back()->with('ok', 'Keyword tersimpan.');
    }

    public function destroy(Keyword $keyword): RedirectResponse
    {
        $keyword->delete();

        return back()->with('ok', 'Keyword dihapus.');
    }

    /** Build a ChatGPT prompt from theme/title/keyword — returned to the form via fetch(). */
    public function generatePrompt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:artikel,iklan,video'],
            'bank' => ['nullable', 'string', 'max:50'],
        ]);

        $keywords = Keyword::query()
            ->when($data['bank'] ?? null, fn ($q, $bank) => $q->where('bank', $bank))
            ->inRandomOrder()
            ->limit(6)
            ->pluck('keyword');

        $kind = match ($data['type'] ?? 'artikel') {
            'iklan' => 'copy iklan media sosial',
            'video' => 'naskah video pendek',
            default => 'artikel SEO',
        };

        $prompt = collect([
            'Buatkan '.$kind.' dalam Bahasa Indonesia.',
            filled($data['theme'] ?? null) ? 'Tema: '.$data['theme'].'.' : null,
            filled($data['title'] ?? null) ? 'Judul: '.$data['title'].'.' : null,
            $keywords->isNotEmpty() ? 'Gunakan kata kunci berikut secara natural: '.$keywords->implode(', ').'.' : null,
            'Panjang 600-800 kata, gaya informatif dan mudah dipahami, sertakan 5 poin utama dan CTA di akhir.',
        ])->filter()->implode("\n");

        return response()->json(['prompt' => $prompt, 'keywords' => $keywords]);
    }
}
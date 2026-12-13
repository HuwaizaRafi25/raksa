<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\EventPresenter;
use App\Services\Raksa\VolcanoFacts;
use Illuminate\Contracts\View\View;

class VolcanoPageController extends Controller
{
    public function __construct(
        private readonly EventPresenter $presenter
    ) {}

    /** GET /gunung-api */
    public function index(): View
    {
        $eruptions = HazardEvent::query()
            ->where('domain', 'volcano_ven')
            ->where('official_published_at', '>=', now()->subDay())
            ->selectRaw('volcano_code, COUNT(*) as total')
            ->groupBy('volcano_code')
            ->pluck('total', 'volcano_code');

        return view('pages.gunung-api.index', [
            // Awas di atas; yang belum diketahui di bawah, tidak dianggap Normal.
            'levels' => Volcano::query()->orderBy('name')->get()
                ->groupBy(static fn (Volcano $v): int => (int) $v->activity_level)
                ->sortKeysDesc(),
            'eruptions' => $eruptions,
            'syncedAt' => Volcano::query()->whereNotNull('activity_level')->max('synced_at'),
        ]);
    }

    /** GET /gunung-api/{code} */
    public function show(string $code, VolcanoFacts $facts): View
    {
        $volcano = Volcano::query()->findOrFail(strtoupper($code));
        $var = is_array($volcano->latest_var_json) ? $volcano->latest_var_json : [];

        $events = HazardEvent::query()
            ->where('volcano_code', $volcano->code)
            ->orderByDesc('official_published_at')
            ->limit(60)
            ->get();

        return view('pages.gunung-api.show', [
            'volcano' => $volcano,
            'facts' => ['Aktivitas' => $facts->activity($volcano), 'Tentang gunung' => $facts->identity($volcano), 'Di sekitarnya' => $facts->surroundings($volcano)],
            'advice' => $this->presenter->points($var['recommendation_verbatim'] ?? null),
            'visual' => $this->presenter->plain($var['visual']['deskripsi'] ?? null),
            'photo' => is_string($var['visual']['foto'] ?? null) && str_starts_with($var['visual']['foto'], 'https://') ? $var['visual']['foto'] : null,
            'climatology' => $this->presenter->plain($var['klimatologi']['deskripsi'] ?? null),
            'seismicity' => $this->presenter->points($var['seismicity_raw'] ?? null),
            // Peringatan penerbangan mengulang letusan yang sama; tetap ada di arsip laporan.
            'reports' => $events->where('domain', '!=', 'volcano_vona')->take(12)->map(fn (HazardEvent $e): array => $this->presenter->present($e)),
            'eruptions' => $events
                ->where('domain', 'volcano_ven')
                ->filter(static fn (HazardEvent $e): bool => $e->official_published_at?->gte(now()->subDays(3)) ?? false)
                ->map(fn (HazardEvent $e): array => $this->presenter->present($e))
                ->values(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\HazardEvent;
use App\Models\Volcano;
use App\Services\Raksa\EventPresenter;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReportPageController extends Controller
{
    /** Jenis yang laporannya terikat ke satu gunung; null = semua jenis. */
    private const VOLCANO_TYPES = [null, 'letusan', 'abu-penerbangan'];

    public function __construct(
        private readonly EventPresenter $presenter
    ) {}

    /** GET /laporan */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $base = HazardEvent::query()
            ->when($filters['q'], fn (Builder $q, string $text) => $q->where(function (Builder $q) use ($text): void {
                $like = '%' . addcslashes($text, '%_\\') . '%';
                $q->where('title', 'like', $like)->orWhere('summary_text', 'like', $like);
            }))
            // Tanggal yang dipilih warga adalah tanggal WIB; penyimpanan memakai UTC.
            ->when($filters['dari'], fn (Builder $q, string $day) => $q->where('official_published_at', '>=', Carbon::parse($day, 'Asia/Jakarta')->startOfDay()->utc()))
            ->when($filters['sampai'], fn (Builder $q, string $day) => $q->where('official_published_at', '<=', Carbon::parse($day, 'Asia/Jakarta')->endOfDay()->utc()));

        // Angka di saklar dihitung sebelum saringan khusus, sama dengan isi tab saat diketuk.
        $perDomain = (clone $base)->toBase()->selectRaw('domain, COUNT(*) as total')->groupBy('domain')->pluck('total', 'domain');
        $counts = array_map(
            static fn (array $type): int => (int) $perDomain->only($type['domains'])->sum(),
            EventPresenter::TYPES
        );

        $page = $base
            ->when($filters['jenis'], fn (Builder $q, string $type) => $q->whereIn('domain', EventPresenter::TYPES[$type]['domains']))
            ->when($filters['gunung'], fn (Builder $q, string $code) => $q->where('volcano_code', $code))
            ->when($filters['magnitudo'], fn (Builder $q, string $least) => $q->where('metric_primary', '>=', (float) $least))
            ->orderByDesc('official_published_at')
            ->paginate(40)
            ->withQueryString();

        return view('pages.laporan.index', [
            'page' => $page,
            'days' => $page->getCollection()
                ->groupBy(static fn (HazardEvent $e): string => $e->official_published_at?->timezone('Asia/Jakarta')->toDateString() ?? '')
                ->map(fn ($events) => $events->map(fn (HazardEvent $e): array => $this->presenter->present($e))),
            'counts' => $counts,
            'filters' => $filters,
            'byVolcano' => in_array($filters['jenis'], self::VOLCANO_TYPES, true),
            'volcanoes' => Volcano::query()->orderBy('name')->pluck('name', 'code'),
            'archiveStart' => HazardEvent::query()->min('official_published_at'),
            'syncedAt' => HazardEvent::query()->max('synced_at'),
        ]);
    }

    /** GET /laporan/{id} */
    public function show(string $id): View
    {
        $event = HazardEvent::query()->findOrFail($id);
        $volcano = $event->volcano_code !== null ? Volcano::query()->find($event->volcano_code) : null;

        $related = HazardEvent::query()
            ->whereKeyNot($event->id)
            ->when(
                $event->volcano_code,
                fn (Builder $q, string $code) => $q->where('volcano_code', $code),
                fn (Builder $q) => $q->where('domain', $event->domain)
            )
            ->orderByDesc('official_published_at')
            ->limit(6)
            ->get();

        return view('pages.laporan.show', [
            'report' => $this->presenter->present($event),
            'details' => $this->presenter->details($event),
            'advice' => $this->presenter->points($event->recommendation_text),
            'volcano' => $volcano,
            'related' => $related->map(fn (HazardEvent $e): array => $this->presenter->present($e)),
        ]);
    }

    /**
     * Saringan yang salah ketik diabaikan, bukan menjadi halaman galat: tautan laporan sering dibagikan ulang.
     *
     * @return array{jenis: ?string, gunung: ?string, magnitudo: ?string, q: ?string, dari: ?string, sampai: ?string}
     */
    private function filters(Request $request): array
    {
        $valid = Validator::make($request->query(), [
            'jenis' => ['string', 'in:' . implode(',', array_keys(EventPresenter::TYPES))],
            'gunung' => ['string', 'regex:/^[A-Za-z0-9_-]{2,10}$/'],
            'magnitudo' => ['string', 'in:3,4,5,6,7'],
            'q' => ['string', 'max:80'],
            'dari' => ['date_format:Y-m-d'],
            'sampai' => ['date_format:Y-m-d'],
        ])->valid();

        $filters = [];
        foreach (['jenis', 'gunung', 'magnitudo', 'q', 'dari', 'sampai'] as $key) {
            $value = is_string($valid[$key] ?? null) ? trim($valid[$key]) : '';
            $filters[$key] = $value !== '' ? $value : null;
        }

        // Saringan yang tidak berlaku untuk jenis ini dibuang agar daftar tidak kosong tanpa sebab.
        if (! in_array($filters['jenis'], self::VOLCANO_TYPES, true)) {
            $filters['gunung'] = null;
        }
        if ($filters['jenis'] !== 'gempa') {
            $filters['magnitudo'] = null;
        }

        return $filters;
    }
}

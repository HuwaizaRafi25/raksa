<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\HazardEvent;
use App\Services\Raksa\EventPresenter;
use App\Services\Raksa\EverydayAnswers;
use App\Services\Raksa\QuestionAnswerer;
use App\Services\Raksa\QuestionReader;
use App\Services\Raksa\RumorChecker;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FactCheckPageController extends Controller
{
    /** GET /cek-fakta */
    public function __invoke(Request $request, RumorChecker $checker, EventPresenter $presenter, QuestionReader $reader, QuestionAnswerer $answerer, EverydayAnswers $everyday): View
    {
        $input = $request->query('kabar');
        $rumor = is_string($input) ? mb_substr(trim($input), 0, 500) : '';

        $reading = mb_strlen($rumor) >= 4 ? $reader->read($rumor) : null;
        // Pertanyaan dijawab langsung; pernyataan (pesan berantai) dicocokkan dengan laporan.
        $emergency = $reading !== null ? $everyday->emergency($reading) : null;
        $answers = match (true) {
            $reading === null => [],
            $emergency !== null => [$emergency],
            default => $everyday->answer($reading) ?: ($reading['asks'] ? $answerer->answer($reading) : []),
        };

        return view('pages.cek-fakta', [
            'answers' => $answers,
            'fromReports' => ! in_array($reading['intent'] ?? null, ['arti', 'panduan'], true),
            'byModel' => ($reading['engine'] ?? null) === 'model',
            'rumor' => $rumor,
            'result' => $reading !== null ? $checker->check($rumor) : null,
            'releases' => HazardEvent::query()
                ->where('domain', 'press_release')
                ->orderByDesc('is_hoax_clarification')
                ->orderByDesc('official_published_at')
                ->limit(8)
                ->get()
                ->map(static fn (HazardEvent $e): array => [...$presenter->present($e), 'is_clarification' => $e->is_hoax_clarification]),
        ]);
    }
}

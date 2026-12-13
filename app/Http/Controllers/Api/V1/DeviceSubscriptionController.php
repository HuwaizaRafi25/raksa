<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceSubscribeRequest;
use App\Models\AlertDispatch;
use App\Models\DeviceSubscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceSubscriptionController extends Controller
{
    /**
     * POST /api/v1/raksa/devices/subscribe
     */
    public function subscribe(DeviceSubscribeRequest $request): JsonResponse
    {
        $uuid = strtolower((string) $request->validated('device_uuid'));

        // Normalisasi watch_points (hanya simpan slot, lat, lon — 100% anonim tanpa label/data pribadi)
        $watchPoints = collect($request->validated('watch_points'))
            ->map(static fn (array $pt): array => [
                'slot' => (int) $pt['slot'],
                'lat' => round((float) $pt['lat'], 6),
                'lon' => round((float) $pt['lon'], 6),
            ])
            ->unique('slot')
            ->sortBy('slot')
            ->values()
            ->all();

        $existing = DeviceSubscription::find($uuid);

        if (! $this->tokenMatches($request, $existing)) {
            return $this->forbidden();
        }

        // Token hanya dibuat bila klien memintanya, sekali saja.
        $token = $request->boolean('wants_token') && ! $existing?->access_token_hash ? Str::random(48) : null;

        $subscription = DeviceSubscription::updateOrCreate(
            ['device_uuid' => $uuid],
            [
                'platform' => (string) ($request->validated('platform') ?? 'android'),
                'watch_points' => $watchPoints,
                'alert_rain_slope_min' => (int) ($request->validated('alert_rain_slope_min') ?? 4),
                'accepts_drills' => $request->boolean('accepts_drills'),
                'last_seen_at' => now(),
                ...($token ? ['access_token_hash' => hash('sha256', $token)] : []),
            ]
        );

        return response()->json([
            'subscribed' => true,
            'device_uuid' => $subscription->device_uuid,
            'channel' => "raksa.device.{$subscription->device_uuid}",
            'watch_points_count' => count($watchPoints),
            // Ambang gempa kini sama untuk semua perangkat; nilainya tetap dikirim untuk aplikasi versi lama.
            'min_quake_mag' => 5.0,
            'alert_rain_slope_min' => (int) $subscription->alert_rain_slope_min,
            'accepts_drills' => (bool) $subscription->accepts_drills,
            'updated_at' => $subscription->updated_at?->timezone('Asia/Jakarta')->toIso8601String(),
            ...($token ? ['access_token' => $token] : []),
        ]);
    }

    /**
     * DELETE /api/v1/raksa/devices/{device_uuid}
     */
    public function unsubscribe(Request $request, string $deviceUuid): JsonResponse
    {
        if (! Str::isUuid($deviceUuid)) {
            return response()->json(['message' => 'Format device_uuid tidak valid.'], 422);
        }

        $uuid = strtolower($deviceUuid);

        if (! $this->tokenMatches($request, DeviceSubscription::find($uuid))) {
            return $this->forbidden();
        }

        $deleted = DeviceSubscription::where('device_uuid', $uuid)->delete();
        AlertDispatch::where('device_uuid', $uuid)->delete();

        return response()->json([
            'deleted' => $deleted > 0,
            'device_uuid' => $uuid,
        ]);
    }

    /**
     * GET /api/v1/raksa/devices/{device_uuid}/recent-alerts
     * Kesepakatan Baru #2: mengembalikan array payload alarm 2 jam terakhir
     * yang strukturnya sama persis dengan event Reverb `raksa.alert.critical`.
     * Latihan hanya disertakan bila diminta (`include_tests=1`) dan umurnya paling lama 10 menit:
     * HP yang baru menyala tetap menerima uji alarm, tetapi latihan lama tidak berbunyi lagi.
     */
    public function recentAlerts(Request $request, string $deviceUuid): JsonResponse
    {
        if (! Str::isUuid($deviceUuid)) {
            return response()->json(['message' => 'Format device_uuid tidak valid.'], 422);
        }

        $uuid = strtolower($deviceUuid);

        if (! $this->tokenMatches($request, DeviceSubscription::find($uuid))) {
            return $this->forbidden();
        }

        // Catat aktivitas perangkat jika terdaftar
        DeviceSubscription::where('device_uuid', $uuid)->update(['last_seen_at' => now()]);

        $alerts = AlertDispatch::query()
            ->where('device_uuid', $uuid)
            ->where('dispatched_at', '>=', now()->subHours(2))
            ->whereNotNull('payload')
            ->where(static fn (Builder $query): Builder => $query
                ->where('payload->domain', '!=', 'test')
                ->when($request->boolean('include_tests'), static fn (Builder $q): Builder => $q->orWhere('dispatched_at', '>=', now()->subMinutes(10))))
            ->orderByDesc('dispatched_at')
            ->limit(20)
            ->get()
            ->pluck('payload')
            ->filter(static fn ($p): bool => is_array($p))
            ->values()
            ->all();

        return response()->json([
            'device_uuid' => $uuid,
            'window_minutes' => 120,
            'alerts' => $alerts,
        ]);
    }

    private function tokenMatches(Request $request, ?DeviceSubscription $subscription): bool
    {
        $hash = $subscription?->access_token_hash;

        return ! $hash || hash_equals($hash, hash('sha256', (string) $request->bearerToken()));
    }

    private function forbidden(): JsonResponse
    {
        return response()->json(['message' => 'Token perangkat tidak cocok.'], 403);
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Radar teknisi (PRD 6.2 & R4).
 * Kandidat: verified + approved, online, slot < 2, jarak Haversine <= 15 km, urut jarak ASC.
 *
 * MySQL/PostgreSQL: jarak dihitung di SQL (ACOS dijepit LEAST/GREATEST, dibungkus subquery).
 * Driver lain (SQLite untuk test): bounding box di SQL + Haversine di PHP.
 */
final class TechnicianMatchingService
{
    public function __construct(private readonly FeeCalculatorService $calculator)
    {
    }

    /**
     * @return Collection<int, array{user: User, distance_km: float}>
     */
    public function nearby(float $lat, float $lng, ?float $radiusKm = null, int $limit = 20): Collection
    {
        $radius = $radiusKm ?? (float) config('ezcell.max_radius_km', 15);

        $candidates = $this->candidateQuery($lat, $lng, $radius);

        $rows = in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)
            ? $this->nearbyViaSql($candidates, $lat, $lng, $radius, $limit)
            : $this->nearbyViaPhp($candidates, $lat, $lng, $radius, $limit);

        if ($rows->isEmpty()) {
            return collect();
        }

        $users = User::query()
            ->with('technicianProfile')
            ->whereIn('id', $rows->pluck('id'))
            ->get()
            ->keyBy('id');

        return $rows
            ->filter(fn (array $r) => $users->has($r['id']))
            ->map(fn (array $r) => ['user' => $users[$r['id']], 'distance_km' => $r['distance_km']])
            ->values();
    }

    /** Cek apakah satu teknisi masih layak untuk lokasi tertentu (dipakai saat customer memilih). */
    public function distanceIfEligible(User $technician, float $lat, float $lng): ?float
    {
        $found = $this->nearby($lat, $lng, null, 200)
            ->first(fn (array $r) => $r['user']->id === $technician->id);

        return $found['distance_km'] ?? null;
    }

    private function candidateQuery(float $lat, float $lng, float $radius)
    {
        // Bounding box portabel: 1 derajat lintang ~ 111 km
        $latDelta = $radius / 111.0;
        $lngDelta = $radius / max(0.01, 111.320 * cos(deg2rad($lat)));

        return DB::table('users')
            ->join('technician_profiles', 'technician_profiles.user_id', '=', 'users.id')
            ->whereNull('users.deleted_at')
            ->where('users.is_verified', true)
            ->where('users.is_online', true)
            ->where('technician_profiles.verification_status', VerificationStatus::Approved->value)
            ->where('technician_profiles.active_orders_count', '<', 2)
            ->whereNotNull('users.latitude')
            ->whereNotNull('users.longitude')
            ->whereBetween('users.latitude', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('users.longitude', [$lng - $lngDelta, $lng + $lngDelta]);
    }

    private function nearbyViaSql($candidates, float $lat, float $lng, float $radius, int $limit): Collection
    {
        // Nilai float di-cast & diformat sendiri (bukan input mentah) sehingga aman diinline;
        // menghindari ambiguitas tipe parameter PDO pada PostgreSQL.
        $la = sprintf('%.8F', $lat);
        $lo = sprintf('%.8F', $lng);

        $distance = "6371 * ACOS(LEAST(1.0, GREATEST(-1.0, "
            ."COS(RADIANS({$la})) * COS(RADIANS(users.latitude)) * COS(RADIANS(users.longitude) - RADIANS({$lo})) "
            ."+ SIN(RADIANS({$la})) * SIN(RADIANS(users.latitude)))))";

        $inner = $candidates->selectRaw("users.id as id, {$distance} as distance_km");

        return DB::query()
            ->fromSub($inner, 'candidates')
            ->where('candidates.distance_km', '<=', $radius)
            ->orderBy('candidates.distance_km')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'distance_km' => round((float) $r->distance_km, 2)]);
    }

    private function nearbyViaPhp($candidates, float $lat, float $lng, float $radius, int $limit): Collection
    {
        return $candidates
            ->select('users.id', 'users.latitude', 'users.longitude')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'distance_km' => $this->calculator->calculateHaversineKm($lat, $lng, (float) $r->latitude, (float) $r->longitude),
            ])
            ->filter(fn (array $r) => $r['distance_km'] <= $radius)
            ->sortBy('distance_km')
            ->take($limit)
            ->values();
    }
}

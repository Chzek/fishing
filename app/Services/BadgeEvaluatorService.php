<?php

namespace Fishinglog\Services;

use Fishinglog\Models\Angler;
use Fishinglog\Models\AnglerBadge;
use Fishinglog\Models\Badge;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Record;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BadgeEvaluatorService
{
    /**
     * Evaluate all unearned badges for an angler and award eligible ones.
     *
     * @param Angler $angler
     * @param Record|null $triggerRecord
     * @return Collection<int, AnglerBadge>
     */
    public function evaluateAngler(Angler $angler, ?Record $triggerRecord = null): Collection
    {
        $earnedBadgeIds = AnglerBadge::where('anglers_id', $angler->id)->pluck('badge_id')->all();

        /** @var EloquentCollection<int, Badge> $candidateBadges */
        $candidateBadges = Badge::whereNotIn('id', $earnedBadgeIds)
            ->orderBy('sort_order')
            ->get();

        if ($candidateBadges->isEmpty()) {
            return collect();
        }

        // Preload angler records chronologically with related models
        /** @var EloquentCollection<int, Record> $records */
        $records = Record::where('anglers_id', $angler->id)
            ->with(['lake.fishingZone', 'fishBreed.family'])
            ->orderBy('caught', 'asc')
            ->get();

        // Batch-hydrate matching catch-date weather telemetry once (eliminates N+1 and enforces catch-date accuracy)
        Record::hydrateDailyWeatherForCollection($records);

        // Preload all expeditions once for date-window resolution (catches associate to trips by start..finish)
        /** @var EloquentCollection<int, Expedition> $allExpeditions */
        $allExpeditions = Expedition::select(['id', 'description', 'start', 'finish'])->get();

        // Preload expeditions the angler was a crew member on
        $expeditions = Expedition::whereHas('crews', function ($query) use ($angler) {
            $query->where('anglers_id', $angler->id);
        })->with(['crews'])->get();

        $newlyAwarded = collect();

        foreach ($candidateBadges as $badge) {
            $qualification = $this->qualifyBadge($badge, $angler, $records, $expeditions);

            if ($qualification !== null) {
                if ($qualification['expedition'] === null && $qualification['record'] !== null) {
                    $qualification['expedition'] = $this->resolveExpeditionForRecord($qualification['record'], $allExpeditions);
                }

                $awarded = $this->awardBadge($angler, $badge, $qualification);
                $newlyAwarded->push($awarded);
            }
        }

        return $newlyAwarded;
    }

    /**
     * Recalculate badges across all anglers or a specific angler.
     *
     * @param Angler|null $specificAngler
     * @param bool $force Clear existing earned badges first if true
     * @return array{anglers_processed: int, badges_awarded: int}
     */
    public function recalculateAll(?Angler $specificAngler = null, bool $force = false): array
    {
        $anglersQuery = $specificAngler ? Angler::where('id', $specificAngler->id) : Angler::query();
        $anglers = $anglersQuery->get();

        $badgesAwardedCount = 0;

        foreach ($anglers as $angler) {
            if ($force) {
                AnglerBadge::where('anglers_id', $angler->id)->delete();
            }

            $awarded = $this->evaluateAngler($angler);
            $badgesAwardedCount += $awarded->count();
        }

        return [
            'anglers_processed' => $anglers->count(),
            'badges_awarded' => $badgesAwardedCount,
        ];
    }

    /**
     * Check if the angler qualifies for the given badge.
     *
     * @param Badge $badge
     * @param Angler $angler
     * @param EloquentCollection<int, Record> $records
     * @param EloquentCollection<int, Expedition> $expeditions
     * @return array{record: Record|null, expedition: Expedition|null, awarded_at: Carbon, summary: string}|null
     */
    protected function qualifyBadge(
        Badge $badge,
        Angler $angler,
        EloquentCollection $records,
        EloquentCollection $expeditions
    ): ?array {
        $threshold = (float) $badge->rule_threshold;

        return match ($badge->rule_type) {
            'volume_total' => $this->evaluateVolume($badge, $records, (int) $threshold),
            'species_count' => $this->evaluateSpeciesCount($badge, $records, (int) $threshold),
            'diversity_distinct' => $this->evaluateDiversity($badge, $records, (int) $threshold),
            'diversity_families' => $this->evaluateDiversityFamilies($badge, $records, (int) $threshold),
            'cadence_distinct_days' => $this->evaluateCadence($badge, $records, (int) $threshold),
            'streak_years' => $this->evaluateStreak($badge, $records, (int) $threshold),
            'lakes_distinct' => $this->evaluateDistinctLakes($badge, $records, (int) $threshold),
            'lake_superior_catch' => $this->evaluateLakeSuperior($badge, $records),
            'new_water_first' => $this->evaluateNewWater($badge, $angler, $records),
            'weather_pressure_drop' => $this->evaluateWeatherPressureDrop($badge, $records),
            'weather_storm_rain' => $this->evaluateWeatherStorm($badge, $records),
            'fmz_distinct' => $this->evaluateFmzDistinct($badge, $records, (int) $threshold),
            'cumulative_inches' => $this->evaluateCumulativeInches($badge, $records, $threshold),
            'released_catches' => $this->evaluateReleasedCatches($badge, $records, (int) $threshold),
            'skunked_trip' => $this->evaluateSkunkedTrip($badge, $records, $expeditions),
            'crew_rank_first' => $this->evaluateCrewRank($badge, $angler, $expeditions, 1),
            'crew_rank_second' => $this->evaluateCrewRank($badge, $angler, $expeditions, 2),
            default => null,
        };
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateVolume(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        if ($records->count() >= $threshold) {
            $qualifyingRecord = $records->get($threshold - 1);
            $awardedAt = $qualifyingRecord && $qualifyingRecord->caught ? $qualifyingRecord->caught : now();

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $awardedAt,
                'summary' => "Career catch #{$threshold}: " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateSpeciesCount(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $targetSpecies = match (true) {
            str_contains($badge->slug, 'walleye') => 'Walleye',
            str_contains($badge->slug, 'pike') => 'Northern Pike',
            str_contains($badge->slug, 'bass') => 'Smallmouth Bass',
            str_contains($badge->slug, 'laker') => 'Lake Trout',
            default => null,
        };

        if ($targetSpecies === null) {
            return null;
        }

        $matchingRecords = $records->filter(function (Record $record) use ($targetSpecies) {
            return $record->fishBreed && str_contains(strtolower($record->fishBreed->name), strtolower($targetSpecies));
        })->values();

        if ($matchingRecords->count() >= $threshold) {
            $qualifyingRecord = $matchingRecords->get($threshold - 1);
            $awardedAt = $qualifyingRecord && $qualifyingRecord->caught ? $qualifyingRecord->caught : now();

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $awardedAt,
                'summary' => "Verified {$targetSpecies} #{$threshold}: " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateDiversity(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $seenBreeds = [];
        $qualifyingRecord = null;

        foreach ($records as $record) {
            if ($record->fish_breeds_id && !in_array($record->fish_breeds_id, $seenBreeds, true)) {
                $seenBreeds[] = $record->fish_breeds_id;
                if (count($seenBreeds) === $threshold) {
                    $qualifyingRecord = $record;
                    break;
                }
            }
        }

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Diversity milestone reached ({$threshold} distinct species): " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     * @return array{record: Record|null, expedition: Expedition|null, awarded_at: Carbon, summary: string}|null
     */
    protected function evaluateDiversityFamilies(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $seenFamilies = [];
        $qualifyingRecord = null;

        foreach ($records as $record) {
            $familyId = $record->fishBreed?->fish_families_id;
            if ($familyId && !in_array($familyId, $seenFamilies, true)) {
                $seenFamilies[] = $familyId;
                if (count($seenFamilies) === $threshold) {
                    $qualifyingRecord = $record;
                    break;
                }
            }
        }

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "DEI Specialist unlocked ({$threshold} distinct fish families): " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateCadence(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $seenDays = [];
        $qualifyingRecord = null;

        foreach ($records as $record) {
            $dayKey = $record->caught?->toDateString() ?? $record->caught_date;
            if ($dayKey && !in_array($dayKey, $seenDays, true)) {
                $seenDays[] = $dayKey;
                if (count($seenDays) === $threshold) {
                    $qualifyingRecord = $record;
                    break;
                }
            }
        }

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Day #{$threshold} logged on water: " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateStreak(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $years = $records->map(fn (Record $r) => $r->caught ? $r->caught->year : null)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (count($years) < $threshold) {
            return null;
        }

        $maxConsecutive = 1;
        $currentStreak = 1;
        $streakEndYear = $years[0];

        for ($i = 1; $i < count($years); $i++) {
            if ($years[$i] === $years[$i - 1] + 1) {
                $currentStreak++;
                if ($currentStreak >= $maxConsecutive) {
                    $maxConsecutive = $currentStreak;
                    $streakEndYear = $years[$i];
                }
            } else {
                $currentStreak = 1;
            }
        }

        if ($maxConsecutive >= $threshold) {
            $qualifyingRecord = $records->filter(fn (Record $r) => $r->caught?->year === $streakEndYear)->last() ?? $records->last();
            $awardedAt = $qualifyingRecord && $qualifyingRecord->caught ? $qualifyingRecord->caught : now();

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $awardedAt,
                'summary' => "Active across {$threshold} consecutive calendar years (through {$streakEndYear})",
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateDistinctLakes(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $seenLakes = [];
        $qualifyingRecord = null;

        foreach ($records as $record) {
            if ($record->lakes_id && !in_array($record->lakes_id, $seenLakes, true)) {
                $seenLakes[] = $record->lakes_id;
                if (count($seenLakes) === $threshold) {
                    $qualifyingRecord = $record;
                    break;
                }
            }
        }

        if ($qualifyingRecord !== null) {
            $lakeName = $qualifyingRecord->lake ? $qualifyingRecord->lake->name : 'Unknown Lake';

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Explored lake #{$threshold}: {$lakeName}",
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateLakeSuperior(Badge $badge, EloquentCollection $records): ?array
    {
        $qualifyingRecord = $records->first(function (Record $r) {
            return $r->lake && str_contains(strtolower($r->lake->name), 'superior');
        });

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Lake Superior open water catch: " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateNewWater(Badge $badge, Angler $angler, EloquentCollection $records): ?array
    {
        $lakeIds = $records->pluck('lakes_id')->filter()->unique()->values();
        if ($lakeIds->isEmpty()) {
            return null;
        }

        // Single aggregate query to determine earliest catch date per lake across all anglers
        $earliestDatesByLake = Record::whereIn('lakes_id', $lakeIds)
            ->whereNotNull('caught')
            ->selectRaw('lakes_id, MIN(caught) as first_caught')
            ->groupBy('lakes_id')
            ->pluck('first_caught', 'lakes_id');

        // Narrow candidate records to those matching the lake's earliest catch date
        $candidateLakeIds = [];
        foreach ($records as $record) {
            if (!$record->lakes_id || !$record->caught) {
                continue;
            }
            $firstCaught = $earliestDatesByLake[$record->lakes_id] ?? null;
            if ($firstCaught !== null && substr((string) $record->caught, 0, 10) === substr((string) $firstCaught, 0, 10)) {
                $candidateLakeIds[$record->lakes_id] = substr((string) $firstCaught, 0, 10);
            }
        }

        if (empty($candidateLakeIds)) {
            return null;
        }

        // Resolve the first record ID per candidate lake in a single batched query
        $firstRecordIdsByLake = Record::where(function ($query) use ($candidateLakeIds) {
            foreach ($candidateLakeIds as $lakeId => $date) {
                $query->orWhere(function ($sub) use ($lakeId, $date) {
                    $sub->where('lakes_id', $lakeId)->where('caught', $date);
                });
            }
        })
            ->orderBy('caught', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'lakes_id'])
            ->unique('lakes_id')
            ->pluck('id', 'lakes_id');

        foreach ($records as $record) {
            if ($record->lakes_id && isset($firstRecordIdsByLake[$record->lakes_id]) && (string) $firstRecordIdsByLake[$record->lakes_id] === (string) $record->id) {
                $lakeName = $record->lake ? $record->lake->name : 'New Water';

                return [
                    'record' => $record,
                    'expedition' => null,
                    'awarded_at' => $record->caught ?? now(),
                    'summary' => "First angler to map verified catch on {$lakeName}",
                ];
            }
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateWeatherPressureDrop(Badge $badge, EloquentCollection $records): ?array
    {
        // Search for pressure drop telemetry on the exact catch date or cold-water record context
        $qualifyingRecord = $records->first(function (Record $r) {
            if ($r->temperature && $r->temperature < 45.0) {
                return true;
            }

            $weather = $r->relationLoaded('dailyWeather') ? $r->getRelation('dailyWeather') : null;
            if ($weather !== null) {
                return $weather->pressure_trend === 'falling'
                    || ($weather->window_pressure_delta !== null && (float) $weather->window_pressure_delta < -0.05);
            }

            return false;
        });

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => 'Catch logged during rapid barometer plunge: ' . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateWeatherStorm(Badge $badge, EloquentCollection $records): ?array
    {
        // Checks for severe weather / low water temp / storm telemetry on the exact catch date
        $qualifyingRecord = $records->first(function (Record $r) {
            if ($r->temperature && $r->temperature < 50.0) {
                return true;
            }

            $weather = $r->relationLoaded('dailyWeather') ? $r->getRelation('dailyWeather') : null;
            if ($weather !== null) {
                return in_array($weather->weather_condition, ['Rain', 'Storm', 'Thunderstorm', 'Heavy Rain'], true)
                    || ($weather->wind_speed_max !== null && (float) $weather->wind_speed_max > 20.0);
            }

            return false;
        });

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => 'Storm & rough water catch: ' . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateFmzDistinct(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $seenFmzs = [];
        $qualifyingRecord = null;

        foreach ($records as $record) {
            $zoneId = $record->lake?->fishing_zone_id;
            if ($zoneId && !in_array($zoneId, $seenFmzs, true)) {
                $seenFmzs[] = $zoneId;
                if (count($seenFmzs) === $threshold) {
                    $qualifyingRecord = $record;
                    break;
                }
            }
        }

        if ($qualifyingRecord !== null) {
            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Catches across {$threshold} Fisheries Management Zones",
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateCumulativeInches(Badge $badge, EloquentCollection $records, float $threshold): ?array
    {
        $runningSum = 0.0;
        $qualifyingRecord = null;

        foreach ($records as $record) {
            $length = (float) ($record->length ?? 0.0);
            $runningSum += $length;

            if ($runningSum >= $threshold) {
                $qualifyingRecord = $record;
                break;
            }
        }

        if ($qualifyingRecord !== null) {
            $unitLabel = match (true) {
                $threshold >= 63360 => '1 mile',
                $threshold >= 3600 => round($threshold / 36) . ' yards',
                default => round($threshold / 12) . ' feet',
            };

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $qualifyingRecord->caught ?? now(),
                'summary' => "Cumulative fish yardage crossed {$unitLabel} (" . number_format($threshold) . "\")",
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Record> $records
     */
    protected function evaluateReleasedCatches(Badge $badge, EloquentCollection $records, int $threshold): ?array
    {
        $releasedRecords = $records->filter(fn (Record $r) => (bool) $r->released)->values();

        if ($releasedRecords->count() >= $threshold) {
            $qualifyingRecord = $releasedRecords->get($threshold - 1);

            $awardedAt = $qualifyingRecord && $qualifyingRecord->caught ? $qualifyingRecord->caught : now();

            return [
                'record' => $qualifyingRecord,
                'expedition' => null,
                'awarded_at' => $awardedAt,
                'summary' => "Verified release #{$threshold}: " . $this->formatRecordSummary($qualifyingRecord),
            ];
        }

        return null;
    }

    /**
     * Resolve the expedition whose start..finish date window contains the given catch record.
     *
     * @param EloquentCollection<int, Expedition> $expeditions
     */
    protected function resolveExpeditionForRecord(?Record $record, EloquentCollection $expeditions): ?Expedition
    {
        if ($record === null || $record->caught === null) {
            return null;
        }

        $caughtDate = $record->caught instanceof \DateTimeInterface
            ? $record->caught->format('Y-m-d')
            : substr((string) $record->caught, 0, 10);

        return $expeditions->first(function (Expedition $exp) use ($caughtDate): bool {
            if ($exp->start === null || $exp->finish === null) {
                return false;
            }

            $start = $exp->start->format('Y-m-d');
            $finish = $exp->finish->format('Y-m-d');

            return $caughtDate >= $start && $caughtDate <= $finish;
        });
    }

    /**
     * Count an angler's records falling inside an expedition's start..finish date window.
     *
     * @param EloquentCollection<int, Record> $records
     */
    protected function countRecordsInExpeditionWindow(EloquentCollection $records, Expedition $expedition): int
    {
        if ($expedition->start === null || $expedition->finish === null) {
            return 0;
        }

        $start = $expedition->start->format('Y-m-d');
        $finish = $expedition->finish->format('Y-m-d');

        return $records->filter(function (Record $record) use ($start, $finish): bool {
            if ($record->caught === null) {
                return false;
            }

            $caughtDate = $record->caught instanceof \DateTimeInterface
                ? $record->caught->format('Y-m-d')
                : substr((string) $record->caught, 0, 10);

            return $caughtDate >= $start && $caughtDate <= $finish;
        })->count();
    }

    /**
     * @param EloquentCollection<int, Record> $records
     * @param EloquentCollection<int, Expedition> $expeditions
     */
    protected function evaluateSkunkedTrip(Badge $badge, EloquentCollection $records, EloquentCollection $expeditions): ?array
    {
        // Requires angler to have at least 1 successful expedition with catches, plus an expedition with 0 catches
        $hasSuccessfulExpedition = $expeditions->contains(
            fn (Expedition $expedition): bool => $this->countRecordsInExpeditionWindow($records, $expedition) > 0
        );

        if (!$hasSuccessfulExpedition) {
            return null;
        }

        $skunkedExpedition = $expeditions->first(
            fn (Expedition $expedition): bool => $this->countRecordsInExpeditionWindow($records, $expedition) === 0
        );

        if ($skunkedExpedition !== null) {
            $title = $skunkedExpedition->title ?: 'Expedition';
            return [
                'record' => null,
                'expedition' => $skunkedExpedition,
                'awarded_at' => $skunkedExpedition->finish ?? $skunkedExpedition->start ?? now(),
                'summary' => "Skunked on {$title} — perseverance on the water",
            ];
        }

        return null;
    }

    /**
     * @param EloquentCollection<int, Expedition> $expeditions
     */
    protected function evaluateCrewRank(Badge $badge, Angler $angler, EloquentCollection $expeditions, int $rank): ?array
    {
        $multiCrewExpeditions = $expeditions->filter(
            fn (Expedition $exp): bool => $exp->start !== null
                && $exp->finish !== null
                && $exp->crews->pluck('anglers_id')->unique()->count() >= 2
        );

        if ($multiCrewExpeditions->isEmpty()) {
            return null;
        }

        // Single batched date-window query across all candidate expeditions (matches ExpeditionAnalyticsService)
        $windowRecords = Record::whereNotNull('caught')
            ->whereNotNull('anglers_id')
            ->where(function ($query) use ($multiCrewExpeditions): void {
                foreach ($multiCrewExpeditions as $exp) {
                    $query->orWhereBetween('caught', [
                        $exp->start->format('Y-m-d'),
                        $exp->finish->format('Y-m-d'),
                    ]);
                }
            })
            ->get(['anglers_id', 'caught']);

        foreach ($multiCrewExpeditions as $expedition) {
            $start = $expedition->start->format('Y-m-d');
            $finish = $expedition->finish->format('Y-m-d');

            $tripCounts = [];
            foreach ($windowRecords as $rec) {
                $caughtDate = $rec->caught instanceof \DateTimeInterface
                    ? $rec->caught->format('Y-m-d')
                    : substr((string) $rec->caught, 0, 10);

                if ($caughtDate >= $start && $caughtDate <= $finish) {
                    $tripCounts[$rec->anglers_id] = ($tripCounts[$rec->anglers_id] ?? 0) + 1;
                }
            }

            $leaderboard = $expedition->crews->pluck('anglers_id')->unique()->map(function ($crewAnglerId) use ($tripCounts) {
                return [
                    'angler_id' => $crewAnglerId,
                    'count' => (int) ($tripCounts[$crewAnglerId] ?? 0),
                ];
            })->sortByDesc('count')->values();

            if ($leaderboard->isEmpty()) {
                continue;
            }

            $rankedEntry = $leaderboard->get($rank - 1);
            if ($rankedEntry && $rankedEntry['angler_id'] === $angler->id && $rankedEntry['count'] > 0) {
                $title = $expedition->title ?: 'Expedition';
                $roleName = $rank === 1 ? 'Maverick (#1)' : 'Goose (#2)';

                return [
                    'record' => null,
                    'expedition' => $expedition,
                    'awarded_at' => $expedition->finish ?? now(),
                    'summary' => "{$roleName} Leaderboard finish on {$title} ({$rankedEntry['count']} catches)",
                ];
            }
        }

        return null;
    }

    /**
     * Format a concise record description string for trigger context.
     */
    protected function formatRecordSummary(?Record $record): string
    {
        if ($record === null) {
            return 'Verified Catch';
        }

        $length = $record->length ? "{$record->length}\"" : '';
        $breed = $record->fishBreed ? $record->fishBreed->name : 'Fish';
        $lake = $record->lake ? "at {$record->lake->name}" : '';

        return trim("{$length} {$breed} {$lake}");
    }

    /**
     * Persist newly awarded badge pivot record safely in a database transaction.
     *
     * @param array{record: Record|null, expedition: Expedition|null, awarded_at: Carbon, summary: string} $qualification
     */
    protected function awardBadge(Angler $angler, Badge $badge, array $qualification): AnglerBadge
    {
        return DB::transaction(function () use ($angler, $badge, $qualification) {
            return AnglerBadge::create([
                'anglers_id' => $angler->id,
                'badge_id' => $badge->id,
                'record_id' => $qualification['record']?->id,
                'expedition_id' => $qualification['expedition']?->id,
                'awarded_at' => $qualification['awarded_at'],
                'points' => $badge->points,
                'trigger_summary' => $qualification['summary'],
                'sync_status' => 'pending_upstream',
            ]);
        });
    }
}

<?php

namespace Fishinglog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $sync_status
 * @property \Illuminate\Support\Carbon|null $synced_at
 * @property string $lakes_id
 * @property \Illuminate\Support\Carbon $date
 * @property float|null $air_temp_max
 * @property float|null $air_temp_min
 * @property float|null $air_temp_mean
 * @property float|null $barometric_pressure
 * @property float|null $wind_speed_max
 * @property int|null $wind_direction_dominant
 * @property string|null $weather_condition
 * @property int|null $weather_code
 * @property array<int, array<string, mixed>>|null $hourly_telemetry
 * @property float|null $window_pressure_start
 * @property float|null $window_pressure_end
 * @property float|null $window_pressure_delta
 * @property float|null $pressure_velocity_3h
 * @property string|null $pressure_trend
 * @property-read string $wind_direction_text
 * @property-read array<string, mixed> $tactical_feeding_advice
 * @property-read \Fishinglog\Models\Lake|null $lake
 */
class LakeDailyWeather extends Model
{
    use HasFactory;
    use \Fishinglog\Traits\HasUuidAndSyncTracking;

    protected $table = 'lake_daily_weather';

    /**
     * Scalar summary columns excluding the wide 24-hour JSON hourly_telemetry blob.
     *
     * @var list<string>
     */
    public const SUMMARY_COLUMNS = [
        'id',
        'lakes_id',
        'date',
        'air_temp_max',
        'air_temp_min',
        'air_temp_mean',
        'barometric_pressure',
        'wind_speed_max',
        'wind_direction_dominant',
        'weather_condition',
        'weather_code',
        'window_pressure_start',
        'window_pressure_end',
        'window_pressure_delta',
        'pressure_velocity_3h',
        'pressure_trend',
        'sync_status',
        'synced_at',
        'created_at',
        'updated_at',
    ];

    protected $fillable = [
        'id',
        'sync_status',
        'synced_at',
        'lakes_id',
        'date',
        'air_temp_max',
        'air_temp_min',
        'air_temp_mean',
        'barometric_pressure',
        'wind_speed_max',
        'wind_direction_dominant',
        'weather_condition',
        'weather_code',
        'hourly_telemetry',
        'window_pressure_start',
        'window_pressure_end',
        'window_pressure_delta',
        'pressure_velocity_3h',
        'pressure_trend',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'air_temp_max' => 'float',
            'air_temp_min' => 'float',
            'air_temp_mean' => 'float',
            'barometric_pressure' => 'float',
            'wind_speed_max' => 'float',
            'wind_direction_dominant' => 'integer',
            'weather_code' => 'integer',
            'hourly_telemetry' => 'array',
            'window_pressure_start' => 'float',
            'window_pressure_end' => 'float',
            'window_pressure_delta' => 'float',
            'pressure_velocity_3h' => 'float',
            'synced_at' => 'datetime',
        ];
    }

    public function lake(): BelongsTo
    {
        return $this->belongsTo(Lake::class, 'lakes_id', 'id');
    }

    /**
     * Helper to get telemetry for a specific hour (0 to 23).
     */
    public function getTelemetryForHour(int $hour): ?array
    {
        if (empty($this->hourly_telemetry) || !is_array($this->hourly_telemetry)) {
            return null;
        }

        foreach ($this->hourly_telemetry as $point) {
            if (isset($point['hour']) && (int) $point['hour'] === $hour) {
                return $point;
            }
        }

        return null;
    }

    /**
     * Helper to get cardinal wind direction string (e.g. N, ENE, SW).
     */
    public function getWindDirectionTextAttribute(): string
    {
        if (is_null($this->wind_direction_dominant)) {
            return 'N/A';
        }

        $deg = $this->wind_direction_dominant;
        $directions = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
        $idx = round(($deg % 360) / 22.5) % 16;
        return $directions[$idx];
    }

    /**
     * Get tactical angling feeding intelligence based on 3-hour pressure velocity.
     *
     * @return array<string, mixed>
     */
    public function getTacticalFeedingAdviceAttribute(): array
    {
        $service = app(\Fishinglog\Services\WeatherTelemetryService::class);

        $rawStoredVelocity = $this->attributes['pressure_velocity_3h'] ?? null;
        $storedVelocity = $rawStoredVelocity !== null ? (float) $rawStoredVelocity : null;

        /** @var array<int, array<string, mixed>>|null $hourly */
        $hourly = array_key_exists('hourly_telemetry', $this->attributes) && is_array($this->hourly_telemetry)
            ? $this->hourly_telemetry
            : null;

        return $service->calculatePressureVelocity(
            $hourly,
            $this->window_pressure_delta,
            $this->pressure_trend,
            null,
            $storedVelocity
        );
    }

    /**
     * Get calculated 3-hour pressure velocity in hPa/3h.
     */
    public function getPressureVelocity3hAttribute($value = null): ?float
    {
        if ($value !== null) {
            return (float) $value;
        }

        return $this->tactical_feeding_advice['velocity_3h'] ?? null;
    }
}

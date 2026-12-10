<?php

namespace Fishinglog\Http\Controllers\Api\v1;

use Fishinglog\Http\Controllers\Controller;
use Fishinglog\Models\Angler;
use Fishinglog\Models\AnglerBadge;
use Fishinglog\Models\Badge;
use Fishinglog\Models\Crew;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\FishFamily;
use Fishinglog\Models\FishingRule;
use Fishinglog\Models\FishingZone;
use Fishinglog\Models\JournalEntry;
use Fishinglog\Models\JournalPage;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Post;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SyncApiController extends Controller
{
    /**
     * Entity key to model class mapping.
     */
    protected array $modelMap = [
        'users' => User::class,
        'anglers' => Angler::class,
        'lakes' => Lake::class,
        'fish_families' => FishFamily::class,
        'fish_breeds' => FishBreed::class,
        'lures' => Lure::class,
        'records' => Record::class,
        'expeditions' => Expedition::class,
        'crews' => Crew::class,
        'posts' => Post::class,
        'fishing_zones' => FishingZone::class,
        'fishing_rules' => FishingRule::class,
        'photos' => Photo::class,
        'journal_entries' => JournalEntry::class,
        'journal_pages' => JournalPage::class,
        'badges' => Badge::class,
        'angler_badges' => AnglerBadge::class,
    ];

    /**
     * Permitted public disk prefixes for synchronized media files.
     *
     * @var array<int, string>
     */
    private const ALLOWED_MEDIA_PREFIXES = ['photos/', 'avatars/', 'fish/', 'journals/'];

    /**
     * Permitted raster image extensions for synchronized media files.
     *
     * @var array<int, string>
     */
    private const ALLOWED_MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const MAX_BASE64_MEDIA_BYTES = 33554432; // 32 MiB

    private const MAX_TOTAL_CHUNKS = 100;

    /**
     * Validate that a media path targets an allowed directory prefix and safe image extension.
     */
    protected function isSafePublicMediaPath(string $path): bool
    {
        if (
            $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
        ) {
            return false;
        }

        $hasAllowedPrefix = false;
        foreach (self::ALLOWED_MEDIA_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $hasAllowedPrefix = true;
                break;
            }
        }

        if (!$hasAllowedPrefix) {
            return false;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, self::ALLOWED_MEDIA_EXTENSIONS, true);
    }

    /**
     * Decode and safely store a base64-encoded media payload on the public disk.
     */
    protected function storeSafeBase64Media(string $path, string $base64Payload): void
    {
        if (!$this->isSafePublicMediaPath($path)) {
            throw new \InvalidArgumentException("Rejected unsafe media sync path [{$path}].");
        }

        $decoded = base64_decode($base64Payload, true);
        if ($decoded === false || strlen($decoded) > self::MAX_BASE64_MEDIA_BYTES) {
            throw new \InvalidArgumentException("Invalid or oversized base64 media payload for [{$path}].");
        }

        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $decoded);
    }

    /**
     * Strip credentials and binary payloads before writing error telemetry.
     *
     * @param array<string, mixed> $itemData
     * @return array<string, mixed>
     */
    protected function redactItemForLog(array $itemData): array
    {
        foreach (['password', 'remember_token', 'file_base64', 'avatar_base64', 'image_base64'] as $sensitiveKey) {
            if (array_key_exists($sensitiveKey, $itemData)) {
                $itemData[$sensitiveKey] = '[REDACTED]';
            }
        }

        return $itemData;
    }

    /**
     * Check if request is authorized via NAS_API_TOKEN header or admin user.
     */
    protected function isAuthorized(Request $request): bool
    {
        $token = $request->bearerToken() ?? $request->header('X-API-TOKEN');
        $configuredToken = (string) config('services.nas.token', '');

        if (!empty($configuredToken) && !empty($token) && hash_equals($configuredToken, $token)) {
            return true;
        }

        $user = $request->user();
        return (bool) ($user && $user->isAdmin());
    }

    /**
     * Receive outbox push payload from client.
     */
    public function push(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['message' => 'Only admin users are authorized to perform database sync.'], 403);
        }

        $syncedUuids = [];
        $processedCount = 0;
        /** @var array<string, array<string, int>> $tableColumnsCache */
        $tableColumnsCache = [];

        foreach ($this->modelMap as $key => $modelClass) {
            $items = $request->input($key, []);
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $itemData) {
                $id = $itemData['id'] ?? $itemData['uuid'] ?? null;
                if (empty($id)) {
                    continue;
                }

                try {
                    // If receiving a photo or avatar with binary content, validate path/extension and store safely
                    if ($key === 'photos' && !empty($itemData['file_base64']) && !empty($itemData['path'])) {
                        $this->storeSafeBase64Media((string) $itemData['path'], (string) $itemData['file_base64']);
                    }
                    if ($key === 'journal_pages' && !empty($itemData['file_base64']) && !empty($itemData['photo_path'])) {
                        $this->storeSafeBase64Media((string) $itemData['photo_path'], (string) $itemData['file_base64']);
                    }
                    if ($key === 'anglers' && !empty($itemData['avatar_base64']) && !empty($itemData['avatar'])) {
                        $this->storeSafeBase64Media('avatars/' . basename((string) $itemData['avatar']), (string) $itemData['avatar_base64']);
                    }
                    if ($key === 'fish_breeds') {
                        if (!empty($itemData['avatar_base64']) && !empty($itemData['avatar'])) {
                            $this->storeSafeBase64Media('fish/avatars/' . basename((string) $itemData['avatar']), (string) $itemData['avatar_base64']);
                        }
                        if (!empty($itemData['image_base64']) && !empty($itemData['image'])) {
                            $this->storeSafeBase64Media('fish/' . basename((string) $itemData['image']), (string) $itemData['image_base64']);
                        }
                    }

                    $existing = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass))
                        ? $modelClass::withTrashed()->find($id)
                        : $modelClass::find($id);

                    if ($key === 'badges' && !$existing && !empty($itemData['slug'])) {
                        $existing = Badge::where('slug', $itemData['slug'])->first();
                    }

                    if ($key === 'angler_badges' && !$existing && !empty($itemData['anglers_id']) && !empty($itemData['badge_id'])) {
                        $existing = AnglerBadge::where('anglers_id', $itemData['anglers_id'])
                            ->where('badge_id', $itemData['badge_id'])
                            ->first();
                    }

                    $attributes = $itemData;
                    $attributes['id'] = $id;
                    unset($attributes['uuid']);
                    unset($attributes['file_base64']);
                    unset($attributes['avatar_base64']);
                    unset($attributes['image_base64']);

                    $attributes['sync_status'] = 'synced';
                    $attributes['synced_at'] = now();

                    if (!empty($attributes['created_at'])) {
                        $attributes['created_at'] = Carbon::parse($attributes['created_at']);
                    }
                    if (!empty($attributes['updated_at'])) {
                        $attributes['updated_at'] = Carbon::parse($attributes['updated_at']);
                    }
                    if (!empty($attributes['deleted_at'])) {
                        $attributes['deleted_at'] = Carbon::parse($attributes['deleted_at']);
                    }
                    if (!empty($attributes['email_verified_at'])) {
                        $attributes['email_verified_at'] = Carbon::parse($attributes['email_verified_at']);
                    }
                    if (!empty($attributes['caught'])) {
                        $attributes['caught'] = Carbon::parse($attributes['caught']);
                    }
                    if (!empty($attributes['awarded_at'])) {
                        $attributes['awarded_at'] = Carbon::parse($attributes['awarded_at']);
                    }

                    $entity = $existing ?? new $modelClass();
                    $tableName = $entity->getTable();
                    if (!isset($tableColumnsCache[$tableName])) {
                        $tableColumnsCache[$tableName] = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing($tableName));
                    }
                    $filtered = array_intersect_key($attributes, $tableColumnsCache[$tableName]);

                    // Strip raw array spatial location object to allow latitude/longitude to cleanly populate Spatial Point
                    if (isset($filtered['location']) && is_array($filtered['location'])) {
                        unset($filtered['location']);
                    }

                    if ($key === 'angler_badges') {
                        if (!empty($filtered['badge_id']) && !Badge::where('id', $filtered['badge_id'])->exists() && !empty($itemData['badge_slug'])) {
                            $matchedBadge = Badge::where('slug', $itemData['badge_slug'])->first();
                            if ($matchedBadge) {
                                $filtered['badge_id'] = $matchedBadge->id;
                            }
                        }
                    }

                    if ($existing) {
                        unset($filtered['id']);
                    }

                    if ($key === 'users') {
                        if (!$existing && empty($filtered['password'])) {
                            $filtered['password'] = \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32));
                        } elseif ($existing && empty($filtered['password'])) {
                            unset($filtered['password']);
                        }
                    }

                    if (!$existing) {
                        $entity->timestamps = false;
                        $entity->forceFill($filtered);
                        $entity->saveQuietly();
                        $entity->timestamps = true;
                        $syncedUuids[] = $id;
                        $processedCount++;
                    } else {
                        $incomingUpdated = isset($itemData['updated_at']) ? Carbon::parse($itemData['updated_at']) : null;
                        $localUpdated = $existing->updated_at ? Carbon::parse($existing->updated_at) : null;

                        if (!$localUpdated || ($incomingUpdated && $incomingUpdated->greaterThanOrEqualTo($localUpdated))) {
                            $entity->timestamps = false;
                            $existing->forceFill($filtered);
                            $existing->saveQuietly();
                            $existing->timestamps = true;
                        } else {
                            $existing->timestamps = false;
                            $existing->forceFill([
                                'sync_status' => 'synced',
                                'synced_at' => now(),
                            ]);
                            $existing->saveQuietly();
                            $existing->timestamps = true;
                        }

                        $syncedUuids[] = $id;
                        $processedCount++;
                    }

                    if ($key === 'journal_entries') {
                        if (isset($itemData['angler_ids']) && is_array($itemData['angler_ids'])) {
                            $entity->anglers()->sync($itemData['angler_ids']);
                        }
                        if (isset($itemData['lake_ids']) && is_array($itemData['lake_ids'])) {
                            $entity->lakes()->sync($itemData['lake_ids']);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error("Failed to process sync push item for model {$key} ID [{$id}]: " . $e->getMessage(), [
                        'exception' => $e,
                        'item_data' => is_array($itemData) ? $this->redactItemForLog($itemData) : null,
                    ]);
                    report($e);
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'synced_uuids' => $syncedUuids,
            'processed_count' => $processedCount,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Return downstream updates modified since 'since' timestamp.
     */
    public function pull(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['message' => 'Only admin users are authorized to perform database sync.'], 403);
        }

        $limit = max(0, (int) $request->query('limit', 0));

        // Lightweight connectivity probe (NasSyncService::checkConnectivity sends ?limit=1 without since)
        if ($limit === 1 && !$request->filled('since')) {
            return response()->json([
                'status' => 'ok',
                'server_timestamp' => now()->toIso8601String(),
            ]);
        }

        $sinceStr = $request->query('since');
        $since = $sinceStr ? Carbon::parse($sinceStr) : Carbon::createFromTimestamp(0);

        $payload = [];

        foreach ($this->modelMap as $key => $modelClass) {
            $query = $modelClass::where('updated_at', '>', $since);

            if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass))) {
                $query->withTrashed();
            }

            if ($limit > 0) {
                $query->limit($limit);
            }

            $items = $query->get();

            // When requested, mark served records that were pending on server as synced
            if ($request->boolean('mark_synced', false) && $items->isNotEmpty()) {
                $modelClass::whereIn('id', $items->pluck('id'))
                    ->where('sync_status', 'pending_upstream')
                    ->update([
                        'sync_status' => 'synced',
                        'synced_at' => now(),
                    ]);
            }

            $payload[$key] = $items->map(function ($item) use ($key) {
                $data = method_exists($item, 'makeVisible')
                    ? $item->makeVisible(['password', 'remember_token'])->toArray()
                    : $item->toArray();

                if (isset($data['location']) && is_array($data['location'])) {
                    unset($data['location']);
                }

                if ($key === 'photos' && !empty($item->path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->path)) {
                    $data['file_base64'] = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($item->path));
                }
                if ($key === 'journal_pages' && !empty($item->photo_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->photo_path)) {
                    $data['file_base64'] = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($item->photo_path));
                }
                if ($key === 'journal_entries') {
                    $data['angler_ids'] = $item->anglers()->pluck('anglers.id')->all();
                    $data['lake_ids'] = $item->lakes()->pluck('lakes.id')->all();
                }
                if ($key === 'angler_badges') {
                    $data['badge_slug'] = $item->badge?->slug;
                }
                if ($key === 'anglers' && !empty($item->avatar) && \Illuminate\Support\Facades\Storage::disk('public')->exists('avatars/' . $item->avatar)) {
                    $data['avatar_base64'] = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get('avatars/' . $item->avatar));
                }
                if ($key === 'fish_breeds') {
                    if (!empty($item->avatar) && \Illuminate\Support\Facades\Storage::disk('public')->exists('fish/avatars/' . $item->avatar)) {
                        $data['avatar_base64'] = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get('fish/avatars/' . $item->avatar));
                    }
                    if (!empty($item->image) && \Illuminate\Support\Facades\Storage::disk('public')->exists('fish/' . $item->image)) {
                        $data['image_base64'] = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get('fish/' . $item->image));
                    }
                }

                return $data;
            });

        }

        $payload['server_timestamp'] = now()->toIso8601String();

        return response()->json($payload);
    }

    /**
     * Verify which media files need syncing via SHA-256 hashes.
     */
    public function verifyMedia(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $media = $request->input('media', []);
        if (!is_array($media)) {
            return response()->json(['missing_paths' => []]);
        }

        $missingPaths = [];

        foreach ($media as $item) {
            $path = $item['path'] ?? null;
            $expectedHash = $item['hash'] ?? null;

            if (empty($path)) {
                continue;
            }

            // Reject directory traversal
            if (str_contains($path, '..')) {
                continue;
            }

            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                $missingPaths[] = $path;
                continue;
            }

            if (!empty($expectedHash)) {
                $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
                $actualHash = file_exists($fullPath) ? hash_file('sha256', $fullPath) : null;

                if (!$actualHash || !hash_equals($expectedHash, $actualHash)) {
                    $missingPaths[] = $path;
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'missing_paths' => $missingPaths,
        ]);
    }

    /**
     * Receive and assemble binary media chunks.
     */
    public function uploadMediaChunk(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9\-]{8,64}$/'],
            'path' => 'required|string|max:512',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => ['required', 'integer', 'min:1', 'max:' . self::MAX_TOTAL_CHUNKS],
            'file_hash' => 'required|string|max:128',
            'chunk_hash' => 'required|string|max:128',
            'chunk_data' => 'required|file|max:2048',
        ]);

        $uploadId = (string) $request->input('upload_id');
        $targetPath = (string) $request->input('path');

        if (!$this->isSafePublicMediaPath($targetPath)) {
            return response()->json(['message' => 'Invalid or disallowed media path.'], 422);
        }

        $chunkIndex = (int) $request->input('chunk_index');
        $totalChunks = (int) $request->input('total_chunks');

        if ($chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Invalid chunk index.'], 422);
        }
        $fileHash = (string) $request->input('file_hash');
        $expectedChunkHash = (string) $request->input('chunk_hash');

        $uploadedFile = $request->file('chunk_data');
        if (!$uploadedFile || !$uploadedFile->isValid()) {
            return response()->json(['message' => 'Invalid chunk file.'], 422);
        }

        $chunkContent = file_get_contents($uploadedFile->getRealPath());
        if ($chunkContent === false) {
            return response()->json(['message' => 'Could not read chunk data.'], 500);
        }

        $actualChunkHash = hash('sha256', $chunkContent);
        if (!hash_equals($expectedChunkHash, $actualChunkHash)) {
            return response()->json(['message' => 'Chunk hash mismatch.'], 422);
        }

        $tempChunkDir = storage_path("app/temp/chunks/{$uploadId}");
        if (!is_dir($tempChunkDir)) {
            mkdir($tempChunkDir, 0755, true);
        }

        file_put_contents("{$tempChunkDir}/chunk_{$chunkIndex}.bin", $chunkContent);

        $completed = ($chunkIndex + 1 === $totalChunks);

        if ($completed) {
            $assembledPath = "{$tempChunkDir}/assembled.tmp";
            $assembledHandle = fopen($assembledPath, 'wb');

            if ($assembledHandle === false) {
                return response()->json(['message' => 'Failed to assemble file.'], 500);
            }

            for ($i = 0; $i < $totalChunks; $i++) {
                $chunkFile = "{$tempChunkDir}/chunk_{$i}.bin";
                if (!file_exists($chunkFile)) {
                    fclose($assembledHandle);
                    return response()->json(['message' => "Missing chunk {$i} during assembly."], 422);
                }

                $chunkPiece = file_get_contents($chunkFile);
                if ($chunkPiece !== false) {
                    fwrite($assembledHandle, $chunkPiece);
                }
            }

            fclose($assembledHandle);

            $assembledHash = hash_file('sha256', $assembledPath);
            if (!$assembledHash || !hash_equals($fileHash, $assembledHash)) {
                @unlink($assembledPath);
                return response()->json(['message' => 'Assembled file checksum mismatch.'], 422);
            }

            // Ensure directory exists on public disk and write file
            $publicDir = dirname($targetPath);
            if ($publicDir !== '.' && !\Illuminate\Support\Facades\Storage::disk('public')->exists($publicDir)) {
                \Illuminate\Support\Facades\Storage::disk('public')->makeDirectory($publicDir);
            }

            \Illuminate\Support\Facades\Storage::disk('public')->put($targetPath, file_get_contents($assembledPath));

            // Clean up temporary chunks
            array_map('unlink', glob("{$tempChunkDir}/*.*") ?: []);
            @rmdir($tempChunkDir);
        }

        return response()->json([
            'status' => 'success',
            'upload_id' => $uploadId,
            'chunk_index' => $chunkIndex,
            'completed' => $completed,
        ]);
    }

    /**
     * Stream binary media file to client.
     */
    public function downloadMedia(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $path = (string) $request->query('path', '');
        if (!$this->isSafePublicMediaPath($path)) {
            return response()->json(['message' => 'Invalid or disallowed media path.'], 422);
        }

        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return response()->json(['message' => 'Media file not found.'], 404);
        }

        $fullPath = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
        return response()->file($fullPath);
    }
}

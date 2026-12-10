<?php

namespace Fishinglog\Http\Controllers\Api\v1;

use Fishinglog\Actions\Records\CreateCatchRecordAction;
use Fishinglog\Http\Controllers\Controller;
use Fishinglog\Http\Requests\StoreRecordRequest;
use Fishinglog\Http\Resources\RecordResource;
use Fishinglog\Models\Record;
use Illuminate\Support\Collection;

class RecordApiController extends Controller
{
    public function index()
    {
        $records = Record::with(['angler', 'lake', 'fishBreed', 'lure'])
            ->orderBy('caught', 'desc')
            ->paginate(15);

        /** @var Collection<int, Record> $collection */
        $collection = $records->getCollection();
        Record::hydrateDailyWeatherForCollection($collection);

        return RecordResource::collection($records);
    }

    public function show(Record $record)
    {
        $record->load(['angler', 'lake', 'fishBreed', 'lure']);
        Record::hydrateDailyWeatherForCollection(collect([$record]));

        return new RecordResource($record);
    }

    public function store(StoreRecordRequest $request, CreateCatchRecordAction $createRecordAction)
    {
        // 1. Check idempotency by Client UUID
        if ($request->filled('client_id')) {
            $existing = Record::where('client_id', $request->client_id)->first();
            if ($existing) {
                $existing->load(['angler', 'lake', 'fishBreed', 'lure']);
                Record::hydrateDailyWeatherForCollection(collect([$existing]));

                return (new RecordResource($existing))
                    ->additional(['status' => 'duplicate_ignored']);
            }
        }

        // 2. Fallback attribute matching guard
        $attributeMatch = Record::where('anglers_id', $request->anglers_id)
            ->where('lakes_id', $request->lakes_id)
            ->where('fish_breeds_id', $request->fish_breeds_id)
            ->where('length', $request->length)
            ->where('caught', $request->caught)
            ->first();

        if ($attributeMatch) {
            $attributeMatch->load(['angler', 'lake', 'fishBreed', 'lure']);
            Record::hydrateDailyWeatherForCollection(collect([$attributeMatch]));

            return (new RecordResource($attributeMatch))
                ->additional(['status' => 'duplicate_ignored']);
        }

        // 3. Create new record via Action (triggers CatchLoggedEvent for trophies, cache & weather)
        $record = $createRecordAction->execute($request->validated());
        $record->load(['angler', 'lake', 'fishBreed', 'lure']);
        Record::hydrateDailyWeatherForCollection(collect([$record]));

        return (new RecordResource($record))
            ->additional(['status' => 'created']);
    }
}

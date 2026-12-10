<?php

namespace Fishinglog\Http\Controllers;

use Fishinglog\Actions\Media\ProcessPhotoUploadAction;
use Fishinglog\Http\Requests\StoreFishBreedRequest;
use Fishinglog\Http\Requests\UpdateFishBreedRequest;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\FishFamily;
use Illuminate\Http\Request;

class FishBreedController extends Controller
{
    public function __construct(
        protected ProcessPhotoUploadAction $photoUploadAction
    ) {}

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $this->authorize('create', FishBreed::class);

        $breed = new FishBreed;

        return view('fish.breed.create', [
            'breed' => $breed,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Fishinglog\Http\Requests\StoreFishBreedRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreFishBreedRequest $request)
    {
        $this->authorize('create', FishBreed::class);

        $breed = new FishBreed;
        $breed->name = $request->name;
        $breed->fish_families_id = $request->fish_families_id;

        if ($request->hasFile('avatar')) {
            $avatarFile = $request->file('avatar');
            $ext = strtolower((string) $avatarFile->extension()) ?: 'jpg';
            $avatarName = 'fish_avatar_' . \Illuminate\Support\Str::uuid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $this->photoUploadAction->optimizeAndSave($avatarFile, 'fish/avatars/' . $avatarName, 600);
            $breed->avatar = $avatarName;
        }

        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');
            $ext = strtolower((string) $imageFile->extension()) ?: 'jpg';
            $imageName = 'fish_img_' . \Illuminate\Support\Str::uuid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $this->photoUploadAction->optimizeAndSave($imageFile, 'fish/' . $imageName, 1600, syncToLegacyPublic: true);
            $breed->image = $imageName;
        }

        $breed->save();

        return redirect('/fish');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \Fishinglog\Models\FishBreed  $fishBreed
     * @return \Illuminate\View\View
     */
    public function edit(FishBreed $fishBreed)
    {
        $this->authorize('update', $fishBreed);

        return view('fish.breed.edit', [
            'breed' => $fishBreed,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Fishinglog\Http\Requests\UpdateFishBreedRequest  $request
     * @param  \Fishinglog\Models\FishBreed  $fishBreed
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdateFishBreedRequest $request, FishBreed $fishBreed)
    {
        $this->authorize('update', $fishBreed);

        $fishBreed->fish_families_id = $request->fish_families_id;
        $fishBreed->name = $request->name;

        if ($request->hasFile('avatar')) {
            $avatarFile = $request->file('avatar');
            $ext = strtolower((string) $avatarFile->extension()) ?: 'jpg';
            $avatarName = 'fish_avatar_' . \Illuminate\Support\Str::uuid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $this->photoUploadAction->optimizeAndSave($avatarFile, 'fish/avatars/' . $avatarName, 600);
            $fishBreed->avatar = $avatarName;
        }

        if ($request->hasFile('image')) {
            $imageFile = $request->file('image');
            $ext = strtolower((string) $imageFile->extension()) ?: 'jpg';
            $imageName = 'fish_img_' . \Illuminate\Support\Str::uuid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $this->photoUploadAction->optimizeAndSave($imageFile, 'fish/' . $imageName, 1600, syncToLegacyPublic: true);
            $fishBreed->image = $imageName;
        }

        $fishBreed->save();

        return redirect('/fish/' . $fishBreed->id);
    }
}

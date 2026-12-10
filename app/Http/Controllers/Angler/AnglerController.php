<?php

namespace Fishinglog\Http\Controllers\Angler;

use Fishinglog\Actions\Media\ProcessPhotoUploadAction;
use Fishinglog\Http\Controllers\Controller;
use Fishinglog\Http\Requests\StoreAnglerRequest;
use Fishinglog\Http\Requests\UpdateAnglerAvatarRequest;
use Fishinglog\Http\Requests\UpdateAnglerRequest;
use Fishinglog\Models\Angler;
use Fishinglog\Models\Crew;
use Fishinglog\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnglerController extends Controller
{
    public function __construct(
        protected ProcessPhotoUploadAction $photoUploadAction
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('angler.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $this->authorize('create', Angler::class);

        $angler = new Angler;
        $users = \Fishinglog\Models\User::select('id', 'name', 'email')->orderBy('name')->get();

        return view('angler.create', [
            'angler' => $angler,
            'users' => $users,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Fishinglog\Http\Requests\StoreAnglerRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreAnglerRequest $request)
    {
        $this->authorize('create', Angler::class);

        $angler = new Angler;
        $angler->firstName = $request->firstName;
        $angler->middleName = $request->middleName;
        $angler->lastName = $request->lastName;
        $angler->user_id = $request->user()?->isAdmin() ? $request->user_id : null;
        $angler->birthdate = $request->birthdate;

        $angler->save();

        return redirect('/angler');
    }

    /**
     * Display the specified resource.
     *
     * @param  \Fishinglog\Models\Angler  $angler
     * @return \Illuminate\View\View
     */
    public function show(Angler $angler)
    {
        $records = Record::where('anglers_id', $angler->id)
            ->orderBy('caught', 'desc')
            ->with('fishBreed')
            ->take(10)
            ->get();

        $longest = Record::where('anglers_id', $angler->id)
            ->orderBy('length', 'desc')
            ->first();

        $count = Record::where('anglers_id', $angler->id)->count();

        $crews = Crew::where('anglers_id', $angler->id)->count();

        return view('angler.show', [
            'angler' => $angler,
            'records' => $records,
            'longest' => $longest,
            'count' => $count,
            'crews' => $crews,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \Fishinglog\Models\Angler  $angler
     * @return \Illuminate\View\View
     */
    public function edit(Angler $angler)
    {
        $this->authorize('update', $angler);

        $users = Auth::user()?->isAdmin()
            ? \Fishinglog\Models\User::select('id', 'name', 'email')->orderBy('name')->get()
            : collect();

        return view('angler.edit', [
            'angler' => $angler,
            'users' => $users,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Fishinglog\Http\Requests\UpdateAnglerRequest  $request
     * @param  \Fishinglog\Models\Angler  $angler
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdateAnglerRequest $request, Angler $angler)
    {
        $this->authorize('update', $angler);

        $angler->firstName = $request->firstName;
        $angler->middleName = $request->middleName;
        $angler->lastName = $request->lastName;
        if ($request->user()?->isAdmin()) {
            $angler->user_id = $request->user_id;
        }
        $angler->birthdate = $request->birthdate;

        if ($request->hasFile('avatar')) {
            $avatarFile = $request->file('avatar');
            $safeExtension = strtolower((string) $avatarFile->extension()) ?: 'jpg';
            $avatarName = 'avatar_' . \Illuminate\Support\Str::uuid() . '.' . ($safeExtension === 'jpeg' ? 'jpg' : $safeExtension);
            $this->photoUploadAction->optimizeAndSave($avatarFile, 'avatars/' . $avatarName, 600);
            $angler->avatar = $avatarName;
        }

        $angler->save();

        return redirect('/angler/' . $angler->id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \Fishinglog\Models\Angler  $angler
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Angler $angler)
    {
        $this->authorize('delete', $angler);

        $angler->delete();

        return redirect('/angler')->with('status', 'Angler profile removed successfully.');
    }

    public function updateAvatar(UpdateAnglerAvatarRequest $request)
    {
        /** @var \Fishinglog\Models\User|null $user */
        $user = Auth::user();
        $angler = $user?->angler;

        if (!$angler) {
            return back()->with('error', 'No angler profile linked to your user account.');
        }

        $avatarFile = $request->file('avatar');
        $safeExtension = strtolower((string) $avatarFile->extension()) ?: 'jpg';
        $avatarName = 'avatar_' . $angler->id . '_' . \Illuminate\Support\Str::uuid() . '.' . ($safeExtension === 'jpeg' ? 'jpg' : $safeExtension);
        $this->photoUploadAction->optimizeAndSave($avatarFile, 'avatars/' . $avatarName, 600);

        $angler->avatar = $avatarName;
        $angler->save();

        return back()->with('success', 'You have successfully uploaded your avatar.');
    }
}


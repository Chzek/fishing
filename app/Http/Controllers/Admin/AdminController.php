<?php

namespace Fishinglog\Http\Controllers\Admin;

use Fishinglog\Http\Controllers\Controller;
use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\FishFamily;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Post;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(\Fishinglog\Services\NasSyncService $syncService)
    {
        $anglers = Angler::count();
        $lakes = Lake::count();
        $expeditions = Expedition::count();
        $fishBreeds = FishBreed::count();
        $fishFamilies = FishFamily::count();
        $records = Record::count();
        $users = User::count();
        $lures = Lure::count();
        $posts = Post::count();
        $years = Record::count(DB::raw('distinct year(caught)'));
        $weatherJoinedRecordsCount = DB::table('records')
            ->join('lake_daily_weather', function ($join) {
                $join->on('records.lakes_id', '=', 'lake_daily_weather.lakes_id')
                     ->on('records.caught', '=', 'lake_daily_weather.date');
            })
            ->whereNull('records.deleted_at')
            ->count();

        $weatherCoverageRate = $records > 0 ? round(($weatherJoinedRecordsCount / $records) * 100) : 0;

        $pendingWeatherSyncCount = DB::table('records')
            ->join('lakes', 'records.lakes_id', '=', 'lakes.id')
            ->leftJoin('lake_daily_weather', function ($join) {
                $join->on('records.lakes_id', '=', 'lake_daily_weather.lakes_id')
                     ->on('records.caught', '=', 'lake_daily_weather.date');
            })
            ->whereNull('records.deleted_at')
            ->whereNull('lakes.deleted_at')
            ->whereNotNull('lakes.latitude')
            ->whereNotNull('lakes.longitude')
            ->whereNull('lake_daily_weather.id')
            ->count();

        $missingCoordsRecordsCount = DB::table('records')
            ->join('lakes', 'records.lakes_id', '=', 'lakes.id')
            ->leftJoin('lake_daily_weather', function ($join) {
                $join->on('records.lakes_id', '=', 'lake_daily_weather.lakes_id')
                     ->on('records.caught', '=', 'lake_daily_weather.date');
            })
            ->whereNull('records.deleted_at')
            ->whereNull('lakes.deleted_at')
            ->where(function ($q) {
                $q->whereNull('lakes.latitude')->orWhereNull('lakes.longitude');
            })
            ->whereNull('lake_daily_weather.id')
            ->count();

        $backupCount = 0;
        $backupSizeFormatted = '0 MB';
        $backupHealthy = true;
        try {
            $backupConfig = \Spatie\Backup\Config\Config::fromArray(config('backup'));
            $statuses = \Spatie\Backup\Tasks\Monitor\BackupDestinationStatusFactory::createForMonitorConfig($backupConfig->monitoredBackups);
            foreach ($statuses as $status) {
                $dest = $status->backupDestination();
                $backupCount += $dest->backups()->count();
                $usedBytes = $dest->usedStorage();
                $backupSizeFormatted = round($usedBytes / 1024 / 1024, 1) . ' MB';
                if (!$status->isHealthy()) {
                    $backupHealthy = false;
                }
            }
        } catch (\Throwable $e) {
            $backupHealthy = false;
            Log::warning('Failed to evaluate backup status in admin dashboard: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
        }

        $pendingSyncBreakdown = $syncService->getPendingBreakdown();

        return view('admin.index', [
            'anglers' => $anglers,
            'lakes' => $lakes,
            'expeditions' => $expeditions,
            'fishBreeds' => $fishBreeds,
            'fishFamilies' => $fishFamilies,
            'records' => $records,
            'users' => $users,
            'lures' => $lures,
            'posts' => $posts,
            'years' => $years > 0 ? $years : 1,
            'trashedCount' => Record::onlyTrashed()->count() + Lake::onlyTrashed()->count() + Angler::onlyTrashed()->count() + Lure::onlyTrashed()->count() + Expedition::onlyTrashed()->count(),
            'pendingSyncCount' => array_sum(array_column($pendingSyncBreakdown, 'count')),
            'pendingSyncBreakdown' => $pendingSyncBreakdown,
            'lastSyncedAt' => $syncService->getLastSyncedAt(),
            'syncTargetName' => $syncService->getTargetName(),
            'syncInstanceName' => $syncService->getInstanceName(),
            'weatherJoinedRecordsCount' => $weatherJoinedRecordsCount,
            'weatherCoverageRate' => $weatherCoverageRate,
            'pendingWeatherSyncCount' => $pendingWeatherSyncCount,
            'missingCoordsRecordsCount' => $missingCoordsRecordsCount,
            'unreadNotifications' => auth()->user()->unreadNotifications,
            'unlinkedUsersCount' => User::doesntHave('angler')->count(),
            'backupCount' => $backupCount,
            'backupSizeFormatted' => $backupSizeFormatted,
            'backupHealthy' => $backupHealthy,
        ]);
    }

    public function markAllNotificationsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
        return back()->with('status', 'All notifications marked as read.');
    }

    public function markNotificationRead($id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return back()->with('status', 'Notification dismissed.');
    }

    public function syncConsole()
    {
        return view('admin.sync.index');
    }

    public function triggerSync(\Fishinglog\Services\NasSyncService $syncService)
    {
        try {
            \Fishinglog\Jobs\SyncNasJob::dispatch(false);
            $targetName = $syncService->getTargetName();
            return redirect()->route('admin')->with('status', "{$targetName} Sync job queued for background execution! Synchronization will process photo payloads asynchronously.");
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch NAS sync job from admin panel: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            report($e);

            return redirect()->route('admin')->with('error', "Failed to dispatch sync job: {$e->getMessage()}");
        }
    }

    public function triggerBaselineSync(\Fishinglog\Services\NasSyncService $syncService)
    {
        try {
            \Fishinglog\Jobs\SyncNasJob::dispatch(true);
            $targetName = $syncService->getTargetName();
            return redirect()->route('admin')->with('status', "Full Baseline {$targetName} Sync job queued for background execution! Processing all models asynchronously.");
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch baseline NAS sync job from admin panel: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            report($e);

            return redirect()->route('admin')->with('error', "Failed to dispatch baseline sync job: {$e->getMessage()}");
        }
    }

    public function markAllSynced(\Fishinglog\Services\NasSyncService $syncService)
    {
        try {
            $count = $syncService->markAllSynced();
            return redirect()->route('admin')->with('status', "Successfully marked {$count} local record(s) as synced.");
        } catch (\Throwable $e) {
            Log::error('Failed to mark records synced from admin panel: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            report($e);

            return redirect()->route('admin')->with('error', "Failed to mark records synced: {$e->getMessage()}");
        }
    }

    public function triggerWeatherSync()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('weather:sync');
            return redirect()->route('admin')->with('status', 'Weather Telemetry Sync triggered successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to trigger weather sync from admin panel: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            report($e);

            return redirect()->route('admin')->with('error', "Weather sync failed: {$e->getMessage()}");
        }
    }

    public function users()
    {
        $users = User::with('angler')->orderBy('name', 'asc')->get();
        $anglers = Angler::orderBy('lastName', 'asc')->get();

        return view('admin.users.index', [
            'users' => $users,
            'anglers' => $anglers,
            'unreadNotifications' => auth()->user()->unreadNotifications,
        ]);
    }

    public function linkAngler(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'angler_id' => 'nullable|exists:anglers,id',
        ]);

        $user = User::findOrFail($request->user_id);

        // Disassociate current angler if any
        Angler::where('user_id', $user->id)->update(['user_id' => null]);

        if ($request->angler_id) {
            $angler = Angler::findOrFail($request->angler_id);
            $angler->user_id = $user->id;
            $angler->save();
        }

        // Auto-mark registration notifications for this user as read
        foreach (auth()->user()->unreadNotifications as $notification) {
            if (isset($notification->data['user_id']) && $notification->data['user_id'] == $user->id) {
                $notification->markAsRead();
            }
        }

        return redirect()->route('admin.users')->with('status', "Angler assignment updated for user {$user->name}.");
    }

    public function toggleAdmin(User $user)
    {
        // Protect preventing current logged in admin from demoting themselves accidentally
        if (auth()->id() === $user->id && $user->isAdmin()) {
            return redirect()->route('admin.users')->with('error', 'You cannot revoke your own admin rights.');
        }

        $user->type = $user->isAdmin() ? User::DEFAULT_TYPE : User::ADMIN_TYPE;
        $user->save();

        return redirect()->route('admin.users')->with('status', "Admin permissions updated for user {$user->name}.");
    }

    public function deleteUser(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('admin.users')->with('error', 'You cannot delete your own account from the admin panel.');
        }

        // Unlink associated angler if any
        Angler::where('user_id', $user->id)->update(['user_id' => null]);

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users')->with('status', "User account {$name} has been removed successfully.");
    }

    public function verifyUser(User $user)
    {
        if (!$user->isRegistered()) {
            $user->markEmailAsVerified();
            return redirect()->route('admin.users')->with('status', "User {$user->name} has been manually verified.");
        }

        return redirect()->route('admin.users')->with('status', "User {$user->name} is already verified.");
    }

    /**
     * Generate temporary password or reset links for an existing user account.
     */
    public function resetUserPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'action' => 'required|in:reset_link,temporary_password,email_link',
        ]);

        if ($request->action === 'temporary_password') {
            $tempPassword = Str::password(12, true, true, false);
            $user->forceFill([
                'password' => Hash::make($tempPassword),
                'remember_token' => Str::random(60),
            ])->save();

            return redirect()->route('admin.users')->with([
                'status' => "Temporary password generated for user {$user->name}.",
                'temp_user_name' => $user->name,
                'temp_user_email' => $user->email,
                'temp_password' => $tempPassword,
            ]);
        }

        if ($request->action === 'email_link') {
            $status = Password::sendResetLink(['email' => $user->email]);

            return redirect()->route('admin.users')->with(
                'status',
                $status === Password::RESET_LINK_SENT
                    ? "Password reset link emailed to {$user->email}."
                    : 'Failed to send reset link: ' . __($status)
            );
        }

        // Instant reset link (ready to copy)
        $token = Password::broker()->createToken($user);
        $relativeResetPath = route('password.reset', ['token' => $token, 'email' => $user->email], false);
        $localResetUrl = url($relativeResetPath);
        $nasUrlConfig = (string) config('services.nas.url', '');
        $nasBaseUrl = !empty($nasUrlConfig) ? rtrim($nasUrlConfig, '/') : rtrim((string) config('app.url', ''), '/');
        $nasResetUrl = $nasBaseUrl . $relativeResetPath;
        $preferredResetUrl = (!empty($nasUrlConfig) && $nasUrlConfig !== url('/')) ? $nasResetUrl : $localResetUrl;

        return redirect()->route('admin.users')->with([
            'status' => "Instant password reset link generated for user {$user->name}.",
            'reset_user_name' => $user->name,
            'reset_user_email' => $user->email,
            'reset_url_local' => $localResetUrl,
            'reset_url_nas' => $nasResetUrl,
            'reset_url' => $preferredResetUrl,
        ]);
    }

    public function trash()
    {
        return view('admin.trash.index', [
            'trashedCatches' => Record::onlyTrashed()->with(['angler', 'lake', 'fishBreed'])->get(),
            'trashedLakes' => Lake::onlyTrashed()->get(),
            'trashedAnglers' => Angler::onlyTrashed()->get(),
            'trashedLures' => Lure::onlyTrashed()->get(),
            'trashedExpeditions' => Expedition::onlyTrashed()->get(),
        ]);
    }

    public function restore(Request $request)
    {
        $request->validate([
            'type' => 'required|in:record,lake,angler,lure,expedition',
            'id' => 'required|string',
        ]);

        $modelClass = $this->getModelClass($request->type);
        $item = $modelClass::onlyTrashed()->findOrFail($request->id);
        $item->restore();

        return redirect()->route('admin.trash')->with('status', 'Item successfully restored from trash.');
    }

    public function forceDelete(Request $request)
    {
        $request->validate([
            'type' => 'required|in:record,lake,angler,lure,expedition',
            'id' => 'required|string',
        ]);

        $modelClass = $this->getModelClass($request->type);
        $item = $modelClass::onlyTrashed()->findOrFail($request->id);
        $item->forceDelete();

        return redirect()->route('admin.trash')->with('status', 'Item permanently deleted.');
    }

    protected function getModelClass(string $type): string
    {
        return match ($type) {
            'record' => Record::class,
            'lake' => Lake::class,
            'angler' => Angler::class,
            'lure' => Lure::class,
            'expedition' => Expedition::class,
            default => abort(400, 'Invalid type'),
        };
    }
}

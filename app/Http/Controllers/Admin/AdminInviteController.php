<?php

namespace Fishinglog\Http\Controllers\Admin;

use Fishinglog\Http\Controllers\Controller;
use Fishinglog\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

class AdminInviteController extends Controller
{
    private function consumedSignatureCacheKey(Request $request): string
    {
        return 'consumed_invite:' . hash('sha256', (string) $request->query('signature', ''));
    }

    private function resolveValidatedInviteEmail(Request $request): string
    {
        if (!$request->hasValidRelativeSignature()) {
            abort(403, 'Invalid or expired invitation link.');
        }

        $invitedEmail = strtolower(trim((string) $request->query('email', '')));
        if ($invitedEmail === '' || !filter_var($invitedEmail, FILTER_VALIDATE_EMAIL)) {
            abort(403, 'Invalid invitation email.');
        }

        if (Cache::has($this->consumedSignatureCacheKey($request)) || User::where('email', $invitedEmail)->exists()) {
            abort(403, 'This invitation link has already been used.');
        }

        return $invitedEmail;
    }

    /**
     * Send email invitation with signed registration URL.
     */
    public function invite(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
            'name' => 'required|string|max:255',
        ]);

        $normalizedEmail = strtolower(trim((string) $request->email));

        $relativeSignedPath = URL::temporarySignedRoute(
            'register.invited',
            now()->addDays(7),
            ['email' => $normalizedEmail, 'name' => $request->name],
            false
        );

        $localSignedUrl = url($relativeSignedPath);
        $nasUrlConfig = (string) config('services.nas.url', '');
        $nasBaseUrl = !empty($nasUrlConfig) ? rtrim($nasUrlConfig, '/') : rtrim((string) config('app.url', ''), '/');
        $nasSignedUrl = $nasBaseUrl . $relativeSignedPath;

        $preferredSignedUrl = (!empty($nasUrlConfig) && $nasUrlConfig !== url('/')) ? $nasSignedUrl : $localSignedUrl;

        return redirect()->route('admin.users')->with([
            'status' => "Invitation signed URL generated for {$normalizedEmail}: {$preferredSignedUrl}",
            'invite_email' => $normalizedEmail,
            'invite_name' => $request->name,
            'invite_url_local' => $localSignedUrl,
            'invite_url_nas' => $nasSignedUrl,
            'invite_url' => $preferredSignedUrl,
        ]);
    }

    /**
     * Show registration form for invited user with valid signed URL.
     */
    public function showInvitedRegistration(Request $request)
    {
        $invitedEmail = $this->resolveValidatedInviteEmail($request);

        return view('auth.invited-register', [
            'email' => $invitedEmail,
            'name' => $request->query('name'),
        ]);
    }

    /**
     * Store registration for invited user.
     */
    public function processInvitedRegistration(Request $request)
    {
        $invitedEmail = $this->resolveValidatedInviteEmail($request);

        // Reject any attempt to override the signed email address via POST body
        if ($request->filled('email') && strtolower(trim((string) $request->input('email'))) !== $invitedEmail) {
            abort(403, 'Invitation email does not match the signed link.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $invitedEmail,
            'password' => Hash::make($request->password),
        ]);

        $user->markEmailAsVerified();

        // Mark signed invitation link as single-use consumed for the remainder of its 7-day window
        Cache::put($this->consumedSignatureCacheKey($request), true, now()->addDays(8));

        // Notify administrators to pair the new user with an Angler profile
        $admins = User::where('type', User::ADMIN_TYPE)->get();
        if ($admins->count() > 0) {
            \Illuminate\Support\Facades\Notification::send($admins, new \Fishinglog\Notifications\InvitedUserRegistered($user));
        }

        auth()->login($user);

        return redirect()->route('home')->with('status', 'Welcome! Your account has been registered and verified.');
    }
}

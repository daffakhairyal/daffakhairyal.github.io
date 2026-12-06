<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationManagerController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $invitations = $user->invitations()
            ->withCount(['guests', 'rsvps'])
            ->get();

        $activeInvitation = $user->activeInvitation();
        $themes = Invitation::availableThemes();
        $preferredTheme = session('preferred_theme', 'japandi');

        return view('dashboard.invitations', compact('invitations', 'activeInvitation', 'themes', 'preferredTheme'));
    }

    public function store(Request $request)
    {
        $themes = array_keys(Invitation::availableThemes());

        $validated = $request->validate([
            'groom_nickname' => ['required', 'string', 'max:60'],
            'groom_full_name' => ['required', 'string', 'max:120'],
            'bride_nickname' => ['required', 'string', 'max:60'],
            'bride_full_name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', 'unique:invitations,slug'],
            'theme' => ['required', Rule::in($themes)],
            'event_date' => ['nullable', 'date'],
            'event_city' => ['nullable', 'string', 'max:120'],
            'is_private' => ['nullable', 'boolean'],
        ]);

        $invitation = Invitation::createStarterForUser(auth()->user(), [
            'groom_nickname' => $validated['groom_nickname'],
            'groom_full_name' => $validated['groom_full_name'],
            'bride_nickname' => $validated['bride_nickname'],
            'bride_full_name' => $validated['bride_full_name'],
            'slug' => $validated['slug'] ?? '',
            'theme' => $validated['theme'],
            'event_date' => $validated['event_date'] ?? null,
            'event_city' => $validated['event_city'] ?? 'Jakarta, Indonesia',
            'is_private' => $request->boolean('is_private'),
        ]);

        session(['active_invitation_id' => $invitation->id]);
        session()->forget('preferred_theme');

        return redirect()
            ->route('dashboard.content')
            ->with('success', "Undangan pasangan {$invitation->groom_nickname} & {$invitation->bride_nickname} berhasil dibuat! Silakan lengkapi detailnya.");
    }

    public function switch(Request $request, Invitation $invitation)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        session(['active_invitation_id' => $invitation->id]);

        $target = $request->input('redirect', 'index');
        $routeMap = [
            'index' => 'dashboard.index',
            'content' => 'dashboard.content',
            'guests' => 'dashboard.guests',
            'rsvps' => 'dashboard.rsvps',
        ];
        $routeName = $routeMap[$target] ?? 'dashboard.index';

        return redirect()
            ->route($routeName)
            ->with('success', "Beralih mengelola undangan {$invitation->groom_nickname} & {$invitation->bride_nickname}.");
    }

    public function destroy(Invitation $invitation)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        $pairName = "{$invitation->groom_nickname} & {$invitation->bride_nickname}";
        $wasActive = session('active_invitation_id') == $invitation->id;
        $invitation->delete();

        if ($wasActive) {
            $next = auth()->user()->invitations()->first();
            session(['active_invitation_id' => $next?->id]);
        }

        return redirect()
            ->route('dashboard.invitations')
            ->with('success', "Undangan pasangan {$pairName} berhasil dihapus.");
    }
}

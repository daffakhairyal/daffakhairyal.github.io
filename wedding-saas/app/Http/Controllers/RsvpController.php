<?php

namespace App\Http\Controllers;

use App\Models\Rsvp;
use Illuminate\Http\Request;

class RsvpController extends Controller
{
    public function index(Request $request)
    {
        $invitation = auth()->user()->activeInvitation();
        if (! $invitation) {
            return redirect()
                ->route('dashboard.invitations')
                ->with('success', 'Buat undangan pasangan terlebih dahulu untuk melihat rekap RSVP.');
        }

        $filter = $request->query('attendance', '');

        $query = $invitation->rsvps()->latest();
        if (in_array($filter, ['hadir', 'tidak_hadir', 'ragu'], true)) {
            $query->where('attendance', $filter);
        }

        $rsvps = $query->get();
        $all = $invitation->rsvps()->get();

        return view('dashboard.rsvps', [
            'invitation' => $invitation,
            'rsvpEnabled' => $invitation->hasFeature('rsvp'),
            'rsvps' => $rsvps,
            'filter' => $filter,
            'hadirCount' => $all->where('attendance', 'hadir')->count(),
            'hadirPax' => $all->where('attendance', 'hadir')->sum('guest_count'),
            'tidakHadirCount' => $all->where('attendance', 'tidak_hadir')->count(),
            'raguCount' => $all->where('attendance', 'ragu')->count(),
        ]);
    }

    public function destroy(Rsvp $rsvp)
    {
        $invitation = auth()->user()->activeInvitation();
        abort_unless($invitation && $rsvp->invitation_id === $invitation->id, 403);

        $rsvp->delete();

        return back()->with('success', 'Data RSVP / ucapan berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PublicInvitationController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $invitation = Invitation::with(['package', 'stories', 'galleries', 'gifts', 'rsvps'])
            ->where('slug', $slug)
            ->firstOrFail();

        $isOwner = auth()->check() && auth()->id() === $invitation->user_id;

        // Undangan yang belum lunas TIDAK BOLEH diakses siapa pun (termasuk pemilik & link bertoken tamu)
        // Pemilik hanya dapat melihat Preview Demo Tema hingga pembayaran lunas.
        if ($invitation->isPendingPayment()) {
            return response()->view('invitation.blocked', [
                'invitation' => $invitation,
                'reason' => 'unpaid',
                'guest' => null,
                'isOwner' => $isOwner,
            ], 403);
        }

        if (! $invitation->is_published && ! $isOwner) {
            abort(404, 'Undangan belum aktif atau belum dipublikasikan.');
        }

        $guestName = $request->query('n', '');
        $guestSalutation = $request->query('p', 'Bapak/Ibu/Saudara/i');
        $withPartner = $request->query('partner', '1') !== '0';
        $guestToken = trim((string) $request->query('token', ''));
        $deviceCookie = null;
        $boundGuest = null;

        // Mode Undangan Privat: 1 Tamu (1 Link Token) = 1 Perangkat
        if ($invitation->is_private && $invitation->hasFeature('private_mode') && ! $isOwner) {
            if ($guestToken === '') {
                return response()->view('invitation.blocked', [
                    'invitation' => $invitation,
                    'reason' => 'missing_token',
                    'guest' => null,
                ], 403);
            }

            $boundGuest = $invitation->guests()->where('invite_token', $guestToken)->first();

            if (! $boundGuest) {
                return response()->view('invitation.blocked', [
                    'invitation' => $invitation,
                    'reason' => 'invalid_token',
                    'guest' => null,
                ], 403);
            }

            // Kunci 1 perangkat hanya berlaku jika tamu tidak ditandai sebagai rombongan/multi-device
            if ($boundGuest->lock_one_device) {
                $cookieName = 'inv_dev_' . $boundGuest->id;

                if ($boundGuest->bound_device_token) {
                    $incomingCookie = (string) $request->cookie($cookieName, '');
                    if ($incomingCookie === '' || ! hash_equals($boundGuest->bound_device_token, $incomingCookie)) {
                        return response()->view('invitation.blocked', [
                            'invitation' => $invitation,
                            'reason' => 'device_locked',
                            'guest' => $boundGuest,
                        ], 403);
                    }
                } else {
                    // Pertama kali dibuka: kunci link tamu ini ke perangkat saat ini
                    $newDeviceToken = bin2hex(random_bytes(32));
                    $boundGuest->update([
                        'bound_device_token' => $newDeviceToken,
                        'bound_user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                        'bound_ip' => $request->ip(),
                        'device_bound_at' => now(),
                    ]);

                    // Cookie 180 hari, HttpOnly, SameSite=Lax
                    $deviceCookie = cookie(
                        $cookieName,
                        $newDeviceToken,
                        60 * 24 * 180,
                        '/',
                        null,
                        $request->isSecure(),
                        true,
                        false,
                        'Lax'
                    );
                }
            }

            // Pada mode privat, gunakan data resmi tamu dari database
            $guestName = $boundGuest->name;
            $guestSalutation = $boundGuest->salutation ?: 'Bapak/Ibu';
            $withPartner = (bool) $boundGuest->with_partner;
        } elseif ($guestToken !== '') {
            // Jika mode publik tetapi memakai link bertoken, isi otomatis dari data tamu
            $matched = $invitation->guests()->where('invite_token', $guestToken)->first();
            if ($matched) {
                $boundGuest = $matched;
                $guestName = $guestName ?: $matched->name;
                $guestSalutation = $request->query('p') ?: ($matched->salutation ?: 'Bapak/Ibu');
                $withPartner = (bool) $matched->with_partner;
            }
        }

        $invitation->increment('views_count');

        // Strictly enforce package gallery limit & allowed themes on live invitation render
        $galleryLimit = $invitation->galleryLimit();
        if ($galleryLimit !== null && $invitation->galleries->count() > $galleryLimit) {
            $invitation->setRelation('galleries', $invitation->galleries->take($galleryLimit)->values());
        }
        $renderTheme = (! $invitation->hasFeature('all_themes') && ! in_array($invitation->theme, Invitation::STARTER_THEMES, true))
            ? Invitation::defaultStarterThemeFor($invitation->event_type)
            : $invitation->theme;

        $response = response()->view(Invitation::viewForTheme($renderTheme), [
            'invitation' => $invitation,
            'isDemo' => false,
            'isOwnerPreview' => $isOwner,
            'guestToken' => $guestToken,
            'themes' => Invitation::availableThemes(),
            'guestName' => $guestName,
            'guestSalutation' => $guestSalutation,
            'withPartner' => $withPartner,
        ]);

        if ($deviceCookie) {
            $response->withCookie($deviceCookie);
        }

        return $response;
    }

    public function storeRsvp(Request $request, string $slug)
    {
        $invitation = Invitation::with('package')->where('slug', $slug)->firstOrFail();
        if ($invitation->isPendingPayment() || ! $invitation->is_published) {
            $msg = 'Undangan belum aktif sehingga belum dapat menerima RSVP.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 403);
            }

            abort(403, $msg);
        }
        if (! $invitation->hasFeature('rsvp')) {
            return response()->json(['ok' => false, 'message' => 'Fitur RSVP tidak aktif pada undangan ini.'], 403);
        }
        $isOwner = auth()->check() && auth()->id() === $invitation->user_id;

        // 1. Honeypot anti-bot check (bot mengisi field tersembunyi 'website')
        if ($request->filled('website')) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'message' => 'Terima kasih atas konfirmasinya.']);
            }

            return back()->with('success', 'Terima kasih atas konfirmasinya.');
        }

        // 2. Proteksi Mode Privat pada endpoint RSVP juga
        if ($invitation->is_private && $invitation->hasFeature('private_mode') && ! $isOwner) {
            $token = trim((string) $request->input('guest_token', ''));
            $guest = $token !== '' ? $invitation->guests()->where('invite_token', $token)->first() : null;
            $cookieVal = $guest ? (string) $request->cookie('inv_dev_' . $guest->id, '') : '';

            $deviceValid = $guest && (! $guest->lock_one_device || ($guest->bound_device_token && hash_equals($guest->bound_device_token, $cookieVal)));

            if (! $deviceValid) {
                $msg = 'Akses pengiriman RSVP hanya diizinkan dari tautan / perangkat undangan yang sah.';
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => $msg], 403);
                }

                return back()->withErrors(['rsvp' => $msg]);
            }
        }

        // 3. Rate Limit Anti-Spam: maks 3 kali kirim per 10 menit per IP + undangan
        $rateKey = 'rsvp:' . $invitation->id . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $minutes = max(1, (int) ceil($seconds / 60));
            $msg = "Terlalu banyak kiriman dalam waktu singkat. Mohon tunggu sekitar {$minutes} menit lagi.";

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 429);
            }

            return back()->withErrors(['rsvp' => $msg]);
        }

        $validated = $request->validate([
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:10'],
            'attendance' => ['required', 'in:hadir,tidak_hadir,ragu'],
            'message' => ['nullable', 'string', 'max:400'],
        ]);

        // Sanitasi teks agar bebas tag HTML/script & spasi berlebih
        $cleanName = trim(preg_replace('/\s+/', ' ', strip_tags($validated['guest_name'])));
        $cleanMsg = isset($validated['message'])
            ? trim(preg_replace('/\s+/', ' ', strip_tags($validated['message'])))
            : null;

        // 4. Anti-duplikat spam dalam 10 menit terakhir
        $isDuplicate = $invitation->rsvps()
            ->where('guest_name', $cleanName)
            ->where('message', $cleanMsg)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($isDuplicate) {
            $msg = 'Ucapan & konfirmasi yang sama baru saja terkirim.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['rsvp' => $msg]);
        }

        RateLimiter::hit($rateKey, 600);

        $rsvp = $invitation->rsvps()->create([
            'guest_name' => $cleanName,
            'guest_count' => $validated['guest_count'],
            'attendance' => $validated['attendance'],
            'message' => $cleanMsg ?: null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Konfirmasi kehadiran & ucapan doa berhasil terkirim! Terima kasih.',
                'rsvp' => [
                    'guest_name' => $rsvp->guest_name,
                    'guest_count' => $rsvp->guest_count,
                    'attendance' => $rsvp->attendance,
                    'message' => $rsvp->message,
                    'created_at' => $rsvp->created_at->diffForHumans(),
                ],
            ]);
        }

        return back()->with('success', 'Konfirmasi kehadiran & ucapan doa berhasil terkirim! Terima kasih.');
    }
}

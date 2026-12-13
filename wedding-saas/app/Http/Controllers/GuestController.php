<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class GuestController extends Controller
{
    private function getInvitation(): Invitation
    {
        $invitation = auth()->user()->activeInvitation();
        abort_unless($invitation !== null, 404, 'Belum ada undangan aktif.');

        return $invitation;
    }

    public function index(Request $request)
    {
        $invitation = auth()->user()->activeInvitation();
        if (! $invitation) {
            return redirect()
                ->route('dashboard.invitations')
                ->with('success', 'Buat undangan pasangan terlebih dahulu sebelum menambahkan daftar tamu.');
        }
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $status = trim((string) $request->query('status', ''));

        $query = $invitation->guests()->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('whatsapp', 'like', "%{$search}%");
            });
        }
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($status === 'sent') {
            $query->where('is_sent', true);
        } elseif ($status === 'pending') {
            $query->where('is_sent', false);
        }

        $guests = $query->get();
        $allGuests = $invitation->guests()->get();
        $categories = $allGuests->pluck('category')->filter()->unique()->values();

        return view('dashboard.guests', [
            'invitation' => $invitation,
            'guests' => $guests,
            'totalCount' => $allGuests->count(),
            'sentCount' => $allGuests->where('is_sent', true)->count(),
            'pendingCount' => $allGuests->where('is_sent', false)->count(),
            'categories' => $categories,
            'search' => $search,
            'activeCategory' => $category,
            'activeStatus' => $status,
            'hasDefaultFonnte' => trim((string) config('services.whatsapp.fonnte_token', '')) !== '',
            'defaultWaWebhook' => trim((string) config('services.whatsapp.webhook_url', '')),
        ]);
    }

    public function store(Request $request)
    {
        $invitation = $this->getInvitation();
        $limit = $invitation->guestLimit();
        if ($limit !== null && $invitation->guests()->count() >= $limit) {
            return back()->withErrors(['name' => "Batas maksimal {$limit} tamu pada paket ini sudah tercapai."]);
        }

        $validated = $request->validate([
            'salutation' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:50'],
            'with_partner' => ['nullable', 'boolean'],
            'lock_one_device' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $waSource = $validated['whatsapp'] ?: ($validated['phone'] ?? null);

        $invitation->guests()->create([
            'salutation' => $validated['salutation'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => Guest::normalizeWhatsapp($waSource),
            'category' => $validated['category'] ?: 'Umum',
            'with_partner' => $request->boolean('with_partner', true),
            'lock_one_device' => $invitation->hasFeature('private_mode') ? $request->boolean('lock_one_device', true) : false,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.guests')
            ->with('success', "Tamu \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Guest $guest)
    {
        $invitation = $this->getInvitation();
        abort_unless($guest->invitation_id === $invitation->id, 403);

        $validated = $request->validate([
            'salutation' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:50'],
            'with_partner' => ['nullable', 'boolean'],
            'lock_one_device' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $waSource = $validated['whatsapp'] ?: ($validated['phone'] ?? null);
        $lockOneDevice = $invitation->hasFeature('private_mode') ? $request->boolean('lock_one_device') : false;

        $updateData = [
            'salutation' => $validated['salutation'],
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'whatsapp' => Guest::normalizeWhatsapp($waSource),
            'category' => $validated['category'] ?: 'Umum',
            'with_partner' => $request->boolean('with_partner'),
            'lock_one_device' => $lockOneDevice,
            'notes' => $validated['notes'] ?? null,
        ];

        if (! $lockOneDevice) {
            $updateData['bound_device_token'] = null;
            $updateData['bound_user_agent'] = null;
            $updateData['bound_ip'] = null;
            $updateData['device_bound_at'] = null;
        }

        $guest->update($updateData);

        return redirect()
            ->route('dashboard.guests')
            ->with('success', "Data tamu \"{$guest->name}\" diperbarui.");
    }

    public function destroy(Guest $guest)
    {
        $invitation = $this->getInvitation();
        abort_unless($guest->invitation_id === $invitation->id, 403);

        $guest->delete();

        return redirect()
            ->route('dashboard.guests')
            ->with('success', 'Tamu dihapus dari daftar undangan.');
    }

    public function toggleSent(Guest $guest)
    {
        $invitation = $this->getInvitation();
        abort_unless($guest->invitation_id === $invitation->id, 403);
        if ($invitation->isPendingPayment()) {
            return back()->withErrors(['guests' => 'Selesaikan pembayaran terlebih dahulu sebelum mengirim undangan ke tamu.']);
        }
        if (! $invitation->hasFeature('wa_blast')) {
            return back()->withErrors(['guests' => 'Fitur Kirim WA tidak aktif pada paket undangan ini.']);
        }

        $next = ! $guest->is_sent;
        $guest->update([
            'is_sent' => $next,
            'sent_at' => $next ? now() : null,
        ]);

        return back()->with('success', $next ? "Tamu \"{$guest->name}\" ditandai sudah dikirim WA." : "Status kirim \"{$guest->name}\" dikembalikan ke belum dikirim.");
    }

    public function resetDevice(Guest $guest)
    {
        $invitation = $this->getInvitation();
        abort_unless($guest->invitation_id === $invitation->id, 403);
        if (! $invitation->hasFeature('private_mode')) {
            return back()->withErrors(['privacy' => 'Fitur Mode Privat (1 Undangan = 1 Perangkat) tidak aktif pada paket undangan ini.']);
        }

        $guest->update([
            'bound_device_token' => null,
            'bound_user_agent' => null,
            'bound_ip' => null,
            'device_bound_at' => null,
        ]);

        return back()->with('success', "Kunci perangkat untuk \"{$guest->name}\" berhasil direset. Tamu kini dapat membuka undangan di perangkat baru.");
    }

    public function toggleDeviceLock(Guest $guest)
    {
        $invitation = $this->getInvitation();
        abort_unless($guest->invitation_id === $invitation->id, 403);
        if (! $invitation->hasFeature('private_mode')) {
            return back()->withErrors(['privacy' => 'Fitur Mode Privat (1 Undangan = 1 Perangkat) tidak aktif pada paket undangan ini.']);
        }

        $next = ! $guest->lock_one_device;
        $data = ['lock_one_device' => $next];
        if (! $next) {
            $data['bound_device_token'] = null;
            $data['bound_user_agent'] = null;
            $data['bound_ip'] = null;
            $data['device_bound_at'] = null;
        }
        $guest->update($data);

        return back()->with(
            'success',
            $next
                ? "Tamu \"{$guest->name}\" diatur ke mode 1 Perangkat."
                : "Tamu \"{$guest->name}\" diubah ke mode Rombongan / Multi-Perangkat (tidak terkunci 1 HP)."
        );
    }

    public function togglePrivacy()
    {
        $invitation = $this->getInvitation();
        if (! $invitation->hasFeature('private_mode')) {
            return back()->withErrors(['privacy' => 'Fitur Mode Privat (1 Undangan = 1 Perangkat) tidak aktif pada paket undangan ini.']);
        }
        $next = ! $invitation->is_private;
        $invitation->update(['is_private' => $next]);

        return back()->with(
            'success',
            $next
                ? 'Fitur Mode Privat (1 Undangan = 1 Perangkat) diaktifkan.'
                : 'Fitur Mode Privat dinonaktifkan. Semua tautan undangan kini bebas dibuka di banyak perangkat (cocok untuk rombongan).'
        );
    }

    public function updateWaTemplate(Request $request)
    {
        $invitation = $this->getInvitation();
        if (! $invitation->hasFeature('wa_blast')) {
            return back()->withErrors(['wa_message_template' => 'Fitur Kirim WA & Template Pesan WA tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'wa_message_template' => ['required', 'string', 'max:2000'],
        ]);

        $invitation->update($validated);

        return redirect()
            ->route('dashboard.guests')
            ->with('success', 'Template pesan WhatsApp berhasil disimpan.');
    }

    public function bulkImport(Request $request)
    {
        $invitation = $this->getInvitation();
        if (! $invitation->hasFeature('wa_blast')) {
            return back()->withErrors(['bulk_lines' => 'Fitur Bulk Import & Kirim WA tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'bulk_lines' => ['required', 'string', 'max:10000'],
            'default_salutation' => ['required', 'string', 'max:40'],
            'default_category' => ['nullable', 'string', 'max:50'],
            'default_lock_one_device' => ['nullable', 'boolean'],
        ]);

        $lines = preg_split('/\r\n|\r|\n/', trim($validated['bulk_lines']));
        $added = 0;
        $lockOneDevice = $invitation->hasFeature('private_mode')
            ? $request->boolean('default_lock_one_device', true)
            : false;
        $limit = $invitation->guestLimit();
        $currentCount = $invitation->guests()->count();

        foreach ($lines as $line) {
            if ($limit !== null && ($currentCount + $added) >= $limit) {
                break;
            }
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Format fleksibel: Nama | Telepon | WhatsApp | Kategori
            $parts = array_map('trim', explode('|', $line));
            $name = $parts[0] ?? '';
            if ($name === '') {
                continue;
            }
            $phone = $parts[1] ?? null;
            $wa = $parts[2] ?? $phone;
            $cat = ($parts[3] ?? '') ?: ($validated['default_category'] ?: 'Umum');

            $invitation->guests()->create([
                'salutation' => $validated['default_salutation'],
                'name' => $name,
                'phone' => $phone ?: null,
                'whatsapp' => Guest::normalizeWhatsapp($wa),
                'category' => $cat,
                'with_partner' => true,
                'lock_one_device' => $lockOneDevice,
            ]);
            $added++;
        }

        return redirect()
            ->route('dashboard.guests')
            ->with('success', "{$added} tamu berhasil diimpor sekaligus ke daftar undangan.");
    }

    /**
     * Mark one or multiple selected guests as sent (used by Smart Queue Bulk WA sender).
     */
    public function bulkMarkSent(Request $request)
    {
        $invitation = $this->getInvitation();
        if ($invitation->isPendingPayment()) {
            return response()->json([
                'ok' => false,
                'message' => 'Undangan belum aktif. Selesaikan pembayaran terlebih dahulu.',
            ], 403);
        }
        if (! $invitation->hasFeature('wa_blast')) {
            return response()->json([
                'ok' => false,
                'message' => 'Fitur Kirim WA Massal tidak aktif pada paket undangan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'guest_ids' => ['required', 'array', 'min:1', 'max:200'],
            'guest_ids.*' => ['integer'],
        ]);

        $updated = $invitation->guests()
            ->whereIn('id', $validated['guest_ids'])
            ->update([
                'is_sent' => true,
                'sent_at' => now(),
            ]);

        return response()->json([
            'ok' => true,
            'updated' => $updated,
        ]);
    }

    /**
     * Fully automated 1-click Bulk WhatsApp Blast via Fonnte API or Custom WA Gateway Webhook.
     */
    public function bulkSendApi(Request $request)
    {
        $invitation = $this->getInvitation();
        if ($invitation->isPendingPayment()) {
            return response()->json([
                'ok' => false,
                'message' => 'Undangan belum aktif. Selesaikan pembayaran terlebih dahulu sebelum mengirim WA massal.',
            ], 403);
        }
        if (! $invitation->hasFeature('wa_blast')) {
            return response()->json([
                'ok' => false,
                'message' => 'Fitur Kirim WA Massal tidak aktif pada paket undangan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'guest_ids' => ['required', 'array', 'min:1', 'max:100'],
            'guest_ids.*' => ['integer'],
            'provider' => ['required', 'in:fonnte,webhook'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'webhook_url' => ['nullable', 'url', 'max:500'],
            'delay_seconds' => ['nullable', 'integer', 'min:2', 'max:15'],
        ]);

        $provider = $validated['provider'];
        $token = trim((string) ($validated['api_token'] ?? ''));
        if ($provider === 'fonnte' && $token === '') {
            $token = trim((string) config('services.whatsapp.fonnte_token', ''));
        }

        $webhookUrl = trim((string) ($validated['webhook_url'] ?? ''));
        if ($provider === 'webhook' && $webhookUrl === '') {
            $webhookUrl = trim((string) config('services.whatsapp.webhook_url', ''));
        }

        if ($provider === 'fonnte' && $token === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan API Token Fonnte Anda terlebih dahulu (atau gunakan tab Mode Gratis WA Web di sebelah).',
            ], 422);
        }

        if ($provider === 'webhook' && $webhookUrl === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan URL Webhook WA Gateway (n8n / WAHA / Wablas) terlebih dahulu.',
            ], 422);
        }

        $delay = (int) ($validated['delay_seconds'] ?? 4);
        $guests = $invitation->guests()
            ->whereIn('id', $validated['guest_ids'])
            ->orderBy('id')
            ->get();

        $sentCount = 0;
        $failedCount = 0;
        $skippedNoPhone = 0;
        $results = [];

        foreach ($guests as $guest) {
            $target = Guest::normalizeWhatsapp($guest->whatsapp ?: $guest->phone);
            if (! $target) {
                $skippedNoPhone++;
                $results[] = [
                    'id' => $guest->id,
                    'name' => $guest->name,
                    'status' => 'skipped',
                    'reason' => 'Nomor WhatsApp kosong',
                ];
                continue;
            }

            $message = $guest->whatsappMessage($invitation);

            try {
                if ($provider === 'fonnte') {
                    $fonntePayload = [
                        'target' => $target,
                        'message' => $message,
                        'delay' => (string) $delay,
                    ];
                    // countryCode hanya untuk nomor perorangan, bukan WhatsApp Group JID (@g.us)
                    if (! Guest::isGroupJid($target)) {
                        $fonntePayload['countryCode'] = '62';
                    }

                    $res = Http::connectTimeout(8)
                        ->timeout(20)
                        ->withHeaders(['Authorization' => $token])
                        ->asForm()
                        ->post('https://api.fonnte.com/send', $fonntePayload);

                    $body = $res->json() ?? [];
                    $ok = $res->successful() && (($body['status'] ?? false) === true || ($body['status'] ?? '') === 'true');
                    $reason = (string) ($body['reason'] ?? $body['detail'] ?? ($ok ? 'Terkirim' : 'Gagal dari Fonnte'));
                } else {
                    $http = Http::connectTimeout(8)->timeout(20);
                    if ($token !== '') {
                        $http = $http->withToken($token);
                    }
                    $res = $http->post($webhookUrl, [
                        'target' => $target,
                        'salutation' => $guest->salutation,
                        'name' => $guest->name,
                        'message' => $message,
                        'link' => $guest->invitationLink($invitation),
                        'invitation_slug' => $invitation->slug,
                    ]);
                    $ok = $res->successful();
                    $reason = $ok ? 'Terkirim via Webhook' : 'HTTP ' . $res->status();
                }

                if ($ok) {
                    $guest->update(['is_sent' => true, 'sent_at' => now()]);
                    $sentCount++;
                    $results[] = ['id' => $guest->id, 'name' => $guest->name, 'status' => 'sent', 'reason' => $reason];
                } else {
                    $failedCount++;
                    $results[] = ['id' => $guest->id, 'name' => $guest->name, 'status' => 'failed', 'reason' => $reason];
                }
            } catch (Throwable $e) {
                $failedCount++;
                $results[] = [
                    'id' => $guest->id,
                    'name' => $guest->name,
                    'status' => 'failed',
                    'reason' => 'Koneksi gagal: ' . $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'ok' => $sentCount > 0,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'skipped_no_phone' => $skippedNoPhone,
            'message' => "Selesai! {$sentCount} terkirim, {$failedCount} gagal, {$skippedNoPhone} dilewati (tanpa nomor WA).",
            'results' => $results,
        ]);
    }

    public function exportCsv()
    {
        $invitation = $this->getInvitation();
        if ($invitation->isPendingPayment()) {
            return redirect()
                ->route('dashboard.guests')
                ->withErrors(['guests' => 'Export CSV beserta tautan tamu terkunci sampai pembayaran undangan lunas.']);
        }
        $guests = $invitation->guests()->orderBy('name')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="daftar-tamu-' . $invitation->slug . '.csv"',
        ];

        $callback = function () use ($guests, $invitation) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Sapaan', 'Nama', 'Nomor Telepon', 'WhatsApp', 'Kategori', 'Status Kirim', 'Link Undangan']);
            foreach ($guests as $g) {
                fputcsv($out, [
                    $g->salutation,
                    $g->name,
                    $g->phone,
                    $g->whatsapp,
                    $g->category,
                    $g->is_sent ? 'Sudah Dikirim' : 'Belum Dikirim',
                    $g->invitationLink($invitation),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}

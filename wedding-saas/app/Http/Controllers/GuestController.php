<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Http\Request;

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
            'lock_one_device' => $request->boolean('lock_one_device', true),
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
        $lockOneDevice = $request->boolean('lock_one_device');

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
        $lockOneDevice = $request->boolean('default_lock_one_device', true);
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

    public function exportCsv()
    {
        $invitation = $this->getInvitation();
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

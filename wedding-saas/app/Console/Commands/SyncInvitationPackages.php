<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Console\Command;

class SyncInvitationPackages extends Command
{
    protected $signature = 'invitations:sync-packages
                            {--dry-run : Tampilkan daftar perubahan tanpa menyimpan ke database}
                            {--user= : Filter berdasarkan ID atau email user tertentu}';

    protected $description = 'Sinkronkan paket, tema, mode privat, dan status bonus untuk akun/undangan yang sudah purchase';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $userFilter = trim((string) $this->option('user'));

        if ($dryRun) {
            $this->warn('MODE DRY-RUN: Tidak ada perubahan yang ditulis ke database.');
        }

        $targetUserId = null;
        if ($userFilter !== '') {
            $u = is_numeric($userFilter)
                ? User::find((int) $userFilter)
                : User::where('email', $userFilter)->first();

            if (! $u) {
                $this->error("User '{$userFilter}' tidak ditemukan.");

                return self::FAILURE;
            }
            $targetUserId = $u->id;
            $this->info("Memfilter khusus user: {$u->name} <{$u->email}> (ID #{$u->id})");
        }

        $invQuery = Invitation::with(['user', 'package'])
            ->withCount(['guests', 'galleries'])
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                    ->orWhereNotNull('package_id');
            });

        if ($targetUserId !== null) {
            $invQuery->where('user_id', $targetUserId);
        }

        $invitations = $invQuery->orderBy('id')->get();
        $updatedInvitations = 0;
        $rows = [];

        foreach ($invitations as $inv) {
            $changes = [];
            $updates = [];

            // 1. Pastikan package_id cocok dengan order berbayar terakhir (jika ada)
            $latestPaidOrder = Order::where('invitation_id', $inv->id)
                ->where('status', 'paid')
                ->whereNotNull('package_id')
                ->latest('paid_at')
                ->latest('id')
                ->first();

            $effectivePackageId = $inv->package_id;
            if ($latestPaidOrder && (int) $inv->package_id !== (int) $latestPaidOrder->package_id) {
                $updates['package_id'] = $latestPaidOrder->package_id;
                $effectivePackageId = $latestPaidOrder->package_id;
                $changes[] = "package_id: " . ($inv->package_id ?: 'NULL') . " -> {$latestPaidOrder->package_id}";
            }

            $pkg = $effectivePackageId ? Package::find($effectivePackageId) : null;
            if (! $pkg) {
                continue;
            }

            // 2. Matikan is_private jika paket tidak mengaktifkan private_mode
            if ($inv->is_private && ! $pkg->hasFeature('private_mode')) {
                $updates['is_private'] = false;
                $changes[] = 'is_private: true -> false';
            }

            // 3. Turunkan tema ke tema standar jika paket tidak mengaktifkan all_themes
            if (! $pkg->hasFeature('all_themes') && ! in_array($inv->theme, Invitation::STARTER_THEMES, true)) {
                $fallbackTheme = Invitation::defaultStarterThemeFor($inv->event_type);
                $updates['theme'] = $fallbackTheme;
                $changes[] = "theme: {$inv->theme} -> {$fallbackTheme}";

                if (! $inv->hero_photo || ! str_starts_with($inv->hero_photo, 'uploads/')) {
                    $updates['hero_photo'] = Invitation::defaultHeroFor($fallbackTheme);
                }
            }

            // Info catatan kuota (data lama tetap aman, hanya dibatasi tampilan/tambah baru)
            $notes = [];
            if ($pkg->max_guests && $inv->guests_count > $pkg->max_guests) {
                $notes[] = "Tamu {$inv->guests_count}/{$pkg->max_guests} (tambah baru terkunci)";
            }
            if ($pkg->max_galleries && $inv->galleries_count > $pkg->max_galleries) {
                $notes[] = "Galeri {$inv->galleries_count}/{$pkg->max_galleries} (tampil maks {$pkg->max_galleries})";
            }

            if ($updates !== []) {
                if (! $dryRun) {
                    $inv->update($updates);
                }
                $updatedInvitations++;
            }

            if ($changes !== [] || $notes !== []) {
                $rows[] = [
                    '#' . $inv->id,
                    $inv->user?->email ?? '-',
                    '/u/' . $inv->slug,
                    $pkg->name,
                    $changes !== [] ? implode('; ', $changes) : 'Sudah sinkron',
                    $notes !== [] ? implode('; ', $notes) : '-',
                ];
            }
        }

        // 4. Backfill bonus_quota_granted_at bagi user yang sudah pernah transaksi lunas (termasuk paket bonus=0)
        $userQuery = User::whereNull('bonus_quota_granted_at')
            ->whereHas('orders', fn ($q) => $q->where('status', 'paid'));
        if ($targetUserId !== null) {
            $userQuery->where('id', $targetUserId);
        }

        $usersToStamp = $userQuery->get();
        $stampedUsers = 0;

        foreach ($usersToStamp as $u) {
            $firstPaid = $u->orders()->where('status', 'paid')->oldest('paid_at')->oldest('id')->first();
            $stampAt = $firstPaid?->paid_at ?? $firstPaid?->updated_at ?? now();
            if (! $dryRun) {
                $u->update(['bonus_quota_granted_at' => $stampAt]);
            }
            $stampedUsers++;
        }

        if ($rows !== []) {
            $this->table(
                ['Inv ID', 'User', 'Slug', 'Paket', 'Perubahan DB', 'Catatan Kuota'],
                $rows
            );
        } else {
            $this->info('Semua undangan berbayar sudah sesuai dengan pengaturan paketnya.');
        }

        $actionWord = $dryRun ? 'akan diperbarui' : 'berhasil diperbarui';
        $this->newLine();
        $this->info("Ringkasan:");
        $this->line("- Undangan diperiksa : {$invitations->count()}");
        $this->line("- Undangan {$actionWord} : {$updatedInvitations}");
        $this->line("- User status promo transaksi ke-1 {$actionWord} : {$stampedUsers}");

        return self::SUCCESS;
    }
}

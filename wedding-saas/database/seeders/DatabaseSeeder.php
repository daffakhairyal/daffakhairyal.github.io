<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default System Settings
        foreach (Setting::DEFAULTS as $key => $val) {
            Setting::firstOrCreate(['key' => $key], ['value' => $val]);
        }

        // 2. Default Pricing Packages
        foreach (Package::defaultSeedData() as $pkg) {
            Package::firstOrCreate(['slug' => $pkg['slug']], $pkg);
        }

        // 3. Sample Promo Voucher
        Discount::firstOrCreate(
            ['code' => 'HEMAT20'],
            [
                'name' => 'Promo Launching Diskon 20%',
                'type' => 'percent',
                'value' => 20,
                'max_discount' => 50000,
                'min_amount' => 40000,
                'max_uses' => 200,
                'is_active' => true,
            ]
        );

        // 4. Superadmin Account
        User::firstOrCreate(
            ['email' => 'admin@undanganku.id'],
            [
                'name' => 'Superadmin Qavya',
                'password' => Hash::make('admin123'),
                'is_superadmin' => true,
                'free_quota' => 999,
                'free_used' => 0,
                'referral_code' => 'ADMIN2026',
            ]
        );

        // 5. Demo EO/WO Account (2 couple invitations created -> 1 free quota slot remaining!)
        $user = User::firstOrCreate(
            ['email' => 'demo@undanganku.id'],
            [
                'name' => 'Elegan Wedding Organizer',
                'password' => Hash::make('password'),
                'free_quota' => 3,
                'free_used' => 2,
                'referral_code' => 'ELEGANWO',
            ]
        );
        $user->ensureReferralCode();

        if ($user->invitations()->count() === 0) {
            // Klien 1: Fulan & Fulanah (Tema Japandi)
            $inv1 = Invitation::createStarterForUser($user, [
                'slug' => 'fulan-fulanah',
                'theme' => 'japandi',
                'groom_nickname' => 'Fulan',
                'groom_full_name' => 'Fulan, S.T',
                'groom_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'bride_nickname' => 'Fulanah',
                'bride_full_name' => 'Fulanah, S.Pd',
                'bride_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'event_city' => 'Jakarta, Indonesia',
                'is_private' => false,
                'payment_status' => 'free',
            ]);

            $inv1->guests()->createMany([
                [
                    'salutation' => 'Bapak',
                    'name' => 'Daffa Khairy',
                    'phone' => '081234567890',
                    'whatsapp' => '6281234567890',
                    'category' => 'Keluarga',
                    'with_partner' => true,
                    'lock_one_device' => true,
                    'is_sent' => true,
                    'sent_at' => now()->subDay(),
                ],
                [
                    'salutation' => 'Kak',
                    'name' => 'Rina Permata',
                    'phone' => '081398765432',
                    'whatsapp' => '6281398765432',
                    'category' => 'Sahabat',
                    'with_partner' => true,
                    'lock_one_device' => true,
                    'is_sent' => false,
                ],
                [
                    'salutation' => 'Keluarga',
                    'name' => 'Rekan Kantor Divisi IT',
                    'phone' => '085611223344',
                    'whatsapp' => '6285611223344',
                    'category' => 'Rombongan',
                    'with_partner' => false,
                    'lock_one_device' => false,
                    'is_sent' => false,
                ],
            ]);

            $inv1->rsvps()->createMany([
                [
                    'guest_name' => 'Daffa Khairy',
                    'guest_count' => 2,
                    'attendance' => 'hadir',
                    'message' => 'Selamat menempuh hidup baru Fulan & Fulanah! Semoga sakinah, mawaddah, warahmah.',
                ],
                [
                    'guest_name' => 'Raka & Dina',
                    'guest_count' => 2,
                    'attendance' => 'hadir',
                    'message' => 'MasyaAllah, lancar sampai hari H ya! Desain undangannya hangat dan elegan sekali.',
                ],
            ]);

            // Klien 2: Raka & Nadia (Tema Royal Javanese — contoh multi-pasangan untuk EO/WO/MUA)
            $inv2 = Invitation::createStarterForUser($user, [
                'slug' => 'raka-nadia',
                'theme' => 'javanese',
                'groom_nickname' => 'Raka',
                'groom_full_name' => 'Raka Pratama, S.T',
                'bride_nickname' => 'Nadia',
                'bride_full_name' => 'Nadia Kusuma, S.Psi',
                'event_city' => 'Yogyakarta, Indonesia',
                'is_private' => true,
                'payment_status' => 'free',
            ]);

            $inv2->guests()->create([
                'salutation' => 'Bapak',
                'name' => 'Yerisvo Hendra',
                'phone' => '081299887766',
                'whatsapp' => '6281299887766',
                'category' => 'VIP',
                'with_partner' => true,
                'lock_one_device' => true,
                'is_sent' => false,
            ]);

            $user->update(['free_used' => 2]);
        }
    }
}

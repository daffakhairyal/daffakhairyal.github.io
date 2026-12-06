<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@undanganku.id'],
            [
                'name' => 'Elegan Wedding Organizer',
                'password' => Hash::make('password'),
            ]
        );

        if ($user->invitations()->count() === 0) {
            // Klien 1: Daffa & Diva (Tema Japandi)
            $inv1 = Invitation::createStarterForUser($user, [
                'slug' => 'daffa-diva',
                'theme' => 'japandi',
                'groom_nickname' => 'Daffa',
                'groom_full_name' => 'Daffa Khairy Almayrizq, S.Pt',
                'bride_nickname' => 'Diva',
                'bride_full_name' => 'Diva Monica, S.Mat',
                'event_city' => 'Jakarta, Indonesia',
                'is_private' => false,
            ]);

            $inv1->guests()->createMany([
                [
                    'salutation' => 'Bapak',
                    'name' => 'Budi Santoso',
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
                    'guest_name' => 'Budi Santoso',
                    'guest_count' => 2,
                    'attendance' => 'hadir',
                    'message' => 'Selamat menempuh hidup baru Daffa & Diva! Semoga sakinah, mawaddah, warahmah.',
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
        }
    }
}

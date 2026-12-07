<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Koordinator Logistik',
                'username' => 'superadmin',
                'email' => 'superadmin@simpul.test',
                'password' => Hash::make('SuperAdmin@123'),
                'no_telp' => '081234567890',
                'alamat' => 'Sanggar Racana',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Pengurus Gudang',
                'username' => 'admin',
                'email' => 'admin@simpul.test',
                'password' => Hash::make('Admin@123'),
                'no_telp' => '081234567891',
                'alamat' => 'Sanggar Racana',
                'role' => 'admin',
            ],
            [
                'name' => 'Budi Penyewa',
                'username' => 'budipenyewa',
                'email' => 'public@simpul.test',
                'password' => Hash::make('Public@123'),
                'no_telp' => '081234567892',
                'alamat' => 'UKM Mapala',
                'role' => 'public',
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }

        $this->call([
            PeralatanSeeder::class,
        ]);
    }
}

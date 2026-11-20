<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\TokenBalance;

/**
 * Menambahkan saldo token untuk user tertentu agar bisa dipakai pengeringan.
 *
 * Token disimpan di tabel token_balances (client_id, balance). Karena token
 * melekat pada Client, seeder ini mencari client milik user lalu menambah saldo.
 *
 * Jalankan:  php artisan db:seed --class=GiveTokenToUserSeeder
 */
class GiveTokenToUserSeeder extends Seeder
{
    public function run(): void
    {
        $userId = 1;   // user yang diberi token
        $amount = 100; // jumlah token yang ditambahkan

        $user = User::find($userId);
        if (!$user) {
            $this->command->error("User id {$userId} tidak ditemukan.");
            return;
        }

        $client = $user->client;
        if (!$client) {
            $this->command->error(
                "User id {$userId} tidak memiliki data client. " .
                "Token melekat pada client, jadi user ini harus punya client dulu."
            );
            return;
        }

        // Ambil (atau buat) baris token_balances untuk client ini, lalu tambah saldo.
        $balance = TokenBalance::firstOrCreate(
            ['client_id' => $client->id],
            ['balance' => 0, 'last_updated' => now()]
        );
        $balance->addToken($amount); // balance += amount; last_updated = now(); save();

        $this->command->info(
            "Saldo token client {$client->id} (user {$userId}) sekarang: {$balance->balance}"
        );
    }
}

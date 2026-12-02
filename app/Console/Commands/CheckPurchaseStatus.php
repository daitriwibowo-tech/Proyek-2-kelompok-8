<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class CheckPurchaseStatus extends Command
{
    protected $signature = 'check:purchase {user_id?}';
    protected $description = 'Check if user has completed purchase';

    public function handle()
    {
        if ($this->argument('user_id')) {
            $user = User::find($this->argument('user_id'));
            if ($user) {
                $hasPaid = $user->orders()->where('status', 'paid')->exists();
                $this->info("User {$user->name} has paid order: " . ($hasPaid ? 'YES' : 'NO'));
                
                $orders = $user->orders()->get();
                $this->table(['ID', 'Order Number', 'Status'], $orders->map(function($order) {
                    return [$order->id, $order->order_number, $order->status];
                })->toArray());
            }
        } else {
            $users = User::where('role_id', 2)->get(); // Client users
            foreach ($users as $user) {
                $hasPaid = $user->orders()->where('status', 'paid')->exists();
                $this->line("{$user->name}: " . ($hasPaid ? '✅ PAID' : '❌ NO PAID'));
            }
        }
    }
}
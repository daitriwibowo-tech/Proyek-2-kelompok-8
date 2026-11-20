<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\TokenBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TokenBalanceController extends Controller
{
    public function index()
    {
        $clients = Client::with('user', 'tokenBalance')
            ->withCount('iotPartners')
            ->latest()
            ->paginate(15);
        
        return view('iot.admin.token_balances.index', compact('clients'));
    }

    public function show(Client $client)
    {
        $tokenBalance = $client->tokenBalance;
        
        // Jika belum ada token balance, buat dengan balance 0
        if (!$tokenBalance) {
            $tokenBalance = TokenBalance::create([
                'client_id' => $client->id,
                'balance' => 0,
                'last_updated' => now()
            ]);
        }
        
        return view('iot.admin.token_balances.show', compact('client', 'tokenBalance'));
    }

    public function addToken(Request $request, Client $client)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000'
        ]);

        DB::beginTransaction();
        try {
            $tokenBalance = $client->tokenBalance;
            
            if (!$tokenBalance) {
                $tokenBalance = TokenBalance::create([
                    'client_id' => $client->id,
                    'balance' => 0,
                    'last_updated' => now()
                ]);
            }
            
            $tokenBalance->addToken($validated['amount']);
            
            DB::commit();
            
            return redirect()->route('iot.admin.token-balances.show', $client)
                ->with('success', "Berhasil menambahkan {$validated['amount']} token untuk {$client->user->name}");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan token: ' . $e->getMessage());
        }
    }

    public function deductToken(Request $request, Client $client)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1|max:1000000'
        ]);

        DB::beginTransaction();
        try {
            $tokenBalance = $client->tokenBalance;
            
            if (!$tokenBalance) {
                return back()->with('error', 'Client belum memiliki token balance');
            }
            
            if (!$tokenBalance->hasSufficientBalance($validated['amount'])) {
                return back()->with('error', "Saldo token tidak mencukupi. Saldo saat ini: {$tokenBalance->balance} token");
            }
            
            $tokenBalance->deductToken($validated['amount']);
            
            DB::commit();
            
            return redirect()->route('iot.admin.token-balances.show', $client)
                ->with('success', "Berhasil mengurangi {$validated['amount']} token dari {$client->user->name}");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengurangi token: ' . $e->getMessage());
        }
    }

    public function setBalance(Request $request, Client $client)
    {
        $validated = $request->validate([
            'balance' => 'required|integer|min:0|max:10000000'
        ]);

        DB::beginTransaction();
        try {
            $tokenBalance = $client->tokenBalance;
            
            if (!$tokenBalance) {
                $tokenBalance = TokenBalance::create([
                    'client_id' => $client->id,
                    'balance' => $validated['balance'],
                    'last_updated' => now()
                ]);
            } else {
                $tokenBalance->balance = $validated['balance'];
                $tokenBalance->last_updated = now();
                $tokenBalance->save();
            }
            
            DB::commit();
            
            return redirect()->route('iot.admin.token-balances.show', $client)
                ->with('success', "Berhasil mengatur saldo token {$client->user->name} menjadi {$validated['balance']} token");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengatur saldo token: ' . $e->getMessage());
        }
    }

    // Bulk add tokens to multiple clients
    public function bulkAdd(Request $request)
    {
        $validated = $request->validate([
            'client_ids' => 'required|array',
            'client_ids.*' => 'exists:clients,id',
            'amount' => 'required|integer|min:1|max:1000000'
        ]);

        $successCount = 0;
        $failedClients = [];

        DB::beginTransaction();
        try {
            foreach ($validated['client_ids'] as $clientId) {
                $client = Client::find($clientId);
                $tokenBalance = $client->tokenBalance;
                
                if (!$tokenBalance) {
                    $tokenBalance = TokenBalance::create([
                        'client_id' => $client->id,
                        'balance' => 0,
                        'last_updated' => now()
                    ]);
                }
                
                $tokenBalance->addToken($validated['amount']);
                $successCount++;
            }
            
            DB::commit();
            
            return redirect()->route('iot.admin.token-balances.index')
                ->with('success', "Berhasil menambahkan {$validated['amount']} token ke {$successCount} client");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal melakukan bulk add token: ' . $e->getMessage());
        }
    }
}
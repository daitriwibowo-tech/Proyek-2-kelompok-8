<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderIotPackageItem;
use App\Models\OrderProductItem;
use App\Models\OrderTokenPackageItem;
use App\Models\Package;
use App\Models\Product;
use App\Models\TokenBalance;
use App\Models\TokenPackage;
use App\Models\TokenTransaction;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderTokenService
{
    /**
     * Process token bonus for paid order idempotently.
     * Returns the total token amount added.
     */
    public static function processTokenBonus(Order $order): int
    {
        if (!$order) {
            return 0;
        }

        // 1. Idempotency Check: if token transaction already exists for this order, skip!
        $existingTx = TokenTransaction::where('order_id', $order->id)->first();
        if ($existingTx) {
            Log::info("Token bonus already processed for order {$order->order_number}", [
                'order_id' => $order->id,
                'existing_tx_id' => $existingTx->id,
            ]);
            return 0;
        }

        $client = $order->client;
        if (!$client) {
            Log::warning("Cannot process token bonus: Client not found for order {$order->order_number}");
            return 0;
        }

        $orderNotes = $order->notes ?? '';

        // A. Read free tokens from order notes (e.g. "token:100")
        $freeTokenFromNotes = 0;
        if (preg_match('/token:(\d+)/', $orderNotes, $matches)) {
            $freeTokenFromNotes = (int) $matches[1];
        }

        // B. Calculate tokens from OrderIotPackageItem (IoT Packages)
        $tokenFromPackageItems = 0;
        $packageItems = OrderIotPackageItem::where('order_id', $order->id)->get();
        foreach ($packageItems as $item) {
            $pkgModel = null;
            $productPkg = Product::find($item->iot_package_id);
            if ($productPkg) {
                $pkgModel = Package::with(['details.product', 'benefits'])->where('name', $productPkg->name)->first();
            }
            if (!$pkgModel) {
                $pkgModel = Package::with(['details.product', 'benefits'])->find($item->iot_package_id);
            }

            $pkgTokens = 0;
            if ($pkgModel && $pkgModel->details) {
                foreach ($pkgModel->details as $detail) {
                    $prod = $detail->product;
                    if ($prod && ($prod->unit_id == 5 || $prod->product_category_id == 4)) {
                        $pkgTokens += ($prod->min_qty ?: 1) * ($detail->qty ?? 1) * $item->quantity;
                    }
                }
            }

            // Fallback: if package details didn't contain token product, check benefits text
            if ($pkgTokens == 0 && $pkgModel && $pkgModel->benefits) {
                foreach ($pkgModel->benefits as $b) {
                    $txt = $b->benefit ?? '';
                    if (preg_match('/(\d+)\s*token/i', $txt, $m) || preg_match('/token\s*(\d+)/i', $txt, $m)) {
                        $pkgTokens += ((int) $m[1]) * $item->quantity;
                    }
                }
            }

            $tokenFromPackageItems += $pkgTokens;
        }

        // C. Calculate tokens from OrderProductItem (Product items)
        $tokenFromProductItems = 0;
        $productItems = OrderProductItem::where('order_id', $order->id)->get();
        foreach ($productItems as $item) {
            $prod = Product::find($item->product_id);
            if ($prod && ($prod->unit_id == 5 || $prod->product_category_id == 4)) {
                $tokenFromProductItems += ($prod->min_qty ?: 1) * $item->quantity;
            }
        }

        // C2. Calculate tokens from OrderDetail (Fallback only if OrderIotPackageItem gave 0)
        $tokenFromOrderDetails = 0;
        if ($tokenFromPackageItems == 0) {
            $orderDetails = \App\Models\OrderDetail::where('order_id', $order->id)->get();
            $processedPkgNames = [];
            foreach ($orderDetails as $dItem) {
                $productRef = Product::find($dItem->product_id);
                if ($productRef) {
                    if ($productRef->unit_id == 5 || $productRef->product_category_id == 4) {
                        $tokenFromOrderDetails += ($productRef->min_qty ?: 1) * (int) ($dItem->quantity ?? 1);
                    } else {
                        $pkgM = Package::with(['details.product', 'benefits'])->where('name', $productRef->name)->first();
                        if (!$pkgM) {
                            $pkgM = Package::with(['details.product', 'benefits'])->find($dItem->product_id);
                        }
                        if ($pkgM && !in_array($pkgM->name, $processedPkgNames)) {
                            $processedPkgNames[] = $pkgM->name;
                            $pTokens = 0;
                            if ($pkgM->details) {
                                foreach ($pkgM->details as $det) {
                                    $pr = $det->product;
                                    if ($pr && ($pr->unit_id == 5 || $pr->product_category_id == 4)) {
                                        $pTokens += ($pr->min_qty ?: 1) * ($det->qty ?? 1);
                                    }
                                }
                            }
                            if ($pTokens == 0 && $pkgM->benefits) {
                                foreach ($pkgM->benefits as $b) {
                                    $txt = $b->benefit ?? '';
                                    if (preg_match('/(\d+)\s*token/i', $txt, $m) || preg_match('/token\s*(\d+)/i', $txt, $m)) {
                                        $pTokens += ((int) $m[1]);
                                    }
                                }
                            }
                            $tokenFromOrderDetails += $pTokens;
                        }
                    }
                }
            }
        }

        // D. Calculate tokens from OrderTokenPackageItem (Dedicated token packages)
        $tokenFromTokenPackages = 0;
        $tokenItems = OrderTokenPackageItem::where('order_id', $order->id)->get();
        foreach ($tokenItems as $item) {
            $tp = TokenPackage::find($item->token_package_id);
            if ($tp && $tp->token_qty > 0) {
                $tokenFromTokenPackages += $tp->token_qty * $item->quantity;
            }
        }

        // Total token calculation
        $packageTokens = max($tokenFromPackageItems, $tokenFromOrderDetails, $tokenFromTokenPackages);
        $calculatedFreeTokens = $packageTokens + $tokenFromProductItems;
        $totalTokenToAdd = max($freeTokenFromNotes, $calculatedFreeTokens);

        if ($totalTokenToAdd <= 0) {
            Log::info("No tokens to add for order {$order->order_number}");
            return 0;
        }

        // Use DB Transaction to safely add tokens
        return DB::transaction(function () use ($order, $client, $totalTokenToAdd) {
            // Re-check lock inside transaction for safety
            $existingTx = TokenTransaction::where('order_id', $order->id)->lockForUpdate()->first();
            if ($existingTx) {
                return 0;
            }

            $balance = TokenBalance::firstOrCreate(
                ['client_id' => $client->id],
                ['balance' => 0, 'last_updated' => now()]
            );

            $before = (int) $balance->balance;
            $balance->balance += $totalTokenToAdd;
            $balance->last_updated = now();
            $balance->save();

            $type = str_starts_with($order->order_number, 'TOK-') ? 'token_package' : 'iot_package';

            TokenTransaction::create([
                'order_id'       => $order->id,
                'type'           => $type,
                'token_amount'   => $totalTokenToAdd,
                'balance_before' => $before,
                'balance_after'  => $balance->balance,
                'description'    => 'Free token / Token bonus dari ' . $order->order_number . ' (' . $totalTokenToAdd . ' token)',
            ]);

            try {
                $firstDetail = \App\Models\OrderDetail::with('product')->where('order_id', $order->id)->first();
                $prodName = $firstDetail && $firstDetail->product ? $firstDetail->product->name : ($order->order_number . ' (Token)');
                
                \App\Models\TokenSaveHistory::firstOrCreate(
                    ['order_id' => $order->id],
                    [
                        'client_id'      => $client->id,
                        'product_name'   => $prodName,
                        'token_amount'   => $totalTokenToAdd,
                        'balance_before' => $before,
                        'balance_after'  => $balance->balance,
                    ]
                );
            } catch (\Exception $e) {
                Log::warning('TokenSaveHistory creation error: ' . $e->getMessage());
            }

            Notification::create([
                'user_id'              => $client->user_id ?? auth()->id(),
                'notification_type_id' => 7,
                'title'                => 'Bonus Token Berhasil Ditambahkan',
                'message'              => 'Anda mendapatkan bonus ' . $totalTokenToAdd . ' token dari pesanan ' . $order->order_number . '. Saldo token Anda sekarang: ' . $balance->balance . ' token.',
                'is_read'              => false,
            ]);

            Log::info("Token bonus successfully credited for order {$order->order_number}", [
                'order_id' => $order->id,
                'client_id' => $client->id,
                'added' => $totalTokenToAdd,
                'new_balance' => $balance->balance
            ]);

            return $totalTokenToAdd;
        });
    }
}

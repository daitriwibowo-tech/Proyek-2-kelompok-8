<?php

namespace App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InstallationSchedule extends Model
{
    protected $table = 'installation_schedules';

    protected $fillable = [
        'order_id',
        'client_id',
        'address_id',
        'scheduled_date',
        'status',
        'installed_quantity',
        'notes',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
    ];

    protected $appends = [
        'device_type',
        'purchased_devices_count',
        'purchased_devices_text',
        'reschedule_history',
        'schedule_device_count',
        'required_technician_count',
        'spr_quantity',
        'spha_quantity',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(TechnicianInstallationAssignment::class, 'installation_schedule_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(InstallationScheduleDetail::class, 'installation_schedule_id')->orderBy('day_number', 'asc');
    }

    /**
     * Get the order for this installation schedule.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the client for this installation schedule.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    /**
     * Get the user who created this schedule.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the history records for this schedule.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ScheduleHistory::class, 'installation_schedule_id');
    }

    /**
     * Get the logs for this schedule.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(InstallationLog::class, 'installation_schedule_id');
    }

    /**
     * Get the photos for this schedule through history.
     */
    public function photos(): HasManyThrough
    {
        return $this->hasManyThrough(
            InstallationPhoto::class,
            ScheduleHistory::class,
            'installation_schedule_id',         // Foreign key di installation_schedule_histories
            'installation_schedule_history_id', // Foreign key di installation_photos
            'id',                               // Local key di installation_schedules
            'id'                                // Local key di installation_schedule_histories
        );
    }

    /**
     * Get the events for this schedule.
     */
    public function events(): HasMany
    {
        return $this->hasMany(InstallationEvent::class, 'installation_schedule_id');
    }

    /**
     * Get the devices for this schedule.
     */
    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(IotDevice::class, 'device_installations', 'installation_schedule_id', 'iot_device_id')->withTimestamps();
    }

    /**
     * Get the SOP checklist results for this schedule.
     */
    public function sopResults(): HasMany
    {
        return $this->hasMany(InstallationSopResult::class, 'installation_schedule_id');
    }

    /**
     * Get the reschedule requests for this schedule.
     */
    public function rescheduleRequests(): HasMany
    {
        return $this->hasMany(ScheduleHistory::class, 'installation_schedule_id');
    }

    /**
     * Check if schedule is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'COMPLETED';
    }

    /**
     * Check if schedule is failed.
     */
    public function isFailed(): bool
    {
        return $this->status === 'FAILED';
    }

    /**
     * Check if schedule needs reschedule.
     */
    public function needsReschedule(): bool
    {
        return $this->status === 'RESCHEDULE';
    }

    public function getDeviceTypeAttribute()
    {
        $purchasedTypes = [];
        $order = $this->order;
        if ($order) {
            // Dari order_product_items
            $productItems = $order->productItems;
            if ($productItems) {
                foreach ($productItems as $item) {
                    if (!$item->product) continue;
                    $typeName = strtolower($item->product->name);
                    $deviceType = (stripos($typeName, 'pembakar') !== false || stripos($typeName, 'pemanas') !== false) ? 'Pembakar' : 'Tombak';
                    $purchasedTypes[] = $deviceType;
                }
            }

            // Dari order_iot_package_items
            $iotPackageItems = $order->iotPackageItems;
            if ($iotPackageItems) {
                foreach ($iotPackageItems as $item) {
                    if (!$item->iotPackage) continue;
                    foreach ($item->iotPackage->details as $detail) {
                        if (!$detail->product) continue;
                        $typeName = strtolower($detail->product->name);
                        $deviceType = (stripos($typeName, 'pembakar') !== false || stripos($typeName, 'pemanas') !== false) ? 'Pembakar' : 'Tombak';
                        $purchasedTypes[] = $deviceType;
                    }
                }
            }
        }

        $purchasedTypes = array_unique($purchasedTypes);
        if (empty($purchasedTypes)) {
            return 'Tombak';
        }
        return implode(', ', $purchasedTypes);
    }

    public function getPurchasedDevicesCountAttribute(): int
    {
        $totalDevices = 0;
        $order = $this->order;
        if ($order) {
            // 1. Dari productItems
            $productItems = $order->productItems;
            if ($productItems) {
                foreach ($productItems as $item) {
                    $totalDevices += (int)($item->quantity ?? 1);
                }
            }

            // 2. Dari iotPackageItems
            $iotPackageItems = $order->iotPackageItems;
            if ($iotPackageItems) {
                foreach ($iotPackageItems as $item) {
                    if (!$item->iotPackage) continue;
                    $packageQty = (int)($item->quantity ?? 1);
                    foreach ($item->iotPackage->details as $detail) {
                        $detailQty = (int)($detail->quantity ?? 1);
                        $totalDevices += $detailQty * $packageQty;
                    }
                }
            }
        }
        return $totalDevices;
    }

    public function getPurchasedDevicesTextAttribute(): string
    {
        $order = $this->order;
        if (!$order) return 'Tidak ada data pembelian';

        $items = [];

        // 1. Dari productItems
        $productItems = $order->productItems;
        if ($productItems) {
            foreach ($productItems as $item) {
                if ($item->product) {
                    $name = $item->product->name;
                    $qty = $item->quantity ?? 1;
                    $items[] = "$name ($qty unit)";
                }
            }
        }

        // 2. Dari iotPackageItems
        $iotPackageItems = $order->iotPackageItems;
        if ($iotPackageItems) {
            foreach ($iotPackageItems as $item) {
                if ($item->iotPackage) {
                    $packageName = $item->iotPackage->name;
                    $packageQty = $item->quantity ?? 1;
                    $packageDetails = [];
                    foreach ($item->iotPackage->details as $detail) {
                        if ($detail->product) {
                            $name = $detail->product->name;
                            $detailQty = $detail->quantity ?? 1;
                            $totalQty = $detailQty * $packageQty;
                            $packageDetails[] = "$name ($totalQty unit)";
                        }
                    }
                    if (!empty($packageDetails)) {
                        $items[] = "Paket $packageName ($packageQty unit: " . implode(', ', $packageDetails) . ")";
                    } else {
                        $items[] = "Paket $packageName ($packageQty unit)";
                    }
                }
            }
        }

        if (empty($items)) return 'Tidak ada data alat';
        return implode(', ', $items);
    }

    public function getRescheduleHistoryAttribute(): array
    {
        return $this->histories()
            ->with('changer')
            ->where('new_status', 'RESCHEDULE')
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }

    public function getScheduleDeviceCountAttribute(): int
    {
        if (isset($this->attributes['installed_quantity']) && (int)$this->attributes['installed_quantity'] > 0) {
            return (int) $this->attributes['installed_quantity'];
        }

        if ($this->notes && preg_match('/(\d+)\s*set/i', $this->notes, $m)) {
            return (int) $m[1];
        }

        $order = $this->order;
        if (!$order) {
            return max(1, (int) $this->purchased_devices_count);
        }

        $schedules = $order->installationSchedules()->orderBy('id', 'asc')->get();
        $totalDevices = (int) $order->orderDetails()->sum('quantity');
        if ($totalDevices <= 0) {
            $totalDevices = (int) $this->purchased_devices_count;
        }

        return max(1, (int) round($totalDevices / max(1, $schedules->count())));
    }

    public static function getBookedSetsForDate($dateStr): int
    {
        return InstallationScheduleDetail::getBookedSetsForDate($dateStr);
    }

    public function getRequiredTechnicianCountAttribute(): int
    {
        $devices = $this->schedule_device_count;
        if ($devices <= 0) {
            return 0;
        }
        // Jika klien membeli lebih dari 4 dan kurang dari sama dengan 8 maka ada 2 teknisi yang datang.
        // Jika <= 4, minimal 1 teknisi, tapi admin bisa meng-assign hingga 2.
        if ($devices > 4) {
            return 2;
        }
        return 1;
    }

    public function getSprQuantityAttribute(): int
    {
        $fromDetails = (int) $this->details()->sum('spr_quantity');
        if ($fromDetails > 0) {
            return $fromDetails;
        }

        $sprCount = 0;
        $order = $this->order;
        if ($order) {
            $productItems = $order->productItems;
            if ($productItems) {
                foreach ($productItems as $item) {
                    $qty = (int)($item->quantity ?? 1);
                    if ($item->product) {
                        $prodName = strtoupper($item->product->name);
                        if (str_contains($prodName, 'SPR') || !str_contains($prodName, 'SPHA')) {
                            $sprCount += $qty;
                        }
                    } else {
                        $sprCount += $qty;
                    }
                }
            }
            $iotPackageItems = $order->iotPackageItems;
            if ($iotPackageItems) {
                foreach ($iotPackageItems as $item) {
                    if (!$item->iotPackage) continue;
                    $packageQty = (int)($item->quantity ?? 1);
                    foreach ($item->iotPackage->details as $detail) {
                        $detailQty = (int)($detail->quantity ?? 1);
                        if ($detail->product) {
                            $prodName = strtoupper($detail->product->name);
                            if (str_contains($prodName, 'SPR') || !str_contains($prodName, 'SPHA')) {
                                $sprCount += $detailQty * $packageQty;
                            }
                        } else {
                            $sprCount += $detailQty * $packageQty;
                        }
                    }
                }
            }
        }
        return $sprCount;
    }

    public function getSphaQuantityAttribute(): int
    {
        $fromDetails = (int) $this->details()->sum('spha_quantity');
        if ($fromDetails > 0) {
            return $fromDetails;
        }

        $sphaCount = 0;
        $order = $this->order;
        if ($order) {
            $productItems = $order->productItems;
            if ($productItems) {
                foreach ($productItems as $item) {
                    $qty = (int)($item->quantity ?? 1);
                    if ($item->product) {
                        $prodName = strtoupper($item->product->name);
                        if (str_contains($prodName, 'SPHA')) {
                            $sphaCount += $qty;
                        }
                    }
                }
            }
            $iotPackageItems = $order->iotPackageItems;
            if ($iotPackageItems) {
                foreach ($iotPackageItems as $item) {
                    if (!$item->iotPackage) continue;
                    $packageQty = (int)($item->quantity ?? 1);
                    foreach ($item->iotPackage->details as $detail) {
                        $detailQty = (int)($detail->quantity ?? 1);
                        if ($detail->product) {
                            $prodName = strtoupper($detail->product->name);
                            if (str_contains($prodName, 'SPHA')) {
                                $sphaCount += $detailQty * $packageQty;
                            }
                        }
                    }
                }
            }
        }
        return $sphaCount;
    }

    /**
     * Sync and split schedules for an order based on device count.
     */
    public static function syncSchedulesForOrder(Order $order, $baseDate, $notes = null)
    {
        if (!$baseDate) return;

        $orderDetails = $order->orderDetails()->whereNotNull('address_id')->get();

        if ($orderDetails->isNotEmpty()) {
            // Group by address_id
            $groups = $orderDetails->groupBy('address_id');
            $processedScheduleIds = [];

            // Capacity details based on technician_terms (max_technician_per_client * max_set_per_technician)
            $terms = TechnicianTerm::first();
            $maxTechPerClient = $terms ? (int) $terms->max_technician_per_client : 2;
            $maxSetPerTech = $terms ? (int) $terms->max_set_per_technician : 4;
            $maxClientDailyCapacity = max(1, $maxTechPerClient * $maxSetPerTech); // 8 set/hari per client

            $activeTechCount = Technician::where('is_approved', true)->count();
            if ($activeTechCount === 0) {
                $activeTechCount = Technician::count();
            }
            if ($activeTechCount === 0) {
                $activeTechCount = $maxTechPerClient;
            }
            $totalSystemDailyCapacity = max(1, $activeTechCount * $maxSetPerTech);

            $currDate = \Carbon\Carbon::parse($baseDate);
            $status = ($order->status === 'paid' || $order->status === 'Diproses' || $order->status === 'Dikirim' || $order->status === 'Selesai') ? 'SCHEDULED' : 'PENDING_SCHEDULE';

            $processedSchedules = [];

            foreach ($groups as $addressId => $details) {
                $totalDevices = 0;
                $sprCount = 0;
                $sphaCount = 0;

                foreach ($details as $detail) {
                    $qty = (int)$detail->quantity;
                    $totalDevices += $qty;

                    // Parse SPR and SPHA quantities from device_name
                    $deviceName = $detail->device_name ? strtoupper($detail->device_name) : '';
                    if (!empty($deviceName)) {
                        $detailSpr = 0;
                        $detailSpha = 0;
                        if (preg_match('/SP-R\s*\(?\s*(\d+)/i', $deviceName, $m)) {
                            $detailSpr = (int)$m[1];
                        } elseif (preg_match('/(\d+)\s*(?:set)?\s*SP-R/i', $deviceName, $m)) {
                            $detailSpr = (int)$m[1];
                        }

                        if (preg_match('/SP-HA\s*\(?\s*(\d+)/i', $deviceName, $m)) {
                            $detailSpha = (int)$m[1];
                        } elseif (preg_match('/(\d+)\s*(?:set)?\s*SP-HA/i', $deviceName, $m)) {
                            $detailSpha = (int)$m[1];
                        }

                        if ($detailSpr === 0 && $detailSpha === 0) {
                            $detailSpr = $qty;
                        }

                        $sprCount += $detailSpr;
                        $sphaCount += $detailSpha;
                    } else {
                        $sprCount += $qty;
                    }
                }

                if ($totalDevices <= 0) continue;

                // Allocate dates based on daily capacity
                $allocatedSchedules = [];
                $remainingToAlloc = $totalDevices;
                $searchCount = 0;
                $searchDate = $currDate->copy();

                while ($remainingToAlloc > 0 && $searchCount < 90) {
                    $searchCount++;
                    if (!$searchDate->isWeekend()) {
                        $dateStr = $searchDate->toDateString();
                        
                        // Booked across all clients from other orders
                        $existingScheduledSets = (int) InstallationScheduleDetail::whereDate('scheduled_date', $dateStr)
                            ->where('order_id', '!=', $order->id)
                            ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
                            ->whereHas('order', function ($q) use ($order) {
                                $q->where('id', '!=', $order->id)
                                  ->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
                            })
                            ->whereHas('installationSchedule', function ($q) {
                                $q->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed']);
                            })
                            ->sum('installed_quantity');

                        // Booked by this client on this date from other orders
                        $clientBookedSets = (int) InstallationScheduleDetail::whereDate('scheduled_date', $dateStr)
                            ->where('order_id', '!=', $order->id)
                            ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
                            ->whereHas('order', function ($q) use ($order) {
                                $q->where('client_id', $order->client_id)
                                  ->where('id', '!=', $order->id)
                                  ->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
                            })
                            ->whereHas('installationSchedule', function ($q) {
                                $q->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed']);
                            })
                            ->sum('installed_quantity');

                        // Booked from this order in previous loops
                        $newAllocatedOnDate = 0;
                        foreach ($processedSchedules as $ps) {
                            if ($ps['date'] === $dateStr) {
                                $newAllocatedOnDate += $ps['qty'];
                            }
                        }

                        $systemRemainingCapacity = max(0, $totalSystemDailyCapacity - ($existingScheduledSets + $newAllocatedOnDate));
                        $clientRemainingCapacity = max(0, $maxClientDailyCapacity - ($clientBookedSets + $newAllocatedOnDate));
                        $availableSlotsOnDate = min($clientRemainingCapacity, $systemRemainingCapacity);

                        if ($availableSlotsOnDate > 0) {
                            $allocQty = min($remainingToAlloc, $availableSlotsOnDate);
                            $allocatedSchedules[] = [
                                'date' => $dateStr,
                                'quantity' => $allocQty,
                            ];
                            $remainingToAlloc -= $allocQty;
                        }
                    }
                    if ($remainingToAlloc > 0) {
                        $searchDate->addDay();
                    }
                }

                $totalDaysNeeded = count($allocatedSchedules);
                if ($totalDaysNeeded <= 0) continue;

                $firstDate = $allocatedSchedules[0]['date'];

                // Find existing schedule for this address
                $schedule = self::where('order_id', $order->id)->where('address_id', $addressId)->first();

                if ($schedule) {
                    $schedule->update([
                        'scheduled_date' => $firstDate,
                        'address_id' => $addressId,
                        'installed_quantity' => $totalDevices,
                        'status' => $status,
                        'notes' => $notes,
                    ]);
                } else {
                    $schedule = self::create([
                        'order_id' => $order->id,
                        'client_id' => $order->client_id,
                        'address_id' => $addressId,
                        'scheduled_date' => $firstDate,
                        'status' => $status,
                        'installed_quantity' => $totalDevices,
                        'notes' => $notes,
                    ]);
                }

                $processedScheduleIds[] = $schedule->id;

                // Sync daily details
                $schedule->details()->delete();

                for ($i = 0; $i < $totalDaysNeeded; $i++) {
                    $item = $allocatedSchedules[$i];
                    $dayQty = $item['quantity'];

                    $daySpr = min($sprCount, $dayQty);
                    $sprCount -= $daySpr;

                    $daySpha = min($sphaCount, max(0, $dayQty - $daySpr));
                    $sphaCount -= $daySpha;

                    InstallationScheduleDetail::create([
                        'installation_schedule_id' => $schedule->id,
                        'order_id' => $order->id,
                        'address_id' => $addressId,
                        'day_number' => $i + 1,
                        'scheduled_date' => $item['date'],
                        'installed_quantity' => $dayQty,
                        'spr_quantity' => $daySpr,
                        'spha_quantity' => $daySpha,
                        'status' => $status,
                        'notes' => $notes,
                    ]);

                    $processedSchedules[] = [
                        'date' => $item['date'],
                        'qty' => $dayQty
                    ];
                }

                // Carry over the searchDate for the next address loop
                $currDate = $searchDate;
            }

            // Delete extra schedules
            self::where('order_id', $order->id)->whereNotIn('id', $processedScheduleIds)->delete();

        } else {
            // FALLBACK TO SINGLE DEFAULT ADDRESS
            // Calculate total devices
            $totalDevices = 0;
            $sprCount = 0;
            $sphaCount = 0;

            // 1. Dari productItems
            $productItems = $order->productItems;
            if ($productItems) {
                foreach ($productItems as $item) {
                    $qty = (int)($item->quantity ?? 1);
                    $totalDevices += $qty;
                    if ($item->product) {
                        $prodName = strtoupper($item->product->name);
                        if (str_contains($prodName, 'SPR')) {
                            $sprCount += $qty;
                        } elseif (str_contains($prodName, 'SPHA')) {
                            $sphaCount += $qty;
                        } else {
                            $sprCount += $qty;
                        }
                    }
                }
            }

            // 2. Dari iotPackageItems
            $iotPackageItems = $order->iotPackageItems;
            if ($iotPackageItems) {
                foreach ($iotPackageItems as $item) {
                    if (!$item->iotPackage) continue;
                    $packageQty = (int)($item->quantity ?? 1);
                    foreach ($item->iotPackage->details as $detail) {
                        $detailQty = (int)($detail->quantity ?? 1);
                        $totalQty = $detailQty * $packageQty;
                        $totalDevices += $totalQty;
                        
                        if ($detail->product) {
                            $prodName = strtoupper($detail->product->name);
                            if (str_contains($prodName, 'SPR')) {
                                $sprCount += $totalQty;
                            } elseif (str_contains($prodName, 'SPHA')) {
                                $sphaCount += $totalQty;
                            } else {
                                $sprCount += $totalQty;
                            }
                        }
                    }
                }
            }

            if ($totalDevices <= 0) return;

            // Capacity from technician_terms
            $terms = TechnicianTerm::first();
            $maxTechPerClient = $terms ? (int) $terms->max_technician_per_client : 2;
            $maxSetPerTech = $terms ? (int) $terms->max_set_per_technician : 4;
            $maxClientDailyCapacity = max(1, $maxTechPerClient * $maxSetPerTech);

            $activeTechCount = Technician::where('is_approved', true)->count();
            if ($activeTechCount === 0) {
                $activeTechCount = Technician::count();
            }
            if ($activeTechCount === 0) {
                $activeTechCount = $maxTechPerClient;
            }
            $totalSystemDailyCapacity = max(1, $activeTechCount * $maxSetPerTech);

            // Get default client address for this order
            $addressId = $order->client ? $order->client->addresses()->where('is_default', true)->value('id') : null;

            // Get existing schedule for this order
            $schedule = self::where('order_id', $order->id)->first();
            $status = ($order->status === 'paid' || $order->status === 'Diproses' || $order->status === 'Dikirim' || $order->status === 'Selesai') ? 'SCHEDULED' : 'PENDING_SCHEDULE';

            // Allocate dates based on daily capacity
            $allocatedSchedules = [];
            $remainingToAlloc = $totalDevices;
            $searchCount = 0;
            $currDate = \Carbon\Carbon::parse($baseDate);

            while ($remainingToAlloc > 0 && $searchCount < 90) {
                $searchCount++;
                if (!$currDate->isWeekend()) {
                    $dateStr = $currDate->toDateString();
                    
                    $existingScheduledSets = (int) InstallationScheduleDetail::whereDate('scheduled_date', $dateStr)
                        ->where('order_id', '!=', $order->id)
                        ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
                        ->whereHas('order', function ($q) use ($order) {
                            $q->where('id', '!=', $order->id)
                              ->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
                        })
                        ->whereHas('installationSchedule', function ($q) {
                            $q->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed']);
                        })
                        ->sum('installed_quantity');

                    $clientBookedSets = (int) InstallationScheduleDetail::whereDate('scheduled_date', $dateStr)
                        ->where('order_id', '!=', $order->id)
                        ->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed'])
                        ->whereHas('order', function ($q) use ($order) {
                            $q->where('client_id', $order->client_id)
                              ->where('id', '!=', $order->id)
                              ->whereNotIn('status', ['Dibatalkan', 'cancelled', 'Selesai', 'completed']);
                        })
                        ->whereHas('installationSchedule', function ($q) {
                            $q->whereNotIn('status', ['FAILED', 'CANCELLED', 'Dibatalkan', 'COMPLETED', 'Selesai', 'completed']);
                        })
                        ->sum('installed_quantity');

                    $systemRemainingCapacity = max(0, $totalSystemDailyCapacity - $existingScheduledSets);
                    $clientRemainingCapacity = max(0, $maxClientDailyCapacity - $clientBookedSets);
                    $availableSlotsOnDate = min($clientRemainingCapacity, $systemRemainingCapacity);

                    if ($availableSlotsOnDate > 0) {
                        $allocQty = min($remainingToAlloc, $availableSlotsOnDate);
                        $allocatedSchedules[] = [
                            'date' => $dateStr,
                            'quantity' => $allocQty,
                        ];
                        $remainingToAlloc -= $allocQty;
                    }
                }
                if ($remainingToAlloc > 0) {
                    $currDate->addDay();
                }
            }

            $schedulesNeeded = count($allocatedSchedules);
            $firstDate = $allocatedSchedules[0]['date'] ?? $baseDate;

            if ($schedule) {
                $schedule->update([
                    'scheduled_date' => $firstDate,
                    'address_id' => $addressId,
                    'installed_quantity' => $totalDevices,
                    'status' => $status,
                    'notes' => $notes,
                ]);
            } else {
                $schedule = self::create([
                    'order_id' => $order->id,
                    'client_id' => $order->client_id,
                    'address_id' => $addressId,
                    'scheduled_date' => $firstDate,
                    'status' => $status,
                    'installed_quantity' => $totalDevices,
                    'notes' => $notes,
                ]);
            }

            // Sync daily details
            $schedule->details()->delete();

            for ($i = 0; $i < $schedulesNeeded; $i++) {
                $item = $allocatedSchedules[$i];
                $dayQty = $item['quantity'];

                $daySpr = min($sprCount, $dayQty);
                $sprCount -= $daySpr;

                $daySpha = min($sphaCount, max(0, $dayQty - $daySpr));
                $sphaCount -= $daySpha;

                InstallationScheduleDetail::create([
                    'installation_schedule_id' => $schedule->id,
                    'order_id' => $order->id,
                    'address_id' => $addressId,
                    'day_number' => $i + 1,
                    'scheduled_date' => $item['date'],
                    'installed_quantity' => $dayQty,
                    'spr_quantity' => $daySpr,
                    'spha_quantity' => $daySpha,
                    'status' => $status,
                    'notes' => $notes,
                ]);
            }
        }
    }
}

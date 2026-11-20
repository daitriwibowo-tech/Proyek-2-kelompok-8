<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketClientDetail extends Model
{
    protected $table = 'ticket_client_details';

    protected $fillable = [
        'ticket_sub_category_id',
        'ticket_client_id',
        'description',
    ];

    protected $appends = [
        'actions',
    ];

    public function getActionsAttribute(): array
    {
        $lastStatus = strtolower($this->solvingsHistory->last()?->status ?? 'diterima');

        if ($lastStatus === 'selesai') {
            return [
                [
                    'label' => 'Buka Kembali',
                    'target_status' => 'diproses',
                    'color' => 'warning',
                    'icon' => 'play',
                ],
            ];
        }

        if ($lastStatus === 'perlu jadwal') {
            return [
                [
                    'label' => 'Update Progres',
                    'target_status' => 'diproses',
                    'color' => 'warning',
                    'icon' => 'play',
                ],
                [
                    'label' => 'Selesaikan',
                    'target_status' => 'selesai',
                    'color' => 'success',
                    'icon' => 'check',
                ],
            ];
        }

        if ($lastStatus === 'diproses') {
            return [
                [
                    'label' => 'Perlu Jadwal',
                    'target_status' => 'perlu jadwal',
                    'color' => 'warning',
                    'icon' => 'play',
                ],
                [
                    'label' => 'Selesaikan',
                    'target_status' => 'selesai',
                    'color' => 'success',
                    'icon' => 'check',
                ],
            ];
        }

        return [
            [
                'label' => 'Proses',
                'target_status' => 'diproses',
                'color' => 'warning',
                'icon' => 'play',
            ],
            [
                'label' => 'Perlu Jadwal',
                'target_status' => 'perlu jadwal',
                'color' => 'warning',
                'icon' => 'play',
            ],
            [
                'label' => 'Selesaikan',
                'target_status' => 'selesai',
                'color' => 'success',
                'icon' => 'check',
            ],
        ];
    }

    public function ticketClient(): BelongsTo
    {
        return $this->belongsTo(TicketClient::class, 'ticket_client_id');
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(TicketSubCategory::class, 'ticket_sub_category_id');
    }

    public function solvings(): HasMany
    {
        return $this->hasMany(TicketSolving::class, 'ticket_client_detail_id');
    }

    public function solvingsHistory(): HasMany
    {
        return $this->hasMany(TicketSolving::class, 'ticket_client_detail_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketClientDetailAttachment::class, 'ticket_client_detail_id');
    }
}

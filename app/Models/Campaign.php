<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class campaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'description',
        'requirements',
        'title',
        'platform',
        'type',
        'target_url',
        'target_quantity',
        'achieved_quantity',
        'cost_per_unit',
        'total_cost',
        'status',
        'start_date',
        'end_date',
        'available_slots',
        'reward_per_task'
    ];

    protected $casts = [
        'platform' => 'string',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'available_slots' => 'integer',
        'reward_per_task' => 'decimal:2'
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function updateProgress() {
        if ($this->achieved_quantity >= $this->target_quantity) {
            $this->update(['status' => 'completed']);
        }
    }
}

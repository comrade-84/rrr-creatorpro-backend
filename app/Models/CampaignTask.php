<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CampaignTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'tasker_id',
        'verification_code',
        'status',
        'proof_url',
        'reward',
        'submitted_at'
    ];

    protected $casts = [
        'reward' => 'decimal:2',
        'submitted_at' => 'datetime'
    ];

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function tasker()
    {
        return $this->belongsTo(User::class, 'tasker_id');
    }

}

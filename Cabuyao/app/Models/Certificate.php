<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'training_id',
        'title',
        'type', // 'training_completion' or 'manual'
        'file_path',
        'issued_date',
        'issued_by',
        'status', // 'active', 'revoked'
        'metadata', // JSON field for additional data
    ];

    protected $casts = [
        'issued_date' => 'datetime',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeTrainingCompletion($query)
    {
        return $query->where('type', 'training_completion');
    }

    public function scopeManual($query)
    {
        return $query->where('type', 'manual');
    }
}

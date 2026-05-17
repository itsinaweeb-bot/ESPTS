<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_id',
        'module_id',
        'file_path',
        'original_name',
        'file_type',
        'file_size',
        'is_video'
    ];

    protected $casts = [
        'is_video' => 'boolean',
        'file_size' => 'integer'
    ];

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function module()
    {
        return $this->belongsTo(TrainingModule::class);
    }
}

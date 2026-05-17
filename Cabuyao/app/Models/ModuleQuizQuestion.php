<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModuleQuizQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'question',
        'options',
        'correct_answer',
        'points'
    ];

    protected $casts = [
        'options' => 'array',
        'points' => 'integer'
    ];

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'module_id');
    }
} 
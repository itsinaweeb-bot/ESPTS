<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_module_id',
        'user_id',
        'score',
        'total_questions',
        'percentage',
        'passed',
        'answers'
    ];

    protected $casts = [
        'passed' => 'boolean',
        'answers' => 'array',
        'percentage' => 'decimal:2'
    ];

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
} 
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionFollow extends Model
{
    protected $fillable = ['user_id', 'question_id'];
}

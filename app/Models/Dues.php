<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChurch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dues extends Model
{
    use BelongsToChurch, HasFactory, SoftDeletes;

    public $table = 'dues';

    protected $fillable = [
        'amount',
        'year',
        'status',
    ];
}

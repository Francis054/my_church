<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChurch;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use BelongsToChurch, HasFactory, SoftDeletes;

    public $table = 'members';

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'phone_number',
        'email',
        'home_town',
        'place_of_stay',
        'parent_status',
        'parent_name',
        'parent_number',
        'marriage_status',
        'spouse_name',
        'spouse_number',
        'number_of_children',
        'position',

    ];

    protected function casts(): array
    {
        return ['parent_status' => 'boolean', 'number_of_children' => 'integer'];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}

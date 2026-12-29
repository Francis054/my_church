<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Church extends Model
{
    use HasFactory, SoftDeletes;

    public $table = 'churches';

    protected $fillable = [
        'name',
        'head_pastor',
        'phone_number',
        'location',
        'address',
        'email',
        'mission_statement',
    ];

    protected static function booted(): void
    {
        static::creating(function (Church $church) {
            $church->slug ??= self::freeSlug($church->name);
        });
    }

    /** The church's web address. It never changes, so shared links keep working. */
    private static function freeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'church', 60, '');
        $slug = $base;
        while (self::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }
}

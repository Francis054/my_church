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
        'tagline',
        'about',
        'primary_color',
        'accent_color',
        'theme_mode',
        'heading_font',
        'corner_style',
        'service_times',
        'social_links',
        'hidden_sections',
    ];

    // The same defaults as the database, so a church that was just created has them too.
    protected $attributes = [
        'primary_color' => '#000261',
        'accent_color' => '#007580',
        'theme_mode' => 'system',
        'heading_font' => 'sans',
        'corner_style' => 'soft',
    ];

    protected function casts(): array
    {
        return ['service_times' => 'array', 'social_links' => 'array', 'hidden_sections' => 'array'];
    }

    /** A path rather than a full address, so it works on whatever host serves the site. */
    public function imageUrl(string $image): ?string
    {
        return $this->{$image} ? '/storage/'.$this->{$image} : null;
    }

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

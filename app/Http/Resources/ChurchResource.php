<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Everything here is public: the church's website shows it to visitors. */
class ChurchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'head_pastor' => $this->head_pastor,
            'phone_number' => $this->phone_number,
            'location' => $this->location,
            'address' => $this->address,
            'email' => $this->email,
            'mission_statement' => $this->mission_statement,
            'logo_url' => $this->imageUrl('logo'),
            'cover_image_url' => $this->imageUrl('cover_image'),
            'tagline' => $this->tagline,
            'about' => $this->about,
            'primary_color' => $this->primary_color,
            'accent_color' => $this->accent_color,
            'theme_mode' => $this->theme_mode,
            'heading_font' => $this->heading_font,
            'corner_style' => $this->corner_style,
            'service_times' => $this->service_times ?? [],
            'social_links' => (object) $this->social_links,
            'hidden_sections' => $this->hidden_sections ?? [],
        ];
    }
}

<?php

namespace App\Http\Controllers\API;

use App\Enum\APIActions;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\ChurchResource;
use App\Interfaces\ChurchInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** How a church's website and dashboard look. */
class BrandingAPIController extends AppBaseController
{
    private const SOCIAL_SITES = ['facebook', 'instagram', 'youtube', 'whatsapp', 'tiktok', 'x'];

    private const SECTIONS = ['about', 'services', 'events', 'announcements', 'contact'];

    public function __construct(private ChurchInterface $church_interface) {}

    public function update(Request $request): JsonResponse
    {
        $colour = ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'];

        $data = $request->validate([
            'tagline' => 'nullable|string|max:120',
            'about' => 'nullable|string|max:3000',
            'primary_color' => $colour,
            'accent_color' => $colour,
            'theme_mode' => 'required|in:light,dark,system',
            'heading_font' => 'required|in:sans,serif',
            'corner_style' => 'required|in:square,soft,round',
            'service_times' => 'present|array|max:10',
            'service_times.*' => 'required|array:day,time,name',
            'service_times.*.day' => 'required|in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'service_times.*.time' => 'required|date_format:H:i',
            'service_times.*.name' => 'required|string|max:60',
            'social_links' => ['present', 'array:'.implode(',', self::SOCIAL_SITES)],
            // https only, so a link can never run a script.
            'social_links.*' => 'nullable|string|max:255|url:https',
            'hidden_sections' => 'present|array',
            'hidden_sections.*' => ['distinct', Rule::in(self::SECTIONS)],
        ], [
            'social_links.*.url' => 'Use a full web address that starts with https://',
        ]);
        $data['social_links'] = array_filter($data['social_links']);

        return $this->saved($this->church_interface->update($request->user()->church_id, $data));
    }

    public function storeImage(Request $request, string $image): JsonResponse
    {
        // SVG is left out because an SVG file can contain a script.
        $request->validate([
            'file' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.($image === 'logo' ? 1024 : 4096), 'dimensions:max_width=5000,max_height=5000'],
        ]);
        $path = $request->file('file')->store('churches/'.$request->user()->church_id, 'public');

        return $this->saved($this->church_interface->replaceImage($request->user()->church_id, $image, $path));
    }

    public function destroyImage(Request $request, string $image): JsonResponse
    {
        return $this->saved($this->church_interface->replaceImage($request->user()->church_id, $image, null));
    }

    private function saved($church): JsonResponse
    {
        return $this->successResponse(new ChurchResource($church), APIActions::UPDATED);
    }
}

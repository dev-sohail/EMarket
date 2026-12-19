<?php

namespace App\Http\Requests\Store\Banner;

use Illuminate\Foundation\Http\FormRequest;

class StoreBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $position = $this->input('position');

        $rules = [
            'position' => 'required|string|in:homepage,promotional,footer,sale',
            'url' => 'nullable|url|max:255',
            'url_2' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'timedelay' => 'nullable|integer|min:1000|max:300000',
            'status' => 'nullable|string|in:publish,schedule,unpublish',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'subtitle' => 'nullable|string|max:255',
            'media_id' => 'nullable|exists:media,_id',
            'image_path' => 'nullable|string|max:255',
            'images_path' => 'nullable|array|max:5',
            'images_path.*' => 'nullable|string|max:255',
        ];

        if ($position === 'sale') {
            $rules['color'] = ['required', 'string', 'max:7', function ($attribute, $value, $fail) {
                if (! preg_match('/^#([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $value)) {
                    $fail('Color must be a valid hex code (e.g. #DE9500).');
                }
            }];
            $rules['title'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
            $rules['cta_text'] = 'nullable|string|max:255';
        } elseif ($position === 'footer') {
            $rules['title'] = 'nullable|string|max:255';
            $rules['description'] = 'nullable|string';
            $rules['subtitle'] = 'nullable|string|max:255';
            $rules['color'] = ['nullable', 'string', 'max:7', function ($attribute, $value, $fail) {
                if ($value !== '' && $value !== null && ! preg_match('/^#([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $value)) {
                    $fail('Color must be a valid hex code (e.g. #DE9500).');
                }
            }];
            $rules['cta_text'] = 'nullable|string|max:255';
        } else {
            $rules['title'] = 'required|string|max:255';
            $rules['color'] = ['nullable', 'string', 'max:7', function ($attribute, $value, $fail) {
                if ($value !== '' && $value !== null && ! preg_match('/^#([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $value)) {
                    $fail('Color must be a valid hex code (e.g. #DE9500).');
                }
            }];
            $rules['image_path'] = 'required|string|max:255';
        }

        if (in_array($position, ['homepage', 'promotional'])) {
            $rules['title'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
            $rules['cta_text'] = 'nullable|string|max:255';
            $rules['cta_text_2'] = 'nullable|string|max:255';
            $rules['images_path'] = 'required_without:image_path|nullable|array|max:5';
            $rules['images_path.*'] = 'nullable|string|max:255';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Banner title is required.',
            'image_path.required' => 'Banner image is required.',
            'images_path.required_without' => 'At least one banner image is required.',
            'images_path.required_without_all' => 'At least one banner image is required.',
            'images_path.array' => 'Images must be an array.',
            'images_path.max' => 'You may select up to 5 images.',
            'timedelay.integer' => 'Timedelay must be a whole number of milliseconds.',
            'timedelay.min' => 'Timedelay must be at least 1000ms.',
            'timedelay.max' => 'Timedelay must not exceed 300000ms (5 minutes).',
            'color.required' => 'Background color is required for sale banners.',
            'color.max' => 'Color must not exceed 7 characters (e.g. #DE9500).',
            'color.regex' => 'Color must be a valid hex code (e.g. #DE9500).',
            'url.url' => 'URL must be a valid URL.',
            'position.required' => 'Position is required.',
            'position.in' => 'Position must be one of: homepage, promotional, footer, sale.',
            'starts_at.date' => 'Start date must be a valid date.',
            'ends_at.date' => 'End date must be a valid date.',
            'ends_at.after_or_equal' => 'End date must be on or after the start date.',
            'sort_order.integer' => 'Sort order must be an integer.',
            'sort_order.min' => 'Sort order must be at least 0.',
        ];
    }
}

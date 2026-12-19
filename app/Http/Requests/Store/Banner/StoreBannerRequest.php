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
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'boolean',
            'subtitle' => 'nullable|string|max:255',
            'media_id' => 'nullable|exists:media,_id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'image_path' => 'nullable|string|max:255',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:4096',
            'images_path' => 'nullable|array|max:5',
            'images_path.*' => 'nullable|string|max:255',
            'replace_images' => 'nullable|array|max:5',
            'replace_images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:4096',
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
            $rules['image'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096';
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
            $rules['image'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096';
        } else {
            $rules['image'] = 'required|image|mimes:jpeg,png,jpg,gif,webp|max:4096';
            $rules['color'] = ['nullable', 'string', 'max:7', function ($attribute, $value, $fail) {
                if ($value !== '' && $value !== null && ! preg_match('/^#([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $value)) {
                    $fail('Color must be a valid hex code (e.g. #DE9500).');
                }
            }];
        }

        if (in_array($position, ['homepage', 'promotional'])) {
            $rules['title'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
            $rules['cta_text'] = 'nullable|string|max:255';
            $rules['cta_text_2'] = 'nullable|string|max:255';
            $rules['image'] = 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096';
            $rules['images'] = 'required_without_all:image,image_path,images_path|nullable|array|max:5';
            $rules['images.*'] = 'image|mimes:jpeg,png,jpg,gif,webp|max:4096';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Banner title is required.',
            'image.required' => 'Banner image is required.',
            'images.required_without' => 'At least one banner image is required.',
            'images.required_without_all' => 'At least one banner image is required.',
            'images.array' => 'Images must be an array.',
            'images.max' => 'You may upload up to 5 images.',
            'images.*.image' => 'Each image must be a valid image file.',
            'images.*.mimes' => 'Each image must be in JPEG, PNG, JPG, GIF, or WebP format.',
            'images.*.max' => 'Each image must not exceed 4MB.',
            'timedelay.integer' => 'Timedelay must be a whole number of milliseconds.',
            'timedelay.min' => 'Timedelay must be at least 1000ms.',
            'timedelay.max' => 'Timedelay must not exceed 300000ms (5 minutes).',
            'image.image' => 'Image must be a valid image file.',
            'image.mimes' => 'Image must be in JPEG, PNG, JPG, GIF, or WebP format.',
            'image.max' => 'Image must not exceed 4MB.',
            'color.required' => 'Background color is required for sale banners.',
            'color.max' => 'Color must not exceed 7 characters (e.g. #DE9500).',
            'color.regex' => 'Color must be a valid hex code (e.g. #DE9500).',
            'url.url' => 'URL must be a valid URL.',
            'position.required' => 'Banner position is required.',
            'position.in' => 'Position must be one of: homepage, promotional, footer, sale.',
            'starts_at.date' => 'Start date must be a valid date.',
            'ends_at.date' => 'End date must be a valid date.',
            'ends_at.after_or_equal' => 'End date must be on or after the start date.',
            'sort_order.integer' => 'Sort order must be an integer.',
            'sort_order.min' => 'Sort order must be at least 0.',
        ];
    }
}

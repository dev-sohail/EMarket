<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => 'nullable|file',
            'category' => ['sometimes', 'required', Rule::in(['image', 'video', 'document', 'other'])],
            'alt_text' => 'nullable|string|max:255',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->sometimes('file', 'mimes:jpeg,png,jpg,gif,webp|max:4096', fn ($input) => $input->category === 'image');
        $validator->sometimes('file', 'mimes:mp4,m4v,webm,ogg,avi,mov|max:20480', fn ($input) => $input->category === 'video');
        $validator->sometimes('file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv|max:20480', fn ($input) => in_array($input->category, ['document', 'other'], true));
    }
}

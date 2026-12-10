<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadDumpRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'dump' => ['required', 'file', 'extensions:sql', 'max:'.config('dumps.max_upload_kilobytes')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dump.required' => 'Select a dump file to upload.',
            'dump.extensions' => 'Only .sql files are supported.',
        ];
    }
}

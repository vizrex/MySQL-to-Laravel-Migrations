<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateMigrationsRequest extends FormRequest
{
    /**
     * Whether the tables exist is checked once the dump has been imported.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'tables' => ['required', 'array', 'min:1'],
            // The generator takes a comma separated list, and Laravel reads
            // a dot as a database prefix.
            'tables.*' => ['required', 'string', 'distinct', 'not_regex:/[,.]/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tables.required' => 'Select at least one table.',
            'tables.*.not_regex' => 'Table names containing a comma or a dot are not supported.',
        ];
    }
}

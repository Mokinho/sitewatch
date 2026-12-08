<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by SitePolicy in the controller
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('url')) {
            $this->merge(['url' => rtrim(trim((string) $this->input('url')), '/')]);
        }
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $site = $this->route('site');

        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'url' => [
                $creating ? 'required' : 'sometimes',
                'url:http,https',
                'max:255',
                Rule::unique('sites', 'url')
                    ->where('user_id', $this->user()->id)
                    ->ignore($site?->id),
            ],
            'check_interval_minutes' => ['sometimes', 'integer', Rule::in(config('sitewatch.intervals'))],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.unique' => 'You are already monitoring this URL.',
            'check_interval_minutes.in' => 'Choose an interval of 1, 5, 15, 30 or 60 minutes.',
        ];
    }
}

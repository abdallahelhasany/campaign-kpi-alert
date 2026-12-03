<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $campaign = $this->route('campaign');

        return $campaign
            ? $this->user()->can('update', $campaign)
            : $this->user()->can('create', Campaign::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('campaigns', 'code')->ignore($this->route('campaign')),
            ],
            'platform' => ['required', 'string', 'max:40'],
            'daily_budget' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'status' => ['required', Rule::in(Campaign::STATUSES)],
            'notify_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'The code may contain letters, numbers, dashes and underscores only.'];
    }
}

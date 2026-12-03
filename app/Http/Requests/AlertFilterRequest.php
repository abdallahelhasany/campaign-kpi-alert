<?php

namespace App\Http\Requests;

use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlertFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['nullable', 'integer', 'exists:campaigns,id'],
            'type' => ['nullable', Rule::enum(AlertType::class)],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'metric' => ['nullable', Rule::enum(KpiMetric::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}

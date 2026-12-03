<?php

namespace App\Http\Requests;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AlertRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageRules', $this->route('campaign'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['enabled' => $this->boolean('enabled')]);
    }

    public function rules(): array
    {
        $zeroLeads = $this->input('metric') === KpiMetric::ZeroLeads->value;

        return [
            'metric' => ['required', Rule::enum(KpiMetric::class)],
            'window' => [
                'required', Rule::enum(RuleWindow::class),
                Rule::unique('alert_rules', 'window')
                    ->where('campaign_id', $this->route('campaign')->id)
                    ->where('metric', $this->input('metric'))
                    ->ignore($this->route('rule')),
            ],
            'threshold' => $zeroLeads
                ? ['nullable', 'numeric']
                : ['required', 'numeric', 'gt:0', 'max:1000000'],
            'severity' => ['required', Rule::enum(Severity::class)],
            'cooldown_days' => ['required', 'integer', 'min:1', 'max:30'],
            'enabled' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('metric') === KpiMetric::Ctr->value && (float) $this->input('threshold') > 100) {
                    $validator->errors()->add('threshold', 'A CTR threshold cannot be above 100 percent.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['window.unique' => 'This campaign already has a rule for that KPI and window. Edit it instead.'];
    }

    /** @return array<string, mixed> */
    public function ruleData(): array
    {
        $data = $this->validated();
        $metric = KpiMetric::from($data['metric']);
        $data['threshold'] = $metric->fixedThreshold() ?? (float) $data['threshold'];

        return $data;
    }
}

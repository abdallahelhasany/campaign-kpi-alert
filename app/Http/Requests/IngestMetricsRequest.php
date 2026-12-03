<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngestMetricsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1', 'max:'.config('kpi.max_ingest_rows')],
            'rows.*' => ['array'],
        ];
    }
}

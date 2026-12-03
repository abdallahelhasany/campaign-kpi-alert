<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngestMetricsRequest;
use App\Services\Metrics\MetricIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MetricIngestController extends Controller
{
    /** All or nothing: one invalid row rejects the whole batch with a 422 naming each bad row. */
    public function store(IngestMetricsRequest $request, MetricIngestor $ingestor): JsonResponse
    {
        $result = $ingestor->ingest($request->validated('rows'), atomic: true);

        if ($result->hasErrors()) {
            $messages = [];
            foreach ($result->errors as $index => $errors) {
                $messages["rows.{$index}"] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }

        return response()->json(['created' => $result->created, 'updated' => $result->updated]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportCsvRequest;
use App\Services\Metrics\CsvFormatException;
use App\Services\Metrics\CsvMetricParser;
use App\Services\Metrics\MetricIngestor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function create(): View
    {
        Gate::authorize('import-metrics');

        return view('import.create', ['columns' => MetricIngestor::COLUMNS]);
    }

    public function store(ImportCsvRequest $request, CsvMetricParser $parser, MetricIngestor $ingestor): RedirectResponse
    {
        try {
            $rows = $parser->parse($request->file('file')->getRealPath());
        } catch (CsvFormatException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $result = $ingestor->ingest($rows, atomic: false);

        return redirect()->route('import.create')->with('import_result', [
            'created' => $result->created,
            'updated' => $result->updated,
            'errors' => $result->errors,
            'total' => count($rows),
        ]);
    }
}

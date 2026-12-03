<?php

namespace App\Services\Metrics;

use App\Models\Campaign;
use App\Models\CampaignMetric;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * One place that validates and stores daily metric rows, shared by the CSV import and the API.
 * Rows are upserted by (campaign, date), so loading the same file twice changes nothing.
 */
class MetricIngestor
{
    public const COLUMNS = ['campaign', 'date', 'spend', 'impressions', 'clicks', 'leads', 'revenue'];

    /**
     * @param  array<int|string, array<string, mixed>>  $rows  keyed by a label used in error messages
     * @param  bool  $atomic  when true one bad row stores nothing
     */
    public function ingest(array $rows, bool $atomic): IngestResult
    {
        $campaigns = Campaign::query()
            ->whereIn('code', collect($rows)->pluck('campaign')->filter(fn ($c) => is_string($c))->unique()->all())
            ->pluck('id', 'code');

        $errors = [];
        $valid = [];
        $seen = [];

        foreach ($rows as $label => $row) {
            $row = $this->normalise($row);
            $validator = Validator::make($row, $this->rules());

            if ($validator->fails()) {
                $errors[$label] = $validator->errors()->all();

                continue;
            }

            $campaignId = $campaigns[$row['campaign']] ?? null;
            if ($campaignId === null) {
                $errors[$label] = ["Unknown campaign code \"{$row['campaign']}\"."];

                continue;
            }

            $key = $campaignId.'|'.$row['date'];
            if (isset($seen[$key])) {
                $errors[$label] = ["Duplicate of row {$seen[$key]}: same campaign and date."];

                continue;
            }
            $seen[$key] = $label;

            $valid[] = [
                'campaign_id' => $campaignId,
                'date' => $row['date'],
                'spend' => round((float) $row['spend'], 2),
                'impressions' => (int) $row['impressions'],
                'clicks' => (int) $row['clicks'],
                'leads' => (int) $row['leads'],
                'revenue' => round((float) $row['revenue'], 2),
            ];
        }

        if ($atomic && $errors !== []) {
            return new IngestResult(0, 0, $errors, false);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($valid, &$created, &$updated) {
            foreach ($valid as $values) {
                $metric = CampaignMetric::query()->updateOrCreate(
                    ['campaign_id' => $values['campaign_id'], 'date' => $values['date']],
                    $values,
                );
                $metric->wasRecentlyCreated ? $created++ : $updated++;
            }
        });

        return new IngestResult($created, $updated, $errors, true);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'campaign' => ['required', 'string', 'max:40'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'spend' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'impressions' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'clicks' => ['required', 'integer', 'min:0', 'lte:impressions'],
            'leads' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'revenue' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalise(array $row): array
    {
        $clean = [];
        foreach (self::COLUMNS as $column) {
            $value = $row[$column] ?? null;
            $clean[$column] = is_string($value) ? trim($value) : $value;
            if ($clean[$column] === '') {
                $clean[$column] = null;
            }
        }

        return $clean;
    }
}

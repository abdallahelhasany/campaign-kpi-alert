<?php

namespace App\Console\Commands;

use App\Actions\EvaluateCampaigns;
use App\Models\Campaign;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('kpi:evaluate {--date= : Evaluate as of this date (Y-m-d). Windows end the day before. Defaults to today} {--campaign= : Only this campaign code} {--no-notify : Record alerts without sending mail}')]
#[Description('Evaluate every enabled threshold rule and raise, remind or recover alerts')]
class EvaluateKpis extends Command
{
    public function handle(EvaluateCampaigns $evaluate): int
    {
        try {
            $asOf = $this->option('date') ? CarbonImmutable::createFromFormat('!Y-m-d', $this->option('date')) : CarbonImmutable::today();
        } catch (Throwable) {
            $asOf = false;
        }

        if (! $asOf) {
            $this->error('Invalid --date. Use Y-m-d.');

            return self::INVALID;
        }

        $campaign = null;
        if ($code = $this->option('campaign')) {
            $campaign = Campaign::query()->where('code', $code)->first();
            if (! $campaign) {
                $this->error("No campaign with code {$code}.");

                return self::FAILURE;
            }
        }

        $summary = $evaluate->handle($asOf, $campaign, notify: ! $this->option('no-notify'));

        $this->info(sprintf(
            'As of %s: %d rule(s) evaluated, %d breach, %d reminder, %d recovery, %d held by cooldown, %d ok, %d without data, %d not computable.',
            $asOf->toDateString(),
            $summary->rules,
            $summary->counts['breach'],
            $summary->counts['reminder'],
            $summary->counts['recovery'],
            $summary->counts['suppressed'],
            $summary->counts['ok'],
            $summary->counts['no_data'],
            $summary->counts['not_evaluable'],
        ));

        return self::SUCCESS;
    }
}

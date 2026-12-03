<?php

namespace App\Actions;

use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\Severity;
use App\Models\Alert;
use App\Models\AlertRule;
use App\Services\AlertNotifier;
use App\Services\Kpi\Evaluation;
use App\Services\Kpi\RuleEvaluator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Evaluates one rule and applies the alert state machine:
 *
 *  - first breach            -> breach alert, remember when it started
 *  - still breached          -> silent until the cooldown (in days) has passed, then one reminder
 *  - back within the limit   -> one recovery alert, state cleared
 *  - no data / not computable -> nothing changes (a quiet campaign must not look recovered)
 *
 * The date is passed in, so running the command twice for the same day never repeats an alert.
 */
class EvaluateRule
{
    public function __construct(
        private readonly RuleEvaluator $evaluator,
        private readonly AlertNotifier $notifier,
    ) {}

    /**
     * @return string breach|reminder|recovery|suppressed|ok|no_data|not_evaluable
     */
    public function handle(AlertRule $rule, CarbonImmutable $asOf, bool $notify = true): string
    {
        $asOf = $asOf->startOfDay();
        $alert = null;

        $outcome = DB::transaction(function () use ($rule, $asOf, &$alert): string {
            $locked = AlertRule::query()->with('campaign')->lockForUpdate()->findOrFail($rule->id);
            $evaluation = $this->evaluator->evaluate($locked, $asOf);

            if (! $evaluation->isDecisive()) {
                return $evaluation->status;
            }

            $locked->last_evaluated_on = $asOf;
            $locked->last_value = $evaluation->value;

            if ($evaluation->isBreached()) {
                if (! $locked->isBreached()) {
                    $type = AlertType::Breach;
                    $locked->breached_since = $asOf;
                } elseif ($locked->last_alerted_on === null
                    || $asOf->diffInDays($locked->last_alerted_on, true) >= $locked->cooldown_days) {
                    $type = AlertType::Reminder;
                } else {
                    $locked->save();

                    return 'suppressed';
                }

                $locked->last_alerted_on = $asOf;
            } else {
                if (! $locked->isBreached()) {
                    $locked->save();

                    return 'ok';
                }

                $type = AlertType::Recovery;
            }

            $alert = $this->record($locked, $evaluation, $type, $asOf);

            if ($type === AlertType::Recovery) {
                $locked->breached_since = null;
                $locked->last_alerted_on = null;
            }

            $locked->save();

            return $type->value;
        });

        if ($alert && $notify) {
            $this->notifier->send($alert);
        }

        return $outcome;
    }

    private function record(AlertRule $rule, Evaluation $evaluation, AlertType $type, CarbonImmutable $asOf): Alert
    {
        $metric = $rule->metric;
        $value = (float) $evaluation->value;
        $threshold = $evaluation->threshold;
        $deviation = $threshold != 0.0 ? abs($value - $threshold) / abs($threshold) : 1.0;

        $severity = $rule->severity;
        if ($type !== AlertType::Recovery && $deviation >= config('kpi.critical_deviation')) {
            $severity = Severity::Critical;
        }

        return Alert::create([
            'campaign_id' => $rule->campaign_id,
            'alert_rule_id' => $rule->id,
            'type' => $type,
            'severity' => $severity,
            'metric' => $metric,
            'window' => $rule->window,
            'value' => $value,
            'threshold' => $threshold,
            'window_start' => $evaluation->windowStart,
            'window_end' => $evaluation->windowEnd,
            'fired_on' => $asOf,
            'message' => $this->message($rule, $evaluation, $type),
            'context' => [
                'totals' => $evaluation->totals,
                'window_days' => $rule->window->days(),
                'daily_budget' => $rule->campaign->daily_budget,
                'deviation' => round($deviation, 4),
                'breached_since' => $rule->breached_since?->toDateString(),
                'cooldown_days' => $rule->cooldown_days,
            ],
        ]);
    }

    private function message(AlertRule $rule, Evaluation $evaluation, AlertType $type): string
    {
        $metric = $rule->metric;
        $value = (float) $evaluation->value;
        $threshold = $evaluation->threshold;
        $period = strtolower($rule->window->label()).' ('.$evaluation->windowStart->format('M j')
            .($evaluation->windowStart->equalTo($evaluation->windowEnd) ? '' : ' to '.$evaluation->windowEnd->format('M j')).')';

        if ($type === AlertType::Recovery) {
            return sprintf(
                'Back within limit: %s is %s over %s, no longer %s %s.',
                $metric->short(),
                $metric->format($value),
                $period,
                $metric->direction(),
                $metric->format($threshold),
            );
        }

        $prefix = $type === AlertType::Reminder
            ? 'Still breached since '.$rule->breached_since->format('M j').': '
            : '';

        if ($metric === KpiMetric::ZeroLeads) {
            return sprintf(
                '%sNo leads over %s while %s %s was spent.',
                $prefix,
                $period,
                number_format($evaluation->totals['spend'], 2),
                config('kpi.currency'),
            );
        }

        return sprintf(
            '%s%s is %s over %s, %s the %s limit.',
            $prefix,
            $metric->short(),
            $metric->format($value),
            $period,
            $metric->direction(),
            $metric->format($threshold),
        );
    }
}

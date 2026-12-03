# Campaign KPI Alert

Monitors ad campaign numbers and raises an alert when a KPI crosses a limit. Built with Laravel 13 and PHP 8.3.

Campaigns hold daily rows of spend, impressions, clicks, leads and revenue. Rows come in by CSV upload or a small token-protected endpoint. Each campaign has threshold rules, a scheduled command evaluates them, and alerts are deduplicated with a cooldown and a single recovery notice.

## Rules

| KPI | Fires when | Notes |
|---|---|---|
| CPL | above the limit | spend / leads over the window |
| CTR | below the limit | clicks / impressions, in percent |
| ROAS | below the limit | revenue / spend |
| Pacing behind | below the limit | window spend as a percent of planned daily spend times window days |
| Pacing ahead | above the limit | same ratio |
| Zero leads | no leads while spend > 0 | the limit is fixed at 1 lead |

Each rule has a window: `yesterday` (one full day) or `rolling_3d` (the last three full days). Windows always end the day before the evaluation date, and ratios are computed from window sums, never by averaging daily ratios.

A ratio with a zero denominator (CPL with no leads, CTR with no impressions) cannot be computed. The rule keeps its state, so a quiet campaign is never reported as recovered. A window with no rows at all is treated as no data and is also silent.

## Alert lifecycle

- First breach: a `breach` alert with severity and the numbers (value, limit, window, spend, clicks, leads, revenue).
- Still breached: silent for `cooldown_days`, then one `reminder`, then silent again.
- Back within the limit: one `recovery` alert, state cleared. A later breach alerts again.
- Severity starts at the rule's base severity and rises to critical when the value is 50% or more past the limit (`config/kpi.php`).
- The evaluation date is part of the state, so running the command twice on one day never repeats an alert.

Alerts are mailed to the campaign's alert email, or to `KPI_ALERT_EMAILS` when it has none. A mail failure is reported and never stops a run.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Demo logins (password `password`): `admin@kpi.test`, `analyst@kpi.test`, `viewer@kpi.test`.
Admins manage campaigns, analysts import data and edit rules, viewers read.

The seeder loads 45 days of data for five campaigns and replays three weeks of daily evaluations so the history shows breaches, reminders and a recovery.

```bash
php artisan kpi:evaluate                  # as of today
php artisan kpi:evaluate --date=2026-12-03 --campaign=spring-meta --no-notify
php artisan schedule:work                 # runs kpi:evaluate daily at 07:00
php artisan test
```

## Loading data

CSV columns: `campaign,date,spend,impressions,clicks,leads,revenue` (comma or semicolon, up to 5,000 rows). Rows are matched by campaign code and date, so re-uploading corrects earlier numbers. Bad rows are listed by line number and skipped.

```bash
curl -X POST http://localhost:8000/api/v1/metrics \
  -H "Authorization: Bearer $KPI_INGEST_TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"rows":[{"campaign":"spring-meta","date":"2026-12-02","spend":120.5,"impressions":18400,"clicks":310,"leads":12,"revenue":980}]}'
```

The endpoint is closed until `KPI_INGEST_TOKEN` is set. One invalid row rejects the whole batch with a 422 that names the row.

## Layout

- `app/Actions`: `EvaluateRule` (the alert state machine) and `EvaluateCampaigns`
- `app/Services/Kpi`: KPI maths, rule evaluation, chart geometry, dashboard snapshot
- `app/Services/Metrics`: shared validation and upsert for CSV and API, CSV parser
- `app/Policies`, `app/Http/Requests`, `app/Http/Controllers`
- `public/css/app.css`: hand-written stylesheet, no CDN; Inter is served from `public/fonts`

<?php

namespace Modules\Ai\Utils;

class DemandForecastService
{
    private const SEASON_LENGTH = 7;

    public function forecast(array $dailyDemand, int $forecastDays, int $leadTimeDays = 14): array
    {
        $series = array_values(array_map(
            static fn ($value): float => max(0.0, (float) $value),
            $dailyDemand
        ));
        $forecastDays = max(1, $forecastDays);
        $leadTimeDays = max(1, $leadTimeDays);
        $horizon = max($forecastDays, $leadTimeDays);

        if (count($series) < 14 || array_sum($series) <= 0.0) {
            return $this->emptyForecast($forecastDays, $leadTimeDays, count($series));
        }

        $backtest = $this->backtest($series);
        $model = count($series) >= self::SEASON_LENGTH * 4
            ? $this->fitBestHoltWinters($series, $horizon)
            : $this->seasonalNaive($series, $horizon);

        $dailyForecast = array_map(static fn (float $value): float => round(max(0.0, $value), 4), $model['forecast']);
        $forecastSlice = array_slice($dailyForecast, 0, $forecastDays);
        $leadTimeSlice = array_slice($dailyForecast, 0, $leadTimeDays);
        $forecastTotal = array_sum($forecastSlice);
        $rmse = max(0.0, (float) ($backtest['rmse'] ?? 0.0));
        $uncertainty = 1.96 * $rmse * sqrt($forecastDays) * (1 + ($forecastDays / max(1, count($series) * 2)));
        $safetyStock = 1.65 * $rmse * sqrt($leadTimeDays);

        return [
            'method' => $model['method'],
            'history_points' => count($series),
            'daily_forecast' => $dailyForecast,
            'forecast_total' => round($forecastTotal, 2),
            'forecast_lower' => round(max(0.0, $forecastTotal - $uncertainty), 2),
            'forecast_upper' => round($forecastTotal + $uncertainty, 2),
            'lead_time_demand' => round(array_sum($leadTimeSlice), 2),
            'safety_stock' => round($safetyStock, 2),
            'mae' => $backtest['mae'],
            'mape' => $backtest['mape'],
            'rmse' => $backtest['rmse'],
            'confidence' => $this->confidenceLevel($backtest['mape'], count($series)),
        ];
    }

    private function backtest(array $series): array
    {
        $holdoutSize = min(28, max(7, (int) floor(count($series) * 0.2)));
        $training = array_slice($series, 0, -$holdoutSize);
        $actual = array_slice($series, -$holdoutSize);

        if (count($training) < 14) {
            return ['mae' => null, 'mape' => null, 'rmse' => null];
        }

        $model = count($training) >= self::SEASON_LENGTH * 4
            ? $this->fitBestHoltWinters($training, $holdoutSize)
            : $this->seasonalNaive($training, $holdoutSize);

        return $this->errorMetrics($actual, $model['forecast']);
    }

    private function fitBestHoltWinters(array $series, int $horizon): array
    {
        $best = null;
        foreach ([0.2, 0.4, 0.6, 0.8] as $alpha) {
            foreach ([0.1, 0.3, 0.5] as $beta) {
                foreach ([0.1, 0.3, 0.5] as $gamma) {
                    $candidate = $this->holtWinters($series, $horizon, $alpha, $beta, $gamma);
                    if ($best === null || $candidate['sse'] < $best['sse']) {
                        $best = $candidate;
                    }
                }
            }
        }

        $best['method'] = 'holt_winters_weekly';

        return $best;
    }

    private function holtWinters(array $series, int $horizon, float $alpha, float $beta, float $gamma): array
    {
        $seasonLength = self::SEASON_LENGTH;
        $firstSeason = array_slice($series, 0, $seasonLength);
        $secondSeason = array_slice($series, $seasonLength, $seasonLength);
        $level = array_sum($firstSeason) / $seasonLength;
        $trend = (array_sum($secondSeason) / $seasonLength - $level) / $seasonLength;
        $seasonals = array_map(static fn (float $value): float => $value - $level, $firstSeason);
        $sse = 0.0;

        foreach ($series as $index => $actual) {
            $seasonIndex = $index % $seasonLength;
            if ($index < $seasonLength) {
                continue;
            }

            $prediction = max(0.0, $level + $trend + $seasonals[$seasonIndex]);
            $error = $actual - $prediction;
            $sse += $error * $error;
            $previousLevel = $level;
            $level = $alpha * ($actual - $seasonals[$seasonIndex]) + (1 - $alpha) * ($level + $trend);
            $trend = $beta * ($level - $previousLevel) + (1 - $beta) * $trend;
            $seasonals[$seasonIndex] = $gamma * ($actual - $level) + (1 - $gamma) * $seasonals[$seasonIndex];
        }

        $forecast = [];
        $seriesCount = count($series);
        for ($step = 1; $step <= $horizon; $step++) {
            $seasonIndex = ($seriesCount + $step - 1) % $seasonLength;
            $forecast[] = max(0.0, $level + ($trend * $step) + $seasonals[$seasonIndex]);
        }

        return ['forecast' => $forecast, 'sse' => $sse];
    }

    private function seasonalNaive(array $series, int $horizon): array
    {
        $season = array_slice($series, -min(count($series), self::SEASON_LENGTH));
        $forecast = [];
        for ($index = 0; $index < $horizon; $index++) {
            $forecast[] = (float) $season[$index % count($season)];
        }

        return ['method' => 'weekly_seasonal_naive', 'forecast' => $forecast, 'sse' => 0.0];
    }

    private function errorMetrics(array $actual, array $predicted): array
    {
        $absoluteErrors = [];
        $squaredErrors = [];
        $percentageErrors = [];

        foreach ($actual as $index => $value) {
            $prediction = max(0.0, (float) ($predicted[$index] ?? 0.0));
            $error = (float) $value - $prediction;
            $absoluteErrors[] = abs($error);
            $squaredErrors[] = $error * $error;
            if ((float) $value > 0.0001) {
                $percentageErrors[] = abs($error / (float) $value) * 100;
            }
        }

        return [
            'mae' => round(array_sum($absoluteErrors) / max(1, count($absoluteErrors)), 2),
            'mape' => $percentageErrors === [] ? null : round(array_sum($percentageErrors) / count($percentageErrors), 1),
            'rmse' => round(sqrt(array_sum($squaredErrors) / max(1, count($squaredErrors))), 2),
        ];
    }

    private function confidenceLevel(?float $mape, int $historyPoints): string
    {
        if ($mape === null || $historyPoints < 28) {
            return 'insufficient';
        }
        if ($mape <= 20.0) {
            return 'high';
        }
        if ($mape <= 40.0) {
            return 'medium';
        }

        return 'low';
    }

    private function emptyForecast(int $forecastDays, int $leadTimeDays, int $historyPoints): array
    {
        return [
            'method' => 'insufficient_history',
            'history_points' => $historyPoints,
            'daily_forecast' => array_fill(0, max($forecastDays, $leadTimeDays), 0.0),
            'forecast_total' => 0.0,
            'forecast_lower' => 0.0,
            'forecast_upper' => 0.0,
            'lead_time_demand' => 0.0,
            'safety_stock' => 0.0,
            'mae' => null,
            'mape' => null,
            'rmse' => null,
            'confidence' => 'insufficient',
        ];
    }
}

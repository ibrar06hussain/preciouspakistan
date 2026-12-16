<?php

declare(strict_types=1);

namespace App\Shared\Support;

final class SvgChartBuilder
{
    /**
     * Build geometry for a responsive stacked bar SVG chart.
     *
     * @param  list<string>  $labels
     * @param  list<int|float>  $primaryValues
     * @param  list<int|float>  $secondaryValues
     * @return array<string, mixed>
     */
    public static function stackedBars(
        array $labels,
        array $primaryValues,
        array $secondaryValues,
        int $width = 560,
        int $height = 200,
    ): array {
        $padLeft = 34;
        $padRight = 12;
        $padTop = 14;
        $padBottom = 28;
        $plotW = max(1, $width - $padLeft - $padRight);
        $plotH = max(1, $height - $padTop - $padBottom);
        $baselineY = $padTop + $plotH;

        $count = count($labels);
        if ($count === 0) {
            return [
                'width' => $width,
                'height' => $height,
                'baseline_y' => $baselineY,
                'plot_left' => $padLeft,
                'plot_right' => $width - $padRight,
                'max' => 4,
                'total_sum' => 0,
                'ticks' => self::buildNumericTicks(4, $padTop, $plotH),
                'bars' => [],
            ];
        }

        $totals = [];
        $totalSum = 0;
        for ($i = 0; $i < $count; $i++) {
            $p = max(0, (int) ($primaryValues[$i] ?? 0));
            $s = max(0, (int) ($secondaryValues[$i] ?? 0));
            $totals[] = $p + $s;
            $totalSum += ($p + $s);
        }

        $rawMax = max($totals);
        $max = max(4, (int) (ceil(max(1, $rawMax) / 4) * 4));
        $slotW = $plotW / $count;
        $barWidth = max(4.0, min(28.0, $slotW * 0.62));
        $labelStep = $count <= 12 ? 1 : (int) ceil($count / 6);

        $bars = [];
        for ($i = 0; $i < $count; $i++) {
            $p = max(0, (int) ($primaryValues[$i] ?? 0));
            $s = max(0, (int) ($secondaryValues[$i] ?? 0));
            $primaryH = round(($p / $max) * $plotH, 2);
            $secondaryH = round(($s / $max) * $plotH, 2);
            $primaryY = round($baselineY - $primaryH, 2);
            $secondaryY = round($primaryY - $secondaryH, 2);
            $x = round($padLeft + ($i * $slotW) + (($slotW - $barWidth) / 2), 2);
            $showLabel = ($i % $labelStep === 0) || ($i === $count - 1);

            $bars[] = [
                'label' => $labels[$i],
                'show_label' => $showLabel,
                'x' => $x,
                'center_x' => round($x + ($barWidth / 2), 2),
                'bar_width' => round($barWidth, 2),
                'primary_value' => $p,
                'secondary_value' => $s,
                'total' => $p + $s,
                'primary_y' => $primaryY,
                'primary_h' => $primaryH,
                'secondary_y' => $secondaryY,
                'secondary_h' => $secondaryH,
                'tooltip' => "{$labels[$i]}: {$p} tour/trek, {$s} car rental",
            ];
        }

        return [
            'width' => $width,
            'height' => $height,
            'baseline_y' => $baselineY,
            'plot_left' => $padLeft,
            'plot_right' => $width - $padRight,
            'max' => $max,
            'total_sum' => $totalSum,
            'ticks' => self::buildNumericTicks($max, $padTop, $plotH),
            'bars' => $bars,
        ];
    }

    /**
     * Build SVG paths & points for a primary-area + secondary-line dual chart.
     *
     * @param  list<string>  $labels
     * @param  list<int|float>  $primaryValues
     * @param  list<int|float>  $secondaryValues
     * @return array<string, mixed>
     */
    public static function dualLine(
        array $labels,
        array $primaryValues,
        array $secondaryValues,
        int $width = 420,
        int $height = 200,
    ): array {
        $padLeft = 48;
        $padRight = 14;
        $padTop = 14;
        $padBottom = 28;
        $plotW = max(1, $width - $padLeft - $padRight);
        $plotH = max(1, $height - $padTop - $padBottom);
        $baselineY = $padTop + $plotH;

        $count = count($labels);
        $primaryMax = self::niceCeilFloat((float) max(array_merge([0], $primaryValues)));
        $secondaryMax = self::niceCeilFloat((float) max(array_merge([0], $secondaryValues)));

        if ($count === 0) {
            return [
                'width' => $width,
                'height' => $height,
                'baseline_y' => $baselineY,
                'plot_left' => $padLeft,
                'plot_right' => $width - $padRight,
                'primary_max' => $primaryMax,
                'secondary_max' => $secondaryMax,
                'primary_sum' => 0.0,
                'secondary_sum' => 0.0,
                'ticks' => self::buildCurrencyTicks($primaryMax, $padTop, $plotH),
                'primary_line_path' => '',
                'primary_area_path' => '',
                'secondary_line_path' => '',
                'points' => [],
            ];
        }

        $labelStep = $count <= 12 ? 1 : (int) ceil($count / 6);
        $points = [];
        $primaryCommands = [];
        $secondaryCommands = [];
        $primarySum = 0.0;
        $secondarySum = 0.0;

        for ($i = 0; $i < $count; $i++) {
            $pVal = max(0.0, (float) ($primaryValues[$i] ?? 0.0));
            $sVal = max(0.0, (float) ($secondaryValues[$i] ?? 0.0));
            $primarySum += $pVal;
            $secondarySum += $sVal;

            $x = $count > 1
                ? round($padLeft + (($i / ($count - 1)) * $plotW), 2)
                : round($padLeft + ($plotW / 2), 2);
            $py = round($baselineY - (($pVal / $primaryMax) * $plotH), 2);
            $sy = round($baselineY - (($sVal / $secondaryMax) * $plotH), 2);

            $prefix = $i === 0 ? 'M' : 'L';
            $primaryCommands[] = "{$prefix} {$x} {$py}";
            $secondaryCommands[] = "{$prefix} {$x} {$sy}";

            $points[] = [
                'label' => $labels[$i],
                'show_label' => ($i % $labelStep === 0) || ($i === $count - 1),
                'x' => $x,
                'primary_y' => $py,
                'secondary_y' => $sy,
                'primary_value' => $pVal,
                'secondary_value' => $sVal,
                'tooltip' => $labels[$i].': PKR '.number_format($pVal, 0).' | USD '.number_format($sVal, 2),
            ];
        }

        $primaryLinePath = implode(' ', $primaryCommands);
        $firstX = $points[0]['x'];
        $lastX = $points[$count - 1]['x'];
        $primaryAreaPath = "{$primaryLinePath} L {$lastX} {$baselineY} L {$firstX} {$baselineY} Z";

        return [
            'width' => $width,
            'height' => $height,
            'baseline_y' => $baselineY,
            'plot_left' => $padLeft,
            'plot_right' => $width - $padRight,
            'primary_max' => $primaryMax,
            'secondary_max' => $secondaryMax,
            'primary_sum' => round($primarySum, 2),
            'secondary_sum' => round($secondarySum, 2),
            'ticks' => self::buildCurrencyTicks($primaryMax, $padTop, $plotH),
            'primary_line_path' => $primaryLinePath,
            'primary_area_path' => $primaryAreaPath,
            'secondary_line_path' => implode(' ', $secondaryCommands),
            'points' => $points,
        ];
    }

    /**
     * @return list<array{value: int, y: float, label: string}>
     */
    private static function buildNumericTicks(int $max, int $padTop, int $plotH): array
    {
        $ticks = [];
        for ($step = 0; $step <= 4; $step++) {
            $ratio = $step / 4;
            $val = (int) round($max * $ratio);
            $ticks[] = [
                'value' => $val,
                'y' => round(($padTop + $plotH) - ($ratio * $plotH), 2),
                'label' => (string) $val,
            ];
        }

        return $ticks;
    }

    /**
     * @return list<array{value: float, y: float, label: string}>
     */
    private static function buildCurrencyTicks(float $max, int $padTop, int $plotH): array
    {
        $ticks = [];
        for ($step = 0; $step <= 4; $step++) {
            $ratio = $step / 4;
            $val = $max * $ratio;
            $ticks[] = [
                'value' => $val,
                'y' => round(($padTop + $plotH) - ($ratio * $plotH), 2),
                'label' => self::compactAmount($val),
            ];
        }

        return $ticks;
    }

    private static function niceCeilFloat(float $rawMax): float
    {
        if ($rawMax <= 0.0) {
            return 100.0;
        }

        $magnitude = pow(10, floor(log10($rawMax)));
        $scaled = $rawMax / $magnitude;

        $niceScaled = match (true) {
            $scaled <= 1.0 => 1.0,
            $scaled <= 2.0 => 2.0,
            $scaled <= 4.0 => 4.0,
            $scaled <= 5.0 => 5.0,
            $scaled <= 8.0 => 8.0,
            default => 10.0,
        };

        return $niceScaled * $magnitude;
    }

    private static function compactAmount(float $value): string
    {
        if ($value <= 0) {
            return '0';
        }
        if ($value >= 1_000_000) {
            return rtrim(rtrim(number_format($value / 1_000_000, 1), '0'), '.').'M';
        }
        if ($value >= 1_000) {
            return rtrim(rtrim(number_format($value / 1_000, 1), '0'), '.').'K';
        }

        return (string) (int) round($value);
    }
}

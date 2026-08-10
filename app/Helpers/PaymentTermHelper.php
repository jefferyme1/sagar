<?php
namespace App\Helpers;

/**
 * Payment terms (net days) + due-date cycle rules for suppliers/customers.
 */
final class PaymentTermHelper
{
    public const OPTIONS = [
        'upfront' => ['label'=>'Upfront / Immediate', 'days'=>0],
        'net_7'   => ['label'=>'7 days', 'days'=>7],
        'net_14'  => ['label'=>'14 days', 'days'=>14],
        'net_28'  => ['label'=>'28 days', 'days'=>28],
        'net_30'  => ['label'=>'30 days', 'days'=>30],
        'net_60'  => ['label'=>'2 months (60 days)', 'days'=>60],
        'net_90'  => ['label'=>'3 months (90 days)', 'days'=>90],
        'net_180' => ['label'=>'6 months (180 days)', 'days'=>180],
        'custom'  => ['label'=>'Custom due date', 'days'=>0],
    ];

    /** How due date is derived from the document date. */
    public const CYCLES = [
        'invoice_plus_days' => 'Invoice / order date + terms days',
        'month_1st' => '1st of the following month',
        'statement_day' => 'Fixed day each following month (e.g. 1st)',
    ];

    public static function normalize(?string $value, string $fallback = 'net_30'): string
    {
        $value = strtolower(trim((string)$value));
        if (isset(self::OPTIONS[$value])) return $value;
        $aliases = [
            'immediate'=>'upfront','cod'=>'upfront','cash in advance'=>'upfront','advance'=>'upfront',
            '7 days'=>'net_7','14 days'=>'net_14','28 days'=>'net_28','30 days'=>'net_30',
            '60 days'=>'net_60','2 months'=>'net_60','90 days'=>'net_90','3 months'=>'net_90',
            '180 days'=>'net_180','6 months'=>'net_180',
        ];
        return $aliases[$value] ?? (isset(self::OPTIONS[$fallback]) ? $fallback : 'net_30');
    }

    public static function normalizeCycle(?string $cycle): string
    {
        $cycle = strtolower(trim((string)$cycle));
        return isset(self::CYCLES[$cycle]) ? $cycle : 'invoice_plus_days';
    }

    public static function clampStatementDay(int $day): int
    {
        return max(1, min(28, $day));
    }

    public static function details(?string $value, string $fallback = 'net_30'): array
    {
        $code = self::normalize($value, $fallback);
        return ['code'=>$code] + self::OPTIONS[$code];
    }

    public static function dueDate(
        ?string $baseDate,
        ?string $term,
        ?string $customDueDate = null,
        ?string $cycle = 'invoice_plus_days',
        int $statementDay = 1
    ): ?string {
        $details = self::details($term);
        if ($details['code'] === 'custom') {
            return self::validDate($customDueDate) ? $customDueDate : null;
        }
        if (!self::validDate($baseDate)) {
            return null;
        }
        $cycle = self::normalizeCycle($cycle);
        if ($cycle === 'month_1st') {
            return self::firstOfFollowingMonth($baseDate);
        }
        if ($cycle === 'statement_day') {
            return self::statementDayFollowingMonth($baseDate, $statementDay);
        }
        return date('Y-m-d', strtotime($baseDate . ' +' . (int)$details['days'] . ' days'));
    }

    /**
     * @param array<string,mixed> $party optional keys: payment_cycle, statement_day
     */
    public static function apply(
        array &$document,
        string $baseDateField,
        string $dueDateField = 'due_date',
        string $fallback = 'net_30',
        array $party = []
    ): void {
        $details = self::details($document['payment_terms_code'] ?? null, $fallback);
        $document['payment_terms_code'] = $details['code'];
        $document['payment_terms_days'] = $details['days'];
        $document['payment_terms_label'] = $details['label'];
        $cycle = self::normalizeCycle($party['payment_cycle'] ?? ($document['payment_cycle'] ?? 'invoice_plus_days'));
        $statementDay = self::clampStatementDay((int)($party['statement_day'] ?? $document['statement_day'] ?? 1));
        if ($cycle === 'month_1st') {
            $document['payment_terms_label'] = $details['label'] . ' · due 1st next month';
        } elseif ($cycle === 'statement_day') {
            $document['payment_terms_label'] = $details['label'] . ' · due day ' . $statementDay . ' next month';
        }
        $document[$dueDateField] = self::dueDate(
            $document[$baseDateField] ?? null,
            $details['code'],
            $document[$dueDateField] ?? null,
            $cycle,
            $statementDay
        );
    }

    public static function firstOfFollowingMonth(string $baseDate): string
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $baseDate);
        if (!$dt) {
            return $baseDate;
        }
        return $dt->modify('first day of next month')->format('Y-m-d');
    }

    public static function statementDayFollowingMonth(string $baseDate, int $day): string
    {
        $day = self::clampStatementDay($day);
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $baseDate);
        if (!$dt) {
            return $baseDate;
        }
        $next = $dt->modify('first day of next month');
        return $next->setDate((int)$next->format('Y'), (int)$next->format('m'), $day)->format('Y-m-d');
    }

    private static function validDate(?string $date): bool
    {
        if (!$date) return false;
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }
}

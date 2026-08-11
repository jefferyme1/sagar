<?php
namespace App\Helpers;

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

    public static function details(?string $value, string $fallback = 'net_30'): array
    {
        $code = self::normalize($value, $fallback);
        return ['code'=>$code] + self::OPTIONS[$code];
    }

    public static function dueDate(?string $baseDate, ?string $term, ?string $customDueDate = null): ?string
    {
        $details = self::details($term);
        if ($details['code'] === 'custom') {
            return self::validDate($customDueDate) ? $customDueDate : null;
        }
        if (!self::validDate($baseDate)) return null;
        return date('Y-m-d', strtotime($baseDate . ' +' . (int)$details['days'] . ' days'));
    }

    public static function apply(array &$document, string $baseDateField, string $dueDateField = 'due_date', string $fallback = 'net_30'): void
    {
        $details = self::details($document['payment_terms_code'] ?? null, $fallback);
        $document['payment_terms_code'] = $details['code'];
        $document['payment_terms_days'] = $details['days'];
        $document['payment_terms_label'] = $details['label'];
        $document[$dueDateField] = self::dueDate(
            $document[$baseDateField] ?? null,
            $details['code'],
            $document[$dueDateField] ?? null
        );
    }

    private static function validDate(?string $date): bool
    {
        if (!$date) return false;
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }
}

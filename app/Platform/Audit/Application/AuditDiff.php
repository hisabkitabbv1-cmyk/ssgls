<?php

namespace App\Platform\Audit\Application;

class AuditDiff
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<array{path: string, field: string, label: string, kind: string, from: mixed, to: mixed, currency_id: int|null}>
     */
    public function between(array $before, array $after): array
    {
        $currencyId = $after['attributes']['currency_id'] ?? $before['attributes']['currency_id'] ?? null;
        $changes = $this->walk($before, $after, '', $currencyId !== null ? (int) $currencyId : null);
        usort($changes, fn (array $left, array $right): int => strcmp($left['path'], $right['path']));

        return $changes;
    }

    /** @return list<array{path: string, field: string, label: string, kind: string, from: mixed, to: mixed, currency_id: int|null}> */
    private function walk(mixed $before, mixed $after, string $path, ?int $currencyId): array
    {
        if (is_array($before) || is_array($after)) {
            $changes = [];
            $keys = array_unique([
                ...array_keys(is_array($before) ? $before : []),
                ...array_keys(is_array($after) ? $after : []),
            ]);

            foreach ($keys as $key) {
                $old = is_array($before) && array_key_exists($key, $before) ? $before[$key] : null;
                $new = is_array($after) && array_key_exists($key, $after) ? $after[$key] : null;
                $childPath = $path === '' ? (string) $key : "{$path}.{$key}";
                array_push($changes, ...$this->walk($old, $new, $childPath, $currencyId));
            }

            return $changes;
        }

        if ($this->same($before, $after)) {
            return [];
        }

        $field = ($position = strrpos($path, '.')) === false ? $path : substr($path, $position + 1);

        return [[
            'path' => $path,
            'field' => $field,
            'label' => "audit.fields.{$field}",
            'kind' => $this->kind($field, $after ?? $before),
            'from' => $before,
            'to' => $after,
            'currency_id' => $currencyId,
        ]];
    }

    private function same(mixed $before, mixed $after): bool
    {
        if (is_numeric($before) && is_numeric($after)) {
            return (float) $before === (float) $after;
        }

        return $before === $after;
    }

    private function kind(string $field, mixed $value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }

        if (str_ends_with($field, '_date') || str_ends_with($field, '_at')) {
            return 'date';
        }

        $money = ['amount', 'total', 'sub_total', 'tax', 'price', 'discount_val', 'due_amount',
            'tds_amount', 'other_deduction_amount', 'tr_net_amount', 'tr_lorry_hire_amount', 'tr_docket_charge'];

        return in_array($field, $money, true) || str_ends_with($field, '_amount') ? 'money' : 'text';
    }
}

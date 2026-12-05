<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class WarehousingDirectory
{
    public static function paginate(
        Request $request,
        Builder $query,
        array $columns,
        array $lookupTables,
        array $additionalSearchColumns = [],
    ): LengthAwarePaginator {
        $table = $query->getModel()->getTable();
        $rules = [
            'q' => ['nullable', 'string', 'max:160'],
            'sort' => ['nullable', Rule::in(array_keys($columns))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'active' => ['nullable', 'boolean'],
        ];

        foreach ($lookupTables as $field => $lookupTable) {
            $rules[$field] = ['nullable', 'integer', Rule::exists($lookupTable, 'id')];
        }

        $filters = $request->validate($rules);
        foreach (['active', ...array_keys($lookupTables)] as $field) {
            if (isset($filters[$field])) {
                $query->where($table.'.'.$field, $filters[$field]);
            }
        }

        $search = trim($filters['q'] ?? '');
        if (mb_strlen($search) >= 3) {
            $status = self::matchingStatuses($search);
            $query->where(function (Builder $query) use ($search, $columns, $additionalSearchColumns, $status, $table) {
                foreach (array_unique([...array_values($columns), ...$additionalSearchColumns]) as $column) {
                    $query->orWhereLike($column, '%'.$search.'%');
                }

                if ($status) {
                    $query->orWhereIn($table.'.active', $status);
                }
            });
        } else {
            unset($filters['q']);
        }

        return $query->orderBy($columns[$filters['sort'] ?? 'name'], $filters['direction'] ?? 'asc')
            ->orderBy($table.'.id')
            ->paginate(20)
            ->appends($filters);
    }

    private static function matchingStatuses(string $search): array
    {
        $search = mb_strtolower($search);
        $labels = [
            1 => ['active', mb_strtolower(__('dashboard.active'))],
            0 => ['inactive', mb_strtolower(__('dashboard.inactive'))],
        ];
        $exact = array_filter($labels, fn (array $names) => in_array($search, $names, true));

        return array_keys($exact ?: array_filter($labels, fn (array $names) =>
            str_contains($names[0], $search) || str_contains($names[1], $search)
        ));
    }
}

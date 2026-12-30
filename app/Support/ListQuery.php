<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

final class ListQuery
{
    public static function paginate(Builder $query, bool $users = false): LengthAwarePaginator
    {
        $columns = ['id', 'name', 'created_at', ...($users ? ['email'] : ['status', 'due_date'])];
        $rules = [
            'name' => ['nullable', 'string', 'max:255'],
            'sort_field' => ['sometimes', Rule::in($columns)],
            'sort_direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ];
        if ($users) {
            $rules['email'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['status'] = ['nullable', Rule::in(['pending', 'in_progress', 'completed'])];
        }

        $filters = request()->validate($rules);
        foreach (['name', 'email'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, 'like', '%'.$filters[$field].'%');
            }
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sort = $filters['sort_field'] ?? 'created_at';
        $direction = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sort, $direction);
        if ($sort !== 'id') {
            $query->orderBy('id', $direction);
        }

        return $query->paginate(10)->appends($filters)->onEachSide(1);
    }
}

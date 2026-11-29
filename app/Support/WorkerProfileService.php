<?php

namespace App\Support;

use App\Models\WorkerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Shared validation + persistence for worker profiles (used by worker self-edit and admin edit). */
final class WorkerProfileService
{
    public static function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'experience' => ['required', 'integer', 'between:0,70'],
            'availability' => ['required', Rule::in(WorkerProfile::AVAILABILITY)],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['integer', 'distinct', 'exists:skills,id'],
        ];
    }

    /** Profile + skills are two related changes -> one transaction. */
    public static function save(WorkerProfile $profile, array $data): void
    {
        DB::transaction(function () use ($profile, $data) {
            $profile->update(collect($data)->only(['phone', 'address', 'location', 'description', 'experience', 'availability'])->all());
            $profile->skills()->sync($data['skills'] ?? []);
        });
    }
}

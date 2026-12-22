<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Http\Controllers;

use App\Domain\Subscriptions\Models\Plan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlanController
{
    public function index(Request $request): JsonResponse
    {
        $isSupervisor = (bool) auth('sanctum')->user()?->isSupervisor();

        $plans = Plan::query()
            ->when(! $isSupervisor || ! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('sort_order')
            ->get();

        return ApiResponse::success(['plans' => $plans]);
    }

    public function show(Plan $plan): JsonResponse
    {
        return ApiResponse::success(['plan' => $plan]);
    }

    public function store(Request $request): JsonResponse
    {
        $plan = Plan::create($this->validated($request, true));

        return ApiResponse::success(['plan' => $plan], [], 201);
    }

    public function update(Request $request, Plan $plan): JsonResponse
    {
        $plan->update($this->validated($request, false));

        return ApiResponse::success(['plan' => $plan->fresh()]);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        $plan->update(['is_active' => false]);
        $plan->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        $data = $request->validate([
            'name_ar' => [$req, 'string', 'max:255'],
            'name_en' => [$req, 'string', 'max:255'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'prices' => [$req, 'array', 'min:1'],
            'prices.*.key' => ['required_with:prices', 'string', 'max:30', 'distinct'],
            'prices.*.label_ar' => ['required_with:prices', 'string', 'max:100'],
            'prices.*.label_en' => ['required_with:prices', 'string', 'max:100'],
            'prices.*.months' => ['required_with:prices', 'integer', 'min:0', 'max:120'],
            'prices.*.days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'prices.*.price_cents' => ['required_with:prices', 'integer', 'min:0'],
            'features' => [$req, 'array'],
            'features.has_chapters' => ['sometimes', 'boolean'],
            'features.has_exams' => ['sometimes', 'boolean'],
            'features.has_assistants' => ['sometimes', 'boolean'],
            'features.has_live' => ['sometimes', 'boolean'],
            'features.has_assignments' => ['sometimes', 'boolean'],
            'features.has_chat' => ['sometimes', 'boolean'],
            'features.max_students' => ['sometimes', 'integer', 'min:-1'],
            'features.max_teachers' => ['sometimes', 'integer', 'min:-1'],
            'features.max_courses' => ['sometimes', 'integer', 'min:-1'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer'],
        ]);

        if (isset($data['prices'])) {
            $data['prices'] = array_map(fn (array $p): array => [
                'key' => $p['key'],
                'label_ar' => $p['label_ar'],
                'label_en' => $p['label_en'],
                'months' => (int) $p['months'],
                'days' => (int) ($p['days'] ?? 0),
                'price_cents' => (int) $p['price_cents'],
            ], $data['prices']);
        }

        return $data;
    }
}

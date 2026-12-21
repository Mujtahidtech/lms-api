<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Http\Controllers;

use App\Domain\Engagement\Models\NotificationPreference;
use App\Domain\Engagement\Models\PushToken;
use App\Domain\Engagement\Services\Notifier;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;

final class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';

        $page = $user->notifications()
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->paginate(ApiResponse::perPage($request));

        return ApiResponse::paginated($page, 'notifications', fn (DatabaseNotification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->data["title_{$locale}"] ?? $n->data['title_ar'] ?? null,
            'body' => $n->data["body_{$locale}"] ?? $n->data['body_ar'] ?? null,
            'data' => $n->data,
            'read_at' => $n->read_at?->toISOString(),
            'created_at' => $n->created_at?->toISOString(),
        ], ['unread_count' => $user->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return ApiResponse::success(['notification_id' => $id, 'read_at' => $notification->read_at?->toISOString()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $count = $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::success(['marked' => $count]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return ApiResponse::success(['deleted' => true]);
    }

    public function preferences(Request $request, Notifier $notifier): JsonResponse
    {
        $user = $request->user();
        $stored = NotificationPreference::query()->where('user_id', $user->id)->get();

        $matrix = [];
        foreach (NotificationPreference::TYPES as $type) {
            $matrix[$type] = array_fill_keys($notifier->channelsFor($user, $type), true)
                + array_fill_keys(NotificationPreference::CHANNELS, false);
        }

        return ApiResponse::success([
            'channels' => NotificationPreference::CHANNELS,
            'types' => NotificationPreference::TYPES,
            'matrix' => $matrix,
            'low_score_threshold' => $notifier->lowScoreThreshold($user),
            'stored' => $stored,
        ]);
    }

    public function updatePreferences(Request $request, Notifier $notifier): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'preferences' => ['required', 'array', 'min:1'],
            'preferences.*.channel' => ['required', Rule::in(NotificationPreference::CHANNELS)],
            'preferences.*.type' => ['required', Rule::in(NotificationPreference::TYPES)],
            'preferences.*.enabled' => ['required', 'boolean'],
            'low_score_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        foreach ($data['preferences'] as $pref) {
            NotificationPreference::query()->updateOrCreate(
                ['user_id' => $user->id, 'channel' => $pref['channel'], 'type' => $pref['type']],
                ['enabled' => $pref['enabled']],
            );
        }

        if (isset($data['low_score_threshold'])) {
            NotificationPreference::query()->updateOrCreate(
                ['user_id' => $user->id, 'channel' => 'in_app', 'type' => 'low_score'],
                ['low_score_threshold' => $data['low_score_threshold']],
            );
        }

        return $this->preferences($request, $notifier);
    }

    public function registerPushToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['nullable', Rule::in(['android', 'ios', 'web'])],
        ]);

        $token = PushToken::query()->updateOrCreate(['token' => $data['token']], ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? null]);

        return ApiResponse::success(['push_token' => $token], [], 201);
    }

    /** Stop push notifications to one device (e.g. on logout). */
    public function removePushToken(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);
        $deleted = PushToken::query()->where('user_id', $request->user()->id)->where('token', $data['token'])->delete();

        return ApiResponse::success(['deleted' => $deleted > 0]);
    }
}

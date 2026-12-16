<?php

namespace App\Http\Controllers;

use App\Notifications\SupervisionAlert;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('settings.notifications', [
            'categories' => $this->categoriesFor($user),
            'preferences' => $user->notification_preferences ?? [],
            'emailVerified' => $user->hasVerifiedEmail(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $user->update([
            'notification_preferences' => collect($this->categoriesFor($user))
                ->map(fn ($category, $key) => $request->boolean("email.{$key}"))
                ->all(),
        ]);

        return back()->with('success', 'Notification settings saved.');
    }

    private function categoriesFor($user): array
    {
        return array_filter(
            SupervisionAlert::CATEGORIES,
            fn ($category) => ($category['role'] ?? null) !== 'supervisor' || $user->isSupervisor(),
        );
    }
}

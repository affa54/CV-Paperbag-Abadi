<?php

namespace App\Listeners;

use App\Events\CrossDivisionAlert;
use App\Models\User;
use App\Notifications\CrossDivisionNotification;
use Illuminate\Support\Facades\Notification;

class DispatchCrossDivisionAlert
{
    public function handle(CrossDivisionAlert $event): void
    {
        $roleValues = array_map(fn ($r) => $r->value, $event->targetRoles);

        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('kode', $roleValues))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new CrossDivisionNotification(
                title: $event->title,
                message: $event->message,
                url: $event->url,
                documentNumber: $event->documentNumber,
            )
        );
    }
}

<?php

use App\Services\RendezvousNotificationService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('rendezvous:sms-rappels', function (RendezvousNotificationService $notificationService) {
    $sentCount = $notificationService->sendUpcomingReminderNotifications();

    $this->info("{$sentCount} rappel(s) email/SMS traite(s).");
})->purpose('Envoyer les rappels email/SMS des rendez-vous confirmes a venir');

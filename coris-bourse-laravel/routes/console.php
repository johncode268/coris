<?php

use Illuminate\Support\Facades\Schedule;

// Envoi des notifications e-mail en attente (file applicative chiffrée).
Schedule::command('coris:send-notifications --limit=100')
    ->everyMinute()
    ->withoutOverlapping();

// Contrôle quotidien de l'intégrité de la chaîne d'audit.
Schedule::command('coris:verify-audit-chain')
    ->dailyAt('03:15')
    ->withoutOverlapping();

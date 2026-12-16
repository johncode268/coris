<?php

use Illuminate\Support\Facades\Schedule;

// Envoi des notifications e-mail en attente (file applicative chiffrée).
Schedule::command('coris:send-notifications --limit=100')
    ->everyMinute()
    ->withoutOverlapping();

// Rapprochement des dépôts en attente et signalement des anomalies.
Schedule::command('coris:reconcile --limit=100')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Supervision active : stockage, file, dépôts bloqués, chaîne d'audit.
Schedule::command('coris:supervise')
    ->everyTenMinutes()
    ->withoutOverlapping();

// Contrôle quotidien de l'intégrité de la chaîne d'audit.
Schedule::command('coris:verify-audit-chain')
    ->dailyAt('03:15')
    ->withoutOverlapping();

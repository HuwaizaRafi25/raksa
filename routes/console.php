<?php

use Illuminate\Support\Facades\Schedule;

// Anggaran Kuota MAGMA API v2: total ~1.718 req/hari (jauh di bawah batas 5.000 req/hari)
Schedule::command('magma:sync --only=volcanoes')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=var')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=ven')->everyThreeMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=vona')->everyThreeMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=landslides')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=quakes')->everyTenMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=press')->everyThirtyMinutes()->withoutOverlapping();

// Pelengkap BMKG TEWS (bebas kuota MAGMA)
Schedule::command('magma:sync --only=bmkg')->everyTwoMinutes()->withoutOverlapping();

// Anggaran Kuota MAGMA API v2: total ~1.718 req/hari (jauh di bawah batas 5.000 req/hari)
Schedule::command('magma:sync --only=volcanoes')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=var')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=ven')->everyThreeMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=vona')->everyThreeMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=landslides')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=quakes')->everyTenMinutes()->withoutOverlapping();
Schedule::command('magma:sync --only=press')->everyThirtyMinutes()->withoutOverlapping();

// Pelengkap BMKG TEWS & evaluasi Indeks Hujan-Lereng (bebas kuota MAGMA)
Schedule::command('magma:sync --only=bmkg')->everyTwoMinutes()->withoutOverlapping();
Schedule::command('raksa:check-rain-alerts')->everyFifteenMinutes()->withoutOverlapping();
<?php

arch('Wallet module is independent')
    ->expect('Modules\Wallet')
    ->toOnlyBeUsedIn(['Modules\\Wallet', 'Modules\\Catalog', 'Modules\\AccessControl', 'App']);

arch('AccessControl module is independent')
    ->expect('Modules\AccessControl')
    ->toOnlyBeUsedIn(['App', 'Modules']);

arch('Modules should not use app logic')
    ->expect('Modules')
    ->not->toUse('App\Http')
    ->ignoring('App\Models\User');

arch('No models outside app')
    ->expect('App\Models')
    ->toOnlyBeUsedIn(['App', 'Modules', 'Database']);

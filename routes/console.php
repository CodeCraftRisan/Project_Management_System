<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('erp:admin {email}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->first();
    if (! $user?->hasVerifiedEmail()) {
        $this->error('Register and verify the account first.');
        return 1;
    }

    $user->role = 'admin';
    $user->save();
    $this->info('Administrator access granted to '.$user->email);
})->purpose('Grant administrator access to a verified account');

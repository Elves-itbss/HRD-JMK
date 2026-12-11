<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hr:admin', function () {
    $data = validator(['name' => $this->ask('Administrator name'), 'email' => $this->ask('Email'), 'password' => $this->secret('Password (12+ characters)')], ['name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:12']);
    if ($data->fails()) {
        $this->error($data->errors()->first());

        return 1;
    }
    User::create($data->validated());
    $this->info('Private HR workspace created.');
})->purpose('Create an independent HR administrator account');

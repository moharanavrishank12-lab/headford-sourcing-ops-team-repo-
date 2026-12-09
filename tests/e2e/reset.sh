#!/bin/bash
# Fresh Ops database with the first admin (as the deploy step makes it), empty logs.
cd "$(dirname "$0")/../.."
php artisan migrate:fresh --force >/dev/null
php -r 'require "vendor/autoload.php"; $a = require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); App\Models\User::create(["name" => "Jiten", "email" => config("ops.admin_email"), "password" => "ChangeMe@123", "must_change_password" => true]);'
rm -rf storage/framework/cache/data/*
: > storage/logs/laravel.log

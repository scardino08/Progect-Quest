<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : The email of a user who has already logged in}')]
#[Description('Give a user access to the admin area')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', strtolower($this->argument('email')));

        if (! $user) {
            $this->error('Nessun utente con questa email. La persona deve prima accedere al sito con Google.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();

        $this->info("{$user->name} ora è amministratore.");

        return self::SUCCESS;
    }
}

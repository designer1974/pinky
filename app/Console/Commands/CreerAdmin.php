<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreerAdmin extends Command
{
    protected $signature = 'boutique:admin';
    protected $description = 'Crée un compte administrateur';

    public function handle(): int
    {
        $d = ['name' => $this->ask('Nom'), 'email' => $this->ask('E-mail'), 'password' => $this->secret('Mot de passe (12 caractères minimum)')];
        $v = Validator::make($d, ['name' => 'required|max:100', 'email' => 'required|email|unique:users', 'password' => 'required|min:12']);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }
            return self::FAILURE;
        }
        User::create($d + ['role' => 'admin', 'active' => true]);
        $this->info('Compte créé. Connexion : '.route('login'));
        return self::SUCCESS;
    }
}

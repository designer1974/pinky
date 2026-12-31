<?php
namespace App\Console\Commands;

use App\Models\User;
use App\Services\MotDePasse;
use Illuminate\Console\Command;

class LienMotDePasse extends Command
{
    protected $signature = 'boutique:mot-de-passe {email}';
    protected $description = 'Crée un lien (1 h, usage unique) pour choisir un nouveau mot de passe administrateur';

    public function handle(): int
    {
        $u = User::where('active', true)->where('email', $this->argument('email'))->first();
        if (! $u) {
            $this->error('Aucun compte actif avec cet e-mail.');
            return self::FAILURE;
        }
        $this->line(MotDePasse::lien($u));
        return self::SUCCESS;
    }
}

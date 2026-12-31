<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LienAdmin extends Command
{
    protected $signature = 'boutique:lien-admin';
    protected $description = 'Crée un lien à usage unique (72 h) pour choisir le premier compte administrateur';

    public function handle(): int
    {
        if (User::where('role', 'admin')->exists()) {
            $this->error('Un administrateur existe déjà.');
            return self::FAILURE;
        }
        $j = Str::random(48);
        Cache::put('activation-admin', hash('sha256', $j), now()->addHours(72));
        $this->line(route('activation', $j));
        return self::SUCCESS;
    }
}

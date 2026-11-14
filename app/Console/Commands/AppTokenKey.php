<?php

namespace App\Console\Commands;

use App\Support\AppToken;
use Illuminate\Console\Command;

class AppTokenKey extends Command
{
    protected $signature = 'hub:app-token-key
        {--import= : Path to OneAuth data/keys.json, to keep existing app builds working}
        {--force : Replace an existing key}';

    protected $description = 'Create or import the Ed25519 key that signs app (Film Simulation) login tokens';

    public function handle(): int
    {
        $path = config('hub.app_token.key_path');

        if (is_file($path) && ! $this->option('force')) {
            $this->error('A signing key already exists. Use --force to replace it (apps holding the old public key will stop accepting tokens).');

            return self::FAILURE;
        }

        $jwk = null;
        if ($import = $this->option('import')) {
            $data = json_decode((string) @file_get_contents($import), true);
            $jwk = $data['ed25519'] ?? null;
            if (! is_array($jwk) || ! isset($jwk['d'])) {
                $this->error('No "ed25519" key with a private part found in '.$import);

                return self::FAILURE;
            }
        }

        $kid = AppToken::writeKey($path, $jwk);
        $this->info(($jwk ? 'Imported' : 'Created')." signing key {$kid}.");

        return self::SUCCESS;
    }
}

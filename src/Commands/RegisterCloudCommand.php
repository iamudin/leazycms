<?php

namespace Leazycms\Web\Commands;

use Illuminate\Console\Command;

class RegisterCloudCommand extends Command
{
    protected $signature = 'cms:reload';
    protected $description = 'Mendaftarkan CMS ke Cloud Template Host untuk mendapatkan API Key';

    public function handle()
    {
        $this->line('');
        $this->line('=================================================================');
        $this->line('        ☁️  Registrasi Klien ke Template Cloud Host ☁️        ');
        $this->line('=================================================================');
        $this->line('');

        $domain = env('APP_URL') ? str_replace(['http://', 'https://'], '', env('APP_URL')) : $this->ask('Masukkan URL domain web tanpa http(s)://', 'localhost');
        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
        $this->info("Menghubungi Cloud Template Host ($cloudHost) ...");

        $apiKey = \Leazycms\Web\Support\CloudRegistration::register($domain);
        if (!$apiKey) {
            $this->error('❌ Gagal mendapatkan API Key: ' . \Leazycms\Web\Support\CloudRegistration::$error);

            return self::FAILURE;
        }

        $this->createEnvConfig(['CLOUD_TEMPLATE_KEY' => $apiKey]);
        $this->info('✅ Berhasil direload.');

        return self::SUCCESS;
    }

    public function createEnvConfig(array $keyPairs)
    {
        if (function_exists('rewrite_env')) {
            if (rewrite_env($keyPairs)) {
                return true;
            }
        } else {
            $envFile = app()->environmentFilePath();
            if (file_exists($envFile)) {
                $envContent = file_get_contents($envFile);
                foreach ($keyPairs as $key => $value) {
                    $keyPattern = "/^{$key}=.*/m";
                    if (preg_match($keyPattern, $envContent)) {
                        $envContent = preg_replace($keyPattern, "{$key}={$value}", $envContent);
                    } else {
                        $envContent .= "\n{$key}={$value}";
                    }
                }
                file_put_contents($envFile, $envContent);
                return true;
            }
        }
        return false;
    }
}

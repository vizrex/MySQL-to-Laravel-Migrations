<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use KitLoong\MigrationsGenerator\MigrateGenerateCommand;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The package only registers its command on the command line, but
        // this application also runs it while handling web requests.
        $this->commands([MigrateGenerateCommand::class]);
    }
}

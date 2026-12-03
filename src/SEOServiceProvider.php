<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\SEO;

use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Pharaonic\Laravel\SEO\Classes\Manager;

class SEOServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/seo.php', 'pharaonic.seo');

        $this->app->singleton('pharaonic-seo', fn () => new Manager);
        $this->app->alias('pharaonic-seo', Manager::class);
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            // `config` and `seo` are the deprecated 2.x tags.
            $this->publishes([
                __DIR__.'/../config/seo.php' => $this->app->configPath('pharaonic/seo.php'),
            ], ['pharaonic', 'laravel-seo', 'pharaonic-config', 'seo-config', 'config', 'seo']);

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->resourcePath('lang/vendor/seo'),
            ], ['pharaonic', 'laravel-seo', 'pharaonic-translations', 'seo-translations']);
        }

        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'seo');

        // The directives come from a manager of their own, so booting never resolves `pharaonic-seo`:
        // an Octane worker boots once and would share those tags with every request.
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade) {
            (new BladeDirectives)->register($blade, new Manager);
        });

        // A queue worker runs every job in one application, so each job starts with fresh tags.
        // A job on the sync queue runs inside the request that dispatched it and keeps that request's tags.
        $this->callAfterResolving('events', function (Dispatcher $events) {
            $events->listen(JobProcessing::class, function (JobProcessing $event) {
                if (! $event->job instanceof SyncJob) {
                    Container::getInstance()->forgetInstance('pharaonic-seo');
                }
            });
        });
    }
}

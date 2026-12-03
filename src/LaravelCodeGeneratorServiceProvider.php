<?php

namespace VictorYoalli\LaravelCodeGenerator;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use VictorYoalli\LaravelCodeGenerator\Console\GenerateCommand;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

class LaravelCodeGeneratorServiceProvider extends ServiceProvider
{
    // protected $defer = true;

    public function boot()
    {
        $viewPath = __DIR__ . '/../resources/views';

        $this->loadViewsFrom($viewPath, 'laravel-code-generator');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                $viewPath => resource_path('views/vendor/laravel-code-generator'),
            ], 'views');

            $this->publishes([
                __DIR__ . '/../config/config.php' => config_path('laravel-code-generator.php'),
            ], 'config');

            $this->commands([
                GenerateCommand::class,
            ]);
        }
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/config.php', 'laravel-code-generator');
        $this->app->singleton('code-generator', function () {
            return new CodeGenerator;
        });
        $this->app->singleton('model-loader', function () {
            return new ModelLoader;
        });
        $this->app->singleton('code-helper', function () {
            return new Helper;
        });

        $this->registerStringMacros();
    }

    /**
     * The bundled templates use the human() and matches() string macros from
     * victoryoalli/laravel-string-macros 1.x, which can't be installed on
     * Laravel 11+ (2.x removed them), so define them here when missing.
     */
    protected function registerStringMacros()
    {
        if (!Str::hasMacro('human')) {
            Str::macro('human', function ($subject) {
                return preg_replace('/_|-/', ' ', Str::snake($subject));
            });
        }

        if (!Str::hasMacro('matches')) {
            Str::macro('matches', function ($regex, $subject) {
                return preg_match($regex, $subject) > 0;
            });
        }

        if (!Stringable::hasMacro('human')) {
            Stringable::macro('human', function () {
                return new static(preg_replace('/_|-/', ' ', Str::snake($this->value)));
            });
        }

        if (!Stringable::hasMacro('matches')) {
            Stringable::macro('matches', function ($regex) {
                return preg_match($regex, $this->value) > 0;
            });
        }
    }
}

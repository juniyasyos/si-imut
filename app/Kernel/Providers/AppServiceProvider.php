<?php

namespace App\Kernel\Providers;

use App\Models\ImutBenchmarking;
use App\Models\ImutData;
use App\Models\ImutPenilaian;
use App\Models\ImutProfile;
use App\Models\LaporanImut;
use App\Models\UnitKerja;
use App\Models\FieldResponse;
use App\Models\DailyReportResponse;
use App\Observers\ImutBenchmarkingObserver;
use App\Observers\ImutDataObserver;
use App\Observers\ImutPenilaianObserver;
use App\Observers\ImutProfileObserver;
use App\Observers\LaporanImutObserver;
use App\Observers\MediaObserver;
use App\Observers\UnitKerjaObserver;
use App\Observers\DailyReportResponseObserver;
use BezhanSalleh\FilamentLanguageSwitch\Enums\Placement;
use BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Juniyasyos\FilamentMediaManager\Models\Media;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register Vite asset for Filament panel
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn(): string => Blade::render("@vite('resources/js/app.js')")
        );

        // Register Repository interfaces
        $this->app->bind(
            \App\Repositories\Interfaces\LaporanRepositoryInterface::class,
            \App\Repositories\LaporanRepository::class,
        );
        $this->app->bind(
            \App\Repositories\Interfaces\ImutPenilaianRepositoryInterface::class,
            \App\Repositories\ImutPenilaianRepository::class,
        );
        $this->app->bind(
            \App\Repositories\Interfaces\DailyReportResponseRepositoryInterface::class,
            \App\Repositories\DailyReportResponseRepository::class,
        );
        $this->app->bind(
            \App\Repositories\Interfaces\FormPersistenceRepositoryInterface::class,
            \App\Repositories\FormPersistenceRepository::class,
        );
        $this->app->bind(
            \App\Repositories\Interfaces\ImutDataNoteRepositoryInterface::class,
            \App\Repositories\ImutDataNoteRepository::class,
        );
        $this->app->bind(
            \App\Repositories\Interfaces\ImutDataRepositoryInterface::class,
            \App\Repositories\ImutDataRepository::class,
        );

        // Register Services - Priority 1 & 2 refactoring
        $this->app->singleton(\App\Services\Reporting\ImutReportService::class);
        $this->app->singleton(\App\Services\Support\PeriodParserService::class);
        $this->app->singleton(\App\Services\Reporting\CategoryAggregationService::class);
        $this->app->singleton(\App\Services\Reporting\CategoryReportDataBuilderService::class);
        $this->app->singleton(\App\Services\Form\FormMutationService::class);

        // Register Daily Report Services
        $this->app->singleton(\App\Services\DailyReport\UnifiedComplianceService::class);
        $this->app->singleton(\App\Services\DailyReport\FieldResponseBuilderService::class);
        $this->app->singleton(\App\Services\DailyReport\DailyReportBuildService::class);

        // Register Layered Architecture - Monitoring Module
        // QueryBuilder layer
        $this->app->singleton(\App\QueryBuilders\FormTemplateQueryBuilder::class);
        
        // Repository layer
        $this->app->singleton(
            \App\Repositories\DailyReport\FormTemplateRepository::class,
            fn($app) => new \App\Repositories\DailyReport\FormTemplateRepository(
                $app->make(\App\QueryBuilders\FormTemplateQueryBuilder::class)
            )
        );
        
        // Service layer
        $this->app->singleton(
            \App\Services\DailyReport\Monitoring\MonitoringTemplateService::class,
            fn($app) => new \App\Services\DailyReport\Monitoring\MonitoringTemplateService(
                $app->make(\App\Repositories\DailyReport\FormTemplateRepository::class)
            )
        );

        // Facade service - routes to appropriate layers
        $this->app->singleton(
            \App\Services\DailyReport\DailyReportMonitoringService::class,
            fn($app) => new \App\Services\DailyReport\DailyReportMonitoringService(
                $app->make(\App\Repositories\Interfaces\DailyReportResponseRepositoryInterface::class),
                $app->make(\App\Services\DailyReport\Monitoring\MonitoringTemplateService::class),
                $app->make(\App\Repositories\DailyReport\FormTemplateRepository::class)
            )
        );

        // When SSO is enabled we want the Filament logout response to redirect
        // the user through the IAM/SO logout flow instead of just returning to
        // the Filament login page.  We bind our own implementation here so it
        // can check the `iam.enabled`/`USE_SSO` flag and return the appropriate
        // location.
        $this->app->bind(
            \Filament\Http\Responses\Auth\Contracts\LogoutResponse::class,
            \App\Filament\Responses\Auth\LogoutResponse::class,
        );

        // Register vendor translation namespaces during register() so Filament
        // PanelProvider::register() resolves custom groups (e.g. filament-navigation)
        // before Translator caches missing keys.
        $this->registerTranslationNamespaces();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerModelPolicies();
        $this->registerSocialiteProviders();
        $this->registerLanguageSwitch();
        $this->registerObservers();
        $this->ensureKaidoSettings();
        $this->validateViteManifest();

        // Jika MinIO dulu tidak tersedia lalu sekarang tersedia — dispatch job untuk sync local -> s3
        try {
            $cacheCheckKey = 's3_availability_check_throttle';
            $cacheStatusKey = 's3_available_last_status';

            if (!\Illuminate\Support\Facades\Cache::has($cacheCheckKey)) {
                $isAvailable = \App\Support\StorageFallback::isS3Available();

                $previous = \Illuminate\Support\Facades\Cache::get($cacheStatusKey, null);

                // jika sebelumnya false (atau null) dan sekarang true -> dispatch sync
                if ($isAvailable && ($previous === false || $previous === null)) {
                    // dispatch background job untuk sinkronisasi (misal folder 'ttd')
                    \App\Jobs\SyncLocalToS3Job::dispatch(['ttd']);
                }

                // simpan status terakhir selama 2 jam (dipakai untuk mendeteksi transisi down->up)
                \Illuminate\Support\Facades\Cache::put($cacheStatusKey, $isAvailable, now()->addHours(2));

                // throttle berikutnya: 2 jam (hindari pengecekan berlebih)
                \Illuminate\Support\Facades\Cache::put($cacheCheckKey, true, now()->addHours(2));
            }
        } catch (\Throwable $e) {
            // jangan ganggu bootstrap jika pengecekan gagal
            logger()->debug('S3 availability check in AppServiceProvider failed: ' . $e->getMessage());
        }

        // Uncomment if you want to force HTTPS in production
        // if (config('app.env') === 'production') {
        //     URL::forceScheme('https');
        // }

        // Register custom factory resolver for modular monolith models
        \Illuminate\Database\Eloquent\Factories\Factory::guessFactoryNamesUsing(function (string $modelName) {
            if (preg_match('/^App\\\\Modules\\\\([^\\\\]+)\\\\Models\\\\(.+)$/', $modelName, $matches)) {
                return 'Database\\Factories\\' . $matches[2] . 'Factory';
            }
            
            $appNamespace = 'App\\';
            $name = \Illuminate\Support\Str::startsWith($modelName, $appNamespace.'Models\\')
                ? \Illuminate\Support\Str::after($modelName, $appNamespace.'Models\\')
                : \Illuminate\Support\Str::after($modelName, $appNamespace);

            return 'Database\\Factories\\'.$name.'Factory';
        });
    }

    /**
     * Validate that Vite manifest exists when not in local environment
     */
    protected function validateViteManifest(): void
    {
        // In production environment, manifest must exist
        if (!app()->environment('local')) {
            $manifestPath = public_path('build/manifest.json');

            if (!file_exists($manifestPath)) {
                \Log::warning('Vite manifest not found at ' . $manifestPath . '. Run: npm run build');
            }
        }
    }

    /**
     * Register model-policy mappings automatically.
     */
    protected function registerModelPolicies(): void
    {
        collect(glob(app_path('Models') . '/*.php'))
            ->map(fn($file) => [
                'model' => 'App\\Models\\' . pathinfo($file, PATHINFO_FILENAME),
                'policy' => 'App\\Policies\\' . pathinfo($file, PATHINFO_FILENAME) . 'Policy',
            ])
            ->each(function($item) {
                try {
                    if (class_exists($item['model']) && class_exists($item['policy'])) {
                        Gate::policy($item['model'], $item['policy']);
                    }
                } catch (\Throwable $e) {
                    // Ignore errors during class loading (e.g. missing parent classes during refactoring)
                }
            });
    }

    /**
     * Register socialite providers dynamically.
     */
    protected function registerSocialiteProviders(): void
    {
        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('discord', \SocialiteProviders\Google\Provider::class);
        });
    }

    /**
     * Configure the Filament Language Switch plugin.
     */
    protected function registerLanguageSwitch(): void
    {
        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['id', 'en'])
                ->outsidePanelPlacement(Placement::BottomRight);
        });
    }

    /**
     * Load translation files from vendor packages.
     */
    protected function registerTranslationNamespaces(): void
    {
        $vendorLangPath = base_path('lang/vendor');

        collect(File::directories($vendorLangPath))->each(function ($packagePath) {
            $namespace = basename($packagePath);

            $hasTranslationFiles = collect(File::directories($packagePath))
                ->contains(function ($localePath) {
                    return collect(File::files($localePath))
                        ->contains(fn($file) => in_array($file->getExtension(), ['php', 'json']));
                });

            if ($hasTranslationFiles) {
                $this->loadTranslationsFrom($packagePath, $namespace);
            }
        });
    }

    /**
     * Register model observers.
     */
    protected function registerObservers(): void
    {
        UnitKerja::observe(UnitKerjaObserver::class);
        Media::observe(MediaObserver::class);
        ImutBenchmarking::observe(ImutBenchmarkingObserver::class);
        ImutData::observe(ImutDataObserver::class);
        ImutProfile::observe(ImutProfileObserver::class);
        LaporanImut::observe(LaporanImutObserver::class);
        ImutPenilaian::observe(ImutPenilaianObserver::class);
        DailyReportResponse::observe(DailyReportResponseObserver::class);
    }

    /**
     * Ensure KaidoSetting has all required properties.
     */
    protected function ensureKaidoSettings(): void
    {
        try {
            // Only run this in web/console context, not during migrations
            if (!app()->runningInConsole() || app()->runningUnitTests()) {
                return;
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                return;
            }

            $defaultSettings = [
                'site_name' => 'SIIMUT',
                'site_active' => true,
                'registration_enabled' => false,
                'login_enabled' => true,
                'password_reset_enabled' => true,
                'sso_enabled' => false,
            ];

            $existingSettings = \Illuminate\Support\Facades\DB::table('settings')
                ->where('group', 'KaidoSetting')
                ->pluck('name')
                ->toArray();

            foreach ($defaultSettings as $key => $value) {
                $settingName = "KaidoSetting.{$key}";

                if (!in_array($settingName, $existingSettings)) {
                    \Illuminate\Support\Facades\DB::table('settings')->insert([
                        'group' => 'KaidoSetting',
                        'name' => $settingName,
                        'locked' => false,
                        'payload' => json_encode($value),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Silently handle errors to prevent boot failures
            logger()->warning('Failed to ensure KaidoSettings: ' . $e->getMessage());
        }
    }
}

<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use InvoiceShelf\Modules\Contracts\Host\ModuleAuthorization;
use InvoiceShelf\Modules\Contracts\Host\SettingsStore;
use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\AiAssistant\Application\AiToolRegistry;
use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Application\CompanyData\SalesDocumentReader;
use Modules\AiAssistant\Application\CompanyData\UnavailableTransportDataReader;
use Modules\AiAssistant\Application\CompanyModeResolver;
use Modules\AiAssistant\Application\Tools\GetCompanyStatsTool;
use Modules\AiAssistant\Application\Tools\GetCustomerTool;
use Modules\AiAssistant\Application\Tools\GetDispatchBoardTool;
use Modules\AiAssistant\Application\Tools\GetEstimateTool;
use Modules\AiAssistant\Application\Tools\GetInvoiceReceiptTool;
use Modules\AiAssistant\Application\Tools\GetInvoiceTool;
use Modules\AiAssistant\Application\Tools\GetLorryReceiptTool;
use Modules\AiAssistant\Application\Tools\GetLrJourneyTool;
use Modules\AiAssistant\Application\Tools\GetLrReceiptTool;
use Modules\AiAssistant\Application\Tools\GetQuotationTool;
use Modules\AiAssistant\Application\Tools\GetTripFinanceTool;
use Modules\AiAssistant\Application\Tools\GetTripTool;
use Modules\AiAssistant\Application\Tools\GetTripTrackingTool;
use Modules\AiAssistant\Application\Tools\ListExpenseCategoriesTool;
use Modules\AiAssistant\Application\Tools\ListOverdueInvoiceReceiptsTool;
use Modules\AiAssistant\Application\Tools\ListOverdueInvoicesTool;
use Modules\AiAssistant\Application\Tools\ListRecentPaymentsTool;
use Modules\AiAssistant\Application\Tools\RankExpenseCategoriesTool;
use Modules\AiAssistant\Application\Tools\RankTopCustomersTool;
use Modules\AiAssistant\Application\Tools\RankTopItemsTool;
use Modules\AiAssistant\Application\Tools\SearchCustomersTool;
use Modules\AiAssistant\Application\Tools\SearchEstimatesTool;
use Modules\AiAssistant\Application\Tools\SearchInvoiceReceiptsTool;
use Modules\AiAssistant\Application\Tools\SearchInvoicesTool;
use Modules\AiAssistant\Application\Tools\SearchItemsTool;
use Modules\AiAssistant\Application\Tools\SearchLorryReceiptsTool;
use Modules\AiAssistant\Application\Tools\SearchLrReceiptsTool;
use Modules\AiAssistant\Application\Tools\SearchQuotationsTool;
use Modules\AiAssistant\Application\Tools\SearchTripsTool;
use Modules\AiAssistant\Contracts\TransportDataReader;
use Modules\AiAssistant\Drivers\GeminiDriver;
use Modules\AiAssistant\Drivers\OpenRouterDriver;
use Modules\AiAssistant\Lifecycle\DataCleanup;

final class AiAssistantServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'AiAssistant';

    protected string $nameLower = 'aiassistant';

    public function register(): void
    {
        parent::register();

        $this->app->singleton(MoneyPresenter::class);
        $this->app->singleton(CompanyModeResolver::class);
        $this->app->singleton(SalesDocumentReader::class);
        $this->app->bindIf(TransportDataReader::class, UnavailableTransportDataReader::class);

        $this->app->singleton(AiToolRegistry::class, function (Application $app): AiToolRegistry {
            return new AiToolRegistry(
                $app->make(ModuleAuthorization::class),
                [
                    // Invoice mode tools
                    $app->make(SearchInvoicesTool::class),
                    $app->make(GetInvoiceTool::class),
                    $app->make(ListOverdueInvoicesTool::class),
                    $app->make(SearchEstimatesTool::class),
                    $app->make(GetEstimateTool::class),

                    // Transport mode tools
                    $app->make(SearchInvoiceReceiptsTool::class),
                    $app->make(GetInvoiceReceiptTool::class),
                    $app->make(ListOverdueInvoiceReceiptsTool::class),
                    $app->make(SearchLrReceiptsTool::class),
                    $app->make(GetLrReceiptTool::class),
                    $app->make(SearchLorryReceiptsTool::class),
                    $app->make(GetLorryReceiptTool::class),
                    $app->make(SearchQuotationsTool::class),
                    $app->make(GetQuotationTool::class),
                    $app->make(GetDispatchBoardTool::class),
                    $app->make(SearchTripsTool::class),
                    $app->make(GetTripTool::class),
                    $app->make(GetLrJourneyTool::class),
                    $app->make(GetTripFinanceTool::class),
                    $app->make(GetTripTrackingTool::class),

                    // Shared company tools
                    $app->make(SearchCustomersTool::class),
                    $app->make(GetCustomerTool::class),
                    $app->make(ListRecentPaymentsTool::class),
                    $app->make(SearchItemsTool::class),
                    $app->make(ListExpenseCategoriesTool::class),
                    $app->make(GetCompanyStatsTool::class),
                    $app->make(RankTopCustomersTool::class),
                    $app->make(RankTopItemsTool::class),
                    $app->make(RankExpenseCategoriesTool::class),
                ],
                $app->make(CompanyModeResolver::class),
            );
        });
    }

    public function boot(): void
    {
        parent::boot();

        $modulePath = module_path($this->name);
        Registry::registerScript('ai-assistant', $modulePath.'/dist/init.js');
        Registry::registerStyle('ai-assistant', $modulePath.'/dist/style.css');
        Registry::registerAiDriver('openrouter', [
            'class' => OpenRouterDriver::class,
            'label' => 'OpenRouter',
            'website' => 'https://openrouter.ai',
            'default_base_url' => 'https://openrouter.ai/api/v1',
            'supported_roles' => ['chat', 'text_generation'],
            'suggested_models' => [
                ['value' => 'anthropic/claude-sonnet-4.6', 'label' => 'Anthropic Claude Sonnet 4.6'],
                ['value' => 'anthropic/claude-haiku-4.5', 'label' => 'Anthropic Claude Haiku 4.5'],
                ['value' => 'anthropic/claude-opus-4.6', 'label' => 'Anthropic Claude Opus 4.6'],
                ['value' => 'openai/gpt-5.4', 'label' => 'OpenAI GPT-5.4'],
                ['value' => 'openai/gpt-5.4-mini', 'label' => 'OpenAI GPT-5.4 mini'],
                ['value' => 'google/gemini-3.1-pro-preview', 'label' => 'Google Gemini 3.1 Pro (preview)'],
                ['value' => 'google/gemini-3.1-flash-lite-preview', 'label' => 'Google Gemini 3.1 Flash Lite (preview)'],
                ['value' => 'z-ai/glm-5.1', 'label' => 'Z.AI GLM 5.1'],
                ['value' => 'z-ai/glm-4.7-flash', 'label' => 'Z.AI GLM 4.7 Flash'],
            ],
            'config_fields' => [[
                'key' => 'base_url',
                'type' => 'text',
                'label' => 'Base URL',
                'default' => 'https://openrouter.ai/api/v1',
            ]],
        ]);
        Registry::registerAiDriver('gemini', [
            'class' => GeminiDriver::class,
            'label' => 'Google Gemini',
            'website' => 'https://aistudio.google.com/apikey',
            'default_base_url' => GeminiDriver::DEFAULT_BASE_URL,
            'supported_roles' => ['chat', 'text_generation'],
            'suggested_models' => [
                ['value' => 'gemini-3.5-flash', 'label' => 'Gemini 3.5 Flash'],
                ['value' => 'gemini-3.5-flash-lite', 'label' => 'Gemini 3.5 Flash Lite'],
                ['value' => 'gemini-flash-latest', 'label' => 'Gemini Flash Latest'],
                ['value' => 'gemini-pro-latest', 'label' => 'Gemini Pro Latest'],
                ['value' => 'gemini-3.1-pro-preview', 'label' => 'Gemini 3.1 Pro (preview)'],
            ],
            'config_fields' => [[
                'key' => 'base_url',
                'type' => 'text',
                'label' => 'Base URL',
                'default' => GeminiDriver::DEFAULT_BASE_URL,
            ]],
        ]);
        $this->app->bind(DataCleanup::class, fn (Application $app): DataCleanup => new DataCleanup(
            $app->make(SettingsStore::class),
        ));

        Gate::define('manage ai config', static fn (mixed $user): bool => is_object($user)
            && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin());
        Gate::define('use ai', static fn (): bool => true);
        RateLimiter::for('ai-assistant', static function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(30)->by($userId.':'.$request->header('company', 'none'));
        });
        $this->loadRoutesFrom($modulePath.'/routes/api.php');
    }
}

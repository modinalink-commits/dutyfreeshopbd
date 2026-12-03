<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider {
  public function register(): void {}
  public function boot(): void {
    // Send server errors to Sentry (no composer package; see App\Support\SentryReport).
    try { $h = $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class); if (method_exists($h, 'reportable')) $h->reportable(function (\Throwable $e) { \App\Support\SentryReport::report($e); }); } catch (\Throwable $e) {}
    // Real visitor IP when the site is proxied by Cloudflare (runs after Laravel's TrustProxies).
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\CloudflareRealIp::class);
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\InvoiceDisplay::class);
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\MinifyHtml::class);
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\CanonicalHost::class);
    if (!$this->app->runningInConsole()) \Illuminate\Support\Facades\View::composer('store.*', function ($v) { try { if (\App\Support\ChannelScope::cur()) { foreach ($v->getData() as $k => $val) if (is_array($val) || $val instanceof \Illuminate\Support\Collection) $v->with($k, \App\Support\ChannelScope::filterValue($val)); \App\Support\ChannelScope::adjustData($v->getData()); } } catch (\Throwable $e) {} }); // sales channel price rule on every product shown by a storefront page
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\BrandPrint::class);
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->pushMiddleware(\App\Http\Middleware\SessionGuard::class);
    if (!$this->app->runningInConsole()) $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->prependMiddleware(\App\Http\Middleware\AnonHomeCacheable::class); // outermost: runs last on the way out, so nothing adds a cookie after it
    // Inside the web group (after StartSession): keeps the flashed form input small enough for the cookie session, so a failed save shows its error instead of a 502.
    if (!$this->app->runningInConsole()) $this->app->make('router')->pushMiddlewareToGroup('web', \App\Http\Middleware\FlashDiet::class);
    // AI API usage counting for the Live Office cost centre (tokens only; never changes a request or response).
    try { \App\Support\AiUsage::install(); } catch (\Throwable $e) {}
  }
}

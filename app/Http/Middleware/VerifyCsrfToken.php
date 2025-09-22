<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'livewire/upload-file',
        'livewire/upload-file/*',
        'livewire/preview-file/*',
        'livewire/message/*',
        'admin/livewire/upload-file',
        'admin/livewire/upload-file/*',
        'admin/livewire/preview-file/*',
        'admin/livewire/message/*',
    ];

    /**
     * Determine if the request has a URI that should pass through CSRF verification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray($request)
    {
        foreach ($this->except as $except) {
            if ($except !== '/') {
                $except = trim($except, '/');
            }

            if ($request->fullUrlIs($except) || $request->is($except)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, $next)
    {
        // Check if this is a Livewire file upload request
        if ($this->isLivewireFileUpload($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    /**
     * Determine if the request is a Livewire file upload.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function isLivewireFileUpload($request)
    {
        return $request->hasFile('file') && 
               ($request->has('_token') || $request->header('X-Livewire')) &&
               str_contains($request->getRequestUri(), 'livewire');
    }
}

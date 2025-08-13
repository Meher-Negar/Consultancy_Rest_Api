<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use Laravel\Sanctum\Guard;
use Symfony\Component\HttpFoundation\Response;

class SanctumAuth
{
    protected $guard;

    public function __construct(Guard $guard)
    {
        $this->guard = $guard;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        \Log::info('SanctumAuth middleware triggered', [
            'has_token' => $request->bearerToken() ? 'Yes' : 'No',
            'user' => $this->guard->check() ? $this->guard->user()->id : 'None',
        ]);

        if ($this->guard->check()) {
            $request->setUserResolver(function () {
                return $this->guard->user();
            });
            return $next($request);
        }

        return ResponseHelper::error(
            message: 'Unauthenticated',
            status: 401,
            error: 'Invalid or missing token'
        );
    }
}
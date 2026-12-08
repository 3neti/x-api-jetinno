<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureJetinnoEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('jetinno.enabled', false) === true, 404);

        return $next($request);
    }
}

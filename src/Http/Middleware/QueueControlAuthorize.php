<?php

namespace Campelo\QueueControl\Http\Middleware;

use Campelo\QueueControl\Services\QueueControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class QueueControlAuthorize
{
    public function __construct(protected QueueControlService $service)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->service->isAuthorized()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to access queue control.',
            ], 403);
        }

        return $next($request);
    }
}

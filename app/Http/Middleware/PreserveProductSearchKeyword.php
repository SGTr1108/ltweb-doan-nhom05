<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreserveProductSearchKeyword
{
    public const ATTRIBUTE = 'catalog.original_search_keyword';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('san-pham') && ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
            $request->attributes->set(self::ATTRIBUTE, $request->query('q'));
        }

        return $next($request);
    }
}

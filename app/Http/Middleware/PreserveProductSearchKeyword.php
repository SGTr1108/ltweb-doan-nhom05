<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreserveProductSearchKeyword
{
    public const ATTRIBUTE = 'catalog.original_search_keyword';
    public const FILTERS_ATTRIBUTE = 'catalog.original_filters';
    public const FILTER_FIELDS = ['danh_muc', 'hoc_phan', 'gia_min', 'gia_max', 'sort', 'page'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('san-pham', 'api/v1/san-pham') && ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
            $request->attributes->set(self::ATTRIBUTE, $request->query('q'));
            $request->attributes->set(
                self::FILTERS_ATTRIBUTE,
                array_intersect_key($request->query(), array_flip(self::FILTER_FIELDS))
            );
        }

        return $next($request);
    }
}

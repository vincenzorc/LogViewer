<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

/**
 * Class     Authorize
 *
 * Grants access in the local environment, otherwise defers to the `viewLogViewer` gate.
 */
class Authorize
{
    /* -----------------------------------------------------------------
     |  Constants
     | -----------------------------------------------------------------
     */

    public const ABILITY = 'viewLogViewer';

    /* -----------------------------------------------------------------
     |  Constructor
     | -----------------------------------------------------------------
     */

    public function __construct(
        protected Application $app,
        protected Gate $gate
    ) {}

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        abort_unless($this->allows($request), 403);

        return $next($request);
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * Determine whether the request may access the log viewer.
     */
    protected function allows(Request $request): bool
    {
        return $this->app->environment('local')
            || $this->gate->forUser($request->user())->allows(static::ABILITY);
    }
}

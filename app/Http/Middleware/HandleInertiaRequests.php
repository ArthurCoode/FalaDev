<?php

namespace App\Http\Middleware;

use App\Study\StudyTrack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // Shows the "Métricas do piloto" menu item.
                'canViewPilotMetrics' => $request->user() !== null && Gate::allows('view-pilot-metrics'),
            ],
            // Badge on the "Revisão" menu item.
            'study' => fn () => $request->user() ? [
                'reviewsDue' => app(StudyTrack::class)->reviewsDue($request->user()),
            ] : null,
            'demo' => [
                'enabled' => (bool) config('faladev.demo.enabled'),
                'lifetimeDays' => (int) config('faladev.demo.lifetime_days'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

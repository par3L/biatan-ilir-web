<?php

namespace Tests;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * fetch a deferred inertia prop the way the browser does.
     *
     * a deferred prop is deliberately absent from the first response — that is
     * what lets the page paint its shell and show a skeleton — and inertia asks
     * for it in a second, partial request. a test that wants to assert on such a
     * prop has to make that same request, otherwise it is asserting against the
     * shell and will simply not find it.
     *
     * the version header matters: without it inertia answers a partial request
     * with a 409 asking the client to reload.
     *
     * note the response is JSON, not the blade shell, so assert on it with
     * `assertJsonPath('props.<name>...')` — `assertInertia()` reads the `page`
     * view data and only works on a full page response.
     *
     * @param  string|string[]  $props  prop names to resolve
     */
    protected function getDeferred(string $uri, string $component, string|array $props): TestResponse
    {
        $version = app(HandleInertiaRequests::class)->version(request());

        return $this->get($uri, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => $component,
            'X-Inertia-Partial-Data' => is_array($props) ? implode(',', $props) : $props,
        ]);
    }
}

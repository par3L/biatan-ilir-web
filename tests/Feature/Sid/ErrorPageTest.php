<?php

declare(strict_types=1);

use App\Models\User;

/**
 * the branded error pages (srs nf-14).
 *
 * two halves matter here. the first is that a villager meeting a 403 or a 404
 * gets the portal shell and a way out rather than Symfony's bare status phrase.
 * the second — the half that is easy to break later — is everything the pages
 * must *not* swallow: the json api still answers in json, and a developer with
 * debug on still gets the stack trace instead of a friendly message.
 */
beforeEach(function (): void {
    // the responder stands down while debug is on, which is how it behaves on a
    // developer's machine. production runs with it off, so that is what these
    // cases exercise.
    config()->set('app.debug', false);
});

it('shows a branded page for a url that does not exist', function (): void {
    $this->get('/halaman-yang-tidak-pernah-ada')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page
            ->component('errors/Error')
            ->where('status', 404));
});

it('shows a branded page when a policy refuses the request', function (): void {
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($citizen)
        ->get('/admin/audit')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/Error')
            ->where('status', 403));
});

it('keeps the json api answering in json', function (): void {
    // an inertia page object returned to a token client would be nonsense, and
    // this is the guard most likely to be lost in a later refactor.
    $response = $this->getJson('/api/v1/submissions/tidak-ada');

    expect($response->headers->get('content-type'))->toContain('application/json');
    $response->assertJsonStructure(['message']);
});

it('answers an ajax request with json rather than a page object', function (): void {
    $this->get('/halaman-yang-tidak-pernah-ada', ['Accept' => 'application/json'])
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('leaves laravel own error page alone while debug is on', function (): void {
    // a developer needs the stack trace far more than a friendly sentence.
    config()->set('app.debug', true);

    $response = $this->get('/halaman-yang-tidak-pernah-ada');

    $response->assertNotFound();
    expect($response->getContent())->not->toContain('errors/Error');
});

it('sends an unauthenticated visitor to sign in rather than to an error page', function (): void {
    // 401 never reaches the responder: the auth middleware redirects first, and
    // a login form is a better answer than a page explaining the status code.
    $this->get('/dashboard')->assertRedirect('/login');
});

it('carries the shared props the shell needs to render', function (): void {
    // the error page renders inside the portal layout, which reads the village
    // identity for its header and footer. without those the page would throw a
    // second error while rendering the first.
    $this->get('/halaman-yang-tidak-pernah-ada')
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page->has('village')->has('auth'));
});

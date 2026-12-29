<?php

declare(strict_types=1);

use App\Http\Middleware\TrackPageView;
use App\Services\AnalyticsTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;

it('tracks page_view on GET HTML 200 without vehicle', function () {
    $tracker = Mockery::mock(AnalyticsTracker::class);
    $tracker->shouldReceive('track')
        ->once()
        ->withArgs(fn (Request $req, string $type, ?int $vehicleId): bool => $type === 'page_view' && $vehicleId === null)
        ->andReturnTrue();

    $middleware = new TrackPageView($tracker);
    $request = Request::create('/estoque', 'GET');

    $response = $middleware->handle($request, fn () => new Response('<html></html>', 200));

    expect($response->getStatusCode())->toBe(200);
});

it('tracks vehicle_view with vehicle id when route has vehicle parameter', function () {
    $tracker = Mockery::mock(AnalyticsTracker::class);
    $tracker->shouldReceive('track')
        ->once()
        ->withArgs(fn (Request $req, string $type, ?int $vehicleId): bool => $type === 'vehicle_view' && $vehicleId === 99)
        ->andReturnTrue();

    $middleware = new TrackPageView($tracker);
    $request = Request::create('/veiculos/civic', 'GET');

    $route = new Route('GET', '/veiculos/{vehicle}', fn () => 'ok');
    $route->bind($request);
    $route->setParameter('vehicle', (object) ['id' => 99]);
    $request->setRouteResolver(fn () => $route);

    $response = $middleware->handle($request, fn () => new Response('<html></html>', 200));

    expect($response->getStatusCode())->toBe(200);
});

it('ignores POST, JSON, and non-200 responses', function () {
    $tracker = Mockery::mock(AnalyticsTracker::class);
    $tracker->shouldNotReceive('track');

    $middleware = new TrackPageView($tracker);

    $postReq = Request::create('/contato', 'POST');
    $jsonReq = Request::create('/api/estoque', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
    $notFoundReq = Request::create('/inexistente', 'GET');

    $middleware->handle($postReq, fn () => new Response('ok', 200));
    $middleware->handle($jsonReq, fn () => new Response('{}', 200));
    $middleware->handle($notFoundReq, fn () => new Response('not found', 404));
});

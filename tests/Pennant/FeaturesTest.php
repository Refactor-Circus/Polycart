<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('polycart.api', 'polycart.mcp', 'polycart.history.api', 'polycart.history.mcp', 'polycart.cortex');
});

it('closes the api while its flag is off', function (): void {
    Feature::for(null)->deactivate('polycart.api');
    Feature::for(null)->activate('polycart.history.api');

    $route = Route::getRoutes()->getByName('polycart.history.index');

    expect($route)->not->toBeNull();
    $this->actingAs(new User)->getJson('/'.$route?->uri())->assertNotFound()->assertJsonPath('message', 'Not found.');
});

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Polycart\Facades\Polycart;
use RefactorCircus\Polycart\Mcp\PolycartServer;

it('declares no history tool of its own', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), PolycartServer::TOOLS);

    expect($names)->not->toContain('list-polycart-history-tool');
});

it('offers Keen\'s history tool on the server while Polycart audits', function (): void {
    expect(polycartHistoryTool()?->name())->toBe('list-polycart-history-tool');
});

it('adds the history tool once however often the context is built', function (): void {
    $server = new PolycartServer(new FakeTransporter);
    $server->createContext();

    $names = $server->createContext()->tools()
        ->filter(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-polycart-history-tool');

    expect($names)->toHaveCount(1);
});

it('offers no history tool while polycart.keen.history.mcp is off', function (mixed $flag): void {
    config()->set('polycart.keen.history.mcp', $flag);

    expect(polycartHistoryTool())->toBeNull();
})->with([false, 'true', 1, null]);

it('offers no history tool while Polycart does not audit', function (): void {
    config()->set('polycart.audit.enabled', false);

    expect(polycartHistoryTool())->toBeNull();
});

it('registers its history route inside its own API group', function (): void {
    $route = app('router')->getRoutes()->getByName('polycart.history.index');

    expect($route)->not->toBeNull()
        ->and($route?->uri())->toBe('polycart/history')
        ->and($route?->gatherMiddleware())->toContain('auth:api');
});

it('refuses a guest the history route', function (): void {
    $this->getJson(route('polycart.history.index'))->assertUnauthorized();
});

it('lets every signed-in user read the history while authorization is off', function (): void {
    signInToApi();

    $this->getJson(route('polycart.history.index'))->assertOk();
});

describe('with authorization on', function (): void {
    beforeEach(function (): void {
        config()->set('polycart.authorization.enabled', true);

        $this->sales = team(organization(), 'Sales');
        $this->ann = person($this->sales);
        $this->stranger = person($this->sales);
        $this->permissions = FakePermissions::install();
    });

    it('decides who reads Polycart\'s history, refusing a guest', function (): void {
        expect(Keen::decidesHistory('polycart'))->toBeTrue()
            ->and(Keen::allowsHistory('polycart', null))->toBeFalse();

        $this->getJson(route('polycart.history.index'))->assertUnauthorized();
    });

    it('serves the whole history only with polycart.audit.view', function (): void {
        $this->actingAs($this->stranger)->getJson(route('polycart.history.index'))->assertForbidden();

        $this->permissions->grant($this->stranger, 'polycart.audit.view');

        $this->actingAs($this->stranger)->getJson(route('polycart.history.index'))->assertOk();
    });

    it('serves one cart\'s history to whoever may view the cart', function (): void {
        $cart = Polycart::create('cart', $this->ann, scope: $this->sales);
        $query = ['subject_type' => $cart->getMorphClass(), 'subject_id' => $cart->id];

        $this->actingAs($this->stranger)->getJson(route('polycart.history.index', $query))->assertForbidden();
        $this->actingAs($this->ann)->getJson(route('polycart.history.index', $query))->assertOk();
    });

    it('decides a deleted cart\'s history by viewAny', function (): void {
        $cart = Polycart::create('cart', $this->ann, scope: $this->sales);
        $query = ['subject_type' => $cart->getMorphClass(), 'subject_id' => $cart->id];
        $cart->delete();

        // The cart policy's viewAny lets every signed-in user list carts.
        $this->actingAs($this->stranger)->getJson(route('polycart.history.index', $query))->assertOk();

        Gate::before(fn (mixed $user, string $ability): ?bool => $ability === 'viewAny' ? false : null);

        $this->actingAs($this->stranger)->getJson(route('polycart.history.index', $query))->assertForbidden();
    });
});

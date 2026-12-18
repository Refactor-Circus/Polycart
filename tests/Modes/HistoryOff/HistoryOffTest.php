<?php

declare(strict_types=1);

it('registers no history route while polycart.keen.history.routes is off', function (): void {
    expect(app('router')->getRoutes()->getByName('polycart.history.index'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('polycart.carts.index'))->not->toBeNull();
});

it('offers no history tool while polycart.keen.history.mcp is off', function (): void {
    expect(polycartHistoryTool())->toBeNull();
});

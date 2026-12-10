<?php

declare(strict_types=1);

use Illuminate\Testing\Fluent\AssertableJson;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Polycart\Domains\Cart\Mcp\Tools\CartStatsTool;
use RefactorCircus\Polycart\Domains\Cart\Mcp\Tools\ListCartsTool;
use RefactorCircus\Polycart\Domains\Cart\Mcp\Tools\ShowCartTool;
use RefactorCircus\Polycart\Domains\Cart\Models\CartModel;
use RefactorCircus\Polycart\Domains\CartLine\Models\CartLineModel;
use RefactorCircus\Polycart\Domains\CartType\Mcp\Tools\ListCartTypesTool;
use RefactorCircus\Polycart\Domains\Scope\Models\CartPathModel;
use RefactorCircus\Polycart\Domains\Sharing\Models\CartMemberModel;
use RefactorCircus\Polycart\Facades\Polycart;
use RefactorCircus\Polycart\Support\Authorization\PolycartAbilities;

beforeEach(function (): void {
    config()->set('polycart.authorization.enabled', true);

    $this->acme = organization();
    $this->sales = team($this->acme, 'Sales');
    $this->support = team($this->acme, 'Support');
    $this->ann = person($this->sales);
    $this->staff = person($this->support);
    $this->permissions = FakePermissions::install();
});

it('defines every ability with a description and its default roles', function (): void {
    $defined = array_filter(
        app(Abilities::class)->all(),
        fn (string $ability): bool => str_starts_with($ability, 'polycart.'),
        ARRAY_FILTER_USE_KEY,
    );

    $member = ['polycart.cart-types.view', 'polycart.stats.view'];

    expect(array_keys($defined))->toEqualCanonicalizing(array_keys(PolycartAbilities::ABILITIES));

    foreach ($defined as $ability => $definition) {
        expect($ability)->toMatch('/^polycart\.[a-z-]+\.[a-z-]+$/')
            ->and($definition['description'])->toBe(PolycartAbilities::ABILITIES[$ability])->not->toBe('')
            ->and($definition['grantTo'])->toBe(in_array($ability, $member, true) ? ['admin', 'member'] : ['admin']);
    }
});

it('defines polycart.audit.view for the whole history, granted to admin only', function (): void {
    $definition = app(Abilities::class)->all()['polycart.audit.view'] ?? null;

    expect($definition)->not->toBeNull()
        ->and($definition['description'] ?? '')->not->toBe('')
        ->and($definition['grantTo'] ?? null)->toBe(['admin']);
});

it('denies other people\'s carts without an ability and allows each with it', function (string $method, string $ability, array $arguments): void {
    $cart = Polycart::create('order', $this->ann, scope: $this->sales);

    expect($this->staff->can($method, [$cart, ...$arguments]))->toBeFalse();

    $this->permissions->grant($this->staff, $ability);

    expect($this->staff->can($method, [$cart, ...$arguments]))->toBeTrue();
})->with([
    'view' => ['view', 'polycart.carts.view', []],
    'update' => ['update', 'polycart.carts.update', []],
    'delete' => ['delete', 'polycart.carts.delete', []],
    'share' => ['share', 'polycart.carts.share', []],
    'transition' => ['transition', 'polycart.carts.transition', ['processing']],
    'convert' => ['convert', 'polycart.carts.convert', ['quote']],
    'a type\'s own ability' => ['approve', 'polycart.carts.manage', []],
]);

it('allows an ability granted in the cart\'s scope, and not in another', function (): void {
    $cart = Polycart::create('cart', $this->ann, scope: $this->sales);

    $this->permissions->grant($this->staff, 'polycart.carts.update', $this->support);

    expect($this->staff->can('update', $cart))->toBeFalse();

    $this->permissions->grant($this->staff, 'polycart.carts.update', $this->sales);

    expect($this->staff->can('update', $cart))->toBeTrue()
        ->and($this->staff->can('delete', $cart))->toBeFalse();
});

it('lets the owner manage their own cart without any ability', function (): void {
    $cart = Polycart::create('order', $this->ann, scope: $this->sales);

    expect($this->ann->can('view', $cart))->toBeTrue()
        ->and($this->ann->can('update', $cart))->toBeTrue()
        ->and($this->ann->can('delete', $cart))->toBeTrue()
        ->and($this->ann->can('share', $cart))->toBeTrue()
        ->and($this->ann->can('approve', $cart))->toBeTrue()
        ->and($this->ann->can('create', CartModel::class))->toBeTrue()
        ->and($this->ann->can('viewAny', CartModel::class))->toBeTrue()
        ->and($this->ann->can('viewAll', CartModel::class))->toBeFalse();
});

it('lets lines, members and paths follow the cart\'s abilities', function (): void {
    $cart = Polycart::create('cart', $this->ann, scope: $this->sales);
    $line = $cart->add(product());
    $member = $cart->members()->firstOrFail();
    $path = $cart->paths()->firstOrFail();

    expect($this->staff->can('view', $line))->toBeFalse()
        ->and($this->staff->can('view', $member))->toBeFalse()
        ->and($this->staff->can('view', $path))->toBeFalse();

    $this->permissions->grant($this->staff, 'polycart.carts.view');

    expect($this->staff->can('view', $line))->toBeTrue()
        ->and($this->staff->can('view', $member))->toBeTrue()
        ->and($this->staff->can('view', $path))->toBeTrue()
        ->and($this->staff->can('update', $line))->toBeFalse()
        ->and($this->staff->can('create', [CartLineModel::class, $cart]))->toBeFalse()
        ->and($this->staff->can('create', [CartMemberModel::class, $cart]))->toBeFalse()
        ->and($this->staff->can('update', $path))->toBeFalse();

    $this->permissions->grant($this->staff, 'polycart.carts.update')->grant($this->staff, 'polycart.carts.share');

    expect($this->staff->can('update', $line))->toBeTrue()
        ->and($this->staff->can('create', [CartMemberModel::class, $cart]))->toBeTrue()
        ->and($this->staff->can('viewAny', [CartPathModel::class, $cart]))->toBeTrue();
});

it('opens other people\'s carts over the API and MCP with polycart.carts.view', function (): void {
    $cart = Polycart::create('cart', $this->ann, scope: $this->sales);

    $this->actingAs($this->staff)->getJson("/polycart/carts/{$cart->id}")->assertForbidden();
    mcpToolAs($this->staff, ShowCartTool::class, ['cart' => $cart->id])->assertHasErrors(['Unauthorized.']);

    $this->permissions->grant($this->staff, 'polycart.carts.view');

    $this->actingAs($this->staff)->getJson("/polycart/carts/{$cart->id}")->assertOk();
    mcpToolAs($this->staff, ShowCartTool::class, ['cart' => $cart->id])->assertOk();
    $this->actingAs($this->staff)->patchJson("/polycart/carts/{$cart->id}", ['name' => 'Renamed'])->assertForbidden();
});

it('lists, finds and counts every cart for whoever holds polycart.carts.view', function (): void {
    Polycart::create('cart', $this->ann, ['label' => 'Ann lobby'], $this->sales);
    $this->permissions->grant($this->staff, 'polycart.stats.view');

    $this->actingAs($this->staff)->getJson(route('polycart.carts.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->actingAs($this->staff)->getJson(route('polycart.stats.show'))->assertOk()->assertJsonCount(0, 'data.recent');

    $this->permissions->grant($this->staff, 'polycart.carts.view');

    $this->actingAs($this->staff)->getJson(route('polycart.carts.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($this->staff)->getJson(route('polycart.search.index', ['q' => 'lobby']))->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($this->staff)->getJson(route('polycart.stats.show'))->assertOk()->assertJsonCount(1, 'data.recent');

    mcpToolAs($this->staff, ListCartsTool::class)
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->has('data', 1)->etc());
    mcpToolAs($this->staff, CartStatsTool::class)
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->has('data.recent', 1)->etc());
});

it('needs polycart.cart-types.view to list the cart types', function (): void {
    $this->actingAs($this->ann)->getJson(route('polycart.types.index'))->assertForbidden();
    mcpToolAs($this->ann, ListCartTypesTool::class)->assertHasErrors(['Unauthorized.']);

    $this->permissions->grant($this->ann, 'polycart.cart-types.view');

    $this->actingAs($this->ann)->getJson(route('polycart.types.index'))->assertOk();
    mcpToolAs($this->ann, ListCartTypesTool::class)->assertOk();
});

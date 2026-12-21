<?php

declare(strict_types=1);

namespace RefactorCircus\Polycart\Tests;

/**
 * Polycart with both of its Keen history flags off before it boots, as a
 * host that keeps Polycart's history to itself configures it.
 */
abstract class HistoryOffTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('polycart.keen.history.routes', false);
        $app['config']->set('polycart.keen.history.mcp', false);
    }
}

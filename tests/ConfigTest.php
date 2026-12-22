<?php

namespace O21\LaravelWallet\Tests;

use O21\LaravelWallet\Models\Balance;
use O21\LaravelWallet\Models\BalanceState;
use O21\LaravelWallet\Models\Custodian;
use O21\LaravelWallet\Models\Transaction;
use Workbench\App\Models\User;

use function O21\LaravelWallet\ConfigHelpers\num_rounding_mode;

class ConfigTest extends TestCase
{
    public function test_default_currency(): void
    {
        config(['wallet.default_currency' => 'USD']);

        $this->assertEquals('USD', config('wallet.default_currency'));

        $user = User::factory()->create();

        $this->assertEquals('USD', $user->balance()->currency);
    }

    public function test_table_names(): void
    {
        config([
            'wallet.table_names.balances' => 'mock_balances',
            'wallet.table_names.balance_states' => 'mock_balance_states',
            'wallet.table_names.custodians' => 'mock_custodians',
            'wallet.table_names.transactions' => 'mock_transactions',
        ]);

        $this->assertEquals('mock_balances', Balance::make()->getTable());
        $this->assertEquals('mock_balance_states', BalanceState::make()->getTable());
        $this->assertEquals('mock_custodians', Custodian::make()->getTable());
        $this->assertEquals('mock_transactions', Transaction::make()->getTable());
    }

    public function test_processors(): void
    {
        config([
            'wallet.processors.deposit' => MockProcessor::class,
        ]);

        $tx = deposit(100, 'USD')->to(User::factory()->create())->overcharge()->commit();

        $this->assertInstanceOf(MockProcessor::class, $tx->processor);
    }

    public function test_transactions_route_key(): void
    {
        $key = 'uuid';
        config(['wallet.transactions.route_key' => $key]);

        $user = User::factory()->create();
        $tx = deposit(100, 'USD')->to($user)->overcharge()->commit();

        $this->assertEquals($key, $tx->getRouteKeyName());
        $this->assertIsString($tx->getRouteKey());
        $this->assertArrayHasKey($key, $tx->toApi());

        $key = 'id';
        config(['wallet.transactions.route_key' => $key]);
        $tx = deposit(100, 'USD')->to($user)->overcharge()->commit();

        $this->assertEquals($key, $tx->getRouteKeyName());
        $this->assertIsInt($tx->getRouteKey());
        $this->assertArrayHasKey($key, $tx->toApi());
    }

    public function test_transactions_route_key_not_set(): void
    {
        config()->offsetUnset('wallet.transactions.route_key');

        $user = User::factory()->create();

        $tx = deposit(100, 'USD')->to($user)->overcharge()->commit();

        $this->assertEquals('uuid', $tx->getRouteKeyName());
    }

    public function test_transactions_route_key_is_null(): void
    {
        config(['wallet.transactions.route_key' => null]);

        $user = User::factory()->create();

        $tx = deposit(100, 'USD')->to($user)->overcharge()->commit();

        $this->assertEquals('uuid', $tx->getRouteKeyName());
    }

    public function test_rounding_mode_names(): void
    {
        $scale = function (?string $mode) {
            config(['wallet.numeric.rounding_mode' => $mode]);

            return num('1.25')->scale(1, num_rounding_mode())->get();
        };

        $this->assertEquals('1.2', $scale('Down'));
        $this->assertEquals('1.2', $scale('DOWN'));
        $this->assertEquals('1.2', $scale(null));
        $this->assertEquals('1.3', $scale('Up'));
        $this->assertEquals('1.3', $scale('HalfUp'));
        $this->assertEquals('1.3', $scale('HALF_UP'));
        $this->assertEquals('1.2', $scale('HalfEven'));
    }

    public function test_rounding_mode_constant(): void
    {
        config(['wallet.numeric.rounding_mode' => 'Up']);
        $mode = num_rounding_mode();

        config(['wallet.numeric.rounding_mode' => $mode]);

        $this->assertNotSame('Up', $mode);
        $this->assertSame($mode, num_rounding_mode());
    }

    public function test_unknown_rounding_mode(): void
    {
        config(['wallet.numeric.rounding_mode' => 'Sideways']);

        $this->expectException(\InvalidArgumentException::class);

        num_rounding_mode();
    }
}

class MockProcessor extends \O21\LaravelWallet\Transaction\Processors\DepositProcessor
{
}

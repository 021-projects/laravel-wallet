<?php

namespace O21\LaravelWallet\ConfigHelpers;

use Brick\Math\RoundingMode;
use Illuminate\Support\Str;

function balance_tracking(?string $key = ''): array
{
    $tracking = config('wallet.balance.tracking', [
        'value' => [
            \O21\LaravelWallet\Enums\TransactionStatus::SUCCESS,
            \O21\LaravelWallet\Enums\TransactionStatus::ON_HOLD,
            \O21\LaravelWallet\Enums\TransactionStatus::IN_PROGRESS,
            \O21\LaravelWallet\Enums\TransactionStatus::AWAITING_APPROVAL,
        ],
    ]);

    return $key ? data_get($tracking, $key, []) : $tracking;
}

function log_balance_states_enabled(): bool
{
    return config('wallet.balance.log_states', false);
}

function table_name(string $key): string
{
    return config("wallet.table_names.$key", $key) ?? $key;
}

function get_model_class(string $key): ?string
{
    $defaultModelsMap = [
        'balance' => \O21\LaravelWallet\Models\Balance::class,
        'balance_state' => \O21\LaravelWallet\Models\BalanceState::class,
        'custodian' => \O21\LaravelWallet\Models\Custodian::class,
        'transaction' => \O21\LaravelWallet\Models\Transaction::class,
    ];

    return config("wallet.models.$key") ?? $defaultModelsMap[$key] ?? null;
}

function default_currency(): string
{
    return config('wallet.default_currency');
}

function tx_currency_scaling(string $currency): int
{
    return config("wallet.transactions.currency_scaling.{$currency}", 8);
}

function tx_route_key(): string
{
    return config('wallet.transactions.route_key', 'uuid') ?? 'uuid';
}

function tx_processors(): array
{
    return config('wallet.processors', []);
}

function get_tx_processor_class($key): ?string
{
    $key = (string) $key;

    return config("wallet.processors.$key");
}

function num_precise_scale(): int
{
    return config('wallet.numeric.precise_scale', 22) ?? 22;
}

function num_rounding_mode(): int|RoundingMode
{
    $mode = config('wallet.numeric.rounding_mode') ?? 'Down';

    if (! is_string($mode)) {
        return $mode;
    }

    // The names are upper case (HALF_UP) in old brick/math versions and pascal case (HalfUp) since 0.15
    $upper = strtoupper(preg_replace('/(?<=[a-z])(?=[A-Z])/', '_', $mode));

    foreach ([Str::studly(strtolower($upper)), $upper] as $name) {
        if (defined(RoundingMode::class.'::'.$name)) {
            return constant(RoundingMode::class.'::'.$name);
        }
    }

    throw new \InvalidArgumentException("Unknown rounding mode [$mode] in wallet.numeric.rounding_mode.");
}

<?php

use OussamaMadjmaa\SofizPay\DTOs\GameRechargeDTO;
use OussamaMadjmaa\SofizPay\Enums\GameRechargeOperator;

it('serialises the operator to its scalar value and drops nulls', function () {
    $dto = new GameRechargeDTO(
        amount: 1000,
        operator: GameRechargeOperator::FREEFIRE,
        playerId: 'player-id-1234',
        offer: '110'
    );

    expect($dto->toArray())->toBe([
        'amount' => (float) 1000,
        'operator' => 'freefire',
        'playerId' => 'player-id-1234',
        'offer' => '110',
    ]);
});

it('serialises the operator to its scalar value and includes the offer', function () {
    $dto = new GameRechargeDTO(
        amount: 1000,
        operator: GameRechargeOperator::PUBG,
        playerId: 'player-id-1234',
        offer: '110',
    );

    expect($dto->toArray())->toBe([
        'amount' => (float) 1000,
        'operator' => 'pubg',
        'playerId' => 'player-id-1234',
        'offer' => '110',
    ]);
});

it('supports catalog operators not represented by the built-in enum', function () {
    $dto = new GameRechargeDTO(
        amount: 1250,
        operator: 'steam_global',
        playerId: 'player-id',
        offer: 'STEAM-10',
    );

    expect($dto->toArray()['operator'])->toBe('steam_global');
});

it('preserves enum conversion for known operators and supports unknown catalog codes', function () {
    $known = GameRechargeDTO::fromArray([
        'amount' => 1000,
        'operator' => 'pubg',
        'playerId' => 'player-id',
        'offer' => 'G2PUBG325',
    ]);
    $catalog = GameRechargeDTO::fromArray([
        'amount' => 1000,
        'operator' => 'steam_global',
        'playerId' => 'account-id',
        'offer' => 'STEAM-10',
    ]);

    expect($known->operator)->toBe(GameRechargeOperator::PUBG);
    expect($catalog->toArray()['operator'])->toBe('steam_global');
});

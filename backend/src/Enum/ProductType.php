<?php

namespace App\Enum;

enum ProductType: string
{
    case Game = 'game';
    case Dlc = 'dlc';
    case GiftCard = 'gift_card';
    case Subscription = 'subscription';
    case GamePoints = 'game_points';
    case Software = 'software';

    public function label(): string
    {
        return match ($this) {
            self::Game => 'Games',
            self::Dlc => 'DLC',
            self::GiftCard => 'Gift Cards',
            self::Subscription => 'Subscriptions',
            self::GamePoints => 'Game Points',
            self::Software => 'Software',
        };
    }
}

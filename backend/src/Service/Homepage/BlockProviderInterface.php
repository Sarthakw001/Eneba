<?php

namespace App\Service\Homepage;

use App\Entity\HomepageBlock;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Every homepage block is filled by its own provider service.
 * Each provider reads its own data source (banner table, sales data, offers, search log, ...).
 *
 * To add a new kind of block: create a class that implements this interface,
 * give it #[AsTaggedItem('my_provider')], and add a row to homepage_block.
 * In a microservice setup a provider could call another service over HTTP instead.
 */
#[AutoconfigureTag('app.homepage_block_provider')]
interface BlockProviderInterface
{
    /**
     * How the frontend should draw the data:
     * "hero", "product_rail", "category_tiles" or "search_chips".
     */
    public function display(): string;

    public function provide(HomepageBlock $block): array;
}

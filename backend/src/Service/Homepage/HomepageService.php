<?php

namespace App\Service\Homepage;

use App\Http\ApiException;
use App\Repository\HomepageBlockRepository;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * The homepage is built in two steps:
 *  1. layout()  -> which blocks to show, in which order (from the homepage_block table)
 *  2. block($k) -> the content of one block, from that block's own provider
 * The frontend loads each block on its own, so one slow or broken block does not break the page.
 */
class HomepageService
{
    /** @param ServiceLocator<BlockProviderInterface> $providers */
    public function __construct(
        private readonly HomepageBlockRepository $blocks,
        #[AutowireLocator('app.homepage_block_provider')]
        private readonly ServiceLocator $providers,
    ) {
    }

    /** @return list<string> names of all block provider services (for the admin panel) */
    public function providerNames(): array
    {
        $names = array_keys($this->providers->getProvidedServices());
        sort($names);

        return $names;
    }

    public function displayOf(string $provider): ?string
    {
        return $this->providers->has($provider) ? $this->providers->get($provider)->display() : null;
    }

    public function layout(): array
    {
        $out = [];
        foreach ($this->blocks->findEnabledInOrder() as $block) {
            if (!$this->providers->has($block->getProvider())) {
                continue; // unknown provider: skip instead of breaking the page
            }
            $out[] = [
                'key' => $block->getBlockKey(),
                'display' => $this->providers->get($block->getProvider())->display(),
                'title' => $block->getTitle(),
                'viewAllUrl' => $block->getViewAllUrl(),
            ];
        }

        return $out;
    }

    public function block(string $key): array
    {
        $block = $this->blocks->findEnabledByKey($key);
        if (null === $block || !$this->providers->has($block->getProvider())) {
            throw ApiException::notFound('Homepage block');
        }

        $provider = $this->providers->get($block->getProvider());

        return [
            'key' => $block->getBlockKey(),
            'display' => $provider->display(),
            'title' => $block->getTitle(),
            'viewAllUrl' => $block->getViewAllUrl(),
            'data' => $provider->provide($block),
        ];
    }
}

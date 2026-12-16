<?php

namespace App\Controller\Api\Admin;

use App\Entity\Banner;
use App\Entity\HomepageBlock;
use App\Http\ApiException;
use App\Http\FieldValidator;
use App\Http\JsonBody;
use App\Repository\HomepageBlockRepository;
use App\Service\Homepage\HomepageService;
use App\Service\Media\MediaUrl;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Admin panel: the homepage. Banners and blocks are rows in the database,
 * so changing them here changes the homepage right away (no deploy).
 */
#[Route('/api/admin', requirements: ['id' => '\d+'])]
final class AdminHomepageController
{
    /** Only links inside the shop ("/store?...", "/product/...") — never "javascript:" or other sites. */
    private const INTERNAL_URL = '#^/(?!/)[A-Za-z0-9/_\-?=&.,%+]*$#';
    private const IMAGE_URL = '#^(/media/banners/[a-z0-9-]+\.svg|https://\S+)$#';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FieldValidator $validator,
        private readonly HomepageService $homepage,
        private readonly HomepageBlockRepository $blocks,
    ) {
    }

    // ---------- Banners ----------

    #[Route('/banners', methods: ['GET'])]
    public function banners(): JsonResponse
    {
        $banners = $this->em->getRepository(Banner::class)->findBy([], ['placement' => 'ASC', 'position' => 'ASC']);

        return new JsonResponse(['banners' => array_map($this->presentBanner(...), $banners)]);
    }

    #[Route('/banners', methods: ['POST'])]
    public function createBanner(Request $request): JsonResponse
    {
        $f = $this->readBanner(JsonBody::from($request));
        $banner = new Banner($f['placement'], $f['title'], $f['subtitle'], $f['ctaLabel'], $f['ctaUrl'], $f['imageUrl'], $f['position'], $f['startsAt'], $f['endsAt']);
        $banner->update(...$f);
        $this->em->persist($banner);
        $this->em->flush();

        return new JsonResponse(['banner' => $this->presentBanner($banner)], 201);
    }

    #[Route('/banners/{id}', methods: ['PUT'])]
    public function updateBanner(int $id, Request $request): JsonResponse
    {
        $banner = $this->em->find(Banner::class, $id) ?? throw ApiException::notFound('Banner');
        $banner->update(...$this->readBanner(JsonBody::from($request)));
        $this->em->flush();

        return new JsonResponse(['banner' => $this->presentBanner($banner)]);
    }

    #[Route('/banners/{id}', methods: ['DELETE'])]
    public function deleteBanner(int $id): JsonResponse
    {
        $banner = $this->em->find(Banner::class, $id) ?? throw ApiException::notFound('Banner');
        $this->em->remove($banner);
        $this->em->flush();

        return new JsonResponse(['ok' => true]);
    }

    // ---------- Homepage blocks ----------

    #[Route('/homepage-blocks', methods: ['GET'])]
    public function blocks(): JsonResponse
    {
        return new JsonResponse(['blocks' => array_map($this->presentBlock(...), $this->blocks->findBy([], ['position' => 'ASC']))]);
    }

    #[Route('/homepage-blocks', methods: ['POST'])]
    public function createBlock(Request $request): JsonResponse
    {
        $data = JsonBody::from($request);
        $key = strtolower(trim((string) ($data['blockKey'] ?? '')));
        $provider = (string) ($data['provider'] ?? '');

        $errors = [];
        if (!preg_match('/^[a-z0-9-]{2,60}$/', $key)) {
            $errors['blockKey'] = 'Use 2-60 lowercase letters, numbers and dashes.';
        } elseif (null !== $this->blocks->findOneBy(['blockKey' => $key])) {
            $errors['blockKey'] = 'This key is already used.';
        }
        if (!\in_array($provider, $this->homepage->providerNames(), true)) {
            $errors['provider'] = 'Please pick a block type.';
        }
        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }

        $f = $this->readBlock($data);
        $position = (int) ($data['position'] ?? ((int) $this->em->createQuery('SELECT MAX(b.position) FROM App\Entity\HomepageBlock b')->getSingleScalarResult() + 10));
        $block = new HomepageBlock($key, $provider, $f['title'], $position, $f['settings'], $f['viewAllUrl']);
        $block->update($f['title'], $f['viewAllUrl'], $position, $f['enabled'], $f['settings']);
        $this->em->persist($block);
        $this->em->flush();

        return new JsonResponse(['block' => $this->presentBlock($block)], 201);
    }

    /** Edit title, link, settings, position (order on the page) or turn a block on/off. */
    #[Route('/homepage-blocks/{id}', methods: ['PUT'])]
    public function updateBlock(int $id, Request $request): JsonResponse
    {
        $block = $this->blocks->find($id) ?? throw ApiException::notFound('Block');
        $data = JsonBody::from($request);
        $f = $this->readBlock($data);
        $block->update($f['title'], $f['viewAllUrl'], (int) ($data['position'] ?? $block->getPosition()), $f['enabled'], $f['settings']);
        $this->em->flush();

        return new JsonResponse(['block' => $this->presentBlock($block)]);
    }

    #[Route('/homepage-blocks/{id}', methods: ['DELETE'])]
    public function deleteBlock(int $id): JsonResponse
    {
        $block = $this->blocks->find($id) ?? throw ApiException::notFound('Block');
        $this->em->remove($block);
        $this->em->flush();

        return new JsonResponse(['ok' => true]);
    }

    // ---------- helpers ----------

    private function readBanner(array $d): array
    {
        $f = [
            'placement' => (string) ($d['placement'] ?? 'main'),
            'title' => trim((string) ($d['title'] ?? '')),
            'subtitle' => trim((string) ($d['subtitle'] ?? '')),
            'ctaLabel' => trim((string) ($d['ctaLabel'] ?? '')),
            'ctaUrl' => trim((string) ($d['ctaUrl'] ?? '')),
            'imageUrl' => trim((string) ($d['imageUrl'] ?? '')),
            'position' => (int) ($d['position'] ?? 1),
            'active' => (bool) ($d['active'] ?? true),
            'startsAt' => trim((string) ($d['startsAt'] ?? '')),
            'endsAt' => trim((string) ($d['endsAt'] ?? '')),
        ];
        $this->validator->validate([
            'placement' => [$f['placement'], [new Assert\Choice(choices: ['main', 'side'], message: 'Pick "main" (big slider) or "side" (small tile).')]],
            'title' => [$f['title'], [new Assert\NotBlank(message: 'Please enter a title.'), new Assert\Length(max: 120)]],
            'subtitle' => [$f['subtitle'], [new Assert\Length(max: 255)]],
            'ctaLabel' => [$f['ctaLabel'], [new Assert\NotBlank(message: 'Please enter the button text.'), new Assert\Length(max: 40)]],
            'ctaUrl' => [$f['ctaUrl'], [new Assert\Regex(self::INTERNAL_URL, message: 'Use a link inside the shop, e.g. /store?type=game')]],
            'imageUrl' => [$f['imageUrl'], [new Assert\Regex(self::IMAGE_URL, message: 'Use /media/banners/<name>.svg (generated art) or an https:// image.')]],
            'startsAt' => [$f['startsAt'], [new Assert\DateTime(format: 'Y-m-d\TH:i', message: 'Use the date picker.')]],
            'endsAt' => [$f['endsAt'], [new Assert\DateTime(format: 'Y-m-d\TH:i', message: 'Use the date picker.')]],
        ]);
        $f['startsAt'] = '' !== $f['startsAt'] ? new \DateTimeImmutable($f['startsAt']) : null;
        $f['endsAt'] = '' !== $f['endsAt'] ? new \DateTimeImmutable($f['endsAt']) : null;
        if ($f['startsAt'] && $f['endsAt'] && $f['endsAt'] <= $f['startsAt']) {
            throw ApiException::validation(['endsAt' => 'The end must be after the start.']);
        }

        return $f;
    }

    private function presentBanner(Banner $b): array
    {
        return [
            'id' => $b->getId(),
            'placement' => $b->getPlacement(),
            'title' => $b->getTitle(),
            'subtitle' => $b->getSubtitle(),
            'ctaLabel' => $b->getCtaLabel(),
            'ctaUrl' => $b->getCtaUrl(),
            'imageUrl' => $b->getImageUrl(),
            'previewUrl' => MediaUrl::versioned($b->getImageUrl()),
            'position' => $b->getPosition(),
            'active' => $b->isActive(),
            'startsAt' => $b->getStartsAt()?->format('Y-m-d\TH:i'),
            'endsAt' => $b->getEndsAt()?->format('Y-m-d\TH:i'),
        ];
    }

    private function readBlock(array $d): array
    {
        $title = isset($d['title']) && '' !== trim((string) $d['title']) ? trim((string) $d['title']) : null;
        $viewAll = isset($d['viewAllUrl']) && '' !== trim((string) $d['viewAllUrl']) ? trim((string) $d['viewAllUrl']) : null;
        $settings = $d['settings'] ?? [];

        $errors = [];
        if (null !== $title && mb_strlen($title) > 120) {
            $errors['title'] = 'Title is too long.';
        }
        if (null !== $viewAll && !preg_match(self::INTERNAL_URL, $viewAll)) {
            $errors['viewAllUrl'] = 'Use a link inside the shop, e.g. /store?sort=discount';
        }
        if (!\is_array($settings) || (array_is_list($settings) && [] !== $settings)) {
            $errors['settings'] = 'Settings must be a JSON object, e.g. {"limit": 10}.';
        }
        if ([] !== $errors) {
            throw ApiException::validation($errors);
        }

        return ['title' => $title, 'viewAllUrl' => $viewAll, 'enabled' => (bool) ($d['enabled'] ?? true), 'settings' => $settings];
    }

    private function presentBlock(HomepageBlock $b): array
    {
        return [
            'id' => $b->getId(),
            'blockKey' => $b->getBlockKey(),
            'provider' => $b->getProvider(),
            'display' => $this->homepage->displayOf($b->getProvider()),
            'title' => $b->getTitle(),
            'viewAllUrl' => $b->getViewAllUrl(),
            'position' => $b->getPosition(),
            'enabled' => $b->isEnabled(),
            'settings' => (object) $b->getSettings(),
        ];
    }
}

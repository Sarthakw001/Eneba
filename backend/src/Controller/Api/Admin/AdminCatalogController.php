<?php

namespace App\Controller\Api\Admin;

use App\Entity\Genre;
use App\Entity\Platform;
use App\Entity\Region;
use App\Enum\ProductType;
use App\Http\JsonBody;
use App\Service\Admin\ProductAdmin;
use App\Service\Homepage\HomepageService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Admin panel: products. Only for ROLE_ADMIN (see security.yaml). */
#[Route('/api/admin', requirements: ['id' => '\d+'])]
final class AdminCatalogController
{
    public function __construct(private readonly ProductAdmin $products)
    {
    }

    /** Lists for the admin forms: platforms, regions, genres, types, homepage block providers. */
    #[Route('/meta', methods: ['GET'])]
    public function meta(EntityManagerInterface $em, HomepageService $homepage): JsonResponse
    {
        $named = static fn (array $rows) => array_map(static fn ($e) => ['slug' => $e->getSlug(), 'name' => $e->getName()], $rows);

        return new JsonResponse([
            'platforms' => $named($em->getRepository(Platform::class)->findBy([], ['sortOrder' => 'ASC'])),
            'regions' => $named($em->getRepository(Region::class)->findBy([], ['sortOrder' => 'ASC'])),
            'genres' => $named($em->getRepository(Genre::class)->findBy([], ['name' => 'ASC'])),
            'types' => array_map(static fn (ProductType $t) => ['slug' => $t->value, 'name' => $t->label()], ProductType::cases()),
            'providers' => array_map(static fn (string $p) => ['name' => $p, 'display' => $homepage->displayOf($p)], $homepage->providerNames()),
        ]);
    }

    #[Route('/products', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        return new JsonResponse($this->products->list(
            trim(mb_substr((string) $request->query->get('q', ''), 0, 100)),
            (string) $request->query->get('status', 'all'),
            max(1, $request->query->getInt('page', 1)),
        ));
    }

    #[Route('/products/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        return new JsonResponse(['product' => $this->products->present($this->products->get($id))]);
    }

    #[Route('/products', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        return new JsonResponse(['product' => $this->products->present($this->products->create(JsonBody::from($request)))], 201);
    }

    #[Route('/products/{id}', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->products->update($this->products->get($id), JsonBody::from($request));

        return new JsonResponse(['product' => $this->products->present($product)]);
    }

    /** Hide or show a product: {"active": false} */
    #[Route('/products/{id}', methods: ['PATCH'])]
    public function toggle(int $id, Request $request): JsonResponse
    {
        $product = $this->products->get($id);
        $this->products->setActive($product, (bool) (JsonBody::from($request)['active'] ?? true));

        return new JsonResponse(['product' => $this->products->present($product)]);
    }
}

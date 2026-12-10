<?php

namespace App\Feature\Appearance\Controller;

use App\Feature\Appearance\Infrastructure\ContentAssetStorage;
use App\Core\DateTime\Dates;
use App\Core\Api\Input;
use App\Feature\Appearance\Entity\BrandingAsset;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, NotFoundHttpException};
use Symfony\Component\Routing\Attribute\Route;

/** Lists approved branding assets and restricts uploads/activation to global administrators. */
final class AppearanceController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private ContentAssetStorage $storage) {}

    #[Route('/api/appearance/assets', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $kind = $request->query->get('kind');
        if ($kind !== null) $kind = Input::choice($kind, 'kind', ['background', 'logo']);
        $rows = $this->em->getRepository(BrandingAsset::class)->findBy($kind === null ? [] : ['kind' => $kind], ['name' => 'ASC']);
        return $this->json(array_map($this->present(...), $rows));
    }

    #[Route('/api/appearance/assets', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('gestionar');
        $kind = Input::choice($request->request->get('kind'), 'kind', ['background', 'logo']);
        $name = Input::text($request->request->get('name'), 'name', 120);
        $file = $request->files->get('file');
        if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            throw new BadRequestHttpException('An image file is required.');
        }
        $asset = new BrandingAsset();
        $asset->kind = $kind;
        $asset->name = $name;
        $asset->fileName = $this->storage->store($file);
        $asset->active = $kind === 'logo';
        $asset->createdAt = Dates::now();
        if ($asset->active) {
            foreach ($this->em->getRepository(BrandingAsset::class)->findBy(['kind' => 'logo', 'active' => true]) as $previous) $previous->active = false;
        }
        $this->em->persist($asset);
        $this->em->flush();
        return $this->json($this->present($asset), 201);
    }

    #[Route('/api/appearance/assets/{id}/activate', requirements: ['id' => '\\d+'], methods: ['PUT'])]
    public function activate(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('gestionar');
        $asset = $this->em->find(BrandingAsset::class, $id) ?? throw new NotFoundHttpException();
        if ($asset->kind !== 'logo') throw new BadRequestHttpException('Only a logo can be activated globally.');
        foreach ($this->em->getRepository(BrandingAsset::class)->findBy(['kind' => 'logo', 'active' => true]) as $previous) $previous->active = false;
        $asset->active = true;
        $this->em->flush();
        return $this->json($this->present($asset));
    }

    #[Route('/api/appearance/logo', methods: ['GET'])]
    public function logo(): JsonResponse
    {
        $asset = $this->em->getRepository(BrandingAsset::class)->findOneBy(['kind' => 'logo', 'active' => true]);
        return $this->json(['url' => $asset ? $this->storage->url($asset->fileName) : '/assets/branding/logo_portada.png']);
    }

    private function present(BrandingAsset $asset): array
    {
        return ['id' => $asset->id, 'kind' => $asset->kind, 'name' => $asset->name,
            'url' => $this->storage->url($asset->fileName), 'active' => $asset->active];
    }
}

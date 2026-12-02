<?php
/*
 * This file is part of the Manuel Aguirre Project.
 *
 * (c) Manuel Aguirre <programador.manuel@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace ManuelAguirre\Bundle\TranslationBundle\Controller;

use Doctrine\ORM\Tools\Pagination\Paginator;
use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Entity\TranslationRepository;
use ManuelAguirre\Bundle\TranslationBundle\Http\ResponseGenerator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use function array_udiff;
use function array_values;
use function json_decode;

/**
 * @author Manuel Aguirre <programador.manuel@gmail.com>
 */
#[Route("/api")]
#[IsGranted('manage_translations')]
#[AsController]
class ApiController extends AbstractController
{
    public function __construct(
        private ResponseGenerator $responseGenerator,
        private TranslationRepository $translationRepository,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
    ) {
    }

    #[Route("", name: "manuel_translation_api_list", methods: "GET")]
    public function index(Request $request): Response
    {
        // Se lee solo el query string (Request::get() está deprecado en 7.4). all() devuelve los valores
        // tal cual llegan (string o array) y null si el parámetro no existe, igual que Request::get().
        $params = $request->query->all();
        $inactive = $params['inactive'] ?? null;

        $query = $this->translationRepository->getAllQueryBuilder(
            $params['search'] ?? null,
            $params['domains'] ?? null,
            $params['frontendDomains'] ?? null,
            $inactive && $inactive !== 'false'
        );

        if (($page = $this->intParam($params, 'page')) and ($perPage = $this->intParam($params, 'perPage'))) {
            if ($page < 1 || $perPage < 1) {
                throw new BadRequestHttpException('Los parámetros "page" y "perPage" deben ser mayores a 0.');
            }

            // Countable + Traversable: count() devuelve el total y al iterar se obtiene solo la página pedida.
            $data = new Paginator($query, false);
            $data->getQuery()
                ->setFirstResult(($page - 1) * $perPage)
                ->setMaxResults($perPage);
        } else {
            $data = $query->getQuery()->getResult();
        }

        return $this->json($data, Response::HTTP_OK, [
            'X-Count' => count($data),
        ]);
    }

    /**
     * Entero de un parámetro del query string: 0 si falta o está vacío; 400 si no es un entero.
     * Se valida a mano porque InputBag::getInt() ignora los valores inválidos en 6.4 y lanza excepción en 7.x.
     */
    private function intParam(array $params, string $name): int
    {
        $value = $params[$name] ?? null;

        if (null === $value || '' === $value) {
            return 0;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);

        if (null === $int) {
            throw new BadRequestHttpException(sprintf('El parámetro "%s" debe ser un entero.', $name));
        }

        return $int;
    }

    #[Route("", name: "manuel_translation_api_create", methods: "POST")]
    public function create(Request $request): Response
    {
        $translation = $this->serializer->deserialize(
            $request->getContent(),
            Translation::class,
            'json'
        );

        if (!count($errors = $this->validator->validate($translation))) {
            $this->translationRepository->saveTranslation($translation);
        }

        return $this->responseGenerator->forOne($request, $translation, $errors);
    }

    #[Route("/{id}", name: "manuel_translation_api_update", methods: "PUT")]
    public function update(Request $request, #[MapEntity(id: 'id')] Translation $translation): Response
    {
        $translation = $this->serializer->deserialize(
            $request->getContent(),
            Translation::class,
            'json',
            ['object_to_populate' => $translation]
        );

        if (!count($errors = $this->validator->validate($translation))) {
            $this->translationRepository->saveTranslation($translation);
        }

        return $this->responseGenerator->forOne($request, $translation, $errors);
    }

    #[Route("/get-missing/", name: "manuel_translation_api_missing_items", methods: "post")]
    public function getMissing(
        Request $request,
        TranslationRepository $repository
    ): Response {
        $search = json_decode($request->getContent(), true);

        $items = $repository->findByCodesAndDomains($search);

        $missing = array_udiff($search, $items, fn($a, $b) => $a <=> $b);

        return $this->json(array_values($missing));
    }
}
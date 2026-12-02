<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Repository;

use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Entity\TranslationRepository;
use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;

/**
 * Los filtros de getAllQueryBuilder() generan DQL válido (en ORM 2.14 y 3) y devuelven lo esperado.
 */
class TranslationRepositoryTest extends BundleWebTestCase
{
    private TranslationRepository $repository;

    protected function setUp(): void
    {
        $this->createClientWithSchema();

        $this->persistTranslation('hello', 'messages', ['en' => 'Hello', 'es' => 'Hola']);
        $this->persistTranslation('bye', 'messages', ['en' => 'Bye']);
        $this->persistTranslation('title', 'admin', ['en' => 'Admin panel']);
        $this->persistTranslation('old', 'messages', ['en' => 'Old'], active: false);
        $this->persistTranslation('button', 'front', ['en' => 'Click'], frontendDomains: ['web', 'app']);

        $this->repository = $this->entityManager()->getRepository(Translation::class);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return string[] códigos, ordenados
     */
    private function codes(?string $search = null, mixed $domains = null, mixed $frontendDomains = null, bool $inactive = false): array
    {
        $result = $this->repository
            ->getAllQueryBuilder($search, $domains, $frontendDomains, $inactive)
            ->getQuery()
            ->getResult();

        $codes = array_map(static fn (Translation $t) => $t->getCode(), $result);
        sort($codes);

        return $codes;
    }

    public function testSinFiltrosDevuelveTodas(): void
    {
        $this->assertSame(['button', 'bye', 'hello', 'old', 'title'], $this->codes());
    }

    public function testSearchBuscaEnElCodigo(): void
    {
        $this->assertSame(['hello'], $this->codes('hel'));
    }

    public function testSearchBuscaEnLosValores(): void
    {
        $this->assertSame(['hello'], $this->codes('Hola'));
        $this->assertSame(['title'], $this->codes('panel'));
    }

    public function testDomainsComoTextoYComoArray(): void
    {
        $this->assertSame(['title'], $this->codes(domains: 'admin'));
        $this->assertSame(['button', 'title'], $this->codes(domains: ['admin', 'front']));
    }

    public function testInactiveDevuelveSoloLasInactivas(): void
    {
        $this->assertSame(['old'], $this->codes(inactive: true));
    }

    public function testFrontendDomains(): void
    {
        $this->assertSame(['button'], $this->codes(frontendDomains: ['web']));
        $this->assertSame(['button'], $this->codes(frontendDomains: ['app']));
        $this->assertSame([], $this->codes(frontendDomains: ['otro']));
    }

    public function testFiltrosCombinados(): void
    {
        $this->assertSame(['bye'], $this->codes('b', 'messages'));
    }

    public function testActivesByFrontendDomains(): void
    {
        $result = $this->repository->activesByFrontendDomains(['web']);

        $this->assertSame(['button'], array_column($result, 'code'));
        $this->assertCount(4, $this->repository->activesByFrontendDomains(), 'Sin filtro devuelve todas las activas.');
    }

    public function testGetExistentDomains(): void
    {
        $domains = $this->repository->getExistentDomains();
        ksort($domains);

        $this->assertSame(['admin' => 'admin', 'front' => 'front', 'messages' => 'messages'], $domains);
    }

    public function testGetActiveTranslationsExcluyeInactivasYSoloFrontend(): void
    {
        $codes = array_column($this->repository->getActiveTranslations(), 'code');
        sort($codes);

        $this->assertSame(['button', 'bye', 'hello', 'title'], $codes);
    }

    public function testFindByCodesAndDomains(): void
    {
        $found = $this->repository->findByCodesAndDomains([
            ['code' => 'hello', 'domain' => 'messages'],
            ['code' => 'hello', 'domain' => 'admin'],
        ]);

        $this->assertSame([['code' => 'hello', 'domain' => 'messages']], $found);
    }
}

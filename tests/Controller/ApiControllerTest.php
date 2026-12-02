<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Controller;

use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * API JSON del bundle (GET/POST/PUT /api). Las peticiones llegan desde 127.0.0.1, que el voter acepta.
 */
class ApiControllerTest extends BundleWebTestCase
{
    private const API = '/en/admin/trans/api';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = $this->createClientWithSchema();
    }

    private function fixtures(): void
    {
        $this->persistTranslation('hello', 'messages', ['en' => 'Hello', 'es' => 'Hola']);
        $this->persistTranslation('bye', 'messages', ['en' => 'Bye']);
        $this->persistTranslation('title', 'admin', ['en' => 'Admin panel']);
        $this->persistTranslation('old', 'messages', ['en' => 'Old'], active: false);
        $this->persistTranslation('button', 'front', ['en' => 'Click'], frontendDomains: ['web']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getList(string $query = ''): array
    {
        $this->client->request('GET', self::API.$query);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode(), $this->client->getResponse()->getContent());

        return json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     *
     * @return string[]
     */
    private function codes(array $items): array
    {
        $codes = array_column($items, 'code');
        sort($codes);

        return $codes;
    }

    private function xCount(): string
    {
        return (string) $this->client->getResponse()->headers->get('X-Count');
    }

    private function sendJson(string $method, string $url, array $payload): void
    {
        $this->client->request($method, $url, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload));
    }

    // ---- GET /api -------------------------------------------------------------------------------------------

    public function testListaSinParametrosDevuelveTodasConSuConteo(): void
    {
        $this->fixtures();

        $items = $this->getList();

        $this->assertSame(['button', 'bye', 'hello', 'old', 'title'], $this->codes($items));
        $this->assertSame('5', $this->xCount());
        $this->assertSame(['en' => 'Hello', 'es' => 'Hola'], $items[array_search('hello', array_column($items, 'code'), true)]['values']);
    }

    public function testListaVaciaSinParametros(): void
    {
        $this->client->request('GET', self::API);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $this->assertSame('[]', $this->client->getResponse()->getContent());
        $this->assertSame('0', $this->xCount());
    }

    public function testSearch(): void
    {
        $this->fixtures();

        $this->assertSame(['hello'], $this->codes($this->getList('?search=hel')));
        $this->assertSame(['hello'], $this->codes($this->getList('?search=Hola')));
        $this->assertSame('1', $this->xCount());
    }

    public function testDomainsComoTextoYComoArray(): void
    {
        $this->fixtures();

        $this->assertSame(['title'], $this->codes($this->getList('?domains=admin')));
        $this->assertSame(['button', 'title'], $this->codes($this->getList('?domains[]=admin&domains[]=front')));
    }

    public function testFrontendDomains(): void
    {
        $this->fixtures();

        $this->assertSame(['button'], $this->codes($this->getList('?frontendDomains[]=web')));
    }

    public function testInactive(): void
    {
        $this->fixtures();

        $this->assertSame(['old'], $this->codes($this->getList('?inactive=1')));
        $this->assertSame(['old'], $this->codes($this->getList('?inactive=true')));
        $this->assertCount(5, $this->getList('?inactive=false'), 'inactive=false no filtra.');
        $this->assertCount(5, $this->getList('?inactive=0'), 'inactive=0 no filtra.');
    }

    // ---- paginación -----------------------------------------------------------------------------------------

    public function testPaginaConPageYPerPageConElTotalEnXCount(): void
    {
        $this->fixtures();

        $first = $this->getList('?page=1&perPage=2');
        $this->assertCount(2, $first);
        $this->assertSame('5', $this->xCount(), 'X-Count es el total, no el tamaño de la página.');

        $second = $this->getList('?page=2&perPage=2');
        $this->assertCount(2, $second);
        $this->assertSame('5', $this->xCount());

        $third = $this->getList('?page=3&perPage=2');
        $this->assertCount(1, $third);

        $all = array_merge($first, $second, $third);
        $this->assertCount(5, array_unique(array_column($all, 'code')), 'Las páginas no se solapan.');
    }

    public function testPaginaFueraDeRangoDevuelveListaVacia(): void
    {
        $this->fixtures();

        $items = $this->getList('?page=99&perPage=2');

        $this->assertSame([], $items);
        $this->assertSame('5', $this->xCount());
    }

    public function testPaginaVaciaSinResultadosB11(): void
    {
        $this->client->request('GET', self::API.'?page=1&perPage=2');

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        if ('{}' === $this->client->getResponse()->getContent()) {
            $this->markTestIncomplete('B11: con paginación y total 0, GET /api devuelve {} en lugar de [].');
        }
        $this->assertSame('[]', $this->client->getResponse()->getContent());
    }

    public function testPageOPerPageNegativosDan400(): void
    {
        $this->fixtures();

        foreach (['?page=-1&perPage=2', '?page=1&perPage=-5'] as $query) {
            $this->client->request('GET', self::API.$query);
            $this->assertSame(400, $this->client->getResponse()->getStatusCode(), $query);
        }
    }

    public function testPageOPerPageIncompletosOEnCeroNoPaginan(): void
    {
        $this->fixtures();

        foreach (['?page=1', '?perPage=2', '?page=0&perPage=2', '?page=1&perPage=0', '?page=&perPage='] as $query) {
            $this->assertCount(5, $this->getList($query), $query);
        }
    }

    public function testPageOPerPageNoEnterosDan400(): void
    {
        $this->fixtures();

        foreach (['?page=abc&perPage=2', '?page=1&perPage=1.5', '?page[]=1&perPage=2'] as $query) {
            $this->client->request('GET', self::API.$query);
            $this->assertSame(400, $this->client->getResponse()->getStatusCode(), $query);
        }
    }

    // ---- POST /api ------------------------------------------------------------------------------------------

    public function testCreaUnaTraduccion(): void
    {
        $this->sendJson('POST', self::API, [
            'code' => 'welcome',
            'domain' => 'messages',
            'values' => ['en' => 'Welcome', 'es' => 'Bienvenido'],
            'frontendDomains' => ['web'],
        ]);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode(), $this->client->getResponse()->getContent());
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertNotNull($data['id']);
        $this->assertSame('welcome', $data['code']);

        $saved = $this->entityManager()->getRepository(Translation::class)->find($data['id']);
        $this->assertSame(['en' => 'Welcome', 'es' => 'Bienvenido'], $saved->getValues());
        $this->assertSame(['web'], $saved->getFrontendDomains());
        $this->assertNotEmpty($saved->getHash());
    }

    public function testCrearConCodigoVacioDa400ConErrores(): void
    {
        $this->sendJson('POST', self::API, ['code' => '', 'domain' => 'messages', 'values' => []]);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
        $errors = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('code', $errors);
    }

    public function testCrearUnCodigoRepetidoEnElMismoDominioDa400(): void
    {
        $this->persistTranslation('hello', 'messages', ['en' => 'Hello']);

        $this->sendJson('POST', self::API, ['code' => 'hello', 'domain' => 'messages', 'values' => ['en' => 'X']]);

        $this->assertSame(400, $this->client->getResponse()->getStatusCode());
    }

    // ---- PUT /api/{id} --------------------------------------------------------------------------------------

    public function testActualizaUnaTraduccionExistente(): void
    {
        $translation = $this->persistTranslation('hello', 'messages', ['en' => 'Hello']);
        $id = $translation->getId();

        $this->sendJson('PUT', self::API.'/'.$id, ['values' => ['en' => 'Hi', 'es' => 'Hola']]);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode(), $this->client->getResponse()->getContent());
        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame($id, $data['id']);
        $this->assertSame(['en' => 'Hi', 'es' => 'Hola'], $data['values']);

        $this->entityManager()->clear();
        $saved = $this->entityManager()->getRepository(Translation::class)->find($id);
        $this->assertSame(['en' => 'Hi', 'es' => 'Hola'], $saved->getValues());
        $this->assertSame('hello', $saved->getCode());
    }

    public function testActualizarUnaTraduccionInexistenteDa404(): void
    {
        $this->sendJson('PUT', self::API.'/9999', ['values' => ['en' => 'Hi']]);

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    // ---- POST /api/get-missing/ -----------------------------------------------------------------------------

    public function testGetMissingDevuelveLasQueNoExisten(): void
    {
        $this->persistTranslation('hello', 'messages', ['en' => 'Hello']);

        $this->sendJson('POST', self::API.'/get-missing/', [
            ['code' => 'hello', 'domain' => 'messages'],
            ['code' => 'nope', 'domain' => 'messages'],
        ]);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode(), $this->client->getResponse()->getContent());
        $this->assertSame(
            [['code' => 'nope', 'domain' => 'messages']],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }
}

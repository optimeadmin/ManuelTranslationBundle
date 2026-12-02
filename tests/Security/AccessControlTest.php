<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Security;

use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Todas las rutas del bundle exigen manage_translations: el rol configurado (ROLE_SUPER_ADMIN por defecto)
 * o una petición desde la máquina local. Incluye las de SyncController, que antes no aplicaban el atributo.
 */
class AccessControlTest extends BundleWebTestCase
{
    /**
     * @return iterable<string, array{string, string, int}> método, URL y estado esperado con permiso
     */
    public static function rutas(): iterable
    {
        yield 'api list' => ['GET', '/en/admin/trans/api', 200];
        yield 'list' => ['GET', '/en/admin/trans/list/', 200];
        yield 'list react' => ['GET', '/en/admin/trans/list/react/', 200];
        yield 'clear cache' => ['GET', '/en/admin/trans/clear-cache', 302];
        yield 'download' => ['GET', '/en/admin/trans/download.php', 200];
        yield 'sync (SyncController)' => ['GET', '/en/admin/trans/sync', 200];
        yield 'generate file (SyncController)' => ['GET', '/en/admin/trans/generate-file', 302];
        yield 'resolve conflicts (SyncController)' => ['POST', '/en/admin/trans/resolve-conflicts/', 200];
    }

    #[DataProvider('rutas')]
    public function testSinAutenticarDesdeFueraDaNoAutorizado(string $method, string $url, int $granted): void
    {
        $client = $this->createClientWithSchema();

        $client->request($method, $url, [], [], ['REMOTE_ADDR' => self::REMOTE_ADDR_EXTERNA]);

        // Sin autenticar, el firewall de pruebas (sin entry point) responde 401; con un entry point sería una redirección.
        $this->assertSame(401, $client->getResponse()->getStatusCode());
    }

    #[DataProvider('rutas')]
    public function testUsuarioSinElRolDaAccesoDenegado(string $method, string $url, int $granted): void
    {
        $client = $this->createClientWithSchema();
        $this->loginAs($client, 'user');

        $client->request($method, $url, [], [], ['REMOTE_ADDR' => self::REMOTE_ADDR_EXTERNA]);

        $this->assertSame(403, $client->getResponse()->getStatusCode());
    }

    #[DataProvider('rutas')]
    public function testUsuarioConElRolAccede(string $method, string $url, int $granted): void
    {
        $client = $this->createClientWithSchema();
        $this->loginAs($client, 'admin');

        $client->request($method, $url, [], [], ['REMOTE_ADDR' => self::REMOTE_ADDR_EXTERNA], $this->bodyFor($method));

        $this->assertSame($granted, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    #[DataProvider('rutas')]
    public function testDesdeLocalhostAccedeSinAutenticar(string $method, string $url, int $granted): void
    {
        $client = $this->createClientWithSchema();

        $client->request($method, $url, [], [], ['REMOTE_ADDR' => '127.0.0.1'], $this->bodyFor($method));

        $this->assertSame($granted, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    public function testElRolSeConfiguraConSecurityRole(): void
    {
        $client = $this->createClientWithSchema(['security_role' => 'ROLE_USER']);
        $this->loginAs($client, 'user');

        $client->request('GET', '/en/admin/trans/api', [], [], ['REMOTE_ADDR' => self::REMOTE_ADDR_EXTERNA]);

        $this->assertSame(200, $client->getResponse()->getStatusCode());
    }

    private function bodyFor(string $method): ?string
    {
        return 'POST' === $method ? json_encode(['items' => [], 'finished' => false]) : null;
    }
}

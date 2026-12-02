<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Base de los tests: arranca el Kernel de pruebas con SQLite en memoria y esquema creado.
 *
 * Por defecto las peticiones llegan desde 127.0.0.1, que el voter manage_translations acepta sin autenticar.
 * Para probar la seguridad se usa REMOTE_ADDR de otra red (REMOTE_ADDR_EXTERNA).
 */
abstract class BundleWebTestCase extends WebTestCase
{
    protected const REMOTE_ADDR_EXTERNA = '203.0.113.10';

    /**
     * Admite la opción "bundle_config" para ajustar manuel_translation (por ejemplo tables_prefix).
     */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel($options['bundle_config'] ?? []);
    }

    /**
     * Cliente con el kernel arrancado, esquema creado y sin reinicios entre peticiones
     * (la base SQLite en memoria desaparecería con cada reinicio).
     *
     * @param array<string, mixed> $bundleConfig
     */
    protected function createClientWithSchema(array $bundleConfig = []): KernelBrowser
    {
        $client = static::createClient(['bundle_config' => $bundleConfig]);
        $client->disableReboot();

        $this->createSchema();

        return $client;
    }

    protected function createSchema(): void
    {
        $em = $this->entityManager();
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get('doctrine.orm.entity_manager');
    }

    /**
     * @param array<string, string> $values
     * @param string[]              $frontendDomains
     */
    protected function persistTranslation(
        string $code,
        string $domain = 'messages',
        array $values = [],
        bool $active = true,
        array $frontendDomains = [],
    ): Translation {
        $translation = new Translation($code, $domain);
        $translation->setValues($values);
        $translation->setActive($active);
        $translation->setFrontendDomains($frontendDomains);

        $em = $this->entityManager();
        $em->persist($translation);
        $em->flush();

        return $translation;
    }

    protected function loginAs(KernelBrowser $client, string $username): void
    {
        // El provider en memoria genera una contraseña aleatoria, así que el usuario se carga de él
        // (con un InMemoryUser creado a mano, el refresco del token fallaría y quedaría sin autenticar).
        $user = static::getContainer()->get('security.user.provider.concrete.users')->loadUserByIdentifier($username);

        $client->loginUser($user, 'main');
    }
}

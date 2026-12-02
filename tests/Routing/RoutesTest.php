<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Routing;

use ManuelAguirre\Bundle\TranslationBundle\Tests\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * Las rutas del bundle se cargan con type: attribute y conservan nombre, ruta y método.
 */
class RoutesTest extends KernelTestCase
{
    private const EXPECTED = [
        'manuel_translation_api_list' => ['/{_locale}/admin/trans/api', ['GET']],
        'manuel_translation_api_create' => ['/{_locale}/admin/trans/api', ['POST']],
        'manuel_translation_api_update' => ['/{_locale}/admin/trans/api/{id}', ['PUT']],
        'manuel_translation_api_missing_items' => ['/{_locale}/admin/trans/api/get-missing/', ['POST']],
        'manuel_translation_list' => ['/{_locale}/admin/trans/list/', []],
        'manuel_translations_list_react' => ['/{_locale}/admin/trans/list/react/', []],
        'manuel_translation_download_backup_file' => ['/{_locale}/admin/trans/download.php', []],
        'manuel_translation_clear_cache' => ['/{_locale}/admin/trans/clear-cache', []],
        'manuel_translation_generate_file' => ['/{_locale}/admin/trans/generate-file', []],
        'manuel_translation_load_from_file' => ['/{_locale}/admin/trans/sync', []],
        'manuel_translation_resolve_conflicts' => ['/{_locale}/admin/trans/resolve-conflicts/', []],
    ];

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel();
    }

    public function testLasRutasEstanCargadas(): void
    {
        static::bootKernel();
        $router = static::getContainer()->get('router');
        $this->assertInstanceOf(RouterInterface::class, $router);

        foreach (self::EXPECTED as $name => [$path, $methods]) {
            $this->assertNotNull($router->getRouteCollection()->get($name), "Falta la ruta $name");
            $this->assertSame($path, $router->getRouteCollection()->get($name)->getPath(), $name);
            $this->assertSame($methods, $router->getRouteCollection()->get($name)->getMethods(), $name);
        }
    }

    public function testNoHayRutasInesperadasDelBundle(): void
    {
        static::bootKernel();
        $names = array_filter(
            array_keys(static::getContainer()->get('router')->getRouteCollection()->all()),
            static fn (string $name) => str_starts_with($name, 'manuel_translation'),
        );
        sort($names);
        $expected = array_keys(self::EXPECTED);
        sort($expected);

        $this->assertSame($expected, array_values($names));
    }

    public function testDebugRouterListaLasRutas(): void
    {
        $application = new Application(static::bootKernel());
        $application->setAutoExit(false);

        $tester = new ApplicationTester($application);
        $this->assertSame(0, $tester->run(['command' => 'debug:router']));

        foreach (array_keys(self::EXPECTED) as $name) {
            $this->assertStringContainsString($name, $tester->getDisplay());
        }
    }
}

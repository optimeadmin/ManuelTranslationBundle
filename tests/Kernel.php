<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests;

use Composer\InstalledVersions;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use ManuelAguirre\Bundle\TranslationBundle\ManuelTranslationBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

/**
 * Kernel mínimo para probar el bundle. La configuración de manuel_translation se puede ajustar por test
 * (por ejemplo tables_prefix) y cada variante usa su propio directorio de caché.
 */
class Kernel extends BaseKernel
{
    /**
     * @param array<string, mixed> $bundleConfig Se mezcla sobre la configuración base de manuel_translation.
     */
    public function __construct(private readonly array $bundleConfig = [])
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new DoctrineBundle(),
            new SecurityBundle(),
            new TwigBundle(),
            new WebProfilerBundle(),
            new ManuelTranslationBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test',
                'test' => true,
                'router' => [
                    'resource' => '%kernel.project_dir%/tests/config/routes.yaml',
                    'utf8' => true,
                ],
                'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
                'profiler' => ['enabled' => true, 'collect' => true],
                'translator' => ['fallbacks' => ['en']],
                'assets' => null,
            ]);

            $container->loadFromExtension('doctrine', [
                'dbal' => ['url' => 'sqlite:///:memory:'],
                'orm' => [
                    'mappings' => [
                        'ManuelTranslationBundle' => [
                            'type' => 'attribute',
                            'is_bundle' => false,
                            'dir' => '%kernel.project_dir%/src/Entity',
                            'prefix' => 'ManuelAguirre\\Bundle\\TranslationBundle\\Entity',
                        ],
                    ],
                ],
            ]);

            $container->loadFromExtension('security', [
                'providers' => [
                    'users' => [
                        'memory' => [
                            'users' => [
                                'admin' => ['roles' => ['ROLE_SUPER_ADMIN']],
                                'user' => ['roles' => ['ROLE_USER']],
                            ],
                        ],
                    ],
                ],
                'firewalls' => ['main' => ['lazy' => true, 'provider' => 'users']],
            ]);

            $container->loadFromExtension('twig', ['strict_variables' => true]);
            $container->loadFromExtension('web_profiler', ['toolbar' => false, 'intercept_redirects' => false]);

            $container->loadFromExtension('manuel_translation', array_replace([
                'locales' => ['en', 'es'],
                'catalogues_path' => '%kernel.cache_dir%/manuel/catalogues/',
                'backup_dir' => '%kernel.cache_dir%/manuel/backup/',
            ], $this->bundleConfig));
        });
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__);
    }

    public function getCacheDir(): string
    {
        return $this->getVarDir().'/cache';
    }

    public function getLogDir(): string
    {
        return $this->getVarDir().'/log';
    }

    /**
     * Directorio temporal donde el kernel de pruebas guarda caché y logs; tests/bootstrap.php lo limpia al empezar.
     */
    public static function baseVarDir(): string
    {
        return sys_get_temp_dir().'/manuel_translation_bundle';
    }

    /**
     * Varía por configuración y por versiones instaladas, para no reutilizar una caché de otra matriz (6.4 / 7.4).
     */
    private function getVarDir(): string
    {
        $versions = [];

        foreach (['symfony/framework-bundle', 'doctrine/orm', 'doctrine/doctrine-bundle'] as $package) {
            $versions[] = InstalledVersions::getVersion($package);
        }

        return self::baseVarDir().'/'.md5(serialize([$this->bundleConfig, $versions]));
    }
}

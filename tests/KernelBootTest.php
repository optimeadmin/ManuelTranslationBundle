<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * El bundle se carga y el contenedor es válido (autowiring, firmas, servicios).
 */
class KernelBootTest extends KernelTestCase
{
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel($options['bundle_config'] ?? []);
    }

    public function testElKernelArranca(): void
    {
        $kernel = static::bootKernel();

        $this->assertArrayHasKey('ManuelTranslationBundle', $kernel->getBundles());
        $this->assertSame(['en', 'es'], static::getContainer()->getParameter('manuel_translation.locales'));
    }

    public function testLintContainerPasa(): void
    {
        $application = new Application(static::bootKernel());
        $application->setAutoExit(false);

        $tester = new ApplicationTester($application);
        $exitCode = $tester->run(['command' => 'lint:container']);

        $this->assertSame(0, $exitCode, $tester->getDisplay());
    }
}

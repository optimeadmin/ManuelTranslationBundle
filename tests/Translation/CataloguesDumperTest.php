<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Translation;

use ManuelAguirre\Bundle\TranslationBundle\Translation\Dumper\CataloguesDumper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * warmUp() debe aceptar tanto la firma de Symfony 6.4/7.0 (un argumento) como la de 7.1+ (con $buildDir).
 */
class CataloguesDumperTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/manuel_dumper_'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->dir);
    }

    private function dumper(): CataloguesDumper
    {
        return new CataloguesDumper(new Filesystem(), $this->dir, ['en', 'es']);
    }

    public function testEsUnCacheWarmerNoOpcional(): void
    {
        $this->assertInstanceOf(CacheWarmerInterface::class, $this->dumper());
        $this->assertFalse($this->dumper()->isOptional());
    }

    public function testWarmUpConUnArgumentoDevuelveArrayYGeneraLosCatalogos(): void
    {
        $result = $this->dumper()->warmUp($this->dir);

        $this->assertSame([], $result);
        $this->assertFileExists($this->dir.'/messages.en.doctrine');
        $this->assertFileExists($this->dir.'/messages.es.doctrine');
    }

    public function testWarmUpConBuildDirDevuelveArrayYGeneraLosCatalogos(): void
    {
        $result = $this->dumper()->warmUp($this->dir, $this->dir);

        $this->assertSame([], $result);
        $this->assertFileExists($this->dir.'/messages.en.doctrine');
        $this->assertFileExists($this->dir.'/messages.es.doctrine');
    }
}

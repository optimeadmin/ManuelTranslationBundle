<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Command;

use ManuelAguirre\Bundle\TranslationBundle\Command\TranslationToDbCommand;
use ManuelAguirre\Bundle\TranslationBundle\Command\TranslationToFileCommand;
use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LazyCommand;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Los comandos siguen registrados con el mismo nombre, descripción y alias tras pasar a #[AsCommand].
 */
class CommandsTest extends BundleWebTestCase
{
    private Application $application;

    protected function setUp(): void
    {
        $this->createClientWithSchema();
        $this->application = new Application(static::$kernel);
        $this->application->setAutoExit(false);
    }

    /**
     * Los comandos se registran de forma perezosa (LazyCommand); se obtiene el real.
     */
    private function find(string $name): Command
    {
        $command = $this->application->find($name);

        return $command instanceof LazyCommand ? $command->getCommand() : $command;
    }

    public function testComandoSyncRegistrado(): void
    {
        $command = $this->find('manuel:translation:sync');

        $this->assertInstanceOf(TranslationToDbCommand::class, $command);
        $this->assertSame(
            'Sincroniza las traducciones que están en el archivo con la Base de datos',
            $command->getDescription(),
        );
        $this->assertTrue($command->getDefinition()->hasOption('show-conflicts'));
    }

    public function testComandoGenerateRegistradoConSuAlias(): void
    {
        $command = $this->find('manuel:translation:generate');
        $alias = $this->find('manuel:translation:update');

        $this->assertInstanceOf(TranslationToFileCommand::class, $command);
        $this->assertSame($command::class, $alias::class);
        $this->assertSame(
            'Copia todas las traducciones que están en la Base de datos a un archivo de texto',
            $command->getDescription(),
        );
        $this->assertContains('manuel:translation:update', $command->getAliases());
    }

    public function testLosComandosAparecenEnElListado(): void
    {
        $names = array_keys($this->application->all('manuel'));

        $this->assertContains('manuel:translation:sync', $names);
        $this->assertContains('manuel:translation:generate', $names);
    }

    public function testGenerateYSyncHacenElViajeDeIda(): void
    {
        $translation = $this->persistTranslation('hello', 'messages', ['en' => 'Hello', 'es' => 'Hola']);

        $generate = new CommandTester($this->find('manuel:translation:generate'));
        $this->assertSame(0, $generate->execute([]));
        $this->assertStringContainsString('con exito', $generate->getDisplay());

        // Se borra de la base de datos y se recupera desde el archivo generado.
        $em = $this->entityManager();
        $em->remove($translation);
        $em->flush();
        $em->clear();

        $sync = new CommandTester($this->find('manuel:translation:sync'));
        $this->assertSame(0, $sync->execute([]));
        $this->assertStringContainsString('La base de datos ha sido actualizada correctamente', $sync->getDisplay());

        $restored = $em->getRepository(Translation::class)->findOneBy(['code' => 'hello', 'domain' => 'messages']);
        $this->assertNotNull($restored, 'La traducción debería haberse recreado desde el archivo.');
        $this->assertSame(['en' => 'Hello', 'es' => 'Hola'], $restored->getValues());
    }
}

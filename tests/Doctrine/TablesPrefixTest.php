<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Doctrine;

use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;

/**
 * tables_prefix cambia el nombre de la tabla de Translation; sin él se mantiene el de la entidad.
 */
class TablesPrefixTest extends BundleWebTestCase
{
    public function testSinPrefijoLaTablaMantieneSuNombre(): void
    {
        $this->createClientWithSchema();

        $this->assertSame(
            'translation_bundle_translation',
            $this->entityManager()->getClassMetadata(Translation::class)->getTableName(),
        );
    }

    public function testConPrefijoLaTablaLoIncluye(): void
    {
        $this->createClientWithSchema(['tables_prefix' => 'app']);

        $this->assertSame(
            'app_translation_bundle_translation',
            $this->entityManager()->getClassMetadata(Translation::class)->getTableName(),
        );

        $this->persistTranslation('hello', values: ['en' => 'Hello']);
        $tables = $this->entityManager()->getConnection()->createSchemaManager()->listTableNames();

        $this->assertContains('app_translation_bundle_translation', $tables);
        $this->assertNotContains('translation_bundle_translation', $tables);
    }

    public function testElPrefijoNoDuplicaElGuionBajo(): void
    {
        $this->createClientWithSchema(['tables_prefix' => 'app_']);

        $this->assertSame(
            'app_translation_bundle_translation',
            $this->entityManager()->getClassMetadata(Translation::class)->getTableName(),
        );
    }
}

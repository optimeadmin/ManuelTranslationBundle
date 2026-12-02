<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Profiler;

use ManuelAguirre\Bundle\TranslationBundle\Tests\BundleWebTestCase;

/**
 * ModifyTranslationsProfileTemplatePass sustituye la plantilla del panel de traducciones del profiler.
 */
class ProfilerTemplateTest extends BundleWebTestCase
{
    public function testElPanelDeTraduccionesUsaLaPlantillaDelBundle(): void
    {
        $client = $this->createClientWithSchema();
        $client->enableProfiler();

        $client->request('GET', '/en/admin/trans/list/');
        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $token = $client->getResponse()->headers->get('X-Debug-Token');
        $this->assertNotEmpty($token);

        $client->request('GET', '/_profiler/'.$token, ['panel' => 'translation']);

        $this->assertSame(200, $client->getResponse()->getStatusCode(), $client->getResponse()->getContent());
        $content = $client->getResponse()->getContent();
        $this->assertStringContainsString('bundles/manueltranslation/profiler.js', $content);
        $this->assertStringContainsString('bundles/manueltranslation/profiler_css.css', $content);
    }
}

<?php

declare(strict_types=1);

namespace ManuelAguirre\Bundle\TranslationBundle\Tests\Serializer;

use ManuelAguirre\Bundle\TranslationBundle\Entity\Translation;
use ManuelAguirre\Bundle\TranslationBundle\Model\TranslationLastEdit;
use ManuelAguirre\Bundle\TranslationBundle\Serializer\Normalizer\TranslationNormalizer;
use ManuelAguirre\Bundle\TranslationBundle\Tests\Kernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Serializer\SerializerInterface;

class TranslationNormalizerTest extends KernelTestCase
{
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new Kernel();
    }

    private function serializer(): SerializerInterface
    {
        static::bootKernel();

        return static::getContainer()->get('serializer');
    }

    public function testDeclaraLosTiposSoportados(): void
    {
        $normalizer = new TranslationNormalizer(PropertyAccess::createPropertyAccessor());

        $this->assertSame([Translation::class => true], $normalizer->getSupportedTypes('json'));
        $this->assertTrue($normalizer->supportsNormalization(new Translation('a', 'b'), 'json'));
        $this->assertFalse($normalizer->supportsNormalization(new \stdClass(), 'json'));
        $this->assertTrue($normalizer->supportsDenormalization([], Translation::class, 'json'));
        $this->assertFalse($normalizer->supportsDenormalization([], \stdClass::class, 'json'));
    }

    public function testSerializaUnTranslation(): void
    {
        $translation = new Translation('hello', 'messages');
        $translation->setValues(['en' => 'Hello', 'es' => 'Hola']);
        $translation->setFrontendDomains(['web']);

        $data = json_decode($this->serializer()->serialize($translation, 'json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNull($data['id']);
        $this->assertSame('hello', $data['code']);
        $this->assertSame('messages', $data['domain']);
        $this->assertSame(['en' => 'Hello', 'es' => 'Hola'], $data['values']);
        $this->assertSame(['web'], $data['frontendDomains']);
        $this->assertFalse($data['onlyFrontend']);
        $this->assertTrue($data['active']);
        $this->assertSame('local', $data['lastChanged']);
    }

    public function testDeserializaUnTranslationNuevo(): void
    {
        $json = json_encode([
            'code' => 'bye',
            'domain' => 'admin',
            'values' => ['en' => 'Bye'],
            'active' => false,
            'onlyFrontend' => true,
            'frontendDomains' => ['app'],
            'lastChanged' => 'file',
            // Se ignoran: los fija el servidor.
            'id' => 99,
            'hash' => 'abc',
        ]);

        $translation = $this->serializer()->deserialize($json, Translation::class, 'json');

        $this->assertInstanceOf(Translation::class, $translation);
        $this->assertSame('bye', $translation->getCode());
        $this->assertSame('admin', $translation->getDomain());
        $this->assertSame(['en' => 'Bye'], $translation->getValues());
        $this->assertFalse($translation->getActive());
        $this->assertTrue($translation->isOnlyFrontend());
        $this->assertSame(['app'], $translation->getFrontendDomains());
        $this->assertSame(TranslationLastEdit::FILE, $translation->getLastChanged());
        $this->assertNull($translation->getId());
    }

    public function testDeserializaSobreUnObjetoExistenteConObjectToPopulate(): void
    {
        $existing = new Translation('hello', 'messages');
        $existing->setValues(['en' => 'Hello']);

        $result = $this->serializer()->deserialize(
            json_encode(['values' => ['en' => 'Hi', 'es' => 'Hola']]),
            Translation::class,
            'json',
            ['object_to_populate' => $existing],
        );

        $this->assertSame($existing, $result);
        $this->assertSame('hello', $result->getCode());
        $this->assertSame(['en' => 'Hi', 'es' => 'Hola'], $result->getValues());
    }
}

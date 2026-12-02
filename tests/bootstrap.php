<?php

declare(strict_types=1);

use ManuelAguirre\Bundle\TranslationBundle\Tests\Kernel;
use Symfony\Component\Filesystem\Filesystem;

require dirname(__DIR__).'/vendor/autoload.php';

// Cada ejecución empieza con la caché del kernel de pruebas vacía, para que un cambio en src/
// nunca se pruebe con un contenedor compilado antes.
(new Filesystem())->remove(Kernel::baseVarDir());

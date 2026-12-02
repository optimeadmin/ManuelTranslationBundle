# Fase 2: tests contra Symfony 6.4 y 7.4

Rama `7.0`. Suite en `tests/` (82 tests): kernel de pruebas con SQLite en memoria, FrameworkBundle, DoctrineBundle, SecurityBundle, TwigBundle, WebProfilerBundle y el bundle, con `locales: [en, es]`. Cada ejecución de phpunit empieza con la caché del kernel de pruebas limpia (`tests/bootstrap.php`).

## 1. Resultado de la suite

| Escenario | PHP | Versiones resueltas | Resultado |
|---|---|---|---|
| **7.4 (más altas)** | **8.4.24** | framework-bundle 7.4.24, ORM 3.8.0, DoctrineBundle 3.4.2, PHPUnit 11.5.58, Twig 3.31.1 | OK, 82 tests, 229 aserciones; 0 fallos, 0 incompletos, 0 riesgosos (3 ejecuciones) |
| **7.4 (más altas)** | 8.5.9 | las mismas | OK, 82 tests, 229 aserciones (3 ejecuciones) |
| **6.4 mínimos** (`--prefer-lowest --prefer-stable`) | **8.4.24** | framework-bundle 6.4.0, http-kernel 6.4.51, security-bundle 6.4.10, DoctrineBundle 2.9.0, ORM 2.18.0, DBAL 3.6.0, PHPUnit 10.5.62, twig-bridge 6.4.16, Twig 3.31.1 | OK, 82 tests, 229 aserciones (3 ejecuciones) |
| **6.4 mínimos** | 8.5.9 | las mismas | OK, 82 tests, 229 aserciones (3 ejecuciones) |
| 6.4 mínimos + ORM 2.15.x y 2.16.x | 8.5.9 | ORM 2.15.0 y 2.16.0 forzados con `--with` | OK, 82 tests, 229 aserciones (cada uno) |
| **Symfony 7.0.10** | 8.5.9 | 7.0.10 forzado con `--with` y `--no-security-blocking`, ORM 3.8.0, DoctrineBundle 2.19.4, Twig 3.31.1 | **Con twig-bridge 7.0.8: 7 fallos** (ver sección 3). Con twig-bridge 7.3.11: 82 tests, 229 aserciones, 11 deprecaciones y 19 tests "risky" (solo PHP 8.5, sección 3). Con twig-bridge 7.1.10 y 7.2.9 solo se corrieron los 8 tests de acceso desde localhost (pasan) |

- Los escenarios con PHP 8.4.24 son los de referencia (`/opt/homebrew/opt/php@8.4/bin/php`). El PHP por defecto de esta máquina es 8.5.9; primero se probó todo con 8.5.9 y después se repitieron 7.4 y 6.4 mínimos con 8.4.24.
- Tests por área: `AccessControlTest` 33, `ApiControllerTest` 18, `TranslationRepositoryTest` 11, `CommandsTest` 4, `TranslationNormalizerTest` 4, `TablesPrefixTest` 3, `RoutesTest` 3, `CataloguesDumperTest` 3, `KernelBootTest` 2 y `ProfilerTemplateTest` 1.
- **Los tests detectan regresiones:** se quitó temporalmente el `use IsGranted` de `SyncController` y fallaron los 6 tests de sus rutas sin permiso (el archivo se restauró con `git checkout`).
- **Deprecaciones de Symfony:** en 7.4 y en 6.4 mínimos, ninguna viene de `src/`. Se comprobó parcheando temporalmente `trigger_deprecation()` en `vendor/` (restaurado después): `Request::get()` y `Annotation\Route` ya no aparecen.
  - Las que aparecen son del kernel de pruebas, no del bundle: los `.xml` de rutas del profiler (`wdt.xml` y `profiler.xml`, deprecados en 7.3) y opciones de `framework` sin fijar.
  - Se dejan así porque los equivalentes `.php` no existen en 6.4.
  - Solo en 6.4 mínimos aparecen, además, deprecaciones de Twig 3.21+ dentro de `@WebProfiler/Collector/translation.html.twig`, también del vendor.

## 2. Correcciones hechas

| Corrección | Commit | Qué y por qué |
|---|---|---|
| `fix(config)` | `988abd5` | Al borrar `TranslationType` en la fase 1 quedó el `bind` `$activeLocales` sin uso y el contenedor no compilaba (ningún proyecto habría arrancado). Se quitó ese bind. |
| `fix(api)` | `5dc69c1` | `page`/`perPage` no numéricos: `InputBag::getInt()` los ignora en 6.4 y lanza `BadRequestException` en 7.x. Ahora se valida a mano: no enteros dan 400 en toda la serie. Corrige también el CHANGELOG, que decía "se ignoran". |
| `build(composer)` | `0c19642` | Faltaba `symfony/mime`: `GET download.php` (`BinaryFileResponse`) daba 500. Declarado. |
| `build(composer)` | *(pendiente de commit)* | Mínimos subidos tras `--prefer-lowest`: `doctrine/doctrine-bundle` `^2.9` (con 2.8.0, `#[MapEntity]` falla con `non-existent resolver "...EntityValueResolver"`), `symfony/twig-bridge` `^6.4.16|^7.0` nuevo (antes de 6.4.16 las plantillas no compilan con Twig 3.31) y `doctrine/orm` `^2.15` (2.14 no es instalable con ningún `doctrine-bridge` sin advisories). `CHANGELOG.md` actualizado con esto y con la nota de Symfony 7.0. |

Los tres primeros commits de la tabla son correcciones a cambios de la fase 1 (el primero) o dependencias que faltaban; el `composer.json` y el `CHANGELOG.md` modificados van juntos en el último.

## 3. Fallos solo por dependencias viejas

**No se parchearon.** Todos son de la pila Symfony 7.0.10 y se corrieron únicamente con PHP 8.5.9.

- **twig-bridge 7.0.x con Twig reciente (no depende de PHP):** 7 tests fallan con
  `An exception has been thrown during the compilation of a template ("EmptyNode cannot have children.") in "@ManuelTranslation/Default/_react.html.twig"` (también en `@ManuelTranslation/Sync/resolve_conflicts.html.twig`).
  - Es la misma causa que en 6.4.0–6.4.15, y está en el código de Symfony, no del bundle.
  - Con twig-bridge 7.1.x, 7.2.x o 7.3.x pasan.
  - Composer no puede elegir una Twig más antigua porque bloquea las versiones con advisories (Twig 3.31.1 es la primera sin ellos).
  - **Decisión tuya:** el constraint se queda en `^6.4.16|^7.0`. El CHANGELOG avisa de este caso.
- **Deprecaciones de PHP 8.5 en el vendor de Symfony 7.0** (11 en total, con twig-bridge 7.3.11):
  - `Using null as an array offset is deprecated, use an empty string instead` (5 veces): `vendor/symfony/config/Definition/Builder/ArrayNodeDefinition.php:331`, `vendor/symfony/dependency-injection/Compiler/ResolveBindingsPass.php:120` y `:260`.
  - `Method SplObjectStorage::contains() is deprecated since 8.5, use method SplObjectStorage::offsetExists() instead` (3 veces).
- **19 tests "risky"** con esa pila: `Test code or tested code did not remove its own exception handlers`. No aparecen en 6.4 ni en 7.4.
- **No se repitió la pila 7.0.10 con PHP 8.4.** No sé si las deprecaciones y los tests risky son solo de 8.5.

## 4. Bugs conocidos que destapó la suite

- **B11 (`GET /api` devuelve `{}` en lugar de `[]` sin resultados): no se reproduce.**
  - Sin paginar y con `page=1&perPage=2` y total 0 devuelve `[]`, con `X-Count: 0`.
  - `ApiControllerTest::testPaginaVaciaSinResultadosB11` queda como guarda: si algún día devuelve `{}`, se marca incompleto con el código B11.
- Ningún otro B3–B10 se tocó ni se destapó. Los tests no los ejercitan (p. ej. B5 de `DoctrineLoader` no se prueba).
- **Comportamiento a confirmar:** sin autenticar, el kernel de pruebas (sin entry point) responde 401. Los tests lo asumen. Un proyecto con login redirigiría.

## 5. Qué no se pudo probar y por qué

- **Symfony 7.1, 7.2 y 7.3 completos:** solo se probó 7.0.10 (con las salvedades de arriba) y 7.4.
- **Symfony 7.0 con dependencias mínimas puras:** `--prefer-lowest` resuelve 6.4; 7.0 hubo que forzarlo y con `--no-security-blocking`, porque 7.0.* tiene advisories.
- **ORM 2.14:** no es instalable con los `doctrine-bridge` sin advisories (conflicto `doctrine/orm <2.15`).
- **DoctrineBundle 3 con Symfony 6.4:** no se comprobó. Los escenarios usan DoctrineBundle 2.9 (6.4) y 3.4.2 (7.4).
- **Bases de datos distintas de SQLite** (MySQL, PostgreSQL): solo se usó SQLite en memoria.
- **El frontend React** (`assets/js`, JS compilado en `public/`): no se prueba; solo la API que consume.
- **Flujos de sincronización con conflictos:** `resolve-conflicts` se prueba solo con `items: []`. No se prueba la resolución real ni `Synchronizer::sync()` con diferencias.
- **`DumpFilesListener`** (solo `dev`), `use_database: false`, `DoctrineLoader` (D6/B5) y el warmup real con `cache:warmup`: no se cubren.
- **Barra de depuración del profiler:** solo se prueba el panel de traducciones.
- **Seguridad con login real:** la suite usa un firewall en memoria y `loginUser`. Un proyecto con `form_login` o entry point real no se cubre.

## 6. Dudas para ti

1. **Tests risky y deprecaciones en 7.0:** ¿repito la pila 7.0.10 con PHP 8.4 para separar lo que es de 8.5? Es una ejecución más.
2. **Deprecaciones del kernel de pruebas:** ¿las silencio fijando las opciones de `framework` que faltan (`property_info.with_constructor_extractor`, `profiler.collect_serializer_data`…)? Hoy no ensucian la salida, pero esas opciones no existen en todas las versiones y habría que condicionarlas por versión instalada.
3. **CI:** la matriz (PHP 8.1 con mínimos, 8.3/8.4 con 7.4) no está creada. ¿La añado como grupo aparte?
4. **Más cobertura:** ¿cubro la resolución de conflictos de sincronización y `DoctrineLoader` (B5) en una fase siguiente?

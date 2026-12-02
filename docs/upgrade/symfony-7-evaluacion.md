# Evaluación: manuel-translation-bundle para Symfony 6.4–7.4

Rama `7.0`, HEAD `92ca58d` (idéntico a `master`; 0 commits de diferencia). Solo lectura. Fecha: 2026-12-02.

**Método.** Se leyó todo `src/`, `config/`, `templates/`, `composer.json`, `README.md` y los JS del frontend que llaman a la API. Las firmas se contrastaron con `vendor` locales: Symfony **7.4.1** + ORM 3.5.8 + DoctrineBundle 2.18.1, y Symfony **6.4.42** + ORM 2.20 + DoctrineBundle 2.7.2 (proyectos `VideoAWSBack84_Live` y `VideoAWSSymf84_Live_V6`, solo lectura). No hay `vendor/` en el repo y no se ejecutó nada. Dos límites:

- El vendor 7.4 no trae form, translation, security ni validator. Esas firmas salen del vendor 6.4 y del conocimiento de 7.0 (marcadas *por verificar* cuando importa).
- Nada se probó en ejecución. Todo es lectura estática.

La evaluación anterior (hecha sobre código desactualizado) se guardó como `docs/upgrade/symfony-7-evaluacion-codigo-viejo.md` (copia con `cp -n`; ese nombre no existía todavía). Este archivo la reemplaza.

## 1. Resumen

- **Cambios obligatorios para que cargue en 7.x y siga funcionando en 6.4: 9 grupos** (secciones H1–H9 de la tabla). Los cambios recomendados son otros 5.
- **Riesgo global: medio-bajo.** Todos los cambios propuestos son válidos en 6.4 y en 7.4 sin ramas condicionales, salvo `Request::get()` (decisión D2) y Pagerfanta (D3), que son opcionales.
- **Lo más importante:**
  1. Si queda cualquier método que sobrescribe uno de Symfony sin tipo de retorno, en 7.x **falla con un error fatal de compilación** al construir el contenedor. El `resource: '../src/'` de `services.yaml` carga por reflexión todas las clases, incluidas las muertas (formularios). Por eso los formularios muertos hay que arreglarlos o borrarlos.
  2. `TranslationRepository.php:44-45` usa `orX()->add()`, que **no existe en ORM 3** (comprobado en el `Orx` del vendor 7.4). El filtro `search` de la API fallaría.
  3. **Seguridad hoy:** `SyncController` y `BatchOperationController` usan `#[IsGranted]` **sin el `use`**. El atributo apunta a una clase inexistente y no se aplica. Ver H5 y D1.
- **Diferencias importantes con la evaluación anterior:**
  - Ya resuelto en `master`: `IsGranted` de Sensio está reemplazado por el de Symfony en `ApiController` y `TranslationController`. `DumpFilesListener` ya es compatible con ORM 2 y 3 (usa `method_exists`). `ChangeTableNameListener` ya usa `AutoconfigureTag` (N6 queda cerrado). `TranslationValue.php~` ya no existe. `getAll()` ya no pasa 4 argumentos.
  - Nuevo en `master`: `frontendDomains` y `onlyFrontend`, `ParamsExtension`, `CacheRemovedEvent`, el `DoctrineLoader` con respaldo, y la ruta `manuel_translations_list_react`.
  - La evaluación anterior decía que `TranslationController` renderizaba `_row.html.twig`: ya no es así.
  - Nuevos hallazgos: `Orx::add`, la falta de `use IsGranted`, y el hecho de que la lógica de `DoctrineLoader` parece invertida (B10).
- **Ya correcto, sin cambios:** `DoctrineLoader::load()`, `Voter::supports/voteOnAttribute`, `AutoconfigureTag`/`When`/`AsController`, `ServiceEntityRepository`, `Events::loadClassMetadata`, atributos ORM (`ChangeTrackingPolicy`, `enumType`, `simple_array`), y el uso de `Psr\EventDispatcher` en `CacheRemover`. No hay `renderForm()`, `getDoctrine()`, `ContainerAwareCommand` ni `ParameterBag::get()` con arrays.

## 2. Hallazgos

Todos los cambios son válidos en 6.4 y 7.4 salvo que se indique lo contrario.

| # | Hallazgo | Archivo:línea | Cambio propuesto | ¿6.4–7.4? |
|---|---|---|---|---|
| H1 | `TranslationNormalizer` implementa `ContextAwareNormalizerInterface` / `ContextAwareDenormalizerInterface` (deprecadas en 6.1, **eliminadas en 7.0**) y no tiene `getSupportedTypes()`. | `src/Serializer/Normalizer/TranslationNormalizer.php:16-17,23,30,46,77,82` | Implementar `NormalizerInterface` y `DenormalizerInterface`; añadir `getSupportedTypes(?string $format): array { return [Translation::class => true]; }` (los `supports*` solo dependen del tipo/clase). Tipar: `normalize(): array`, `denormalize(): mixed`, `?string $format = null`. | **Sí.** `getSupportedTypes` existe desde 6.3. |
| H2 | Comandos con `protected static $defaultName`. | `src/Command/TranslationToDbCommand.php:27`, `TranslationToFileCommand.php:24` | Quitar la propiedad y usar `#[AsCommand(name: 'manuel:translation:sync', description: '…')]` y `#[AsCommand(name: 'manuel:translation:generate', description: '…', aliases: ['manuel:translation:update'])]`. Quitar `setDescription`/`setAliases` de `configure()`. | **Sí** (`AsCommand` desde 5.3, `aliases` desde 5.4). |
| H3 | Voter con `Symfony\Component\Security\Core\Security` (deprecado 6.2, **eliminado en 7.0**) e import inexistente `...\Voter\The`. | `src/Security/Voter/ManageTranslationsVoter.php:10,12,23` | `use Symfony\Bundle\SecurityBundle\Security;` (o `AuthorizationCheckerInterface`, ver D5). Borrar `use ...\The`. | **Sí** (desde 6.2). |
| H4 | `CataloguesDumper`: `warmUp($cacheDir)` sin tipos ni `$buildDir`, retorna `null`; `isOptional()` sin `: bool`. | `src/Translation/Dumper/CataloguesDumper.php:42,47` | `public function isOptional(): bool` y `public function warmUp(string $cacheDir, ?string $buildDir = null): array { $this->dump(); return []; }` | **Sí.** En 6.4 el padre solo tiene `@return`; en 7.0 sin `$buildDir`, y en 7.1+ con él. El parámetro opcional cubre ambos. |
| H5 | **`#[IsGranted('manage_translations')]` sin `use`** en dos controladores. El atributo resuelve a `…\Controller\IsGranted`, que no existe, así que no se aplica. | `src/Controller/SyncController.php:26`, `src/Controller/BatchOperationController.php:22` | Añadir `use Symfony\Component\Security\Http\Attribute\IsGranted;` (requiere `symfony/security-http`). **Cambia el comportamiento** (hoy esas rutas solo dependen del `access_control` del proyecto); ver D1. | **Sí** (desde 6.2). |
| H6 | Rutas: `Symfony\Component\Routing\Annotation\Route` (deprecado en 7.4, alias que se elimina en 8.0). Documentación con `type: annotation`. | `Controller/ApiController.php:23`, `TranslationController.php:22`, `SyncController.php:18`, `BatchOperationController.php:18`; `README.md:47` | `use Symfony\Component\Routing\Attribute\Route;` y `type: attribute` en el README. **Los proyectos que hoy tengan `type: annotation` deben cambiarlo al subir a 7.x** (en 6.4 ambos funcionan; `attribute` también). No hay anotaciones en docblock (`@Route`, `@ORM`, `@Assert`): todo son atributos. | **Sí** (`Attribute\Route` desde 6.4). |
| H7 | **14 métodos sin tipo de retorno nativo** que Symfony exige (ver lista abajo). Sin ellos, error fatal al escanear las clases en 7.x. | ver lista | Añadir los tipos de la lista. | **Sí.** Añadir un tipo nativo donde el padre solo tiene `@return` es válido en 6.4. |
| H8 | Formularios: tipos como string (`'text'`, `'choice'`, `'checkbox'`, `'collection'`, `'textarea'`), `'type' =>` en collection, `setDefaultOptions()`, import de `OptionsResolverInterface` (eliminado en 3.0), `data_class` que apunta a sí mismo. **Nadie los usa** (ver sección 5). | `Form/Type/TranslationFilterType.php:30,39,46,52`; `TranslationType.php:20,35-37,76`; `TranslationValueType.php:31-35` | Si se conservan: `TextType::class`, `ChoiceType::class`, `CheckboxType::class`, `CollectionType::class` + `'entry_type' => TextareaType::class`; `configureOptions(OptionsResolver $resolver): void`; corregir `data_class`. Si no, borrarlos (D4). Aun siendo código muerto, los `: void` de H7 son obligatorios mientras existan. | **Sí.** |
| H9 | Resolución de `Translation $translation` por `{id}`: la hace `EntityValueResolver`, que según la config de DoctrineBundle (`controller_resolver.auto_mapping`, cuyo valor por defecto cambia en DoctrineBundle 3) puede requerir `#[MapEntity]`. | `ApiController.php:88`, `BatchOperationController.php:30` | Añadir `#[MapEntity]` (`Symfony\Bridge\Doctrine\Attribute\MapEntity`) a ese parámetro. | **Sí** (existe en 6.4; verificado en vendor). |
| H10 | **`Orx::add()` no existe en ORM 3** (el `Orx` del vendor 7.4 solo tiene `getParts()`). El filtro `search` de `GET /api` daría error 500 en ORM 3. | `src/Entity/TranslationRepository.php:43-45` | `$query->expr()->orX('translation.code LIKE :search', 'translation.values LIKE :search')`. Mismo SQL. | **Sí** en ORM 2.14+ y 3. |
| H11 | Alias DQL `'ManuelTranslationBundle:Translation'` (eliminado en ORM 3 y en la práctica inválido hoy para entidades por atributos). Método sin llamadas. | `TranslationRepository.php:161` (`inactiveByDomainAndCodes`) | `->update(Translation::class, 't')`. | **Sí.** |
| H12 | `Request::get()` **deprecado en 7.4** (se elimina en 8.0). 7 llamadas. | `ApiController.php:52-58` | Opcional (D2). Si se cambia, **conservar `null` cuando falta el parámetro**: `$q->has('domains') ? $q->all('domains') : null`. `InputBag::get()` lanza `BadRequestException` con arrays y `all()` devuelve `[]` (no `null`), lo que rompería `null !== $domain`. Usar `getInt()` para `page`/`perPage`. | **Sí.** En 6.4 `->query->all()` existe desde 5.x. |
| H13 | Pagerfanta solo se usa aquí, y el frontend del propio bundle **no manda `page`/`perPage`** (`useTranslations.js:20` hace un `GET` simple), así que esa rama solo la usarían clientes externos. | `ApiController.php:17-18,58-62` | Ver D3. Sin dependencia: `new \Doctrine\ORM\Tools\Pagination\Paginator($query->getQuery(), false)` con `setFirstResult(($page-1)*$perPage)` y `setMaxResults($perPage)`. Produce el mismo JSON (el Serializer itera cualquier `Traversable`) y el mismo `X-Count` (total). Solo cambian los errores: Pagerfanta lanza excepción en página fuera de rango, el Paginator devuelve lista vacía. | **Sí** en ORM 2.14+ y 3. |
| H14 | Nulables implícitos (`string $x = null`, deprecado en PHP 8.4). | `TranslationNormalizer.php:30,46,77,82`; `TranslationRepository.php:199`; `Http/ResponseGenerator.php:34,45`; `Twig/.../TranslationExtensionRuntime.php:25,34` | Usar `?string`/`?array`/`?ConstraintViolationListInterface`. | **Sí** (válido en 8.1). |
| H15 | Tipos de retorno opcionales (el padre no tiene tipo nativo en 7.4): `Bundle::build()`, `getFunctions()` ×3. | `ManuelTranslationBundle.php:16`; `TranslationExtension.php:17`; `ParamsExtension.php:21` | Añadir `: void` / `: array`. | **Sí.** |
| H16 | `ModifyTranslationsProfileTemplatePass` depende del parámetro `data_collector.templates`. Existe en 6.4 y 7.4 y la forma `[id => [..., plantilla]]` coincide (`ProfilerPass.php`), pero hay que **probarlo en runtime**. | `DependencyInjection/Compiler/ModifyTranslationsProfileTemplatePass.php:26-36` | Sin cambio; cubrir con test del profiler. | Por verificar. |

### Lista H7: los 14 métodos

| # | Método | Archivo:línea | Tipo |
|---|---|---|---|
| 1 | `ManuelTranslationExtension::load()` | `DependencyInjection/ManuelTranslationExtension.php:26` | `: void` |
| 2 | `Configuration::getConfigTreeBuilder()` | `DependencyInjection/Configuration.php:21` | `: TreeBuilder` |
| 3 | `AddTranslatorLoadersPass::process()` | `Compiler/AddTranslatorLoadersPass.php:21` | `: void` |
| 4 | `AddTranslatorResourcesPass::process()` | `Compiler/AddTranslatorResourcesPass.php:20` | `: void` |
| 5 | `ModifyTranslationsProfileTemplatePass::process()` | `Compiler/ModifyTranslationsProfileTemplatePass.php:20` | `: void` |
| 6 | `ConfigureExtractorsPass::process()` | `Compiler/ConfigureExtractorsPass.php:11` | `: void` |
| 7 | `CataloguesDumper::isOptional()` | `Translation/Dumper/CataloguesDumper.php:42` | `: bool` |
| 8 | `CataloguesDumper::warmUp()` | `…/CataloguesDumper.php:47` | `(string $cacheDir, ?string $buildDir = null): array` |
| 9 | `TranslationFilterType::buildForm()` | `Form/Type/TranslationFilterType.php:27` | `: void` |
| 10 | `TranslationType::buildForm()` | `Form/Type/TranslationType.php:33` | `: void` |
| 11 | `TranslationType::configureOptions()` | `Form/Type/TranslationType.php:49` | `: void` |
| 12 | `TranslationValueType::buildForm()` | `Form/Type/TranslationValueType.php:24` | `: void` |
| 13 | `TranslationNormalizer::normalize()` | `Serializer/Normalizer/TranslationNormalizer.php:30` | `: array` |
| 14 | `TranslationNormalizer::denormalize()` | `…/TranslationNormalizer.php:46` | `: mixed` |

### Doctrine y `ChangeTableNameListener` (pregunta específica)

- **Registro del listener:** correcto en esta rama. `ChangeTableNameListener` usa `#[AutoconfigureTag(name: 'doctrine.event_listener', attributes: ['event' => Events::loadClassMetadata, 'method' => 'loadClassMetadata'])]` y se registra por el `resource` de `services.yaml`. DoctrineBundle 2.7.2 (6.4) y 2.18.1 (7.4) consumen ese tag. `LoadClassMetadataEventArgs` y `ClassMetadata::setPrimaryTable()` existen en ORM 3.5.8. **No requiere cambios.**
- **`tables_prefix`:** si no está configurado, o es falsy (`''`, `'0'`), `ManuelTranslationExtension` elimina el servicio y no hay prefijo. Solo un prefijo de puros guiones bajos (`'_'`) daría `_translation_bundle_translation`.
- **`DumpFilesListener`** (solo en `dev`): ya trata los dos tipos de evento (`getObject()` de ORM 3/2.14+ y `getEntity()` de ORM 2). Sin cambios.
- **`Translation`**: `#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]` sigue existiendo en ORM 3. Sin cambios.
- **Pendiente de probar:** ORM 2.14 como mínimo (`--prefer-lowest`), por `enumType` y los atributos.

## 3. composer.json

**Actual** (idéntico en todas las ramas revisadas):

```json
"require": {
  "php": ">=8.1",
  "symfony/framework-bundle": "^5.2|^6.0",
  "pagerfanta/pagerfanta": "^1.0.1|^2.0"
}
```

Sin `require-dev`, `license`, `type` ni `autoload-dev`. El `branch-alias` es `dev-master: 6.0-dev` (no refleja esta rama). `composer validate` pasa con la advertencia de licencia.

**Propuesto:**

```json
"type": "symfony-bundle",
"license": "proprietary",
"require": {
  "php": ">=8.1",
  "symfony/framework-bundle": "^6.4|^7.0",
  "symfony/config": "^6.4|^7.0",
  "symfony/console": "^6.4|^7.0",
  "symfony/dependency-injection": "^6.4|^7.0",
  "symfony/doctrine-bridge": "^6.4|^7.0",
  "symfony/event-dispatcher-contracts": "^3.0",
  "symfony/filesystem": "^6.4|^7.0",
  "symfony/http-foundation": "^6.4|^7.0",
  "symfony/http-kernel": "^6.4|^7.0",
  "symfony/property-access": "^6.4|^7.0",
  "symfony/routing": "^6.4|^7.0",
  "symfony/security-core": "^6.4|^7.0",
  "symfony/security-http": "^6.4|^7.0",
  "symfony/serializer": "^6.4|^7.0",
  "symfony/translation": "^6.4|^7.0",
  "symfony/translation-contracts": "^2.5|^3.0",
  "symfony/twig-bundle": "^6.4|^7.0",
  "symfony/validator": "^6.4|^7.0",
  "doctrine/orm": "^2.14|^3.0",
  "doctrine/doctrine-bundle": "^2.8|^3.0",
  "doctrine/persistence": "^3.0|^4.0",
  "psr/event-dispatcher": "^1.0",
  "psr/log": "^1.0|^2.0|^3.0",
  "twig/twig": "^3.0"
},
"suggest": { "symfony/web-profiler-bundle": "Para crear etiquetas desde el profiler" },
"require-dev": {
  "phpunit/phpunit": "^10.5|^11.0",
  "symfony/phpunit-bridge": "^6.4|^7.0",
  "symfony/browser-kit": "^6.4|^7.0",
  "symfony/yaml": "^6.4|^7.0",
  "symfony/web-profiler-bundle": "^6.4|^7.0",
  "symfony/security-bundle": "^6.4|^7.0"
}
```

Más `autoload-dev` para `tests/`. Añadir `symfony/security-bundle` a `require` solo si el voter usa `Symfony\Bundle\SecurityBundle\Security` (D5).

- **Pagerfanta:** `"^2.0"` si se mantiene (ver D3); quitarlo si se pasa al Paginator de Doctrine. `^1.0.1` ya no tiene sentido: no se ha comprobado que cargue en PHP 8.1+ y no existe ninguna rama de Symfony 6.4/7 que lo necesite.
- **`symfony/form`:** solo si se conservan los formularios (D4). Si se borran, no hace falta.
- **Declaradas hoy: 2. Usadas en el código y no declaradas: unas 20.** Entre ellas: `serializer`, `validator`, `security-http`, `doctrine/orm`, `doctrine-bundle`, `doctrine-bridge` (`UniqueEntity`, `MapEntity`), `twig`, `translation` (`LoaderInterface`, `MessageCatalogue`), `console`, `filesystem`, `property-access`, `psr/log`, `psr/event-dispatcher`. Hoy funciona solo porque los proyectos que lo usan ya las tienen.
- **Sin versión compatible con Symfony 7:** ninguna entre las que el código usa hoy. Sensio ya no se usa (reemplazado por `security-http`). Pagerfanta 2.x no depende de Symfony, pero conviene verificar su soporte en PHP 8.4/8.5.
- **PHP:** el código no usa nada de PHP 8.2+ (enums y `readonly` de propiedades son 8.1). Symfony 7 exige 8.2+ por sí mismo, así que `php >=8.1` es correcto para la serie 6.4–7.4.

## 4. Tests

**Estado actual:** no hay tests, `phpunit.xml(.dist)`, kernel de pruebas, CI (`.github`, `.gitlab-ci.yml`) ni LICENSE.

**Propuesta mínima** (nada creado):

1. `require-dev` y `autoload-dev` como arriba, más `phpunit.xml.dist`.
2. `tests/Kernel.php`: kernel mínimo con `FrameworkBundle`, `DoctrineBundle`, `SecurityBundle`, `TwigBundle`, `WebProfilerBundle` y `ManuelTranslationBundle`, con SQLite en memoria y `locales: [en, es]`.
3. **Tests de humo:**
   - El kernel arranca y `lint:container` pasa. Esto detecta la clase de error fatal de H7 y problemas de autowiring (p. ej. `TranslatableEntitiesProvider`, `?LoggerInterface`).
   - Los comandos `manuel:translation:sync`, `manuel:translation:generate` y el alias `manuel:translation:update` están registrados.
   - **Warmup:** llamar a `CataloguesDumper::warmUp($d)` y `warmUp($d, $d)`: devuelve `array` y crea `messages.{locale}.doctrine`.
   - **Normalizer:** serializar y deserializar un `Translation` (con `object_to_populate`) y comprobar `getSupportedTypes`.
   - **Repositorio:** `getAllQueryBuilder()` con `search`, `domains`, `inactive` y `frontendDomains` en SQLite. Cubre H10 y debe correr con ORM 2.14 y 3.
   - **Seguridad:** cada ruta devuelve 403 sin el permiso. Esto detecta H5.
   - **Rutas:** `debug:router` lista las 12 rutas `manuel_translation*` con `type: attribute`.
   - **Listener:** con `tables_prefix: app` la tabla se llama `app_translation_bundle_translation`; sin él, `translation_bundle_translation`.
   - **API:** `GET /api` sin parámetros (con y sin `page`/`perPage`), y `PUT /api/{id}` (H9).
   - **Profiler:** con `web-profiler-bundle`, la página de traducciones usa la plantilla del bundle (H16).
4. **Matriz CI:**
   - PHP 8.1 + `composer update --prefer-lowest --prefer-stable` (Symfony 6.4.0, ORM 2.14).
   - PHP 8.3/8.4 + `composer update` (Symfony 7.4, ORM 3).
   - Con `SYMFONY_DEPRECATIONS_HELPER` para ver deprecaciones (p. ej. `Request::get()`).
   - Limitación: `--prefer-lowest` solo es fiable si todos los constraints `symfony/*` de la sección 3 están declarados.

## 5. Inventario de lo que no se usa (solo listado)

| Elemento | Ruta | Por qué creo que no se usa | Certeza |
|---|---|---|---|
| `TranslationType`, `TranslationFilterType`, `TranslationValueType` | `src/Form/Type/` | Ningún controlador ni servicio los referencia; la UI es React. Rotos desde Symfony 3 (tipos como string, `setDefaultOptions`). | Alta dentro del bundle; baja si algún proyecto los extiende. |
| `Translation/_row.html.twig` | `templates/Translation/` | Su ruta `manuel_translation_show_item` ya no existe; referencia `manuel_translation_form` y `manuel_translation_log_list`, que tampoco existen. Solo lo incluye `Default/table_list`. | Alta |
| `Default/table_list.html.twig` | `templates/Default/` | Nadie lo incluye. | Alta |
| `Translation/form.html.twig`, `Default/translation_form.html.twig`, `form_errors.html.twig` | `templates/` | Plantillas de los formularios muertos; nadie las renderiza. | Alta |
| `translations_filter.html.twig` | `templates/` | Referencia la ruta inexistente `manuel_translation_remove_filters`; nadie la incluye. | Alta |
| `_pagination.html.twig` | `templates/` | Sin referencias. | Alta |
| `Log/list.html.twig` | `templates/Log/` | Sin controlador ni ruta de log. | Alta |
| `Sync/_translation_data.html.twig`, `Sync/table_conflicts.html.twig` | `templates/Sync/` | `table_conflicts` no lo incluye nadie; `_translation_data` usa la ruta inexistente `manuel_translation_resolve_conflict`. La resolución real la hace `conflicts.js`. | Alta |
| Ruta `manuel_translation_change_status` | `BatchOperationController.php:25-37` | Solo la enlaza el `_row.html.twig` muerto, y además no guarda cambios (B2). | Media (un cliente externo podría llamarla). |
| `BatchOperationController` | `src/Controller/` | Se reduce a la ruta anterior. | Media |
| `ConfigureExtractorsPass` | `DependencyInjection/Compiler/` | No se registra y apunta a clases `Translation\Extractor\*` inexistentes. | Alta |
| `AddTranslatorLoadersPass` | `DependencyInjection/Compiler/` | Sí se registra, pero busca el servicio `manuel_translation.translation_loader`, que no existe: no hace nada. | Alta |
| `TranslatableEntitiesProvider` | `Doctrine/Translatable/` | Sin usos; su argumento `array $entities` no se puede autowirear. | Alta |
| `Synchronizer::STATUS_SUCCESS/ERROR/CONFLICT` | `Synchronization/Synchronizer.php:25-27` | Sin usos. | Media |
| Métodos `codeExists`, `getOneArrayByCodeAndDomain`, `inactiveByDomainAndCodes` | `Entity/TranslationRepository.php` | Sin llamadas en el bundle (el último, además, tiene el alias roto, H11). | Media (API pública para proyectos). |
| Ruta `manuel_translations_list_react` | `TranslationController.php:46` | Solo se usa vía `render(controller(...))` en `index.html.twig`, no por nombre de ruta. | Baja (puede ser deliberado). |
| Imports sin uso o inexistentes | `ManuelTranslationBundle.php:7` (`LoggingTranslatorPass`); `BatchOperationController.php:13,15,19` (`EntityManagerInterface`, `TranslationManager` inexistente, `TranslatorInterface`); `ApiController.php:13,29` (`Exception`, `dump`); `TranslationNormalizer.php:18` (`dump`); `TranslationController.php:13` (`Translation`); `Configuration.php:7`, `AddTranslatorLoadersPass.php:17`, `ModifyTranslationsProfileTemplatePass.php:16` (`dd`); `ManuelTranslationExtension.php:10` (`DirectoryResource`) y la línea comentada `:37`; `TranslationRepository.php:10` (`Doctrine\ORM\QueryBuilder`); `TranslationType.php:20` (`OptionsResolverInterface`); `ManageTranslationsVoter.php:10` (`Voter\The`) | No se usan, o apuntan a clases/funciones que no existen. Los `use function dd/dump` no fallan, pero dependen de `var-dumper`. | Alta |
| `doc/index.rst`, `doc/*.png` | `doc/` | Documentación aparte del `README`. No la revisé en detalle. | No evaluado |

## 6. Bugs de hoy que no tienen que ver con Symfony 7 (solo listar)

- **B1. Seguridad:** `#[IsGranted]` sin `use` en `SyncController:26` y `BatchOperationController:22` (H5). Hoy esas rutas (`/generate-file`, `/sync`, `/resolve-conflicts/`, `/batch-process/change-status`) dependen solo del `access_control` del proyecto.
- **B2.** `BatchOperationController::changeStatus` (`:34`) cambia `active` pero no hace `persist()` ni `flush()`; con `DEFERRED_EXPLICIT` el cambio no se guarda.
- **B3.** `SyncController.php:71`: `(bool)$requestData['finished'] ?? false` tiene mal la precedencia y lanza aviso si falta la clave.
- **B4.** `ManageTranslationsVoter.php:51`: `getCurrentRequest()->getClientIp()` falla con `null` en CLI o mensajería. Además, por diseño (README) concede acceso sin autenticar desde `127.0.0.1`/`::1`.
- **B5.** `DoctrineLoader.php:43-44` parece **invertido**: si el marcador `__translations_loaded_from_backup` **no** existe, carga desde el *backup* y lo crea; las siguientes cargas (otro locale, en la misma pasada) leen de la base de datos. Resultado posible: el primer locale sale del backup y el resto de la BD. El nombre `isLoadedFromBackup` sugiere lo contrario. **Confirmar con el autor** antes de tocar.
- **B6.** `Translation.php`: `private string|null $hash;` sin valor por defecto. `getHash()` lanza `Error` si se llama antes de `setHash()` (nuevas entidades sin persistir). `id`, `code` y `values` sí tienen valor por defecto.
- **B7.** `ApiController::getMissing` (`:109-113`): si el JSON es inválido, `$search` es `null` y `array_udiff` lanza `TypeError`. Además compara arrays con `<=>`, que depende del orden de claves.
- **B8.** `TranslationRepository::getAllQueryBuilder` (`:56-66`): si `frontendDomains` es un iterable vacío, `orX()` queda sin condiciones.
- **B9.** `TranslationRepository.php:42`: con `search=""`, `null !== ''` filtra por `LIKE '%%'` (no es un error, pero se aplica el filtro).
- **B10.** Inconsistencia entre `getAllEntities` y `getAll`: el primero no pasa `frontendDomains`/`inactive` (solo es un hallazgo de revisión, sin impacto conocido).

## 7. Orden sugerido de cambios (un commit por grupo)

1. **Limpieza sin comportamiento:** imports inexistentes o sin uso (lista de la sección 5), `use Voter\The`, línea comentada en la extension.
2. **Tipos de retorno** (H7 + H15) y nulables explícitos (H14), incluyendo `CataloguesDumper` (H4). Es lo que evita el error fatal en 7.x.
3. **Comandos:** `#[AsCommand]` (H2).
4. **Seguridad:** voter (H3). El `use IsGranted` de H5 va en un commit **separado** (cambia comportamiento; D1).
5. **Routing:** `Attribute\Route` (H6) y `README` con `type: attribute`.
6. **Serializer:** `TranslationNormalizer` (H1).
7. **Doctrine:** `orX()` (H10), alias DQL (H11), `#[MapEntity]` (H9).
8. **Formularios muertos:** corregir o borrar (H8; D4).
9. **`Request::get()`** (H12) y **Pagerfanta** (H13): cada uno en su commit, solo si se aprueban (D2, D3).
10. **composer.json** (sección 3).
11. **Tests y CI** (sección 4).
12. **Bugs de hoy** (sección 6), cada uno en su propio commit y aparte de la migración.
13. **Inventario de código muerto:** borrado, solo con tu autorización (D4).

## 8. Dudas y decisiones antes de cambiar código

- **D1. `use IsGranted` (H5/B1).** Añadirlo es lo correcto, pero **activa por primera vez** una comprobación que hoy no existe en 4 rutas. Si algún proyecto accede a ellas sin el permiso (sin `access_control`), dejará de funcionar. ¿Lo aplico, y lo anuncio como cambio de comportamiento?
- **D2. `Request::get()` (H12).** Funciona sin cambios en 6.4–7.4 (7.4 solo avisa; se rompe en 8.0). ¿Lo cambio ahora (con la regla de conservar `null`) o lo dejo?
- **D3. Pagerfanta (H13).** Opciones: mantener `^2.0` tal cual, o pasar al `Paginator` de Doctrine (mismo JSON y `X-Count`; solo cambia el caso de página fuera de rango). La UI del bundle no usa esa rama. ¿Algún proyecto o integración llama a la API con `page`/`perPage`?
- **D4. Código muerto.** Los formularios y las plantillas de la sección 5 dejaron de funcionar hace años. ¿Los borro, o solo corrijo lo mínimo (H8) para que compilen? Borrar no cambia nada de lo visible, pero algún proyecto podría extenderlos.
- **D5. Voter.** `SecurityBundle\Security` (lo pedido antes) o `AuthorizationCheckerInterface`, que evita depender de SecurityBundle. Ambos valen en 6.4–7.4; recomiendo la segunda.
- **D6. `DoctrineLoader` (B5).** ¿La lógica del marcador es intencional? Si es un bug, corregirlo cambia de dónde salen las traducciones tras limpiar la caché.
- **D7. Dependencias.** ¿Aceptas declarar las ~20 dependencias de la sección 3 como `require` (más estricto, pero honesto) o prefieres una lista más corta?
- **D8. Versionado.** ¿`branch-alias` `dev-7.0 => 7.0-dev` y tags `7.0.x`, o `6.4.x`/`7.x`? Hoy dice `dev-master: 6.0-dev`.
- **D9. `normalize`/`getSupportedTypes`.** Propongo `true` (el resultado de `supports*` depende solo del tipo). ¿Algún motivo para `false` (sin caché)?
- **D10. Los proyectos con `type: annotation`** en su `routes.yaml` deberán cambiarlo a `attribute` al pasar a Symfony 7. ¿Lo comunico en el README/CHANGELOG?

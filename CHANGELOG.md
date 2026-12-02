# Changelog

## 7.0.0

### Requisitos

- Symfony `^6.4 | ^7.0` (6.4 a 7.4) y PHP `>=8.1`.
- Doctrine ORM `^2.15 | ^3.0` y DoctrineBundle `^2.9 | ^3.0` (`#[MapEntity]` exige DoctrineBundle 2.9).
- `symfony/twig-bridge` `^6.4.16 | ^7.0` y `symfony/mime`.
- Todas las dependencias que usa el código están declaradas en `composer.json`, incluido `symfony/security-bundle`.
- Pagerfanta ya no es dependencia.
- **Symfony 7.0:** `twig-bridge` 7.0.x no compila las plantillas con versiones recientes de Twig (probado con Twig 3.31). En ese caso hay que usar una versión de Twig compatible o actualizar a Symfony 7.1+.
- Probado: 6.4 (dependencias mínimas) y 7.4 completos, con PHP 8.4.24. Symfony 7.0.10 solo se probó con `twig-bridge` 7.1+ (PHP 8.5).

### Qué debes cambiar en tu proyecto

- **`config/routes.yaml`:** cambia `type: annotation` por `type: attribute`. El tipo `annotation` no existe en Symfony 7; `attribute` también funciona en 6.4.
- **Servicios del bundle declarados a mano:** el voter `ManageTranslationsVoter` ahora recibe `AuthorizationCheckerInterface` (antes `Security`) y se autowirea por tipo.

### Cambios de comportamiento

- **`#[IsGranted('manage_translations')]` ahora se aplica en `SyncController`.** Antes el atributo estaba sin su `use` y no se aplicaba. Las rutas `/generate-file`, `/sync` y `/resolve-conflicts/` exigen ahora el permiso `manage_translations`, igual que el resto del bundle (el acceso desde localhost sigue permitido).
- **Paginación de `GET /api` sin Pagerfanta.** Mismo JSON y mismo `X-Count`. Cambios:
  - Una página fuera de rango devuelve una lista vacía (antes lanzaba una excepción).
  - `page` o `perPage` menores a 1 devuelven 400.
  - `page` o `perPage` que no sean enteros devuelven 400 (antes lanzaba una excepción).
- `GET /api` lee los parámetros solo del query string (`Request::get()` está deprecado en 7.4).

### Eliminado

- Form types `TranslationType`, `TranslationFilterType` y `TranslationValueType`.
- `BatchOperationController` y su ruta `manuel_translation_change_status`.
- `ConfigureExtractorsPass` y `Doctrine\Translatable\TranslatableEntitiesProvider`.
- Constantes `Synchronizer::STATUS_SUCCESS`, `STATUS_ERROR` y `STATUS_CONFLICT`.
- Métodos del repositorio `codeExists()`, `getOneArrayByCodeAndDomain()` e `inactiveByDomainAndCodes()`.
- Plantillas: `Translation/form`, `Translation/_row`, `Default/translation_form`, `Default/table_list`, `form_errors`, `translations_filter`, `_pagination`, `Log/list`, `Sync/_translation_data` y `Sync/table_conflicts`.
- Carpeta `doc/` (documentación antigua).

### Interno

- Tipos de retorno nativos y nulables explícitos en todo el código (`CataloguesDumper::warmUp()` acepta `?string $buildDir` y devuelve `array`).
- Comandos con `#[AsCommand]` (mismos nombres, descripciones y alias).
- `TranslationNormalizer` implementa `NormalizerInterface`/`DenormalizerInterface` con `getSupportedTypes()`.
- `Routing\Attribute\Route` en lugar de `Annotation\Route`; `#[MapEntity]` en `ApiController::update`.
- Filtro de búsqueda con `orX()` con argumentos (compatible con ORM 3).

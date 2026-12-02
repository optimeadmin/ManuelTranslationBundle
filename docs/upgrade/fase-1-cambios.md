# Fase 1: cambios para Symfony 6.4–7.4

Rama `7.0`. Base: `92ca58d`. Resultado: 45 archivos cambiados (+453 / −881) en 11 commits más el grupo 12 (CHANGELOG), pendiente de commit. Los códigos H*, B* y D* son los de `symfony-7-evaluacion.md`.

## 1. Cambios por grupo

| # | Commit | Archivos |
|---|---|---|
| 1 | `0120dcf` Borrado de los elementos sin uso parael upgrade a 6.4-7.4 | **Borrados:** `doc/` (4 archivos), `src/Form/Type/` (3), `BatchOperationController`, `ConfigureExtractorsPass`, `Doctrine/Translatable/TranslatableEntitiesProvider`, 10 plantillas (`Translation/form`, `Translation/_row`, `Default/translation_form`, `Default/table_list`, `form_errors`, `translations_filter`, `_pagination`, `Log/list`, `Sync/_translation_data`, `Sync/table_conflicts`). **Editados:** `TranslationRepository` (3 métodos), `Synchronizer` (constantes `STATUS_*`), e imports muertos en `ApiController`, `TranslationController`, `TranslationNormalizer`, `ManuelTranslationBundle`, `Configuration`, `ManuelTranslationExtension`, `AddTranslatorLoadersPass`, `ModifyTranslationsProfileTemplatePass`, `ManageTranslationsVoter`. |
| 2 | `09e4b1f` refactor: tipos de retorno nativos y nulables explícitos | `ManuelTranslationExtension`, `Configuration`, 3 compiler passes, `ManuelTranslationBundle`, `CataloguesDumper`, `TranslationNormalizer`, `TranslationExtension`, `ParamsExtension`, `TranslationExtensionRuntime`, `ResponseGenerator`, `TranslationRepository`. |
| 3 | `2b39314` refactor(command): usa #[AsCommand] | `TranslationToDbCommand`, `TranslationToFileCommand`. |
| 4 | `8ba0e93` refactor(security): el voter usa AuthorizationCheckerInterface | `ManageTranslationsVoter`. |
| 5 | `85236ab` fix(security): aplica #[IsGranted] en SyncController | `SyncController` (un `use`). |
| 6 | `a087ae6` refactor(routing): usa Attribute\Route y type: attribute | `ApiController`, `TranslationController`, `SyncController`, `README.md`. |
| 7 | `f09a3d7` refactor(serializer): normalizer con getSupportedTypes() | `TranslationNormalizer`. |
| 8 | `85a49df` fix(doctrine): orX() compatible con ORM 3 y #[MapEntity] | `TranslationRepository`, `ApiController`. |
| 9 | `4cd6928` refactor(api): reemplaza Request::get() por query | `ApiController`. |
| 10 | `96e46f0` refactor(api): paginación con Paginator de Doctrine, sin Pagerfanta | `ApiController`. |
| 11 | `e6db357` build(composer): constraints Symfony ^6.4\|^7.0 y dependencias declaradas | `composer.json`, `.gitignore`. |
| 12 | *(sin commit)* | `CHANGELOG.md` (nuevo) y este reporte. |

Mensaje propuesto para el grupo 12:

```
docs: añade CHANGELOG.md con los cambios de la 7.0.0

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>
```

Notas:

- El commit del grupo 1 tiene una errata en el título ("parael") y además incluyó `docs/upgrade/revision-d4.md`, que ya estaba en el árbol de trabajo.
- Los cambios con efecto visible para los proyectos están en el CHANGELOG: `IsGranted` en `SyncController` (grupo 5), la paginación (grupo 10), `type: attribute` (grupo 6) y lo eliminado (grupo 1).

## 2. Lo que NO apliqué

- **Bugs B3–B10:** no se tocó ninguno, como pediste. Siguen igual `SyncController::resolveConflicts` (`(bool)$x ?? false`), el voter con `getCurrentRequest()` nulo en CLI, `$hash` sin valor por defecto, `getMissing` con JSON inválido y el resto de la sección 6 de la evaluación.
- **`DoctrineLoader` (D6/B5), `ChangeTableNameListener` y `DumpFilesListener`:** sin tocar.
- **Conservados por decisión tuya:** `AddTranslatorLoadersPass` (sigue siendo un no-op: busca el servicio `manuel_translation.translation_loader`, que no existe; solo se le añadió `: void` y se quitó `use function dd`) y la ruta `manuel_translations_list_react`.
- **H16 (`ModifyTranslationsProfileTemplatePass`):** solo recibió el tipo de retorno; su lógica sobre `data_collector.templates` se probará en runtime.
- **`ManuelTranslationBundle::build()` y `getFunctions()`:** reciben tipo de retorno (H15), que son opcionales y válidos, pero no obligatorios.
- **Renombrar `$object` a `$data` en `normalize()`:** no lo hice. PHP lo permite y Symfony no llama al método con argumentos con nombre.
- **Corrección a la evaluación:** en 7.4.1, `ExtensionInterface::load` y `CompilerPassInterface::process` **no** tienen `: void` nativo, solo `@return void`; la evaluación decía que eran obligatorios. Los `: void` aplicados son válidos en 6.4 y 7.4, pero no eran obligatorios. Los obligatorios eran `isOptional`, `warmUp`, `getConfigTreeBuilder` y `normalize`/`denormalize`.
- **Lo añadido que no estaba aprobado (quitable):** en el grupo 10, `ApiController::index` lanza `BadRequestHttpException` (400) si `page` o `perPage` son menores a 1. Sin esa guarda un `page` negativo llegaría a SQL como offset negativo.

## 3. Enlaces a `doc/`

**No encontré ninguno.** Busqué `doc/`, `index.rst` y los nombres de las 3 imágenes en `README.md`, `src/`, `config/`, `templates/`, `assets/` y `public/`. Las únicas coincidencias eran URLs `symfony.com/doc/current/...` en comentarios de `Configuration` y `ManuelTranslationExtension`, que no se tocaron. No hubo que corregir ningún enlace. `docs/` (con s) no se tocó.

## 4. Lo que solo se puede verificar con tests (fase 2)

No ejecuté nada en un kernel de Symfony; todo se comprobó leyendo código y firmas contra los `vendor` locales de Symfony 7.4.1 y 6.4.42 y con `php -l`.

- **Arranque y contenedor:** el kernel arranca y `lint:container` pasa en 6.4 y en 7.4, sin error fatal de firma al escanear las clases de `src/` (grupo 2). Que `--prefer-lowest` resuelva con los mínimos de `composer.json` (grupo 11).
- **Comandos:** `list` muestra `manuel:translation:sync` y `manuel:translation:generate`, y el alias `manuel:translation:update` ejecuta el segundo (grupo 3).
- **Seguridad:** el voter con `AuthorizationCheckerInterface` (sin referencia circular, el mismo resultado que antes, incluido el acceso local). `/generate-file`, `/sync` y `/resolve-conflicts/` responden 403 sin permiso y 200 con él (grupos 4 y 5).
- **Rutas:** `debug:router` lista las 12 rutas `manuel_translation*` con `type: attribute` en 6.4 y 7.4 (grupo 6).
- **Serializer:** serializar y deserializar un `Translation` (con `object_to_populate`) con el serializer real, en 6.4 y 7.4 (grupo 7).
- **Doctrine:** el filtro `search` en ORM 2.14 y 3; `PUT /api/{id}` con `#[MapEntity]`, incluido el 404 si no existe; `tables_prefix` con y sin valor (grupo 8).
- **API:** `GET /api` con cada combinación de parámetros: sin ninguno, `search`, `domains` como string y como array, `frontendDomains`, `inactive=false`/`1`, y `page`+`perPage` (grupos 9 y 10).
- **Paginación:** mismo JSON y `X-Count` que con Pagerfanta, página fuera de rango (lista vacía), `page`/`perPage` negativos (400) y no numéricos (lista completa). El caso de total 0 devuelve `{}` en lugar de `[]` (igual que antes).
- **Cache warmer:** `CataloguesDumper::warmUp($dir)` y `warmUp($dir, $dir)` devuelven `array` y crean los archivos `messages.{locale}.doctrine` (grupo 2).
- **Profiler:** `ModifyTranslationsProfileTemplatePass` sustituye la plantilla del colector de traducciones en 6.4 y 7.4.
- **Plantillas:** que las que quedan (`base`, `header`, `flash`, `Default/*`, `Sync/resolve_conflicts`, `DataCollector/translations`) renderizan sin referencias rotas tras el borrado del grupo 1.

## 5. Dudas para ti

1. **Guarda 400 en la paginación** (sección 2): ¿la dejo o la quito? Cambia un 500 por un 400, pero no estaba en la lista aprobada.
2. **Mínimos de dependencias:** puse `doctrine-bundle ^2.8|^3.0`, `persistence ^2.5|^3.0|^4.0`, `psr/log ^1.1|...` sin poder resolverlos. Si `--prefer-lowest` falla en la fase 2, habrá que subir algún mínimo. ¿Te parece bien ajustarlo ahí?
3. **`symfony/asset` y `symfony/twig-bundle` en `require`:** los añadí porque las plantillas usan `asset()` y Twig. Si prefieres no imponerlos, pasarían a `suggest`.
4. **DoctrineBundle 3:** el tag `doctrine.event_listener` de `ChangeTableNameListener` y `DumpFilesListener` lo comprobé en DoctrineBundle 2.7 y 2.18. No pude comprobarlo en la 3.x (no hay ninguna instalada localmente). Se verá en la fase 2.
5. **Versionado:** `branch-alias` `dev-master: 7.0-dev` sigue el literal de D8, aunque el código está en la rama `7.0`. ¿Quieres revisarlo antes de etiquetar `7.0.0`?
6. **`docs/upgrade/` versionada:** `symfony-7-evaluacion.md` y `revision-d4.md` están en el repo, y la primera todavía dice que los `: void` de `load()`/`process()` eran obligatorios (ver sección 2). La copia `symfony-7-evaluacion-codigo-viejo.md` que hice al inicio ya no existe en el árbol de trabajo. ¿Actualizo la evaluación o la dejo como histórico?
7. **Bugs B3–B10:** ¿los trato en una fase aparte, en este orden o priorizas alguno? B5 (`DoctrineLoader`) sigue pendiente de confirmar con el autor.

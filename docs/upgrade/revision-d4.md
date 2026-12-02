# Revisión D4 / N6: `ChangeTableNameListener`

Solo lectura. Se hizo `git fetch --all` y se consultó con `git log/show/diff/branch`. Fecha: 2026-12-02.

## Conclusión corta

**N6 describe bien el archivo de la rama `7.0`, pero la rama estaba desactualizada.** La versión del autor existe en el repo, en `master`, `origin/6.0` y `origin/develop` (commit `2cf2cea`, 2022-10-11). La rama `7.0` se creó antes de ese commit y nunca lo recibió.

No fue un error de lectura mío. Sí fue un error de alcance: evalué una rama que no tiene los últimos 3 años de cambios. Ver "Impacto" abajo.

## 1. Contenido real en `7.0` (HEAD)

`src/Doctrine/Listener/ChangeTableNameListener.php`:

```php
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;      // línea 11

class ChangeTableNameListener
{
    public function __construct(private string $tablePrefix)          // línea 18
    {
        $this->tablePrefix = rtrim($tablePrefix, '_') . '_';          // línea 20
    }

    #[AsEventListener(Events::loadClassMetadata)]                     // línea 23
    public function loadClassMetadata(LoadClassMetadataEventArgs $eventArgs): void
```

Es lo que afirmé en N6. No tiene `AutoconfigureTag`.

## 2. Comparación entre ramas

| Rama | Último commit que toca el archivo | Atributo |
|---|---|---|
| `7.0` / `origin/7.0` | `1d52d45` 2022-05-29 "Moviendo archivos a src" | `#[AsEventListener]` |
| `upstream/master` | `1d52d45` 2022-05-29 | `#[AsEventListener]` |
| `master` / `origin/master` | `2cf2cea` 2022-10-11 "Update ChangeTableNameListener.php" (antes `139d0e1`, mismo día) | **`#[AutoconfigureTag(name: 'doctrine.event_listener', attributes: ['event' => Events::loadClassMetadata, 'method' => 'loadClassMetadata'])]`** |
| `origin/6.0` | `2cf2cea` | `#[AutoconfigureTag(...)]` |
| `origin/develop` | `2cf2cea` | `#[AutoconfigureTag(...)]` |

- No existe rama local `6.0`; se usó `origin/6.0`.
- La versión de `master` es idéntica a la que pegó el autor. El constructor es el mismo en todas las ramas.
- `git log -S"AutoconfigureTag"` encuentra `2cf2cea` como el commit que lo introdujo.
- **`7.0` no contiene `2cf2cea`** (`merge-base --is-ancestor` falla). Su HEAD (`23bbce9`, 2022-06-09) es el punto de bifurcación con `master`. `7.0` tiene 0 commits propios y le faltan **43 commits** de `master` (hasta 2025-08-27).

## 3. ¿Error de lectura o versión ausente?

- Lo que leí en `7.0` es lo que hay en `7.0`. La afirmación de N6 era correcta para esa rama.
- La versión del autor **sí está en el repo**, solo no en `7.0`. Mi conclusión "`tables_prefix` probablemente no funciona" se aplica **solo a la rama `7.0` actual**, no a `master`/`6.0`, donde funciona.
- Debí haber comparado con `master` antes de proponer N6. El reporte `symfony-7-evaluacion.md` no lo hizo. No lo he modificado, según las reglas de esta corrida.

## 4. ¿Se registra como listener de Doctrine?

**Con el código de `7.0`: no, en ningún Symfony.**
`#[AsEventListener]` es del EventDispatcher de Symfony. Registra un listener en el dispatcher del kernel para un evento llamado `loadClassMetadata`, que Doctrine nunca despacha por ahí. Doctrine tiene su propio `EventManager`, que solo ve los servicios con el tag `doctrine.event_listener`. `config/services.yaml` tampoco añade ese tag.

**Con el código de `master`: sí, en 6.4 y 7.4.**
- El servicio se registra por el bloque `resource: '../src/'` de `config/services.yaml` (con `autoconfigure: true`; solo se excluyen `DependencyInjection/` y `Entity/`). Eso procesa el atributo `AutoconfigureTag` y le añade el tag `doctrine.event_listener` con `event` y `method`.
- DoctrineBundle consume ese tag y lo registra en el `EventManager`. Comprobado en los `vendor` locales: DoctrineBundle **2.7.2** (con Symfony 6.4.42) y **2.18.1** (con Symfony 7.4.1) procesan `doctrine.event_listener`. El 2.7.2 tiene la línea `addTag('doctrine.event_listener', ...)` en `DoctrineExtension.php:709`.
- En ORM 3.5.8 (vendor 7.4) `Doctrine\ORM\Event\LoadClassMetadataEventArgs` existe, así que el listener y su firma siguen siendo válidos. `Events::loadClassMetadata` también.
- `AutoconfigureTag` con `attributes:` es de Symfony ≥ 5.3; no hay nada que cambiar para 6.4–7.4.

## 5. `tables_prefix` ausente o vacío

Comprobado en `Configuration.php` y `ManuelTranslationExtension.php` de `master` (y de `7.0`):

- **`Configuration`**: `scalarNode('tables_prefix')` no tiene valor por defecto.
- **`ManuelTranslationExtension::load()`**:
  ```php
  if (isset($config['tables_prefix']) && $config['tables_prefix']) {
      $container->findDefinition(ChangeTableNameListener::class)->setArgument(0, $config['tables_prefix']);
  } else {
      $container->removeDefinition(ChangeTableNameListener::class);
  }
  ```
- Si **no está configurado, es `''` o `'0'`** (falsy): el servicio **se elimina** del contenedor, junto con su tag. El listener no existe y la tabla queda como `translation_bundle_translation`. Es lo correcto.
- Si **sí tiene valor**: se pasa como argumento 0. Si el servicio no se eliminara, fallaría el autowiring, porque `string $tablePrefix` no tiene valor por defecto ni `bind`, pero la rama `else` lo evita.
- **`_nombre`**: no ocurre con valores vacíos. Solo ocurriría con un prefijo compuesto solo de guiones bajos (`'_'` o `'__'`): `rtrim($prefix, '_')` da `''` y luego se añade `'_'`, así que la tabla sería `_translation_bundle_translation`. Es un caso borde; no requiere cambio.
- Con prefijo normal (`app`, `app_`) la tabla queda `app_translation_bundle_translation`.
- Detalle menor, sin impacto aquí: `setPrimaryTable(['name' => ...])` reemplaza todo el array de la tabla (esquema, índices). La entidad `Translation` solo declara el nombre, así que no se pierde nada.

## ¿Hace falta algún cambio para 6.4–7.4?

- **En el archivo: ninguno**, siempre que se use la versión de `master`. No hay que cambiar de `AutoconfigureTag` a `AsDoctrineListener`, porque ambos funcionan. `AsDoctrineListener` sería equivalente si se prefiere, pero no es necesario.
- **En la rama `7.0`: sí hace falta traer `master`.** Con el código actual de `7.0`, `tables_prefix` no se aplica.
- Corrección sobre mis hallazgos anteriores: **N6 pasa de "bug" a "no aplica" una vez se actualice `7.0` con `master`**, y la decisión D4 deja de ser una duda sobre `tables_prefix`.

## Impacto en la evaluación anterior (importante)

`7.0` está 43 commits atrás y `master` toca 31 archivos que afectan a la evaluación (`git diff 7.0 master`):

- Cambian `ApiController`, `TranslationController`, `Synchronizer`, `DoctrineLoader`, `TranslationRepository`, `Translation`, `DumpFilesListener`, `CacheRemover`, `TranslationNormalizer`, `SyncController`, `Configuration`, `ManuelTranslationExtension` y varias plantillas.
- Aparecen archivos nuevos: `src/Event/CacheRemovedEvent.php`, `src/Twig/Extension/ParamsExtension.php`, `templates/Default/_react.html.twig`.
- `TranslationValue.php~` ya está borrado en `master`.
- Por ejemplo, `master` sigue sin cubrir lo de Symfony 7 (el normalizer sigue con `ContextAware*`, `CataloguesDumper` sin tipos, el voter con el `Security` viejo, el comando con `$defaultName`), así que **la mayor parte de la evaluación sigue válida**. Pero los números de línea, N7 (`Request::get()`), N8, N9, N14 y N16 (bugs latentes) hay que revalidarlos contra `master`. Por ejemplo, ya cambió `DoctrineLoader`, `TranslationRepository` y `Synchronizer`, que no se pudieron revisar completos sobre esa base.
- `composer.json` de `master` es igual al de `7.0`.

**Recomendación:** antes de cambiar código, actualizar `7.0` con `master` (merge o rebase) y repetir la evaluación sobre esa base. Es una decisión tuya, porque implica un merge en una rama.

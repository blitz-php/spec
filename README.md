# BlitzPHP Spec

Package officiel de tests unitaires et fonctionnels pour l'écosystème **BlitzPHP**, propulsé par **Kahlan** (`^6.1`) et **Mockery** (`^1.6`).

## Fonctionnalités

- **Socle BDD léger** : Kahlan 6.1 avec configuration simplifiée (`app/Config/spec.php` publiable via `php klinge config:publish spec`, ou échappatoire `kahlan-config.php` / `spec-config.php`, ou défauts intégrés).
- **Data Providers fluides (PR Kahlan #422)** : `withEach()`, `fwithEach()`, `xwithEach()` compatibles tableaux associatifs, générateurs/closures, scalaires et arguments nommés PHP 8+.
- **Intégration Mockery** : `mock()`, `spy()`, `MockeryBridge::namedMock()`, `MockeryBridge::overload()`, `MockeryBridge::swap()` et vérification automatique (`Mockery::close()`) après chaque spec.
- **Tests HTTP fonctionnels (façon Laravel)** : `http()`, `actingAs()`, `withoutMiddleware()`, `withQuery()`, `TestResponse` fluide (`assertOk()`, `assertJson()`, `assertRedirect()`, `assertRedirectToRoute()`, `assertDownload()`, `assertSessionHas()`, `assertSessionHasErrors()`, `assertSee()`, etc.) + matchers Kahlan (`toHaveStatus`, `toBeJson`, `toHaveHeader`, `toRedirectTo`, `toContainJson`, `toHaveJsonPath`).
- **Tests Base de données** : `database()` compatible `PDO` et `BlitzPHP\Database` (`useTransactions()` avec rollback auto, `migrate()`, `refreshDatabase()`, `seed()`, `assertDatabaseHas()`, `assertDatabaseMissing()`, `assertDatabaseCount()`, `assertDatabaseEmpty()`, `assertSoftDeleted()`, `assertNotSoftDeleted()`).
- **Tests Console / Klinge** : `cli()` + `CommandResult` (`assertExitCode()`, `assertSuccessful()`, `assertFailed()`, `assertOutputContains()`, matcher `toHaveExitCode`) et `CliOutputHelper`.
- **Tests Navigateur réel** : `browse()` avec façade fluide Dusk/Playwright-like, serveur PHP intégré optionnel (`BuiltInServer`) et pilote CDP léger optionnel (`chrome-php/chrome`).
- **Fakes & Voyage dans le temps** : `fakeMail()`, `fakeEvents()`, `fakeCache()`, `freezeTime()`, `travel()`, `travelBack()`.
- **Utilitaires BlitzPHP** : `ReflectionHelper`, `NativeHeadersStack`, `MockCache`, `MockMailAdapter`, `MockRequest`, `MockCommon`.

## Installation

```bash
composer require --dev blitz-php/spec
```

Pour activer les tests de navigateur réel avec Chrome/Chromium headless :

```bash
composer require --dev chrome-php/chrome
```

## Utilisation

```bash
vendor/bin/spec
# ou dans un projet BlitzPHP (commandes enregistrées automatiquement) :
php klinge test
php klinge test --testsuite=unit
php klinge make:test UserController
php klinge make:test Auth/TokenService --unit --with-each
```

## Configuration

Dans une application BlitzPHP, publiez le fichier de configuration dédié :

```bash
php klinge config:publish spec
```

Cela crée `app/Config/spec.php` avec les clés `paths`, `src`, `bootstrap`, `suites`, `reporter`, `fail_fast` et une closure `build(\Kahlan\Cli\Kahlan $kahlan)` pour les personnalisations avancées (reporters, filtres Kahlan).

Ordre de priorité : `--config` explicite > `kahlan-config.php` > `spec-config.php` > `app/Config/spec.php` > défauts du package.

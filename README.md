# Indicatis

Application interne de consultation et d'analyse de données métier :
indicateurs, contrôles, exports. **Lecture seule** sur la base Oracle.

> Consulter → Analyser → Contrôler → Exporter

L'application ne réalise aucun traitement métier et ne modifie jamais les
données Oracle.

## Prérequis

| Composant | Version | État |
|---|---|---|
| PHP | 8.5.7 | avec `oci8` et `intl` activées |
| Oracle Instant Client | 19 | dans le `PATH` |
| Serveur Oracle | 19c | fourni, accès en lecture |
| Composer | 2.10+ | |

Aucun Docker, aucun Node : Tailwind utilise un binaire autonome et les
dépendances JavaScript passent par l'AssetMapper.

## Installation

```bash
composer install
```

### 1. Connexion Oracle

Créer `.env.local` (non versionné) :

```dotenv
ORACLE_HOST=serveur.exemple.local
ORACLE_PORT=1521
ORACLE_SERVICE=NOM_DU_SERVICE
ORACLE_USER=compte_lecture
ORACLE_PASSWORD='motdepasse'
```

Entourer le mot de passe d'apostrophes simples : Dotenv interpréterait sinon
un `$` comme une variable.

Pour un accès TNS, SCAN ou Data Guard, renseigner plutôt
`ORACLE_CONNECT_STRING` et décommenter la clé `connectstring` dans
`config/packages/doctrine.yaml`.

Vérifier :

```bash
php bin/console app:oracle:test
```

La commande contrôle successivement le verrou de lecture seule, la session
Oracle, puis le fait que le verrou est bien attaché à la connexion. Elle peut
aussi exécuter une requête du répertoire `sql/` :

```bash
php bin/console app:oracle:test --file=indicator/patrimoine/vacance_summary.sql
```

### 2. Compte administrateur

```bash
php bin/console security:hash-password
```

Reporter le résultat dans `.env.local` :

```dotenv
ADMIN_PASSWORD_HASH='$argon2id$v=19$m=65536,t=4,p=1$...'
```

L'identifiant est `admin`. Les comptes sont décrits dans
`config/packages/app.yaml`, de façon provisoire tant que le SGBD applicatif
n'est pas choisi.

### 3. Feuilles de style

```bash
php -d memory_limit=512M bin/console tailwind:build
```

La limite mémoire n'est nécessaire qu'au premier lancement, le temps de
télécharger le binaire Tailwind (112 Mo). Ensuite :

```bash
php bin/console tailwind:build --watch
```

### 4. Lancer l'application

```bash
php -S 127.0.0.1:8000 -t public
```

## Le verrou de lecture seule

Le compte Oracle fourni dispose des droits d'écriture : les protections
applicatives sont donc **la seule barrière**. Trois couches indépendantes :

1. **Aucun `EntityManager` sur la connexion `oracle`** — aucune entité n'y est
   mappée, donc aucun `flush()` ne peut la cibler.
2. **`ReadOnlyDriverMiddleware`** — attaché à la seule connexion `oracle`,
   il contrôle `prepare()`, `query()` et `exec()`, les trois seuls chemins par
   lesquels une instruction peut atteindre le serveur.
3. **`app:sql:lint`** — vérifie statiquement que toutes les requêtes de `sql/`
   sont des lectures. À intégrer en intégration continue.

```bash
php bin/console app:sql:lint
```

Il reste recommandé de demander au DBA un compte limité en lecture : c'est la
seule garantie qu'aucun code futur ne pourra contourner.

## Requêtes métier

Toutes les requêtes vivent dans `sql/`, en fichiers `.sql` versionnés, reprises
caractère pour caractère telles qu'elles ont été fournies.

```text
sql/
├── technical/          requêtes de service (validation de connexion)
├── indicator/          par catégorie : patrimoine, financier, contentieux
└── control/            par famille : régularisation, comptabilisation…
```

Le périmètre utilisateur et les filtres sont ajoutés **autour** de la requête,
sans en modifier une seule ligne :

```sql
SELECT * FROM ( /* requête fournie, intacte */ ) q
WHERE q.AGENCE IN (:scope_agences)
```

Cela suppose que la requête expose dans son `SELECT` les colonnes de périmètre
et de filtrage. Si ce n'est pas le cas, ce sera signalé plutôt que contourné.

## Périmètre des données

```text
Utilisateur authentifié → ScopeResolver → DataScope (immuable)
                                              ↓
                          paramètres liés de TOUTE requête Oracle
```

`DataScope` n'est jamais construit depuis la requête HTTP. Un filtre envoyé par
le navigateur est traité comme une restriction supplémentaire et validé contre
le périmètre : une valeur hors périmètre renvoie un 403.

## Organisation du code

```text
src/
├── Oracle/
│   ├── ReadOnly/     verrou SQL et middleware DBAL
│   ├── Sql/          chargement des fichiers .sql
│   ├── Query/        exécuteur unique : chronométrage, journaux, erreurs
│   └── Exception/
├── Security/
│   ├── Scope/        DataScope, ScopeResolver
│   └── User/         source provisoire en configuration
├── Reference/        agences et services
├── Controller/
└── Command/
```

## Journaux

| Canal | Fichier | Contenu |
|---|---|---|
| `oracle` | `var/log/oracle_*.log` | requête, durée, lignes, périmètre, erreurs ORA |
| `business` | `var/log/business_*.log` | consultations, contrôles, exports |

En cas d'erreur, l'utilisateur reçoit un message générique et une référence
courte ; le détail technique est journalisé sous cette même référence. Aucun
mot de passe n'est journalisé.

## Tests

```bash
php vendor/bin/phpunit
```

Les tests de `tests/Oracle/ReadOnly/` protègent la contrainte de lecture seule :
ils vérifient à la fois que les écritures sont refusées et que les lectures
légitimes ne sont pas bloquées à tort.

## État d'avancement

- [x] Connexion Oracle isolée et verrou de lecture seule
- [x] Authentification, périmètre agences/services
- [x] Socle d'interface Tailwind
- [ ] Premier indicateur réel (KPI, évolution, graphiques, tableau)
- [ ] Exports CSV et PDF
- [ ] Premier contrôle
- [ ] Généralisation, tableau de bord, administration

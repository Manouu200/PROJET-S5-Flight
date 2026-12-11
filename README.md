# Installation et lancement

## Prérequis

- PHP 8.2 ou plus récent, avec les extensions `pdo_sqlite` et `json`
- Composer
- `sqlite3` en ligne de commande (pour réinitialiser la base)

## Installer le projet

À la racine du projet, installez les dépendances :

```bash
composer install
```

## Initialiser ou réinitialiser la base de données

Le projet utilise SQLite. Pour créer la base avec les données de démonstration, exécutez :

```bash
sh reset-database.sh
```

Cette commande recrée `database.sqlite` : les données déjà présentes dans cette base seront supprimées.

## Lancer l’application

```bash
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000) dans votre navigateur. Arrêtez le serveur avec `Ctrl+C`.

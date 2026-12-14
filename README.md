# Projet_Tutore_SLV

Gestion des adhésions de l'association Sports et Loisirs Vincéens.
PHP 8.4, Slim 4, Twig, Eloquent, MariaDB, Pest.

## Lancer

```sh
docker compose up -d
docker compose exec app composer install
```

`composer install` est à refaire quand `composer.lock` change (après un `git pull` par exemple).

| Service | Adresse                | Identifiants                                   |
|---------|------------------------|------------------------------------------------|
| Site    | http://localhost:8000  |                                                |
| Adminer | http://localhost:8090  | serveur `db`, utilisateur `slv`, mot de passe `slv` |

Pour changer un port ou un mot de passe : copier `.env.example` en `.env`.

## Styles (SCSS)

Écrire dans `scss/`. Le conteneur `sass` compile en `public/css/` à chaque enregistrement :
ne pas modifier le CSS à la main, il est écrasé et n'est pas dans Git.

Si un style ne change pas, regarder l'erreur : `docker compose logs sass`

## Tests

```sh
docker compose exec app composer test
```

## Modifier la base

Modifier `database/schema.sql`, puis recréer la base (efface les données locales) :

```sh
docker compose down -v && docker compose up
```

## Arborescence

```
build/         Dockerfile (PHP + Apache) et apache.conf
config/        app.php (Slim), database.php (Eloquent), routes.php
database/      schema.sql (structure), donnees.sql (jeu de test), init.sh (création des bases)
public/        seul dossier accessible par le navigateur : index.php, css/ (généré)
scss/          styles à modifier
src/
  Controllers/ contrôleurs (C)
  Middlewares/ connexion et droits par section
  Models/      modèles Eloquent (M)
storage/       certificats et photos déposés, hors de public/
templates/     vues Twig (V)
  sections/    catalogue et détail (écrans 01, 02)
  compte/      connexion, création, profil (03 à 06)
  adhesions/   formulaire, suivi, paiement (07 à 09)
  gestion/     responsable et encadrant (10 à 15)
  admin/       administrateur (16 à 19)
tests/         Feature/ (pages), Unit/ (règles métier)
```

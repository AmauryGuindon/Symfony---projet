# Blog Symfony (Posts, Categories, Comments)

Projet Symfony 5.4 avec les fonctionnalites demandees:

- Authentification (inscription, connexion, deconnexion)
- CRUD Posts (creer, lire, modifier, supprimer)
- Categories
- Commentaires
- Upload d images
- Pagination
- Recherche
- Autorisations (seul l auteur peut modifier/supprimer un post)

## Installation

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public
```

Ouvrir ensuite: `http://127.0.0.1:8000`

## Comptes fixtures

- Admin: `admin@blog.test` / `admin123`
- User: `user1@blog.test` / `password123`

## Routes principales

- `GET /` et `GET /posts`: liste des posts (recherche + pagination)
- `GET|POST /post/new`: creation post
- `GET /post/{id}`: detail + commentaires
- `GET|POST /post/{id}/edit`: edition post (auteur/admin)
- `POST /post/{id}/delete`: suppression post (auteur/admin)
- `POST /post/{id}/comment`: ajout commentaire (connecte)
- `POST /comment/{id}/delete`: suppression commentaire
- `GET|POST /admin/category/*`: CRUD categories (admin)

## Commandes utiles

```bash
# Creer la base
php bin/console doctrine:database:create

# Migrations
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate

# Fixtures
php bin/console doctrine:fixtures:load

# Vider le cache
php bin/console cache:clear

# Lister les routes
php bin/console debug:router

# Lister les services
php bin/console debug:container
```

## Tests

```bash
php bin/phpunit
```

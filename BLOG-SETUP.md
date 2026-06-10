# Système d'articles GEST'IMMO — Guide d'installation (OVH)

Un blog d'articles **optimisé SEO** + un **espace de rédaction protégé par mot de passe**.
Technologie : **PHP + MySQL** (le standard de l'hébergement mutualisé OVH — rien à installer de plus).

---

## 1. Mettre les fichiers en ligne

Envoie **tout le dossier du site** dans le répertoire web d'OVH (souvent `www/`) par FTP
(FileZilla) ou via l'espace OVH. Les nouveaux fichiers du blog sont :

```
config.php   db.php   lib.php   install.php   schema.sql
blog.php     article.php   sitemap.php   robots.txt   .htaccess
admin/  (login.php, index.php, edit.php, logout.php, delete.php, _guard.php)
uploads/  (dossier des images — laisse-le, il doit être inscriptible)
assets/blog.css
```

## 2. Créer la base de données MySQL

Dans l'espace client OVH → **Hébergement → Bases de données → Créer une base**.
Note les 4 informations fournies :

- **Serveur** (ex. `gestimmoXXXX.mysql.db`)
- **Nom de la base**
- **Utilisateur**
- **Mot de passe**

## 3. Renseigner `config.php`

Ouvre `config.php` et remplis :

```php
define('DB_HOST', 'gestimmoXXXX.mysql.db');   // « Serveur » OVH
define('DB_NAME', '...');
define('DB_USER', '...');
define('DB_PASS', '...');

define('SITE_URL',  'https://www.gestimmo-france.fr');  // ton vrai domaine, sans / final
define('ADMIN_USER', 'tonidentifiant');
define('ADMIN_PASS', 'UnMotDePasseFort!2026');          // change-le !
```

## 4. Lancer l'installation (une seule fois)

Va sur **`https://ton-domaine.fr/install.php`**.
Ça crée les tables, ton compte admin et un article d'exemple.

➡️ **Ensuite, SUPPRIME le fichier `install.php`** de ton hébergement (sécurité).

## 5. Écrire des articles

- Connexion : **`https://ton-domaine.fr/admin`**
- Tu peux **créer / modifier / supprimer** des articles, ajouter une **image de couverture**,
  une **catégorie**, et des **champs SEO**. Mise en forme simple (gras, titres, listes, liens…)
  avec un aperçu en direct.
- « Brouillon » = invisible ; « Publié » = en ligne.

Le blog public est sur **`/blog`**, chaque article sur **`/blog/le-titre-de-larticle`**.

---

## SEO — ce qui est déjà en place

- Chaque article est une **vraie page HTML** rendue côté serveur (idéal pour Google).
- Balises **`<title>`, meta description, canonical**, **Open Graph** + **Twitter Card**.
- **Données structurées** `Article` + fil d'Ariane `BreadcrumbList` (JSON-LD).
- **`/sitemap.xml`** dynamique (pages + articles) et **`robots.txt`**.
- URLs propres et lisibles (`/blog/mon-article`).

**À faire une fois en ligne :** ajoute le site à [Google Search Console](https://search.google.com/search-console)
et soumets `https://ton-domaine.fr/sitemap.xml`.

> Pense à mettre à jour le domaine dans `robots.txt` s'il diffère de `gestimmo-france.fr`.

---

## Sécurité incluse

- Mots de passe **hachés** (`password_hash`), sessions PHP durcies, **protection CSRF**.
- Requêtes SQL **préparées** (anti-injection), sorties **échappées** (anti-XSS).
- Le markdown est nettoyé : impossible d'injecter du HTML/script via le contenu.
- `config.php` bloqué en accès direct ; aucun script ne s'exécute dans `uploads/`.

## Test en local (optionnel)

Le blog a besoin de PHP. En local : installe PHP puis, à la racine du projet :
`php -S localhost:8000`. Comme les URLs propres dépendent d'Apache, ouvre directement
`http://localhost:8000/blog.php` et `http://localhost:8000/article.php?slug=...`.
Sur OVH (Apache), les jolies URLs `/blog` fonctionnent automatiquement.

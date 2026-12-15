# SHOP&GO — application e-commerce web

Application pédagogique PHP 8 + MySQL, utilisable dans un navigateur.

## Lancer avec XAMPP
1. Décompresser le dossier `SHOP_AND_GO_WEB` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`) et importer `database/shopandgo.sql`.
4. Vérifier les identifiants MySQL dans `config/database.php` (XAMPP : `root`, mot de passe vide par défaut).
5. Ouvrir `http://localhost/SHOP_AND_GO_WEB/public/`.

## Comptes de démonstration
Créer le compte administrateur avec le script :
`C:\xampp\php\php.exe database/create_admin.php`
Puis se connecter avec `admin@shopandgo.test` / `Admin123!`.

## Fonctions
- Catalogue, recherche et catégories
- Fiches produit
- Inscription et connexion
- Panier en session et création de commande
- Historique des commandes
- Administration des produits et des commandes

Le paiement est simulé : aucune carte bancaire ni transaction réelle n'est traitée.
Projet de démonstration : à sécuriser et auditer avant toute mise en production.

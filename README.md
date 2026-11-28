# 🚗 Car Rental Web App

Application web de gestion d'une agence de location de voitures (multi-agences), développée en **PHP** et **MySQL**, dans un seul fichier `index.php`.

🌐 **Démo en ligne** : https://bounouarafarah-agency.infinityfree.me

## Fonctionnalités

- Gestion de plusieurs agences
- Gestion des clients, des voitures et du personnel (rôles : super admin, admin, agent, mécanicien)
- Locations et paiements
- Suivi de la maintenance
- Demandes de réservation
- Création automatique des tables et des données de démonstration au premier lancement

## Captures d'écran

<table>
  <tr>
    <th>Connexion</th>
    <th>Tableau de bord</th>
  </tr>
  <tr>
    <td><img src="https://github.com/user-attachments/assets/61f5ee63-4852-40da-8a1c-b733c29b5f23" alt="Connexion" width="480"></td>
    <td><img src="https://github.com/user-attachments/assets/312a7f48-6fcb-43d2-8744-0965b682244c" alt="Tableau de bord" width="480"></td>
  </tr>
  <tr>
    <th>Voitures</th>
    <th>Locations</th>
  </tr>
  <tr>
    <td><img src="https://github.com/user-attachments/assets/2e381145-ae43-469e-b92e-c84f0bc6312e" alt="Voitures" width="480"></td>
    <td><img src="https://github.com/user-attachments/assets/5a01901f-b82b-4c51-9a1e-6ac6841c3919" alt="Locations" width="480"></td>
  </tr>
</table>

## Technologies

PHP 7.4+ (PDO) · MySQL / MariaDB · HTML / CSS / JavaScript

## Installation

### En local (XAMPP / WAMP)

1. Copiez le projet dans `htdocs`.
2. Créez une base MySQL vide, par exemple `agency_system`.
3. Copiez `config.example.php` en `config.php` et renseignez vos identifiants.
4. Ouvrez `http://localhost/car-rental-web-app/` : les tables sont créées automatiquement.

### Sur InfinityFree

1. Dans **MySQL Databases**, créez une base et notez l'hôte, l'utilisateur, le mot de passe et le nom complet de la base.
2. Copiez `config.example.php` en `config.php` et renseignez ces valeurs.
3. Envoyez `index.php` et `config.php` dans `htdocs` avec le File Manager.
4. Ouvrez votre site : les tables sont créées au premier chargement.

## Sécurité

- `config.php` est ignoré par Git (voir `.gitignore`) : ne publiez jamais vos identifiants.
- Les comptes de démonstration sont créés par le code : **changez leurs mots de passe** avant toute utilisation réelle.

## Auteure

**BOUNOUARA Farah**, étudiante à l'ENSTTIC.

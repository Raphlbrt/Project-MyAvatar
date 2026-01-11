# Manuel d'Utilisation - MyAvatar

## Table des matières

1. [Accès à l'application](#accès-à-lapplication)
2. [Création et gestion des utilisateurs](#création-et-gestion-des-utilisateurs)
3. [Gestion de la photo de profil](#gestion-de-la-photo-de-profil)
4. [Emails secondaires](#emails-secondaires)
5. [Accès aux avatars via hash](#accès-aux-avatars-via-hash)
6. [Visibilité du profil](#visibilité-du-profil)
7. [Administration](#administration)
8. [Routes disponibles](#routes-disponibles)
9. [Commandes Symfony](#commandes-symfony)
10. [Base de données](#base-de-données)
11. [Structure des fichiers](#structure-des-fichiers)
12. [Répartition du travail](#répartition-du-travail)

---

## Accès à l'application

### URL de l'application

L'application est hébergée à l'adresse suivante :

**https://webinfo.iutmontp.univ-montp2.fr/~lambertr/my-avatar/public/**

### Dépôt GitLab

Le code source du projet est disponible sur GitLab :

**https://gitlabinfo.iutmontp.univ-montp2.fr/projet-web-a3/my-avatar**

### Compte administrateur de démonstration

Pour tester les fonctionnalités d'administration, utilisez les identifiants suivants :

- **Login** : `Root`
- **Mot de passe** : `Root1234`

**Note de sécurité** : Ces identifiants sont fournis uniquement à des fins de démonstration. Dans un environnement de production, il est fortement recommandé de changer ce mot de passe par défaut.

---

## Création et gestion des utilisateurs

### Inscription d'un nouvel utilisateur

1. Accéder à la page d'inscription : `/inscription`
2. Remplir le formulaire :
   - **Login** (nom d'utilisateur) : 4 à 20 caractères
   - **Adresse email** : adresse email valide et unique
   - **Mot de passe** : 8 à 30 caractères (majuscule, minuscule et chiffre requis)
   - **Photo de profil** (optionnel) : PNG, JPG ou JPEG (max 2 Mo)
3. Cliquer sur "Créer mon compte"

#### Vérification en temps réel (AJAX)

Lors de la saisie, le système vérifie automatiquement :
- ✅ **Disponibilité du login** : affiche un message vert si disponible, rouge si déjà pris
- ✅ **Disponibilité de l'email** : vérifie que l'email n'est pas déjà utilisé
- ✅ **Format valide** : validation instantanée du format email et longueur du login
- ⏱️ **Sans rechargement** : vérification en temps réel (300ms après la saisie)

**Note importante** : Lors de la création d'un utilisateur, un hash SHA256 de l'email est automatiquement généré et stocké dans le champ `emailHash`.

### Connexion

1. Accéder à la page de connexion : /connexion
2. Saisir le login et le mot de passe
3. Cliquer sur "Se connecter"

### Déconnexion

Cliquer sur le bouton "Déconnexion" dans la navigation (en haut à droite).

### Modification du profil

#### Accéder à la modification du profil

1. Aller sur votre page de profil en cliquant sur le login (en haut à droite)
2. Cliquer sur le bouton **"Modifier le profil"**

#### Modifier les informations personnelles

1. Un modal moderne s'ouvre avec vos informations actuelles
2. Vous pouvez modifier :
   - **Nom d'utilisateur** (login) : votre nom d'affichage
   - **Adresse email** : votre adresse email (doit être unique)
3. **Vérification en temps réel de l'email** : pendant la saisie, le système vérifie si l'email est disponible
   - ✅ Message vert si disponible
   - ❌ Message rouge si déjà utilisé
4. Cliquer sur **"Enregistrer"** ou fermer avec la croix (×) ou "Annuler"
5. La modification se fait **sans rechargement de page** (AJAX)

#### Validation des modifications

- **Nom d'utilisateur** : obligatoire, ne peut pas être vide
- **Adresse email** : doit être une adresse email valide et unique dans le système
- **Vérification AJAX** : l'email est vérifié en temps réel (si c'est le même email, pas de vérification)
- Si l'email est déjà utilisé par un autre utilisateur, une erreur sera affichée
- En cas de succès, un message de confirmation s'affiche et la page se recharge

#### Sécurité

- **Protection CSRF** : chaque modification est protégée par un token CSRF
- **Vérification des permissions** : seuls les propriétaires du compte ou les administrateurs peuvent modifier un profil
- **Validation côté serveur** : toutes les données sont validées avant sauvegarde
- **Hash automatique** : le hash SHA256 est automatiquement mis à jour si l'email change

### Suppression du compte

1. Sur la page de profil, en bas, cliquer sur **"Supprimer le compte"**
2. Confirmer la suppression
3. Le compte et toutes ses données sont supprimés
4. Vous êtes automatiquement déconnecté

---

## Gestion de la photo de profil

### Accéder à la page de gestion du profil

**Deux façons d'accéder à votre profil :**
1. Cliquer sur votre **nom d'utilisateur** dans la navigation
2. Cliquer sur votre **avatar** dans la navigation

Route : /profile/picture

### Ajouter une photo de profil

1. Sur la page de profil, cliquer sur **"Ajouter une photo"**
2. Une section de téléchargement apparaît
3. Cliquer sur la zone de sélection de fichier
4. Choisir une image (formats acceptés : JPG, PNG, GIF, WebP)
   - Taille maximale : 2 MB
5. Cliquer sur **"Enregistrer"**
6. La photo est téléchargée et s'affiche immédiatement

**Sécurité** : Les photos sont stockées dans `var/profile_pictures/` (en dehors du dossier public).

### Modifier une photo existante

1. Cliquer sur le bouton **"Actions"** sous votre avatar
2. Sélectionner **"Modifier la photo"** dans le menu déroulant
3. Choisir une nouvelle image
4. Cliquer sur **"Enregistrer"**

**Important** : L'ancienne photo est automatiquement supprimée lors de l'upload d'une nouvelle.

### Supprimer une photo de profil

1. Cliquer sur **"Actions"**
2. Sélectionner **"Supprimer la photo"** dans le menu déroulant
3. Confirmer la suppression dans la boîte de dialogue
4. L'avatar par défaut (`anonyme.jpg`) s'affiche à la place

### Annuler un upload

Si vous avez ouvert la section d'upload mais changez d'avis, cliquez sur **"Annuler"**.

---

## Emails secondaires

### Principe

Les emails secondaires permettent d'associer plusieurs adresses email au même avatar. Tous les emails (principal et secondaires) partagent le même avatar via leurs hash SHA256 respectifs.

### Cas d'usage

- Avoir le même avatar sur plusieurs forums avec différents emails
- Utiliser plusieurs emails professionnels et personnels avec le même avatar
- Centraliser tous vos avatars en un seul endroit

### Ajouter un email secondaire

1. Sur la page de profil, dans la section **"Emails secondaires"**
2. Saisir l'adresse email dans le champ de saisie
3. Cliquer sur le bouton **"Ajouter"** (ou appuyer sur Entrée)
4. L'email est vérifié et ajouté immédiatement (AJAX)

**Validation** :
- ✅ L'email doit être valide
- ✅ L'email ne doit pas déjà être utilisé (ni comme email principal, ni comme email secondaire)
- ✅ Un hash SHA256 unique est généré pour cet email

### Visualiser ses emails secondaires

Dans la section "Emails secondaires", vous pouvez voir :
- 📧 **L'adresse email**
- 🔐 **Le hash SHA256** associé
- 🔗 **Un lien vers l'avatar** (clic pour ouvrir dans un nouvel onglet)
- 🗑️ **Un bouton de suppression**

### Supprimer un email secondaire

1. Cliquer sur l'icône **🗑️** à côté de l'email à supprimer
2. Confirmer la suppression
3. L'email est immédiatement supprimé (AJAX)

**Note** : La suppression d'un email secondaire n'affecte pas votre email principal ni votre avatar.

### Accès aux avatars via emails secondaires

Chaque email secondaire possède sa propre URL d'avatar basée sur son hash SHA256 :

```
/avatar/{hash-email-secondaire}
```

Cette URL redirige vers le **même avatar** que votre email principal, permettant d'utiliser le même avatar sur différents services avec différents emails.

---

## Accès aux avatars via hash

### Principe

Chaque utilisateur possède une URL publique unique pour accéder à son avatar, basée sur le hash SHA256 de son email.

### Format de l'URL

```
/avatar/{hash}
```

Où `{hash}` est le hash SHA256 de l'email de l'utilisateur (en minuscules et sans espaces).

### Comment obtenir l'URL de son avatar

1. Aller sur votre page de profil
2. Dans la section "Informations techniques", vous trouverez :
   - **Hash SHA256** : votre hash unique
   - **URL publique** : l'URL complète de votre avatar
3. Cliquer sur le bouton **⎘** (copier) à côté de l'URL pour la copier dans le presse-papiers

### Exemples d'utilisation

**Dans une page HTML :**
```html
<img src="/avatar/a665a45920422f9d417e4867efdc4fb8a04a1f3fff1fa07e998e86f7f7a27ae3"
     alt="Avatar">
```

**Dans un forum ou un commentaire :**
```
Mon avatar : /avatar/a665a45920422f9d417e4867efdc4fb8a04a1f3fff1fa07e998e86f7f7a27ae3
```

### Comportement de l'URL d'avatar

- **Avec photo + profil visible** : Affiche la photo de profil de l'utilisateur
- **Sans photo** : Affiche l'avatar par défaut (`anonyme.jpg`)
- **Profil masqué** : Affiche l'avatar par défaut (sauf pour les admins)
- **Hash inexistant** : Affiche l'avatar par défaut

---

## Visibilité du profil

### Principe

Chaque utilisateur peut choisir de rendre son profil visible ou masqué. Cela contrôle si son avatar personnalisé est accessible publiquement via l'URL hash.

### Masquer/Afficher son profil

1. Sur la page de profil, cliquer sur **"Actions"**
2. Sélectionner :
   - **"Masquer le profil"** : votre avatar personnalisé ne sera plus visible publiquement (l'avatar par défaut sera affiché à la place)
   - **"Afficher le profil"** : votre avatar redevient visible publiquement

### Statut de visibilité

Le badge sous votre nom indique le statut actuel :
- **Badge vert "Profil visible"** : votre avatar est accessible publiquement
- **Badge rouge "Profil masqué"** : votre avatar est caché (seul l'avatar par défaut est visible)

### Fonctionnement technique

- Le changement se fait **sans rechargement de page** (AJAX)
- Le statut est immédiatement mis à jour visuellement
- Les administrateurs peuvent toujours voir tous les avatars (même masqués)

---

## Administration

### Accès au tableau de bord administrateur

**Route** : `/admin/dashboard`

**Prérequis** : Avoir le rôle `ROLE_ADMIN`

### Fonctionnalités administrateur

1. **Voir tous les utilisateurs**
   - Liste complète des utilisateurs inscrits
   - Affichage : avatar, login, email, rôle
   - Vue en cartes avec informations détaillées

2. **Supprimer un utilisateur**
   - Cliquer sur le bouton "Supprimer" sur la carte de l'utilisateur
   - Confirmer la suppression
   - L'utilisateur et toutes ses données sont supprimés
   - **Note** : Les administrateurs ne peuvent pas être supprimés par d'autres admins

3. **Voir tous les avatars**
   - Les administrateurs peuvent voir tous les avatars, même ceux marqués comme "masqués"
   - Accès complet à tous les profils

### Créer un administrateur

Pour créer un administrateur, vous devez directement modifier la base de données ou créer une commande Symfony personnalisée.

**Via phpMyAdmin** (http://localhost:8081) :

```sql
UPDATE utilisateur
SET roles = '["ROLE_ADMIN"]'
WHERE login = 'nom_utilisateur';
```

**Via ligne de commande Docker** :

```bash
docker exec my-avatar-db mysql -u root -proot my_avatar \
  -e "UPDATE utilisateur SET roles = '[\"ROLE_ADMIN\"]' WHERE login = 'nom_utilisateur';"
```

---

## Routes disponibles

### Routes publiques

| Route | Méthode | Description |
|-------|---------|-------------|
| `/` | GET | Page d'accueil |
| `/inscription` | GET, POST | Formulaire d'inscription |
| `/connexion` | GET, POST | Formulaire de connexion |
| `/avatar/{hash}` | GET | Accès à un avatar via hash SHA256 |

### Routes API publiques (AJAX)

| Route | Méthode | Description |
|-------|---------|-------------|
| `/api/check-login` | POST | Vérifier la disponibilité d'un login |
| `/api/check-email` | POST | Vérifier la disponibilité d'un email |

**Format de requête** :
```json
// Check login
{
  "login": "johndoe"
}

// Check email
{
  "email": "user@example.com",
  "userId": 123  // optionnel, pour ignorer l'email actuel lors de la modification
}
```

**Format de réponse** :
```json
{
  "available": true,
  "message": "Login disponible"
}
```

### Routes utilisateur authentifié

| Route | Méthode | Description |
|-------|---------|-------------|
| `/profile/picture` | GET | Page de gestion du profil |
| `/profile/picture/upload` | POST | Upload d'une photo de profil |
| `/profile/picture/delete` | POST | Suppression de la photo de profil |
| `/profile/picture/toggle-visibility` | POST | Masquer/Afficher le profil (AJAX) |
| `/profile/email/add` | POST | Ajouter un email secondaire (JSON) |
| `/profile/email/delete/{id}` | DELETE | Supprimer un email secondaire (JSON) |
| `/user/{id}/edit` | PUT, POST | Modifier login et email (JSON) |
| `/user/delete/{id}` | DELETE | Supprimer son propre compte |
| `/deconnexion` | GET | Déconnexion |

### Routes administrateur

| Route | Méthode | Description |
|-------|---------|-------------|
| `/admin/dashboard` | GET | Tableau de bord administrateur |

---

## Commandes Symfony

Toutes les commandes Symfony doivent être exécutées dans le conteneur Docker PHP.

### Accéder au conteneur

```bash
docker exec -it my-avatar-php bash
```

### Gestion de la base de données

```bash
# Créer la base de données
php bin/console doctrine:database:create

# Supprimer la base de données
php bin/console doctrine:database:drop --force

# Créer une migration
php bin/console make:migration

# Exécuter les migrations
php bin/console doctrine:migrations:migrate

# Vérifier le statut des migrations
php bin/console doctrine:migrations:status

# Valider le schéma de la base
php bin/console doctrine:schema:validate
```

### Gestion du cache

```bash
# Vider le cache
php bin/console cache:clear

# Vider le cache de production
php bin/console cache:clear --env=prod
```

### Routes

```bash
# Lister toutes les routes
php bin/console debug:router

# Voir une route spécifique
php bin/console debug:router nom_route

# Générer les routes JavaScript (FOSJsRouting)
php bin/console fos:js-routing:dump --format=json --target=public/js/fos_js_routes.json
```

### Création d'entités et formulaires

```bash
# Créer une nouvelle entité
php bin/console make:entity

# Créer un formulaire
php bin/console make:form

# Créer un contrôleur
php bin/console make:controller
```

### Utilisateurs

Il n'y a pas de commande personnalisée pour créer des utilisateurs. Utilisez l'inscription via l'interface web ou insérez directement dans la base de données.

**Créer un utilisateur en SQL** :

```bash
docker exec my-avatar-db mysql -u root -proot my_avatar -e "
INSERT INTO utilisateur (login, adresse_email, password, roles, email_hash, is_profile_visible)
VALUES (
  'johndoe',
  'john@example.com',
  '\$2y\$13\$...',  -- hash bcrypt du mot de passe
  '[]',
  SHA2(LOWER('john@example.com'), 256),
  1
);
"
```

**Note** : Pour le mot de passe, utilisez un hash bcrypt. Le plus simple est de créer le compte via l'interface web.

---

## Base de données

### Structure de la base

**Nom de la base** : `my_avatar`

#### Table `utilisateur`

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT | Clé primaire auto-incrémentée |
| `login` | VARCHAR(180) | Nom d'utilisateur (unique) |
| `adresse_email` | VARCHAR(255) | Email principal (unique) |
| `password` | VARCHAR | Mot de passe hashé (bcrypt) |
| `roles` | JSON | Rôles de l'utilisateur (array) |
| `nom_photo_profil` | TEXT | Nom du fichier de la photo de profil |
| `email_hash` | VARCHAR(64) | Hash SHA256 de l'email |
| `is_profile_visible` | BOOLEAN | Visibilité du profil (default: true) |

**Indexes** :
- UNIQUE sur `login`
- UNIQUE sur `adresse_email`

#### Table `email_secondaire`

| Colonne | Type | Description |
|---------|------|-------------|
| `id` | INT | Clé primaire auto-incrémentée |
| `utilisateur_id` | INT | Clé étrangère vers `utilisateur` |
| `adresse_email` | VARCHAR(255) | Email secondaire |
| `email_hash` | VARCHAR(64) | Hash SHA256 de l'email (unique) |
| `created_at` | DATETIME | Date de création (immutable) |

**Relations** :
- Many-to-One avec `utilisateur` (cascade delete)

**Indexes** :
- UNIQUE sur `email_hash`
- INDEX sur `utilisateur_id`

### Connexion à la base de données

**Via phpMyAdmin** :
- URL : http://localhost:8081
- Serveur : `db`
- Utilisateur : `root`
- Mot de passe : `root`

**Via ligne de commande** :

```bash
docker exec -it my-avatar-db mysql -u root -proot my_avatar
```

### Variables d'environnement

Dans le fichier `.env` :

```
DATABASE_URL="mysql://root:root@db:3306/my_avatar"
```

---

## Structure des fichiers

### Stockage des photos de profil

```
var/
└── profile_pictures/
    ├── nom-fichier-123abc.jpg
    ├── autre-photo-456def.png
    └── ...
```

**Sécurité** : Les photos sont stockées en dehors du dossier `public/` pour éviter l'accès direct. Elles sont servies uniquement via le contrôleur avec vérification des permissions.

### Avatar par défaut

```
public/
└── img/
    └── utilisateurs/
        └── anonyme.jpg
```

Cet avatar est utilisé quand :
- L'utilisateur n'a pas uploadé de photo
- Le profil de l'utilisateur est masqué
- Le hash fourni n'existe pas dans la base de données

### Configuration

**config/services.yaml**
```yaml
parameters:
    dossier_photo_profil: '%kernel.project_dir%/var/profile_pictures'
```

---

## Répartition du travail

### Organisation du projet par développeur

Le développement du projet MyAvatar a été réparti entre les membres de l'équipe :

#### Goharik
- **Mode maintenance** : Implémentation d'un système de maintenance globale de l'application
- **Interface admin** : Développement du tableau de bord administrateur et des fonctionnalités de gestion des utilisateurs

#### Raphael
- **CRUD photo de profil** : Système complet de gestion des avatars (upload, modification, suppression)
- **Accès aux avatars via email hashé** : Implémentation du système d'URL publique basée sur le hash SHA256
- **Fonction masquer/afficher le profil** : Gestion de la visibilité des avatars et système de permissions
- **Bonus** : Ajout d'un e-mail secondaire

#### Khylian
- **Commandes Symfony pour créer des users** : Développement de commandes en ligne de commande pour la création d'utilisateurs
- **Commandes Symfony pour supprimer un user** : Implémentation des commandes de suppression d'utilisateurs 

#### Manon
- **Inscription utilisateur** : Développement du système d'inscription avec validation en temps réel (AJAX)
- **CRUD Utilisateur** : Gestion complète des profils utilisateurs (création, modification, suppression, connexion)

---

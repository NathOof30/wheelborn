# 🎡 WHEELBORN

> **Projet Universitaire Full-Stack**  
> Générateur procédural de combattants, duels en arène, calcul d'Élo mathématique (FIDE) et économie circulaire de recyclage.  
> **Équipe de développement :** Nathanaël & Mathéo  
> **Stack :** Laravel 11 • Livewire 3/4 • Tailwind CSS • Alpine.js • SQLite / MySQL

---

## ⚡ Démarrage Rapide (Pour les collaborateurs)

Si tu viens de cloner le projet, suis ces 5 étapes pour être prêt en moins de 3 minutes :

### 1. Prérequis
- **PHP 8.2+** (avec extensions `pdo_sqlite`, `curl`, `mbstring`)
- **Composer 2.x**
- **Node.js 18+** & npm

### 2. Installation des dépendances

```bash
# Dépendances PHP
composer install

# Dépendances front-end (Vite, Tailwind, etc.)
npm install
```

### 3. Fichier d'environnement & Clé de sécurité

```bash
# Sous Windows (PowerShell) :
Copy-Item .env.example .env

# Sous Linux / macOS / Bash :
cp .env.example .env

# Génération de la clé d'application
php artisan key:generate
```

### 4. Base de Données & Données de Test (Seeders)

Le projet utilise **SQLite** par défaut (zéro configuration requise).  
La commande suivante crée les tables et injecte les comptes de test et le compte administrateur :

```bash
php artisan migrate --seed
```

### 5. Lancer l'application en développement

Ouvre **deux terminaux** :

```bash
# Terminal 1 : Serveur PHP Laravel
php artisan serve
# Accessible sur http://127.0.0.1:8000

# Terminal 2 : Compilateur Vite (Tailwind CSS + Hot Module Reload)
npm run dev
```

---

## 🔑 Comptes de Test Disponibles

Après avoir exécuté `php artisan migrate --seed`, ces comptes sont immédiatement utilisables :

| Rôle | Email | Mot de passe | Privilèges & État initial |
|:---|:---|:---|:---|
| **Administrateur** | `admin@wheelborn.test` | `password` | **5 cartes de démo pré-générées** (Paper Doll Épée/Bâton, Synergie Démon, Légendaire, Cadenas), **999 charges**, **999 999 🪙**, barre d'outils admin de test |
| **Joueur Normal (UX)** | `player@wheelborn.test` | `password` | **Collection vierge (0 carte)**, 10 charges standard, 250 🪙, 7 tickets d'arène (expérience utilisateur débutant) |
| **Compte Développeur** | `nathanael.leang@gmail.com` | `password` | Privilèges administrateurs activés |

> [!TIP]
> **Promouvoir un compte en Admin à tout moment :**  
> Si tu t'inscris avec ton propre email via `/register`, tape simplement dans ton terminal :  
> `php artisan user:admin ton_email@exemple.com`

### 🎓 Préparer la démo de soutenance

Une seule commande recrée 3 comptes calibrés et peuple l'arène de 40 combattants répartis dans les 5 ligues (relançable à volonté, les autres joueurs ne sont pas touchés) :

```bash
php artisan game:demo-setup          # sur la base actuelle
php artisan game:demo-setup --fresh  # repart d'une base vide (migrate:fresh)
```

| Compte | Mot de passe | Profil |
|:---|:---|:---|
| `bronze@wheelborn.test` | `password` | Débutant : Ligue Bronze (950 Élo), 2 combattants Communs, 250 🪙, 10 charges |
| `argent@wheelborn.test` | `password` | Régulier : Ligue Argent (1250 Élo), 8 combattants (Communs, Rares, Épiques), atelier entamé, 3 favoris |
| `admin@wheelborn.test` | `password` | Maître (2300 Élo) : atelier au maximum, 999 999 🪙, charges illimitées, God Mode & Forge |

Les combattants de l'arène utilisent les emails `arena-01@wheelborn.test` à `arena-40@wheelborn.test` (mot de passe `password`).

---

## 🏗️ Architecture du Projet

Le projet respecte une séparation stricte entre logique métier et interface réactive :

```
wheelborn/
├── app/
│   ├── Livewire/              # 🎡 Composants réactifs full-stack
│   │   └── CharacterWheel.php #   Roue de tirage, jauge Pity 10/10, modale révélation
│   ├── Services/              # ⚙️ Logique métier pure (indépendante de l'UI)
│   │   ├── CharacterGeneratorService.php # Moteur de génération procédurale & rareté
│   │   ├── EnergyManagerService.php      # Gestion de la régénération temporelle
│   │   ├── RecycleService.php            # Recyclage sécurisé en or (transactions BDD)
│   │   └── EloService.php                # Formule d'Élo FIDE & matchmaking
│   ├── Models/                # 🗄️ Modèles Eloquent & relations
│   │   ├── User.php           #   Joueur, monnaies, charges, stats
│   │   ├── Character.php      #   Combattant avec UUID, stats, rareté, synergies
│   │   ├── Battle.php         #   Historique des combats et seeds
│   │   ├── ArenaSession.php   #   Sessions d'arène virtuelle (3 cartes)
│   │   ├── WorkshopUpgrade.php#   Améliorations d'atelier achetées
│   │   ├── PlayerStat.php     #   Statistiques globales du joueur
│   │   └── Achievement.php    #   Succès débloqués
│   ├── Enums/                 # 🏷️ Énumérations PHP 8.2 typées
│   │   ├── Rarity.php         #   Common, Rare, Epic, Legendary (couleurs, multiplicateurs)
│   │   ├── PowerTier.php      #   Common, Rare, Mythic
│   │   └── League.php         #   Bronze, Silver, Gold, Platinum, Master
│   └── Data/                  # 📊 Fichiers de données statiques du jeu
│       ├── RaceData.php       #   8 Races (stats mods, passifs)
│       ├── WeaponData.php     #   8 Armes (types, dégâts, passifs)
│       ├── PowerData.php      #   8 Pouvoirs élémentaires
│       ├── SynergyData.php    #   16 Synergies (dont 4 combinaisons instables)
│       ├── GameConfig.php     #   Constantes d'équilibrage et règles
│       └── NameGenerator.php  #   Générateur de noms procéduraux
├── resources/
│   ├── views/
│   │   ├── layouts/           # Layout principal dark néon (`app.blade.php`, `navigation.blade.php`)
│   │   ├── livewire/          # Templates Blade des composants réactifs
│   │   └── welcome.blade.php  # Page d'accueil pour les visiteurs non connectés
│   └── css/app.css            # Thème sombre, variables CSS et animations néon
└── tests/                     # 🧪 Suite de tests automatisés (PHPUnit)
```

---

## 🧪 Tests Automatisés

Le projet inclut une suite de tests unitaires et fonctionnels validant le bon fonctionnement de l'authentification et des composants Livewire :

```bash
# Exécuter tous les tests
php artisan test

# Exécuter uniquement les tests de la Roue Livewire
php artisan test --filter=CharacterWheelTest
```

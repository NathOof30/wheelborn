# 🏛️ Épic 0 — Fondations, Roue de Tirage & Architecture

> **Statut :** ✅ Validé (5/5 tickets complétés — 100 %)  
> **Responsables :** 👥 Binôme (Nathanaël & Mathéo)  

---

### [x] T0.1 — Mise en place des fondations Laravel 11 + Livewire 3 + Breeze
- **Priorité :** 🔴 P0 (Architecture)
- **Attribué à :** 👥 Binôme
- **Cible :** `composer.json`, `routes/web.php`, `resources/views/layouts/app.blade.php`
- **Description :** Socle technique moderne pour le projet WheelBorn.
- **Réalisations validées :**
  - [x] Authentification fonctionnelle via Laravel Breeze.
  - [x] Layout sombre cosmique, responsive mobile/desktop.
  - [x] Intégration fluide de Livewire 3 et Alpine.js sans conflit d'instance.

---

### [x] T0.2 — Données, Modèles, Schéma BDD & Enums
- **Priorité :** 🔴 P0 (Modèle de Données)
- **Attribué à :** 👥 Binôme
- **Cible :** `app/Models/*`, `app/Enums/*`, `app/Data/*`, `database/migrations/*`
- **Description :** Modélisation de l'univers martial et élémentaire de WheelBorn.
- **Réalisations validées :**
  - [x] 8 races (Humain, Elfe, Nain, Orc, Mort-Vivant, Démon, Céleste, Cyborg).
  - [x] 8 armes (Épée, Hache, Arc, Dague, Bâton, Marteau, Lance, Arme à feu).
  - [x] 8 pouvoirs élémentaires (Feu, Glace, Foudre, Terre, Poison, Gravité, Régénération, Téléportation).
  - [x] 16 synergies élémentaires (dont 4 combinaisons instables à risque).
  - [x] Tables BDD indexées : `users`, `characters`, `battles`, etc.

---

### [x] T0.3 — Services de Génération Procédurale & Recyclage
- **Priorité :** 🔴 P0 (Algorithmique & Économie)
- **Attribué à :** 👥 Binôme
- **Cible :** `app/Services/CharacterGeneratorService.php`, `app/Services/RecycleService.php`, `app/Services/EnergyManagerService.php`
- **Description :** Moteur de génération des combattants et valorisation en or.
- **Réalisations validées :**
  - [x] Tirage pondéré des composants et calcul des statistiques dérivées (PV, Force, Vitesse, Défense, Chance).
  - [x] Calcul de la valeur marchande de recyclage en or indexée sur la rareté et les attributs.
  - [x] Gestion des charges d'énergie de spin (3 max).

---

### [x] T0.4 — Composant Livewire `CharacterWheel`, Cadran Céleste & Carte Physique TCG (3D Flip)
- **Priorité :** 🔴 P0 (Interface Principale)
- **Attribué à :** 👥 Binôme
- **Cible :** `app/Livewire/CharacterWheel.php`, `resources/views/livewire/character-wheel.blade.php`, `resources/css/app.css`
- **Description :** Rendu immersif de la Roue du Destin et révélation sous forme de carte physique.
- **Réalisations validées :**
  - [x] Titre noble unique, capsules HUD compactes (charges et jauge de chance pity 10/10).
  - [x] Cadran astral central en rotation douce (`animate-spin-slow`) alternant cycliquement entre les 3 disques (Races, Armes, Pouvoirs).
  - [x] Bouton d'invocation central "Lancer la Roue" et rituel de tirage à 3 roues désynchronisées.
  - [x] Révélation sous forme de vraie carte physique TCG (ratio standard 1:1.52, 440px de haut) avec 3D Flip recto/verso au clic et boutons Garder / Recycler.

---

### [x] T0.5 — Élimination du Paradoxe "Commun > Légendaire" & Scaling Réel de la Rareté
- **Priorité :** 🟡 P1 (Cohérence Gameplay & Rétention Joueur)
- **Attribué à :** 👥 Binôme
- **Cible :** `app/Services/CharacterGeneratorService.php`, `app/Data/GameConfig.php`, `app/Enums/Rarity.php`, `app/Services/BotGeneratorService.php`, `app/Services/BattleEngineService.php`, `app/Livewire/CharacterWheel.php`, `resources/views/components/folio-card.blade.php`, `docs/COMPENDIUM_GAME_DESIGN_ARMES_ET_SYNERGIES.md`
- **Description :** Détermination de la rareté en amont, scaling martial progressif et planchers garantis pour respecter la hiérarchie de puissance.
- **Réalisations validées :**
  - [x] Rareté tirée en amont (`rollRarity()`) dans `generate()`, `generateCustom()`, `generateBot()` et `generateDraft()`, sans auto-promotion post-hoc.
  - [x] Multiplicateurs martiaux progressifs (`Rarity::statMultiplier()` : `×1.00 / ×1.10 / ×1.22 / ×1.35`).
  - [x] Planchers garantis (`GameConfig::rarityStatFloors()` : Épique toutes stats ≥ 45 ; Légendaire toutes stats ≥ 65 & au moins 2 stats ≥ 80) et bornes relevées (`PV [30..160]`, `Force [15..120]`, `Vitesse/Défense [10..120]`, Power Score non bridé à 100).
  - [x] Garantie mathématique vérifiée sur 4 000 tirages : `E[Legendary] > E[Epic] > E[Rare] > E[Common]` et `min(Legendary) > median(Common)` (0 violation de plancher).
  - [x] Cohérence Forge des Héros (`CharacterGeneratorWorkshopTest`), aperçu Forge Admin (`CharacterWheel::adminPreviewCard()`), barres `<x-folio-card>`, mutation `chaos_shifting` (`BattleEngineService`), Fantômes calibrés par ligue (`BotGeneratorService`) et synchronisation du Compendium.


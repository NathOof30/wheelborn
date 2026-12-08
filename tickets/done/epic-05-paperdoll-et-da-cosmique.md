# 🎨 Épic 5 — Paper Doll, Game Feel & Direction Artistique

> **Statut :** ⏳ En cours (4/5 tickets terminés : T5.1, T5.3, T5.4 & T5.5 validés ✅ — 1 ticket audio T5.2 restant en todo)  
> **Responsables :** 👥 Binôme (Nathanaël & Mathéo)  

---

### [x] T5.1 — Système de Rendu Composite "Paper Doll" (Avatar Procédural V2 & Auras d'Armes) & Châssis Responsive
- **Priorité :** 🟡 P1 (Immersion & Note Soutenance)
- **Attribué à :** 👥 Binôme
- **Cible :** `docs/GUIDE_ASSETS_PAPER_DOLL.md`, `app/Services/PaperDollService.php`, `resources/views/components/character-avatar.blade.php`, `tests/Feature/PaperDollTest.php`
- **Réalisations validées :**
  - [x] Moteur de superposition dynamique `PaperDollService` et composant `<x-character-avatar>` avec fallback résilient.
  - [x] **Pile de Rendu à 5 Calques (`z-index`) :**
    - Calque 0 : Fond d'aura de rareté.
    - Calque 1 : Silhouette / Corps de race (Humain actif).
    - Calque 2 : Effet élémentaire général.
    - Calque 3 : Arme tenue (8 armes actives en anglais : `sword`, `staff`, `bow`, `dagger`, `hammer`, `spear`, `grimoire`, `gun`).
    - Calque 4 : **Aura Élémentaire d'Arme** (`z-index: 40`, synchronisée au-dessus de l'arme avec micro-mise à l'échelle au hover).
  - [x] **16 Auras Actives Intégrées (8/8 Épée & 8/8 Bâton) :**
    - Épée : Feu 🔥, Glace ❄️, Foudre ⚡, Poison 🧪, Gravité 🌌, Régénération 💖, Téléportation 🌀, Invisibilité 👁️‍🗨️.
    - Bâton : Feu 🔥, Glace ❄️, Foudre ⚡, Poison 🧪, Gravité 🌌, Régénération 💖, Téléportation 🌀, Invisibilité 👁️‍🗨️.
  - [x] **Règle Spécifique d'Invisibilité Universelle :** Calque de base de l'arme masqué automatiquement pour préserver l'effet translucide.
  - [x] **Résolution Bilingue & Tolérante :** Alias français/anglais gérés de façon transparente (`epee`/`sword`, `feu`/`fire`, etc.).
  - [x] **Gabarit Carré Strict 1:1 :** `max-w-[270px] aspect-square w-full` éliminant tout étirement d'image.
  - [x] Validé par `tests/Feature/PaperDollTest.php` (7 tests, 76 assertions).

---

### [x] T5.5 — Direction Artistique "Le Vide et la Roue", Respiration Contemplative & Standardisation du Ratio Carte Physique (TCG 1:1.53)
- **Priorité :** 🟢 P2 (Direction Artistique & Polish Visuel Majeur)
- **Attribué à :** 👥 Binôme
- **Cible :** `resources/css/app.css`, `tailwind.config.js`, `resources/views/*`
- **Réalisations validées :**
  - [x] **Fond Cosmique Profond :** Dégradé néon `#050a14` $\rightarrow$ `#0a0e1a`, champ d'étoiles procédural (`starfield-drift`), respiration d'orbe orbitale (`cosmos-breathe`).
  - [x] **Typographies Majestueuses :** Police `Outfit` 800 pour les titres dorés `.heading-majestic`, police `Inter` pour les textes narratifs aérés.
  - [x] **Page d'Accueil Monumentale :** Hero section contemplative avec grand espacement vertical et piliers flottants.
  - [x] **Harmonisation UI Complète :** Glassmorphism sombre sur toutes les pages d'auth, profil, boutons et modales.
  - [x] **Standardisation Ratio TCG (~1:1.52) :**
    - Largeur de conteneur unifiée `max-w-7xl` sur Collection, Arène et Dashboard.
    - Cartes de collection calibrées à 440px de haut (ratio TCG 1:1.52) éliminant l'effet étiré.
    - Catalogue de sélection de l'Arène refondu en cartes physiques 305px avec bordures arrondies et halo de rareté.
    - Cartes déployées en duel 1v1 à 270px × 415px (ratio 1:1.54).

---

### [x] T5.4 — Le Codex / Compendium des Connaissances (`/codex`)
- **Priorité :** 🟢 P2 (Clarté Académique & Confort Joueur)
- **Attribué à :** 👥 Binôme
- **Cible :** `app/Livewire/Codex.php`, `app/Services/CodexDiscoveryService.php`, `resources/views/codex.blade.php`, `resources/views/livewire/codex.blade.php`, `routes/web.php`, `resources/views/layouts/navigation.blade.php`, `resources/css/codex.css`, `tests/Feature/CodexTest.php`
- **Réalisations validées :**
  - [x] Route dédiée `/codex` (`auth`, `verified`) et 6e chapitre **Codex** dans la barre de navigation responsive (`1440px` à `375px`, 0 overflow).
  - [x] 4 onglets fluides synchronisés par URL (`races`, `weapons`, `powers`, `synergies`) sanitisés côté serveur (`mount()` + hooks `updated*()`).
  - [x] Fiches complètes des 8 Races (avec archétype & lore RP), 8 Armes (probabilités sur total réel `102`), 8 Pouvoirs (Normal vs Super Spin 10/10, pigments WCAG AA) et panneau « Règles d'Invocation & Équilibrage » alimenté dynamiquement depuis `GameConfig` & `Rarity`.
  - [x] Matrice interactive multi-axes (`Race × Pouvoir`, `Arme × Pouvoir`, `Race × Arme`) + catalogue filtrable des 16 synergies (12 harmonieuses + 4 instables) avec découverte dynamique par joueur (`CodexDiscoveryService` en 1 requête `DISTINCT`, anti-spoiler `pending_reveal = false`, persistance après recyclage, aligné sur `PublicPlayerProfile`).
  - [x] Mode « Aperçu Jury » protégé `#[Locked]` / `isAdmin()` pour la soutenance et harmonisation des 5 libellés divergents sur `BattleEngineService`.
  - [x] Validé par `tests/Feature/CodexTest.php` et suite complète `php artisan test` (268 tests, 85 853 assertions, 100 % vert).


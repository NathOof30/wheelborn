# Effets sonores — crédits

Tous les sons viennent des packs de **Kenney** (www.kenney.nl), sous licence **CC0 1.0** (domaine public, aucune attribution obligatoire),
récupérés sur OpenGameArt : *50 RPG sound effects* (RPGsounds_Kenney.zip), *Interface Sounds* (kenney_interfaceSounds.zip)
et *85 short music jingles* (jingleSounds_Kenney.zip).

| Fichier du jeu | Pack Kenney | Fichier d'origine | Moment |
|---|---|---|---|
| `wheel-tick.ogg` | Interface Sounds | `tick_002.ogg` | Chaque secteur qui passe sous le repère de la Roue |
| `ring-lock.ogg` | RPG | `metalLatch.ogg` | Un anneau se bloque (race, arme, puis pouvoir, de plus en plus grave) |
| `reveal-common.ogg` | RPG | `bookPlace1.ogg` | Révélation Commune |
| `reveal-rare.ogg` | Interface Sounds | `confirmation_002.ogg` | Révélation Rare |
| `reveal-epic.ogg` | Jingles | `jingles_STEEL00.ogg` | Révélation Épique |
| `reveal-legendary.ogg` | Jingles | `jingles_STEEL07.ogg` | Révélation Légendaire |
| `coin-drop-1/2.ogg` | RPG | `handleCoins.ogg`, `handleCoins2.ogg` | Recyclage en or |
| `ui-toggle.ogg` | RPG | `bookFlip2.ogg` | Activation du son |

## Sons de combat (synthétisés pour Wheelborn)

Les bruits de lame des packs Kenney sonnaient comme du métal rouillé et agressaient l'oreille. Les sons de combat
sont donc générés par `tools/sfx/synth_combat.py` (Python + numpy) : un souffle d'air suivi d'un choc sourd,
sans aigus métalliques. Aucune licence tierce.

| Fichier du jeu | Moment |
|---|---|
| `sword-hit-1/2/3.wav` | Coup en arène (variante au hasard) |
| `sword-crit.wav` | Coup critique (souffle plus ample, double impact) |
| `dodge.wav` | Esquive (passage d'air seul) |
| `ko.wav` | K.O. (grondement grave) |

Pour les régénérer : `python tools/sfx/synth_combat.py public/audio/sfx`.

Pour remplacer un son : déposer un autre `.ogg` (moins de 50 Ko) sous le même nom. Un `.mp3` du même nom est lu en secours
par les navigateurs qui ne décodent pas l'OGG.

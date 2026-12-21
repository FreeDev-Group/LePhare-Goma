# Issue #1 : Page d'accueil

Statut : **terminé côté WordPress** (le contenu est dans la base de données, pas dans Git).
Page : « Accueil – LePhare Goma » (ID 988), adresse `/`.

## Ce qui a été fait
- Mise en page avec Kadence (blocs) : en-tête, mission, ministères, rencontres, prédications, pastorat, convictions, appel à rejoindre.
- Ajout de l'horaire « Communion dominicale · À partir de 10h00 » sous le titre de bienvenue.
- Nouveau bandeau : culte du dimanche, où nous trouver (adresse), « Une question ? » + bouton « Nous contacter » (`/contact/`).
- Bouton « Abonnez-vous » remplacé par « Nous rejoindre ».
- Textes relus en français (accents, majuscules, doubles points).
- Liens des boutons corrigés (voir tableau).

## Liens des boutons
| Bouton | Destination |
|---|---|
| Nous rejoindre, Nous contacter | `/contact/` |
| Réservez une place, Rencontres passées, Découvrez nos rencontres spéciales, En savoir plus (événements) | `/evenements/` |
| Plus d'infos, En savoir plus (convictions) | `/a-propos/` |
| Découvrir les PFP | `/pfp/` |
| Cartes Programmes cultes, Événements et rencontres | `/evenements/` |
| Cartes Jeunesse, Enfants, Conseil biblique, Action sociale | `/services/` |

## Images
Images lourdes remplacées par des versions WebP (de ~2,5 Mo à ~250 Ko) et textes alternatifs ajoutés sur les images identifiées.

## Reste à faire (contenus à fournir par l'église)
- Photos sans texte alternatif : 4 photos.
- Bloc « Soutenir la mission » (don) : non modifié, en attente de la décision sur GiveWP (mode test).
- Convictions : texte officiel à confirmer.

## Déploiement
Le contenu de la page est dans la base de données : à refaire sur le site de production (ou exporter la page : Outils → Exporter → Pages).

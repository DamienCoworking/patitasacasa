# Patitas a Casa · Cáceres

Application web pour retrouver les animaux perdus dans toute la province de Cáceres et aider les refuges à les faire adopter.

## Ce qu'elle fait

- **Avis de recherche** pour une mascotte perdue, **signalement** avec photo d'un animal vu, ou d'un animal recueilli
- Rues et villages de la province **proposés pendant la frappe** (callejero officiel CartoCiudad), GPS du téléphone et carte
- Rapprochement automatique entre animaux perdus et animaux vus, avec e-mail au propriétaire
- Pistes sur la carte, affiche à imprimer avec QR code, partage WhatsApp
- **Refuges les plus proches** avec adresse, téléphone et itinéraire
- **Espace refuges** : animaux à adopter, entrées, messages, fiche du refuge
- Alertes par zone, administration, modération, installation sur l'écran d'accueil

## Technique

PHP 8, MySQL (ou SQLite), sans dépendance à installer. Le site public est dans `public/`, le code dans `app/`, les données du serveur dans `storage/` (jamais sur GitHub).

| Commande | Rôle |
|---|---|
| `bin/instalar.sh` | installe ou met à jour sur cPanel (lancé par `.cpanel.yml`) |
| `bin/actualizar.sh` | récupère `main` et publie (dès que GitHub signale un changement sur `/hook/github`, et toutes les 30 minutes par sécurité) |
| `bin/tareas.php` | e-mails, rappels, expiration des avis |

En local : `php -S localhost:8000 -t public public/index.php`

Le logo se régénère avec `marca/make_logo.py` et `marca/assets.py`, les visuels des stores (`imagesapps/`) avec `marca/tiendas.py`.

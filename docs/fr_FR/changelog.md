# Changelog OwnTracks

## 1.4.1 — 08/12/2026

- Correction : création d'un équipement impossible (erreur MySQL « Unknown column 'appDefaults' »). Les réglages par défaut de l'appli sont maintenant des constantes de classe.

## 1.4.0 — 08/12/2026

- Nouvel onglet **Zones** dans l'équipement : liste des régions (nom, latitude, longitude, rayon), modifiable depuis Jeedom.
- Les régions de l'appli y sont importées automatiquement (« Récupérer les régions » et synchro quotidienne), avec leur identifiant : une région modifiée dans Jeedom met à jour la même région dans l'appli, sans doublon.
- Boutons **Ajouter une zone**, **Ajouter à ma position** (dernière position du téléphone) et **Envoyer à l'appli** (commande à distance `setWaypoints`, au prochain message).
- Lien Google Maps par zone ; contrôle des coordonnées à la sauvegarde.
- Une commande de lieu est créée dès l'enregistrement d'une zone.

## 1.3.0 — 07/12/2026

- Nouvelle commande **Lieu** (historisée) : nom du lieu d'après OpenStreetMap (« Stade Ernest-Wallon », « Super U (Supermarché) », « Terrain de sport »…), vide pour une rue ou une maison. Aucun appel supplémentaire : même requête que l'adresse.

## 1.2.0 — 07/12/2026

- **Clé propre à chaque téléphone** : l'URL contient `id` + `token` au lieu de la clé API du plugin. Bascule automatique : l'appli reçoit sa nouvelle URL au premier message, puis l'ancienne URL est refusée pour ce téléphone.
- Bouton **Changer la clé** : nouvelle clé envoyée automatiquement à l'appli au prochain message.
- **Chien de garde** : commande binaire *Téléphone muet* (historisée), à 1 si aucun message n'est reçu depuis X heures (2 h par défaut, réglable, 0 = désactivé). Vérification toutes les 15 min (cron15).
- Réponses HTTP explicites pour l'appli : 404 équipement inconnu, 401 clé invalide, 403 équipement désactivé.

## 1.1.0 — 07/12/2026

- Réglages de l'appli OwnTracks pilotés depuis l'équipement (mode de suivi, intervalle, déplacement minimum, ping, GPS, filtres de vitesse et de précision, notifications) et bouton « Envoyer à l'appli » (commande à distance `setConfiguration`).
- Valeurs conseillées pré-remplies (20 min, 500 m, ping 20 min, sans GPS en mode Significatif).
- Présence et lieux mis à jour avant le calcul de l'adresse (plus de retard dû à OpenStreetMap).
- Reconstruction des régions en cours après la perte du cache (redémarrage).
- Recréation des lieux connus à chaque message reçu.
- Avertissement « coordonnées non renseignées » limité à une fois par heure.

## 1.0.0 — 07/12/2026

Première version.

### Réception des positions
- Point d'entrée HTTP pour l'application OwnTracks (mode HTTP), protégé par la clé API du plugin, un équipement par téléphone.
- Messages traités : `location`, `transition`, `waypoint`, `waypoints` (les autres, comme `status`, sont ignorés).
- URL OwnTracks affichée dans l'équipement ; adresse externe réglable dans la configuration du plugin (repli sur l'adresse externe puis interne de Jeedom).

### Zones et présence
- Zones créées uniquement dans OwnTracks : le plugin récupère les noms des régions.
- Commande binaire par lieu, créée automatiquement et historisée.
- Gestion des régions imbriquées : chaque lieu vaut 1 tant que le téléphone est dans sa région, indépendamment des autres (ex. Maison + Approche).
- Commande Présence liée à la région maison (nom configurable, `Maison` par défaut).
- Commande Zone : maison prioritaire, sinon région actuelle, sinon `Ailleurs`.
- Lieux gardés en dur : recréation automatique d'une commande de lieu supprimée par erreur à la sauvegarde de l'équipement.
- Bouton de suppression immédiate sur les commandes de lieux.

### Synchronisation des régions
- Demande des régions à OwnTracks par commande à distance (`waypoints`), glissée dans la réponse HTTP.
- Synchronisation automatique une fois par jour et bouton « Récupérer les régions de l'appli ».

### Position
- Distance à la maison en km, calculée depuis les coordonnées de Jeedom.
- Adresse en clair via OpenStreetMap (Nominatim), recalculée seulement après un déplacement de plus de 100 m (désactivable).
- Latitude, longitude, coordonnées, lien Google Maps, précision, batterie du téléphone, date de la dernière position.

### Technique
- Sans démon ni dépendance.
- JavaScript natif (sans jQuery), compatible Jeedom 4.4.
- Logs : entrées/sorties de zone, nouveaux lieux, messages reçus en debug, avertissement si les coordonnées de Jeedom sont absentes.

# Plugin OwnTracks

Le plugin Jeedom OwnTracks reçoit la position du téléphone envoyée par l'application gratuite **OwnTracks** (mode HTTP) et en tire :

- la **présence** à la maison (0/1) ;
- la **zone** actuelle ;
- une **commande binaire par lieu** (Travail, Approche, Rugby…) ;
- la **distance à la maison** en km ;
- l'**adresse** en clair, les coordonnées et un **lien Google Maps** ;
- la batterie du téléphone et l'heure de la dernière position.

Les zones se créent **uniquement dans OwnTracks** : le plugin récupère leurs noms tout seul. Le plugin n'a **ni démon ni dépendance**.

## Prérequis

- Jeedom **4.4** ou plus.
- Un **accès externe** à Jeedom (idéalement en https), joignable depuis le téléphone en 4G. Sans accès externe, les départs ne sont connus qu'au retour sur le Wi-Fi.
- Les **coordonnées de la maison** renseignées dans Jeedom : *Réglages → Système → Configuration → Général → Latitude / Longitude*. Elles servent au calcul de la distance.
- L'application **OwnTracks** sur Android (Play Store).

## Configuration du plugin

*Plugins → Organisation → OwnTracks → Configuration*

| Paramètre | Rôle |
|---|---|
| Adresse externe de Jeedom | Adresse utilisée pour construire l'URL à donner à OwnTracks (ex. `https://monjeedom.fr`). Vide = adresse externe de la configuration Jeedom, puis adresse interne en dernier recours. |
| Nom de la région maison | Nom exact de la région OwnTracks qui correspond à la maison. Par défaut : `Maison`. |

## Création d'un équipement

Créer **un équipement par téléphone**.

| Paramètre | Rôle |
|---|---|
| Nom, objet parent, activer, visible | Réglages Jeedom classiques. |
| Adresse en clair | Calcule l'adresse via OpenStreetMap (Nominatim). Recalculée seulement si le téléphone a bougé de plus de 100 m. |
| URL | URL à coller dans OwnTracks (affichée après la première sauvegarde). |
| Récupérer les régions de l'appli | Demande à OwnTracks d'envoyer toutes ses régions (voir plus bas). |

> L'URL contient une clé propre à ce téléphone : ne la partagez pas. En cas de fuite, le bouton **Changer la clé** en génère une nouvelle et l'envoie automatiquement à l'appli au prochain message ; l'ancienne est alors refusée.

| Surveillance | Rôle |
|---|---|
| Téléphone muet après (h) | La commande *Téléphone muet* passe à 1 si aucun message n'arrive pendant ce délai (téléphone éteint, appli arrêtée par Android). 2 h par défaut, 0 = désactivé. |

> Le chien de garde est vérifié toutes les 15 min : la fonctionnalité **cron15** doit être sur *Oui* dans la page du plugin.

## Réglages de l'appli depuis Jeedom

L'équipement contient une section **Réglages de l'appli OwnTracks** : mode de suivi, intervalle, déplacement minimum, ping, GPS en mode Significatif, vitesse max plausible, précision minimale et notifications. Les valeurs conseillées sont pré-remplies.

1. Ajuster les valeurs et **sauvegarder** l'équipement.
2. Cliquer sur **Envoyer à l'appli**.
3. La configuration est appliquée au prochain envoi de position d'OwnTracks (ou envoyer une position depuis l'appli).

Nécessite *Configuration à distance* activée dans OwnTracks (*Préférences → Avancé*). Seuls ces réglages sont envoyés : l'URL, la clé et les régions ne sont jamais modifiées.

## Configuration d'OwnTracks

### Connexion

*Préférences → Connexion*

- **Mode** : HTTP.
- **Hôte** : coller l'URL affichée dans l'équipement.

### Fréquence d'envoi (réglage conseillé)

- **Mode de suivi** : *Significatif* (icône en haut de l'écran principal). Localisation par Wi-Fi/antennes, faible consommation.
- *Préférences → Avancé* :
  - **Intervalle de localisation** : `1200` s (20 min).
  - **Déplacement minimum** : `500` m (rien n'est envoyé à l'arrêt). Mettre `0` pour un envoi toutes les 20 min même immobile.
  - **Commandes à distance** : activé (nécessaire pour la récupération des régions).
  - **Configuration à distance** : activé (nécessaire pour envoyer les réglages depuis Jeedom).

| Mode OwnTracks | Comportement |
|---|---|
| Significatif | Entrées/sorties instantanées + position périodique. **Conseillé.** |
| Déplacement | Positions GPS fréquentes, forte consommation. |
| Manuel | Uniquement les entrées/sorties de région : hors zone, la position n'est plus connue. |
| Silencieux | Aucun envoi automatique. |

### Batterie (Samsung et autres)

*Paramètres Android → Applications → OwnTracks → Batterie → **Non restreinte***, et localisation autorisée **Toujours**. Sans cela, Android endort l'application et des sorties de zone sont perdues.

### Régions (zones)

*Menu Régions → +*

- Créer une région **Maison** (même nom que dans la configuration du plugin).
- Créer les autres lieux : Travail, Approche, Rugby…
- Rayon conseillé : **150 m minimum** (la localisation Wi-Fi/antennes est imprécise en dessous).
- Les régions peuvent se chevaucher : par exemple une région *Approche* de 3 km autour de la maison pour anticiper l'arrivée.

La détection d'entrée/sortie est faite par Android (geofencing) : elle consomme très peu et prend en général moins d'une à deux minutes.

## Onglet Zones (créer les zones depuis Jeedom)

L'onglet **Zones** de l'équipement liste les régions : nom, latitude, longitude, rayon.

- Les régions créées dans l'appli y arrivent automatiquement (bouton *Récupérer les régions de l'appli* ou synchro quotidienne).
- **Ajouter une zone** : saisir nom, coordonnées (appui long dans Google Maps) et rayon.
- **Ajouter à ma position** : crée une zone à la dernière position reçue du téléphone (pratique sur place).
- 🗺️ ouvre la zone dans Google Maps ; ⊖ retire la ligne.

Pour appliquer : **Sauvegarder**, puis **Envoyer à l'appli**. Les zones partent au prochain message d'OwnTracks (ou envoyer une position depuis l'appli). Une zone modifiée dans Jeedom met à jour la même région dans l'appli.

> L'appli Android n'accepte pas la suppression à distance : une zone retirée dans Jeedom doit aussi être supprimée dans OwnTracks, sinon elle reviendra à la prochaine synchro.

## Récupération des régions

Une commande binaire est créée automatiquement pour chaque région, dès que son nom arrive :

1. à l'**entrée ou la sortie** d'une région ;
2. dans une **position périodique** (liste des régions où se trouve le téléphone) ;
3. lors d'une **synchronisation des régions**.

La synchronisation se fait **automatiquement une fois par jour**, ou à la demande :

1. Cliquer sur **Récupérer les régions de l'appli** dans l'équipement.
2. Dans OwnTracks, envoyer une position (bouton en haut de l'écran).
3. Recharger la page de l'équipement (F5).

> En mode HTTP, Jeedom ne peut pas contacter le téléphone : la demande est transmise dans la réponse au prochain message d'OwnTracks. L'option *Commandes à distance* doit être activée dans OwnTracks.

Les lieux connus sont **gardés en dur** : si une commande de lieu disparaît par erreur (sauvegarde d'une page pas à jour), elle est recréée automatiquement.

## Commandes

| Commande | Type | Description |
|---|---|---|
| Présence | info binaire | 1 si le téléphone est dans la région maison. Historisée. Type générique *Présence*. |
| Zone | info texte | Zone principale : la maison en priorité, sinon la région actuelle, sinon `Ailleurs`. Historisée. |
| Distance maison | info numérique (km) | Distance à vol d'oiseau jusqu'aux coordonnées de Jeedom. Historisée. |
| Adresse | info texte | Adresse en clair (OpenStreetMap). |
| Lieu | info texte | Nom du lieu d'après OpenStreetMap : stade, magasin, école… (ex. « Stade Ernest-Wallon », « Super U (Supermarché) »). Vide pour une rue ou une maison. Historisée. |
| Latitude / Longitude | info numérique | Dernière position reçue. |
| Coordonnées | info texte | `latitude,longitude`. |
| Lien Google Maps | info texte | Lien vers la position dans Google Maps. |
| Précision | info numérique (m) | Précision de la dernière position. |
| Batterie téléphone | info numérique (%) | Batterie du téléphone. |
| Dernière position | info texte | Date et heure de la dernière position. |
| Téléphone muet | info binaire | 1 si aucun message depuis le délai de surveillance. Historisée. |
| *Un lieu par région* | info binaire | 1 si le téléphone est dans cette région, 0 sinon. Indépendant des autres lieux (zones imbriquées gérées). Historisée. |

### Suppression d'un lieu

L’icône ⊖ à droite de la colonne Action (uniquement sur les commandes de lieux) supprime la commande immédiatement, sans sauvegarder. Si la région existe encore dans OwnTracks, elle reviendra au prochain message : la supprimer aussi dans l'application.

## Exemples de scénarios

| Objectif | Déclencheur / condition | Actions |
|---|---|---|
| Départ | `#[…][Téléphone][Présence]# == 0` | Armer l'alarme, chauffage en éco, couper les lumières. |
| Téléphone muet | `#[…][Téléphone][Téléphone muet]# == 1` | Notification : la présence n'est plus fiable. Ne jamais désarmer l'alarme sur la seule présence. |
| Retour | `#[…][Téléphone][Présence]# == 1` | Désarmer l'alarme, éclairer l'entrée s'il fait nuit. |
| Arrivée proche | `#[…][Téléphone][Approche]# == 1` et Présence à 0 | Préchauffer la maison. |
| Sortie du travail | `#[…][Téléphone][Travail]# == 0` après 16 h | Chauffage en confort. |
| Stade sans région | `#[…][Téléphone][Lieu]#` contient « Stade » ou « Terrain » | Considérer « au rugby », ou transmettre le lieu à l'agent IA. |
| Vacances | `#[…][Téléphone][Distance maison]# > 100` et `stateDuration(#[…][Téléphone][Présence]#) > 86400` | Passer une variable `vacances` à 1 (simulation de présence, hors-gel…). |

Avec plusieurs téléphones, un virtuel *Quelqu'un à la maison* (OU des Présences) évite d'armer l'alarme alors que quelqu'un est encore là.

## Dépannage

Passer le log **owntracks** en *Debug* : chaque message reçu y est écrit en entier.

| Problème | Cause / solution |
|---|---|
| URL en `http://192.168…` | Pas d'adresse externe : renseigner *Adresse externe de Jeedom* dans la configuration du plugin. L'adresse interne ne fonctionne qu'en Wi-Fi. |
| Distance maison vide | Coordonnées non renseignées dans *Réglages → Système → Configuration → Général*. Message dans le log. |
| Distance de plusieurs milliers de km | Coordonnées de Jeedom mal saisies (point décimal manquant, latitude/longitude inversées). |
| Un lieu n'apparaît pas | Recharger la page (F5). Sinon, cliquer sur *Récupérer les régions de l'appli* puis envoyer une position depuis OwnTracks. |
| Les régions ne remontent pas | Activer *Commandes à distance* dans OwnTracks. Le log doit afficher « demande des régions à OwnTracks » puis un message `waypoints`. |
| Départ détecté en retard | Optimisation batterie active sur le téléphone : passer OwnTracks en *Non restreinte*. Vérifier aussi l'accès externe. |
| Nom de lieu différent | Le nom de la commande est celui de la région OwnTracks. La région maison doit porter exactement le nom configuré dans le plugin. |

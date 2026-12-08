<?php
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

/*
 * Les zones sont créées uniquement dans OwnTracks (menu Régions).
 * Le plugin récupère leurs noms (entrées/sorties, "inregions", export des régions)
 * et crée automatiquement une commande binaire par lieu.
 */
class owntracks extends eqLogic {

  const OUTSIDE = 'Ailleurs';

  /* Réglages de l'appli OwnTracks pilotés depuis Jeedom : clé => valeur conseillée */
  public static $appDefaults = array(
    'monitoring'                          => 1,    // -1 silencieux, 0 manuel, 1 significatif, 2 déplacement
    'locatorInterval'                     => 1200, // s
    'locatorDisplacement'                 => 500,  // m
    'ping'                                => 20,   // min
    'useGNSSInSignificantMonitoringMode'  => 0,
    'maxImplausibleSpeedKmh'              => 300,
    'ignoreInaccurateLocations'           => 500,  // m
    'notificationEvents'                  => 0,
  );

  public static $appBooleans = array('useGNSSInSignificantMonitoringMode', 'notificationEvents');

  public function preInsert() {
    $this->setConfiguration('address', 1);
    $this->setConfiguration('watchdogHours', 2);
    foreach (self::$appDefaults as $key => $value) {
      $this->setConfiguration('app_' . $key, $value);
    }
  }

  /* Clé propre à chaque téléphone */
  public function preSave() {
    if ($this->getConfiguration('token', '') == '') {
      $this->setConfiguration('token', config::genKey(32));
    }
  }

  /* Adresse de base du point d'entrée (adresse externe du plugin, sinon de Jeedom) */
  public static function baseUrl() {
    $base = trim(config::byKey('externalUrl', 'owntracks'));
    if ($base == '') {
      $base = network::getNetworkAccess('external');
    }
    if (parse_url($base, PHP_URL_HOST) == '') {
      $base = network::getNetworkAccess('internal');
    }
    return rtrim($base, '/') . '/plugins/owntracks/core/php/owntracks.php';
  }

  public function appUrl() {
    return self::baseUrl() . '?id=' . $this->getId() . '&token=' . $this->getConfiguration('token');
  }

  /* Chien de garde : appelé par Jeedom toutes les 15 min */
  public static function cron15() {
    foreach (eqLogic::byType('owntracks', true) as $eqLogic) {
      $eqLogic->checkWatchdog();
    }
  }

  public function checkWatchdog() {
    $hours = floatval($this->getConfiguration('watchdogHours', 2));
    if ($hours <= 0) {
      $this->checkAndUpdateCmd('muet', 0);
      return;
    }
    $last = intval(cache::byKey('owntracks::lastMsg::' . $this->getId())->getValue(0));
    if ($last == 0) {
      return; // jamais reçu de message depuis l'installation
    }
    $muet = ((time() - $last) > $hours * 3600) ? 1 : 0;
    $cmd = $this->getCmd(null, 'muet');
    if ($muet == 1 && is_object($cmd) && $cmd->execCmd() != 1) {
      log::add('owntracks', 'warning', $this->getHumanName() . ' aucun message depuis ' . date('d/m H:i', $last) . ' : téléphone muet');
    }
    $this->checkAndUpdateCmd('muet', $muet);
  }

  /* Tout message reçu prouve que le téléphone est vivant */
  public function markAlive() {
    cache::set('owntracks::lastMsg::' . $this->getId(), time());
    $cmd = $this->getCmd(null, 'muet');
    if (is_object($cmd) && $cmd->execCmd() == 1) {
      log::add('owntracks', 'info', $this->getHumanName() . ' le téléphone répond de nouveau');
    }
    $this->checkAndUpdateCmd('muet', 0);
  }

  /* Configuration envoyée à l'appli (commande à distance setConfiguration) */
  public function buildAppConfiguration() {
    $conf = array('_type' => 'configuration');
    foreach (self::$appDefaults as $key => $default) {
      $value = $this->getConfiguration('app_' . $key, '');
      if ($value === '') {
        continue;
      }
      $conf[$key] = in_array($key, self::$appBooleans) ? ($value == 1) : intval($value);
    }
    return $conf;
  }

  public static function homeName() {
    $name = trim(config::byKey('homeName', 'owntracks'));
    return ($name == '') ? 'Maison' : $name;
  }

  /* Coordonnées maison = celles saisies dans Jeedom (Réglages > Système > Configuration > Général) */
  public static function homeCoords() {
    $lat = trim((string) config::byKey('info::latitude'));
    $lon = trim((string) config::byKey('info::longitude'));
    if ($lat == '' || $lon == '') {
      return null;
    }
    return array(floatval(str_replace(',', '.', $lat)), floatval(str_replace(',', '.', $lon)));
  }

  public function postSave() {
    // logicalId => [nom, sous-type, unité, type générique, historisé]
    $cmds = array(
      'presence'          => array('Présence', 'binary', '', 'PRESENCE', 1),
      'zone'              => array('Zone', 'string', '', '', 1),
      'distance'          => array('Distance maison', 'numeric', 'km', '', 1),
      'adresse'           => array('Adresse', 'string', '', '', 0),
      'lieu'              => array('Lieu', 'string', '', '', 1),
      'latitude'          => array('Latitude', 'numeric', '', '', 0),
      'longitude'         => array('Longitude', 'numeric', '', '', 0),
      'coordonnees'       => array('Coordonnées', 'string', '', '', 0),
      'lien_maps'         => array('Lien Google Maps', 'string', '', '', 0),
      'precision'         => array('Précision', 'numeric', 'm', '', 0),
      'batterie'          => array('Batterie téléphone', 'numeric', '%', '', 0),
      'derniere_position' => array('Dernière position', 'string', '', '', 0),
      'muet'              => array('Téléphone muet', 'binary', '', '', 1),
    );
    $order = 0;
    foreach ($cmds as $logicalId => $d) {
      $cmd = $this->getCmd(null, $logicalId);
      if (!is_object($cmd)) {
        $cmd = new owntracksCmd();
        $cmd->setLogicalId($logicalId);
        $cmd->setEqLogic_id($this->getId());
        $cmd->setName($d[0]);
        $cmd->setType('info');
        $cmd->setSubType($d[1]);
        $cmd->setUnite($d[2]);
        if ($d[3] != '') {
          $cmd->setGeneric_type($d[3]);
        }
        $cmd->setIsHistorized($d[4]);
        $cmd->setOrder($order);
        $cmd->save();
      }
      $order++;
    }
    // Une commande par zone créée dans Jeedom
    foreach ($this->getZones() as $z) {
      $this->ensurePlaceCmd($z['name']);
    }
  }

  /* Crée la commande binaire d'un lieu s'il est nouveau (la maison = commande Présence) */
  public function ensurePlaceCmd($name) {
    $name = trim($name);
    if ($name == '' || $name == self::homeName()) {
      return;
    }
    $places = $this->getPlaces();
    if (!in_array($name, $places)) {
      $places[] = $name;
      config::save('places::' . $this->getId(), $places, 'owntracks');
    }
    $logicalId = 'lieu_' . md5($name);
    if (is_object($this->getCmd(null, $logicalId))) {
      return;
    }
    $cmd = new owntracksCmd();
    $cmd->setLogicalId($logicalId);
    $cmd->setEqLogic_id($this->getId());
    $cmd->setName(mb_substr($name, 0, 120));
    $cmd->setType('info');
    $cmd->setSubType('binary');
    $cmd->setIsHistorized(1);
    $cmd->setOrder(100);
    $cmd->setConfiguration('placeName', $name);
    try {
      $cmd->save();
      $cmd->event(0);
      log::add('owntracks', 'info', $this->getHumanName() . ' nouveau lieu : ' . $name);
    } catch (Exception $e) {
      log::add('owntracks', 'error', 'Création du lieu ' . $name . ' : ' . $e->getMessage());
    }
  }

  /* Lieux connus de cet équipement (gardés en dur, même si une commande disparaît) */
  public function getPlaces() {
    $places = config::byKey('places::' . $this->getId(), 'owntracks', array());
    return is_array($places) ? $places : array();
  }

  public function forgetPlace($name) {
    $places = array_values(array_diff($this->getPlaces(), array($name)));
    config::save('places::' . $this->getId(), $places, 'owntracks');
  }

  /* Après enregistrement de l'équipement : on recrée les lieux supprimés par erreur */
  public function postAjax() {
    foreach ($this->getPlaces() as $name) {
      $this->ensurePlaceCmd($name);
    }
  }

  public function preRemove() {
    config::remove('places::' . $this->getId(), 'owntracks');
  }

  public static function distance($lat1, $lon1, $lat2, $lon2) {
    $r = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
  }

  /* Régions OwnTracks dans lesquelles se trouve le téléphone (plusieurs possibles, ex. Maison + Approche) */
  private function getRegions() {
    $r = cache::byKey('owntracks::regions::' . $this->getId())->getValue('');
    if ($r != '') {
      $r = json_decode($r, true);
      if (is_array($r)) {
        return $r;
      }
    }
    // Cache perdu (redémarrage…) : on reconstruit depuis l'état des commandes
    $regions = array();
    $presence = $this->getCmd(null, 'presence');
    if (is_object($presence) && $presence->execCmd() == 1) {
      $regions[] = self::homeName();
    }
    foreach ($this->getCmd('info') as $cmd) {
      if (strpos($cmd->getLogicalId(), 'lieu_') === 0 && $cmd->execCmd() == 1) {
        $regions[] = $cmd->getConfiguration('placeName');
      }
    }
    return $regions;
  }

  private function setRegions($regions) {
    $regions = array_values(array_unique($regions));
    cache::set('owntracks::regions::' . $this->getId(), json_encode($regions));
    foreach (array_unique(array_merge($this->getPlaces(), $regions)) as $r) {
      $this->ensurePlaceCmd($r);
    }
    // Zone principale : maison prioritaire, sinon on garde la zone actuelle si toujours valable
    $zoneCmd = $this->getCmd(null, 'zone');
    $current = is_object($zoneCmd) ? $zoneCmd->execCmd() : '';
    if (in_array(self::homeName(), $regions)) {
      $zone = self::homeName();
    } elseif (in_array($current, $regions)) {
      $zone = $current;
    } elseif (count($regions) > 0) {
      $zone = $regions[count($regions) - 1];
    } else {
      $zone = self::OUTSIDE;
    }
    if ($zone != $current) {
      log::add('owntracks', 'info', $this->getHumanName() . ' zone : ' . $current . ' -> ' . $zone);
    }
    $this->checkAndUpdateCmd('zone', $zone);
    $this->checkAndUpdateCmd('presence', in_array(self::homeName(), $regions) ? 1 : 0);
    // Chaque lieu : 1 si le téléphone est dans la région, indépendamment des autres
    foreach ($this->getCmd('info') as $cmd) {
      if (strpos($cmd->getLogicalId(), 'lieu_') === 0) {
        $this->checkAndUpdateCmd($cmd->getLogicalId(), in_array($cmd->getConfiguration('placeName'), $regions) ? 1 : 0);
      }
    }
  }

  /* Adresse lisible via OpenStreetMap (Nominatim), seulement si on a bougé de plus de 100 m */
  private function updateAddress($lat, $lon) {
    if ($this->getConfiguration('address', 1) != 1) {
      return;
    }
    $last = cache::byKey('owntracks::addr::' . $this->getId())->getValue('');
    if ($last != '') {
      list($lLat, $lLon) = explode(',', $last);
      if (self::distance($lat, $lon, floatval($lLat), floatval($lLon)) < 100) {
        return;
      }
    }
    $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=fr&lat=' . $lat . '&lon=' . $lon;
    $ctx = stream_context_create(array('http' => array('timeout' => 5, 'header' => "User-Agent: Jeedom-owntracks/1.0\r\n")));
    $res = @file_get_contents($url, false, $ctx);
    $json = ($res !== false) ? json_decode($res, true) : null;
    if (!is_array($json) || !isset($json['address'])) {
      log::add('owntracks', 'debug', $this->getHumanName() . ' adresse introuvable');
      return;
    }
    $a = $json['address'];
    $rue = trim((isset($a['house_number']) ? $a['house_number'] . ' ' : '') . (isset($a['road']) ? $a['road'] : ''));
    $ville = '';
    foreach (array('village', 'town', 'city', 'municipality') as $k) {
      if (isset($a[$k])) { $ville = $a[$k]; break; }
    }
    $adresse = trim($rue . (($rue != '' && $ville != '') ? ', ' : '') . $ville);
    if ($adresse == '' && isset($json['display_name'])) {
      $adresse = $json['display_name'];
    }
    $this->checkAndUpdateCmd('adresse', $adresse);
    $this->checkAndUpdateCmd('lieu', self::placeLabel($json));
    cache::set('owntracks::addr::' . $this->getId(), $lat . ',' . $lon);
  }

  /* Nom du lieu (stade, magasin, école…) à partir de la même réponse OpenStreetMap */
  public static function placeLabel($json) {
    $types = array(
      'stadium' => 'Stade', 'pitch' => 'Terrain de sport', 'sports_centre' => 'Complexe sportif',
      'sports_hall' => 'Gymnase', 'swimming_pool' => 'Piscine', 'fitness_centre' => 'Salle de sport',
      'supermarket' => 'Supermarché', 'convenience' => 'Supérette', 'bakery' => 'Boulangerie',
      'mall' => 'Centre commercial', 'school' => 'École', 'kindergarten' => 'École maternelle',
      'college' => 'Lycée', 'university' => 'Université', 'restaurant' => 'Restaurant',
      'fast_food' => 'Restauration rapide', 'cafe' => 'Café', 'bar' => 'Bar', 'pharmacy' => 'Pharmacie',
      'hospital' => 'Hôpital', 'doctors' => 'Médecin', 'fuel' => 'Station-service', 'parking' => 'Parking',
      'park' => 'Parc', 'playground' => 'Aire de jeux', 'cinema' => 'Cinéma', 'townhall' => 'Mairie',
      'post_office' => 'Poste', 'bank' => 'Banque', 'station' => 'Gare', 'aerodrome' => 'Aéroport',
    );
    // Les rues, communes, quartiers ne sont pas des lieux
    $category = isset($json['category']) ? $json['category'] : '';
    if (in_array($category, array('highway', 'place', 'boundary', 'landuse', 'natural', 'waterway'))) {
      return '';
    }
    $type = isset($json['type']) ? $json['type'] : '';
    $name = isset($json['name']) ? trim($json['name']) : '';
    $label = isset($types[$type]) ? $types[$type] : '';
    if ($name != '') {
      // ex. "Stade Ernest-Wallon" ; "Super U (Supermarché)" si le type n'est pas déjà dans le nom
      return ($label != '' && stripos($name, $label) === false) ? $name . ' (' . $label . ')' : $name;
    }
    return $label;
  }

  /* Régions envoyées par OwnTracks (création d'une région ou export) */
  public function processWaypoints($data) {
    $list = array();
    if ($data['_type'] == 'waypoint') {
      $list[] = $data;
    } elseif (isset($data['waypoints']) && is_array($data['waypoints'])) {
      $list = $data['waypoints'];
    }
    // On garde aussi les zones complètes (onglet Zones), fusionnées par identifiant
    $zones = $this->getZones();
    $changed = false;
    foreach ($list as $wp) {
      if (!isset($wp['desc'])) {
        continue;
      }
      $this->ensurePlaceCmd($wp['desc']);
      if (!isset($wp['lat'], $wp['lon'])) {
        continue;
      }
      $zone = array(
        'name' => $wp['desc'],
        'lat'  => round(floatval($wp['lat']), 6),
        'lon'  => round(floatval($wp['lon']), 6),
        'rad'  => isset($wp['rad']) ? intval($wp['rad']) : 150,
        'tst'  => isset($wp['tst']) ? intval($wp['tst']) : time(),
      );
      $found = false;
      foreach ($zones as $i => $z) {
        // même région = même identifiant tst (plusieurs régions peuvent porter le même nom)
        if ((isset($z['tst']) && $z['tst'] == $zone['tst']) || (!isset($wp['tst']) && $z['name'] == $zone['name'])) {
          if ($z != $zone) {
            $zones[$i] = $zone;
            $changed = true;
          }
          $found = true;
          break;
        }
      }
      if (!$found) {
        $zones[] = $zone;
        $changed = true;
      }
    }
    if ($changed) {
      $this->setConfiguration('zones', $zones);
      $this->save(true);
      log::add('owntracks', 'info', $this->getHumanName() . ' zones de l\'appli enregistrées (' . count($zones) . ')');
    }
  }

  /* Zones de l'onglet Zones : [{name, lat, lon, rad, tst}] */
  public function getZones() {
    $zones = $this->getConfiguration('zones', array());
    return is_array($zones) ? array_values($zones) : array();
  }

  /* Nettoie les zones saisies dans Jeedom ; tst = identifiant de la région dans l'appli */
  public function preUpdate() {
    $clean = array();
    $tstUsed = array();
    foreach ($this->getZones() as $i => $z) {
      $name = isset($z['name']) ? trim($z['name']) : '';
      $lat = isset($z['lat']) ? floatval(str_replace(',', '.', $z['lat'])) : 0;
      $lon = isset($z['lon']) ? floatval(str_replace(',', '.', $z['lon'])) : 0;
      if ($name == '' || $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180 || ($lat == 0 && $lon == 0)) {
        continue;
      }
      $tst = (isset($z['tst']) && intval($z['tst']) > 0) ? intval($z['tst']) : time() + $i;
      while (in_array($tst, $tstUsed)) {
        $tst++;
      }
      $tstUsed[] = $tst;
      $rad = (isset($z['rad']) && intval($z['rad']) > 0) ? intval($z['rad']) : 150;
      $clean[] = array('name' => $name, 'lat' => round($lat, 6), 'lon' => round($lon, 6), 'rad' => $rad, 'tst' => $tst);
    }
    $this->setConfiguration('zones', $clean);
  }

  /* Message setWaypoints pour l'appli */
  public function buildWaypoints() {
    $list = array();
    foreach ($this->getZones() as $z) {
      $list[] = array('_type' => 'waypoint', 'desc' => $z['name'], 'lat' => $z['lat'], 'lon' => $z['lon'], 'rad' => $z['rad'], 'tst' => $z['tst']);
    }
    return array('_type' => 'waypoints', 'waypoints' => $list);
  }

  public function processPosition($data) {
    if (!isset($data['lat'], $data['lon'])) {
      return;
    }
    $lat = floatval($data['lat']);
    $lon = floatval($data['lon']);

    $this->checkAndUpdateCmd('latitude', $lat);
    $this->checkAndUpdateCmd('longitude', $lon);
    $this->checkAndUpdateCmd('coordonnees', $lat . ',' . $lon);
    $this->checkAndUpdateCmd('lien_maps', 'https://www.google.com/maps?q=' . $lat . ',' . $lon);
    if (isset($data['acc'])) {
      $this->checkAndUpdateCmd('precision', intval($data['acc']));
    }
    if (isset($data['batt'])) {
      $this->checkAndUpdateCmd('batterie', intval($data['batt']));
    }
    $tst = isset($data['tst']) ? intval($data['tst']) : time();
    $this->checkAndUpdateCmd('derniere_position', date('Y-m-d H:i:s', $tst));

    $home = self::homeCoords();
    if ($home !== null) {
      $this->checkAndUpdateCmd('distance', round(self::distance($lat, $lon, $home[0], $home[1]) / 1000, 2));
    } else {
      if (cache::byKey('owntracks::noCoordsWarn')->getValue(0) == 0) {
        log::add('owntracks', 'warning', 'Coordonnées de Jeedom non renseignées (Réglages > Système > Configuration > Général) : distance maison impossible');
        cache::set('owntracks::noCoordsWarn', 1, 3600);
      }
    }

    // Entrée / sortie d'une région OwnTracks : immédiat
    if ($data['_type'] == 'transition') {
      if (!isset($data['desc'], $data['event'])) {
        return;
      }
      $regions = $this->getRegions();
      if ($data['event'] == 'enter') {
        $regions[] = $data['desc'];
      } elseif ($data['event'] == 'leave') {
        $regions = array_diff($regions, array($data['desc']));
      }
      $this->setRegions($regions);
    } else {
      // Position périodique : liste complète des régions où se trouve le téléphone
      $this->setRegions((isset($data['inregions']) && is_array($data['inregions'])) ? $data['inregions'] : array());
    }

    // En dernier : l'appel OpenStreetMap ne retarde pas la présence
    $this->updateAddress($lat, $lon);
  }
}

class owntracksCmd extends cmd {
  public function execute($_options = array()) {
  }
}

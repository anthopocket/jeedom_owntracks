<?php
/* Point d'entrée OwnTracks (mode HTTP) :
 * https://TON_JEEDOM/plugins/owntracks/core/php/owntracks.php?id=ID_EQUIPEMENT&token=CLE_DU_TELEPHONE
 * L'ancienne URL (clé API du plugin) reste acceptée tant que le téléphone n'a pas basculé sur sa clé.
 */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
header('Content-Type: application/json');

function owntracks_deny($code, $msg) {
  log::add('owntracks', 'warning', $msg);
  http_response_code($code);
  echo '[]';
  die();
}

$eqLogic = eqLogic::byId(init('id'));
if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
  owntracks_deny(404, 'Équipement inconnu : ' . init('id'));
}

// --- Authentification
$token = (string) $eqLogic->getConfiguration('token', '');
$prev = (string) $eqLogic->getConfiguration('tokenPrev', '');
$given = (string) init('token');
$legacy = false;
$usedPrev = false;
if ($given != '' && $token != '' && hash_equals($token, $given)) {
  if ($eqLogic->getConfiguration('tokenUsed', 0) != 1 || $prev != '') {
    $eqLogic->setConfiguration('tokenUsed', 1);
    $eqLogic->setConfiguration('tokenPrev', '');
    $eqLogic->save(true);
    log::add('owntracks', 'info', $eqLogic->getHumanName() . ' le téléphone utilise sa propre clé');
  }
} elseif ($given != '' && $prev != '' && hash_equals($prev, $given)) {
  $usedPrev = true; // clé remplacée : acceptée une dernière fois pour envoyer la nouvelle URL
} elseif ($given == '' && $eqLogic->getConfiguration('tokenUsed', 0) != 1 && jeedom::apiAccess(init('apikey'), 'owntracks')) {
  $legacy = true; // ancienne URL avant migration
} else {
  owntracks_deny(401, $eqLogic->getHumanName() . ' accès refusé : clé invalide');
}

if ($eqLogic->getIsEnable() != 1) {
  owntracks_deny(403, $eqLogic->getHumanName() . ' équipement désactivé');
}

// --- Traitement du message
$data = json_decode(file_get_contents('php://input'), true);
if (is_array($data)) {
  log::add('owntracks', 'debug', $eqLogic->getHumanName() . ' reçu : ' . json_encode($data));
  $eqLogic->markAlive();
}
if (is_array($data) && isset($data['_type'])) {
  try {
    if (in_array($data['_type'], array('location', 'transition'))) {
      $eqLogic->processPosition($data);
    } elseif (in_array($data['_type'], array('waypoint', 'waypoints'))) {
      $eqLogic->processWaypoints($data);
    }
  } catch (Exception $e) {
    log::add('owntracks', 'error', $e->getMessage());
  }
}

// --- Réponse : tableau JSON, avec éventuellement des commandes pour l'appli
$reply = array();

// Bascule automatique vers l'URL avec la clé du téléphone
if ($legacy || $usedPrev) {
  $newUrl = $eqLogic->appUrl();
  $host = parse_url($newUrl, PHP_URL_HOST);
  if ($host != '' && isset($_SERVER['HTTP_HOST']) && strtolower($host) == strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']))) {
    $reply[] = array('_type' => 'cmd', 'action' => 'setConfiguration', 'configuration' => array('_type' => 'configuration', 'url' => $newUrl));
    log::add('owntracks', 'info', $eqLogic->getHumanName() . ' nouvelle URL envoyée à OwnTracks');
  } else {
    log::add('owntracks', 'warning', $eqLogic->getHumanName() . ' ancienne URL utilisée : copiez la nouvelle URL de l\'équipement dans OwnTracks');
  }
}

// Régions : sur demande ou une fois par jour
$askKey = 'owntracks::askWaypoints::' . $eqLogic->getId();
$lastKey = 'owntracks::lastWaypoints::' . $eqLogic->getId();
$last = intval(cache::byKey($lastKey)->getValue(0));
if (cache::byKey($askKey)->getValue(0) == 1 || (time() - $last) > 86400) {
  $reply[] = array('_type' => 'cmd', 'action' => 'waypoints');
  cache::set($askKey, 0);
  cache::set($lastKey, time());
  log::add('owntracks', 'debug', $eqLogic->getHumanName() . ' demande des régions à OwnTracks');
}

// Réglages de l'appli demandés depuis l'équipement
$confKey = 'owntracks::sendConfig::' . $eqLogic->getId();
if (cache::byKey($confKey)->getValue(0) == 1) {
  $reply[] = array('_type' => 'cmd', 'action' => 'setConfiguration', 'configuration' => $eqLogic->buildAppConfiguration());
  cache::set($confKey, 0);
  log::add('owntracks', 'info', $eqLogic->getHumanName() . ' configuration envoyée à OwnTracks : ' . json_encode($eqLogic->buildAppConfiguration()));
}

// Zones de Jeedom envoyées à l'appli
$wpKey = 'owntracks::sendWaypoints::' . $eqLogic->getId();
if (cache::byKey($wpKey)->getValue(0) == 1) {
  $waypoints = $eqLogic->buildWaypoints();
  $reply[] = array('_type' => 'cmd', 'action' => 'setWaypoints', 'waypoints' => $waypoints);
  cache::set($wpKey, 0);
  log::add('owntracks', 'info', $eqLogic->getHumanName() . ' ' . count($waypoints['waypoints']) . ' zone(s) envoyée(s) à OwnTracks');
}

echo json_encode($reply);

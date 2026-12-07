<?php
/* Point d'entrée OwnTracks (mode HTTP) :
 * https://TON_JEEDOM/plugins/owntracks/core/php/owntracks.php?apikey=XXX&id=ID_EQUIPEMENT
 */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
header('Content-Type: application/json');

if (!jeedom::apiAccess(init('apikey'), 'owntracks')) {
  http_response_code(401);
  echo '[]';
  die();
}

$eqLogic = eqLogic::byId(init('id'));
if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks' || $eqLogic->getIsEnable() != 1) {
  log::add('owntracks', 'warning', 'Équipement inconnu ou désactivé : ' . init('id'));
  echo '[]';
  die();
}

$data = json_decode(file_get_contents('php://input'), true);
log::add('owntracks', 'debug', $eqLogic->getHumanName() . ' reçu : ' . json_encode($data));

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

// OwnTracks attend un tableau JSON en réponse.
// On peut y glisser une commande : "waypoints" = l'appli renvoie toutes ses régions.
// Demandée via le bouton de l'équipement, ou automatiquement une fois par jour.
$reply = array();
$askKey = 'owntracks::askWaypoints::' . $eqLogic->getId();
$lastKey = 'owntracks::lastWaypoints::' . $eqLogic->getId();
$last = intval(cache::byKey($lastKey)->getValue(0));
if (cache::byKey($askKey)->getValue(0) == 1 || (time() - $last) > 86400) {
  $reply[] = array('_type' => 'cmd', 'action' => 'waypoints');
  cache::set($askKey, 0);
  cache::set($lastKey, time());
  log::add('owntracks', 'debug', $eqLogic->getHumanName() . ' demande des régions à OwnTracks');
}
// Nouvelle configuration de l'appli demandée depuis l'équipement
$confKey = 'owntracks::sendConfig::' . $eqLogic->getId();
if (cache::byKey($confKey)->getValue(0) == 1) {
  $reply[] = array('_type' => 'cmd', 'action' => 'setConfiguration', 'configuration' => $eqLogic->buildAppConfiguration());
  cache::set($confKey, 0);
  log::add('owntracks', 'info', $eqLogic->getHumanName() . ' configuration envoyée à OwnTracks : ' . json_encode($eqLogic->buildAppConfiguration()));
}
echo json_encode($reply);

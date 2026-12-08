<?php
try {
  require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
  include_file('core', 'authentification', 'php');
  if (!isConnect('admin')) {
    throw new Exception(__('401 - Accès non autorisé', __FILE__));
  }
  ajax::init();

  if (init('action') == 'removeCmd') {
    $cmd = cmd::byId(init('id'));
    if (!is_object($cmd)) {
      throw new Exception(__('Commande introuvable', __FILE__) . ' : ' . init('id'));
    }
    $eqLogic = $cmd->getEqLogic();
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Cette commande n\'appartient pas à OwnTracks', __FILE__));
    }
    if (strpos($cmd->getLogicalId(), 'lieu_') !== 0) {
      throw new Exception(__('Seules les commandes de lieux peuvent être supprimées', __FILE__));
    }
    $eqLogic->forgetPlace($cmd->getConfiguration('placeName'));
    log::add('owntracks', 'info', $eqLogic->getHumanName() . ' lieu supprimé : ' . $cmd->getConfiguration('placeName'));
    $cmd->remove();
    ajax::success();
  }

  if (init('action') == 'askWaypoints') {
    $eqLogic = eqLogic::byId(init('id'));
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Équipement introuvable', __FILE__));
    }
    cache::set('owntracks::askWaypoints::' . $eqLogic->getId(), 1);
    ajax::success();
  }

  if (init('action') == 'sendConfig') {
    $eqLogic = eqLogic::byId(init('id'));
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Équipement introuvable', __FILE__));
    }
    cache::set('owntracks::sendConfig::' . $eqLogic->getId(), 1);
    ajax::success();
  }

  if (init('action') == 'newToken') {
    $eqLogic = eqLogic::byId(init('id'));
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Équipement introuvable', __FILE__));
    }
    // L'ancienne clé reste valable pour un seul échange, le temps d'envoyer la nouvelle URL à l'appli
    $eqLogic->setConfiguration('tokenPrev', $eqLogic->getConfiguration('token'));
    $eqLogic->setConfiguration('token', config::genKey(32));
    $eqLogic->save(true);
    log::add('owntracks', 'info', $eqLogic->getHumanName() . ' nouvelle clé générée');
    ajax::success(array('url' => $eqLogic->appUrl()));
  }

  if (init('action') == 'sendWaypoints') {
    $eqLogic = eqLogic::byId(init('id'));
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Équipement introuvable', __FILE__));
    }
    if (count($eqLogic->getZones()) == 0) {
      throw new Exception(__('Aucune zone à envoyer : ajoutez des zones puis sauvegardez', __FILE__));
    }
    cache::set('owntracks::sendWaypoints::' . $eqLogic->getId(), 1);
    ajax::success();
  }

  if (init('action') == 'position') {
    $eqLogic = eqLogic::byId(init('id'));
    if (!is_object($eqLogic) || $eqLogic->getEqType_name() != 'owntracks') {
      throw new Exception(__('Équipement introuvable', __FILE__));
    }
    $lat = $eqLogic->getCmd(null, 'latitude');
    $lon = $eqLogic->getCmd(null, 'longitude');
    if (!is_object($lat) || !is_object($lon) || $lat->execCmd() === '' || $lon->execCmd() === '') {
      throw new Exception(__('Aucune position reçue du téléphone', __FILE__));
    }
    ajax::success(array('lat' => $lat->execCmd(), 'lon' => $lon->execCmd()));
  }

  throw new Exception(__('Aucune méthode correspondante à', __FILE__) . ' : ' . init('action'));
} catch (Exception $e) {
  ajax::error(displayException($e), $e->getCode());
}

<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function owntracks_install() {
}

function owntracks_update() {
  foreach (eqLogic::byType('owntracks') as $eqLogic) {
    if ($eqLogic->getConfiguration('watchdogHours', '') === '') {
      $eqLogic->setConfiguration('watchdogHours', 2);
    }
    foreach (owntracks::$appDefaults as $key => $value) {
      if ($eqLogic->getConfiguration('app_' . $key, '') === '') {
        $eqLogic->setConfiguration('app_' . $key, $value);
      }
    }
    $eqLogic->save();
    foreach ($eqLogic->getCmd('info') as $cmd) {
      if (strpos($cmd->getLogicalId(), 'lieu_') === 0 && $cmd->getConfiguration('placeName') != '') {
        $eqLogic->ensurePlaceCmd($cmd->getConfiguration('placeName'));
      }
    }
  }
}

function owntracks_remove() {
}

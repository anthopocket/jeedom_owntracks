<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
  include_file('desktop', '404', 'php');
  die();
}
?>
<form class="form-horizontal">
  <fieldset>
    <div class="form-group">
      <label class="col-sm-3 control-label">{{Adresse externe de Jeedom}}
        <sup><i class="fas fa-question-circle tooltips" title="{{Adresse joignable depuis le téléphone en 4G. Vide = adresse externe de la configuration Jeedom.}}"></i></sup>
      </label>
      <div class="col-sm-7">
        <input class="configKey form-control" data-l1key="externalUrl" placeholder="https://monjeedom.ddns.net">
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-3 control-label">{{Nom de la région maison}}
        <sup><i class="fas fa-question-circle tooltips" title="{{Nom exact de la région OwnTracks qui correspond à la maison (commande Présence).}}"></i></sup>
      </label>
      <div class="col-sm-7">
        <input class="configKey form-control" data-l1key="homeName" placeholder="Maison">
        <span class="help-block">{{Les zones se créent uniquement dans OwnTracks (menu Régions). Chaque nom reçu crée automatiquement sa commande.}}</span>
      </div>
    </div>
  </fieldset>
</form>

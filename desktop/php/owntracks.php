<?php
if (!isConnect('admin')) {
  throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('owntracks');
sendVarToJS('eqType', $plugin->getId());
sendVarToJS('owntracks_url', owntracks::baseUrl());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
  <div class="col-xs-12 eqLogicThumbnailDisplay">
    <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
    <div class="eqLogicThumbnailContainer">
      <div class="cursor eqLogicAction logoPrimary" data-action="add">
        <i class="fas fa-plus-circle"></i><br><span>{{Ajouter}}</span>
      </div>
      <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
        <i class="fas fa-wrench"></i><br><span>{{Configuration}}</span>
      </div>
    </div>
    <legend><i class="fas fa-map-marker-alt"></i> {{Mes téléphones}}</legend>
    <div class="input-group" style="margin:5px;">
      <input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">
      <div class="input-group-btn">
        <a id="bt_resetSearch" class="btn roundedRight" style="width:30px"><i class="fas fa-times"></i></a>
      </div>
    </div>
    <div class="eqLogicThumbnailContainer">
      <?php
      foreach ($eqLogics as $eqLogic) {
        $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
        echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
        echo '<img src="' . $plugin->getPathImgIcon() . '">';
        echo '<br><span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
        echo '</div>';
      }
      ?>
    </div>
  </div>

  <div class="col-xs-12 eqLogic" style="display: none;">
    <div class="input-group pull-right" style="display:inline-flex;">
      <span class="input-group-btn">
        <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span></a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
      </span>
    </div>
    <ul class="nav nav-tabs" role="tablist">
      <li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
      <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
      <li role="presentation"><a href="#zonetab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-draw-polygon"></i> {{Zones}}</a></li>
      <li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
    </ul>
    <div class="tab-content">
      <div role="tabpanel" class="tab-pane active" id="eqlogictab">
        <form class="form-horizontal">
          <fieldset>
            <div class="col-lg-7">
              <legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Nom du téléphone}}</label>
                <div class="col-sm-6">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                  <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Ex : Téléphone papa}}">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Objet parent}}</label>
                <div class="col-sm-6">
                  <select class="eqLogicAttr form-control" data-l1key="object_id">
                    <option value="">{{Aucun}}</option>
                    <?php
                    foreach (jeeObject::buildTree(null, false) as $object) {
                      echo '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Options}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">{{Adresse en clair}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Adresse calculée via OpenStreetMap, seulement si tu as bougé de plus de 100 m.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="address" checked>{{Activer}}</label>
                </div>
              </div>
              <legend><i class="fas fa-shield-alt"></i> {{Surveillance}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Téléphone muet après (h)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{La commande Téléphone muet passe à 1 si aucun message n'arrive pendant ce délai (téléphone éteint, appli arrêtée). 0 = désactivé.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" step="0.5" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="watchdogHours" placeholder="2">
                </div>
              </div>
              <legend><i class="fas fa-mobile-alt"></i> {{Réglages de l'appli OwnTracks}}</legend>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Mode de suivi}}</label>
                <div class="col-sm-6">
                  <select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_monitoring">
                    <option value="1">{{Significatif (conseillé)}}</option>
                    <option value="2">{{Déplacement (GPS fréquent)}}</option>
                    <option value="0">{{Manuel (entrées/sorties seulement)}}</option>
                    <option value="-1">{{Silencieux}}</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Intervalle (s)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Intervalle minimum entre deux positions en mode Significatif.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_locatorInterval" placeholder="1200">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Déplacement minimum (m)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Distance minimale parcourue pour envoyer une position.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_locatorDisplacement" placeholder="500">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Ping (min)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Position envoyée même à l'arrêt toutes les X minutes.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_ping" placeholder="20">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Vitesse max plausible (km/h)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Ignore les sauts de position aberrants. 0 = désactivé.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_maxImplausibleSpeedKmh" placeholder="300">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Précision min (m)}}
                  <sup><i class="fas fa-question-circle tooltips" title="{{Ignore les positions moins précises. 0 = désactivé.}}"></i></sup>
                </label>
                <div class="col-sm-6">
                  <input type="number" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="app_ignoreInaccurateLocations" placeholder="500">
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{GPS en mode Significatif}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="app_useGNSSInSignificantMonitoringMode">{{Activer (consomme plus)}}</label>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label">{{Notifications d'entrée/sortie}}</label>
                <div class="col-sm-6">
                  <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="app_notificationEvents">{{Activer}}</label>
                </div>
              </div>
              <div class="form-group">
                <label class="col-sm-4 control-label"></label>
                <div class="col-sm-6">
                  <a class="btn btn-primary btn-sm" id="bt_owntracksSendConfig"><i class="fas fa-paper-plane"></i> {{Envoyer à l'appli}}</a>
                  <span class="help-block">{{Sauvegarder d'abord. Appliqué au prochain envoi de position d'OwnTracks. Nécessite « Configuration à distance » activé dans l'appli.}}</span>
                </div>
              </div>
            </div>

            <div class="col-lg-5">
              <legend><i class="fas fa-mobile-alt"></i> {{Connexion OwnTracks}}</legend>
              <div class="form-group">
                <label class="col-sm-3 control-label">{{URL}}</label>
                <div class="col-sm-9">
                  <textarea id="owntracks_eqUrl" class="form-control" rows="4" readonly></textarea>
                </div>
              </div>
              <div class="form-group">
                <div class="col-sm-12">
                  <p>{{Dans OwnTracks : Préférences > Connexion > Mode HTTP, puis coller cette URL dans Hôte. Elle contient la clé propre à ce téléphone : ne la partagez pas.}}</p>
                  <p><a class="btn btn-warning btn-sm" id="bt_owntracksNewToken"><i class="fas fa-key"></i> {{Changer la clé}}</a></p>
                  <p><a class="btn btn-primary btn-sm" id="bt_geoAskWaypoints"><i class="fas fa-sync"></i> {{Récupérer les régions de l'appli}}</a></p>
                  <p>{{Les régions arrivent au prochain envoi de position d'OwnTracks (ou envoie une position depuis l'appli). Synchro automatique une fois par jour. Nécessite « Commandes à distance » activé dans OwnTracks.}}</p>
                  <p>{{Crée tes zones dans OwnTracks (menu Régions), dont une nommée Maison. Chaque lieu apparaît tout seul dans l'onglet Commandes à la première entrée/sortie.}}</p>
                </div>
              </div>
            </div>
          </fieldset>
        </form>
      </div>

      <div role="tabpanel" class="tab-pane" id="zonetab">
        <br>
        <div class="input-group pull-right" style="display:inline-flex;">
          <span class="input-group-btn">
            <a class="btn btn-sm btn-default roundedLeft" id="bt_owntracksAddZone"><i class="fas fa-plus-circle"></i> {{Ajouter une zone}}</a><a class="btn btn-sm btn-default" id="bt_owntracksAddZoneHere"><i class="fas fa-map-marker-alt"></i> {{Ajouter à ma position}}</a><a class="btn btn-sm btn-primary roundedRight" id="bt_owntracksSendZones"><i class="fas fa-paper-plane"></i> {{Envoyer à l'appli}}</a>
          </span>
        </div>
        <p>{{Les zones de l'appli arrivent ici avec « Récupérer les régions ». Modifier ou ajouter, sauvegarder, puis « Envoyer à l'appli » : appliqué au prochain message d'OwnTracks. Une zone supprimée ici doit aussi être supprimée dans l'appli. Coordonnées : appui long dans Google Maps.}}</p>
        <table id="table_zones" class="table table-bordered table-condensed">
          <thead>
            <tr>
              <th>{{Nom}}</th>
              <th style="width:160px;">{{Latitude}}</th>
              <th style="width:160px;">{{Longitude}}</th>
              <th style="width:120px;">{{Rayon (m)}}</th>
              <th style="width:110px;">{{Action}}</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>

      <div role="tabpanel" class="tab-pane" id="commandtab">
        <div class="table-responsive">
          <table id="table_cmd" class="table table-bordered table-condensed">
            <thead>
              <tr>
                <th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
                <th>{{Nom}}</th>
                <th>{{Type}}</th>
                <th>{{État}}</th>
                <th>{{Options}}</th>
                <th style="min-width:80px;width:200px;">{{Action}}</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_file('desktop', 'owntracks', 'js', 'owntracks'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>

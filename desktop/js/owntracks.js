/* JS natif (sans jQuery) */

function printEqLogic(_eqLogic) {
  const el = document.getElementById('owntracks_eqUrl')
  if (!el) return
  const token = (_eqLogic && _eqLogic.configuration) ? init(_eqLogic.configuration.token) : ''
  el.value = (_eqLogic && _eqLogic.id && token != '') ? owntracks_url + '?id=' + _eqLogic.id + '&token=' + token : 'Sauvegarde d\'abord l\'équipement'
}

function addCmdToTable(_cmd) {
  if (!isset(_cmd)) var _cmd = { configuration: {} }
  if (!isset(_cmd.configuration)) _cmd.configuration = {}

  let tr = '<td class="hidden-xs"><span class="cmdAttr" data-l1key="id"></span></td>'
  tr += '<td><input class="cmdAttr form-control input-sm" data-l1key="name" style="width:220px;"></td>'
  tr += '<td>'
  tr += '<input class="cmdAttr form-control input-sm" data-l1key="type" readonly style="width:80px;display:inline-block;"> '
  tr += '<input class="cmdAttr form-control input-sm" data-l1key="subType" readonly style="width:90px;display:inline-block;">'
  tr += '</td>'
  tr += '<td><span class="cmdAttr" data-l1key="htmlstate"></span></td>'
  tr += '<td>'
  tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked>{{Afficher}}</label> '
  tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized">{{Historiser}}</label>'
  tr += '</td>'
  tr += '<td>'
  if (is_numeric(_cmd.id)) {
    tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> '
    if (init(_cmd.type) == 'action') {
      tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>'
    }
  }
  if (init(_cmd.logicalId).indexOf('lieu_') === 0) {
    tr += '<i class="fas fa-minus-circle pull-right cursor geoRemoveCmd" title="{{Supprimer ce lieu}}"></i>'
  }
  tr += '</td>'

  const newRow = document.createElement('tr')
  newRow.innerHTML = tr
  newRow.classList.add('cmd')
  newRow.setAttribute('data-cmd_id', init(_cmd.id))
  document.querySelector('#table_cmd tbody').appendChild(newRow)
  newRow.setJeeValues(_cmd, '.cmdAttr')
}

/* Suppression immédiate d'une commande de lieu */
document.getElementById('table_cmd').addEventListener('click', function(event) {
  const btn = event.target.closest('.geoRemoveCmd')
  if (!btn) return
  const row = btn.closest('tr')
  const id = row.getAttribute('data-cmd_id')
  const name = row.querySelector('.cmdAttr[data-l1key="name"]').value
  const doRemove = function() {
    domUtils.ajax({
      type: 'POST',
      url: 'plugins/owntracks/core/ajax/owntracks.ajax.php',
      data: { action: 'removeCmd', id: id },
      dataType: 'json',
      global: false,
      error: function(request, status, error) { handleAjaxError(request, status, error) },
      success: function(data) {
        if (data.state != 'ok') {
          jeedomUtils.showAlert({ message: data.result, level: 'danger' })
          return
        }
        row.remove()
        jeedomUtils.showAlert({ message: 'Lieu supprimé : ' + name, level: 'success' })
      }
    })
  }
  const msg = 'Supprimer le lieu « ' + name + ' » ? Il reviendra si OwnTracks renvoie encore cette région.'
  if (typeof jeeDialog !== 'undefined' && jeeDialog.confirm) {
    jeeDialog.confirm(msg, function(result) { if (result) doRemove() })
  } else if (confirm(msg)) {
    doRemove()
  }
})

/* Demande à OwnTracks de renvoyer toutes ses régions (au prochain contact) */
document.getElementById('bt_geoAskWaypoints').addEventListener('click', function() {
  const id = document.querySelector('.eqLogicAttr[data-l1key="id"]').value
  if (!id) return
  domUtils.ajax({
    type: 'POST',
    url: 'plugins/owntracks/core/ajax/owntracks.ajax.php',
    data: { action: 'askWaypoints', id: id },
    dataType: 'json',
    global: false,
    error: function(request, status, error) { handleAjaxError(request, status, error) },
    success: function(data) {
      if (data.state != 'ok') {
        jeedomUtils.showAlert({ message: data.result, level: 'danger' })
        return
      }
      jeedomUtils.showAlert({ message: 'Demande enregistrée : envoie une position depuis OwnTracks, puis recharge la page.', level: 'success' })
    }
  })
})

/* Envoie les réglages de l'équipement à l'appli OwnTracks (au prochain contact) */
document.getElementById('bt_owntracksSendConfig').addEventListener('click', function() {
  const id = document.querySelector('.eqLogicAttr[data-l1key="id"]').value
  if (!id) return
  domUtils.ajax({
    type: 'POST',
    url: 'plugins/owntracks/core/ajax/owntracks.ajax.php',
    data: { action: 'sendConfig', id: id },
    dataType: 'json',
    global: false,
    error: function(request, status, error) { handleAjaxError(request, status, error) },
    success: function(data) {
      if (data.state != 'ok') {
        jeedomUtils.showAlert({ message: data.result, level: 'danger' })
        return
      }
      jeedomUtils.showAlert({ message: 'Configuration prête : elle sera appliquée au prochain envoi de position d\'OwnTracks.', level: 'success' })
    }
  })
})

/* Nouvelle clé : l'appli reçoit automatiquement la nouvelle URL au prochain message */
document.getElementById('bt_owntracksNewToken').addEventListener('click', function() {
  const id = document.querySelector('.eqLogicAttr[data-l1key="id"]').value
  if (!id) return
  const doIt = function() {
    domUtils.ajax({
      type: 'POST',
      url: 'plugins/owntracks/core/ajax/owntracks.ajax.php',
      data: { action: 'newToken', id: id },
      dataType: 'json',
      global: false,
      error: function(request, status, error) { handleAjaxError(request, status, error) },
      success: function(data) {
        if (data.state != 'ok') {
          jeedomUtils.showAlert({ message: data.result, level: 'danger' })
          return
        }
        document.getElementById('owntracks_eqUrl').value = data.result.url
        jeedomUtils.showAlert({ message: 'Nouvelle clé : OwnTracks recevra la nouvelle URL à son prochain message.', level: 'success' })
      }
    })
  }
  const msg = 'Générer une nouvelle clé ? L\'ancienne URL ne fonctionnera plus après le prochain message du téléphone.'
  if (typeof jeeDialog !== 'undefined' && jeeDialog.confirm) {
    jeeDialog.confirm(msg, function(result) { if (result) doIt() })
  } else if (confirm(msg)) {
    doIt()
  }
})

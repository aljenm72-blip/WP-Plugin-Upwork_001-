(function() {
  'use strict';
  var chatoyerBundTool = typeof window.chatoyerBundTool !== 'undefined' ? window.chatoyerBundTool : {};
  var ajaxUrl = chatoyerBundTool.ajaxUrl || '';
  var nonce = chatoyerBundTool.nonce || '';
  var chemicalDataUrl = chatoyerBundTool.chemicalDataUrl || '';

  function fmtLitres(n) { return Math.round(n).toLocaleString('en-AU') + ' L'; }
  function fmtMetres(n) { return (Math.round(n * 10) / 10).toFixed(1) + ' m'; }

  function hasMaxOneDecimal(val) {
    var s = String(val);
    var parts = s.split('.');
    return parts.length === 1 || (parts[1] && parts[1].length <= 1);
  }
  function normaliseOneDecimalInput(el) {
    var v = el.value;
    if (v === '' || v === null) return;
    var n = Number(v);
    if (!Number.isFinite(n)) return;
    el.value = (Math.round(n * 10) / 10).toFixed(1);
  }

  function toggleSimple(toggleEl, panelEl, chevEl) {
    var open = panelEl.style.display === 'block';
    panelEl.style.display = open ? 'none' : 'block';
    toggleEl.setAttribute('aria-expanded', String(!open));
    if (chevEl) chevEl.textContent = open ? '\u25BE' : '\u25B4';
  }

  function runInit(chemicalData) {
    chemicalData = chemicalData || {};
    var asToggle = document.getElementById('asToggle');
    var asPanel = document.getElementById('asPanel');
    var asChev = document.getElementById('asChev');
    var asTbody = document.getElementById('asTbody');
    var asResults = document.getElementById('asResults');
    var asValidation = document.getElementById('asValidation');

    function asMakeRow(required) {
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><input type="number" min="0" step="1" placeholder="e.g. 205" class="asVol" ' + (required ? 'required' : '') + ' /></td>' +
        '<td><input type="number" min="1" step="1" placeholder="e.g. 4" class="asQty" ' + (required ? 'required' : '') + ' /></td>' +
        '<td style="text-align:right">' + (required ? '<span class="hint">Required</span>' : '<button type="button" class="btn danger small asRemove">Remove</button>') + '</td>';
      tr.querySelectorAll('input').forEach(function(i) { i.addEventListener('input', asCalc); });
      var rm = tr.querySelector('.asRemove');
      if (rm) rm.addEventListener('click', function() { tr.remove(); asCalc(); });
      return tr;
    }

    function asSeed() {
      asTbody.innerHTML = '';
      asTbody.appendChild(asMakeRow(true));
      asTbody.appendChild(asMakeRow(false));
      asCalc();
    }

    function asCalc() {
      var rows = Array.prototype.slice.call(asTbody.querySelectorAll('tr')).map(function(tr) {
        var v = tr.querySelector('.asVol').value;
        var q = tr.querySelector('.asQty').value;
        return { vol: v === '' ? null : +v, qty: q === '' ? null : +q };
      });
      var first = rows[0];
      var firstOk = first && first.vol && first.vol > 0 && first.qty && first.qty >= 1;
      asValidation.style.display = firstOk ? 'none' : 'block';
      asResults.style.display = firstOk ? 'block' : 'none';
      if (!firstOk) { asResults.innerHTML = ''; return; }
      var valid = rows.filter(function(r) { return r.vol && r.vol > 0 && r.qty && r.qty >= 1; });
      var total = 0, largest = 0;
      valid.forEach(function(r) {
        total += r.vol * r.qty;
        if (r.vol > largest) largest = r.vol;
      });
      var r110 = 1.10 * largest, r25 = 0.25 * total;
      asResults.innerHTML = '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">' +
        '<div style="font-weight:800;color:#0b4a5a">AS1940 Containment Requirement</div>' +
        '<div class="pill pill-min">' + fmtLitres(Math.max(r110, r25)) + ' minimum</div></div>' +
        '<div style="margin-top:10px"><table style="width:100%;border-collapse:collapse">' +
        '<thead><tr><th style="border-bottom:1px solid #eef2f7;padding:8px 10px;text-align:left">Item</th><th style="border-bottom:1px solid #eef2f7;padding:8px 10px;text-align:left">Result</th></tr></thead><tbody>' +
        '<tr><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">Total liquid volume</td><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">' + fmtLitres(total) + '</td></tr>' +
        '<tr><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">Largest liquid volume</td><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">' + fmtLitres(largest) + '</td></tr>' +
        '<tr><td colspan="2" style="padding:8px 10px;font-weight:700;border-bottom:1px solid #eef2f7">AS1940 WORKINGS</td></tr>' +
        '<tr><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">110% of largest</td><td style="padding:8px 10px;border-bottom:1px solid #eef2f7;' + (r110 >= r25 ? 'background:var(--greenBg);border-left:4px solid var(--greenBorder)' : '') + '">' + fmtLitres(r110) + '</td></tr>' +
        '<tr><td style="padding:8px 10px">25% of total</td><td style="padding:8px 10px;' + (r25 > r110 ? 'background:var(--greenBg);border-left:4px solid var(--greenBorder)' : '') + '">' + fmtLitres(r25) + '</td></tr>' +
        '</tbody></table></div><div class="fine" style="margin-top:8px">Minimum required containment capacity is the greater of the two values above.</div>';
    }

    document.getElementById('asAdd').addEventListener('click', function() {
      asTbody.appendChild(asMakeRow(false));
      var last = asTbody.querySelector('tr:last-child .asVol');
      if (last) last.focus();
    });
    document.getElementById('asClear').addEventListener('click', asSeed);
    if (asToggle) { asToggle.addEventListener('click', function() { toggleSimple(asToggle, asPanel, asChev); }); asToggle.addEventListener('keydown', function(e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleSimple(asToggle, asPanel, asChev); } }); }

    var matToggle = document.getElementById('matToggle');
    var matPanel = document.getElementById('matPanel');
    var matChev = document.getElementById('matChev');
    if (matToggle) { matToggle.addEventListener('click', function() { toggleSimple(matToggle, matPanel, matChev); }); matToggle.addEventListener('keydown', function(e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleSimple(matToggle, matPanel, matChev); } }); }

    var chemicalSelect = document.getElementById('chemical');
    var chemResult = document.getElementById('chemResult');
    Object.keys(chemicalData).sort(function(a, b) { return a.localeCompare(b); }).forEach(function(chem) {
      var option = document.createElement('option');
      option.value = chem;
      option.textContent = chem;
      chemicalSelect.appendChild(option);
    });

    function evalXR5(r) {
      if (r === 'A') return { text: 'Recommended (little/no effect)', cls: 'recommended' };
      if (r === 'B') return { text: 'Use with caution (minor/moderate effect)', cls: 'caution' };
      if (r === 'C') return { text: 'Use with caution (severe effect)', cls: 'caution' };
      if (r === 'T' || r === 'N' || r === null) return { text: 'Likely acceptable (limited data) — consult', cls: 'caution' };
      return { text: 'Not recommended', cls: 'not-recommended' };
    }
    function evalPVC(r) {
      if (r === 'A') return { text: 'Recommended (medium/long term)', cls: 'recommended' };
      if (r === 'B') return { text: 'Use with caution (short-term recommended)', cls: 'caution' };
      if (r === 'N' || r === null) return { text: 'Likely acceptable (limited data; short-term) — consult', cls: 'caution' };
      return { text: 'Not recommended', cls: 'not-recommended' };
    }

    chemicalSelect.addEventListener('change', function() {
      var chem = chemicalSelect.value;
      chemResult.innerHTML = '';
      if (!chem) return;
      if (chem === '__CONSULT__') {
        chemResult.innerHTML = '<div style="font-weight:800;margin-bottom:6px">Consult Chatoyer</div><div class="fine" style="font-style:normal">This chemical is not listed. Please attach relevant SDS (one or more) below, or add details in the notes.</div>';
        return;
      }
      var ratings = chemicalData[chem] || {};
      var xr = ratings.XR5 !== undefined ? ratings.XR5 : null;
      var pv = ratings.PVC !== undefined ? ratings.PVC : null;
      var xrE = evalXR5(xr);
      var pvE = evalPVC(pv);
      chemResult.innerHTML = '<div style="font-weight:800;margin-bottom:8px">' + chem + '</div>' +
        '<table style="width:100%;border-collapse:collapse"><thead><tr><th style="border-bottom:1px solid #eef2f7;padding:8px 10px;text-align:left">Material</th><th style="border-bottom:1px solid #eef2f7;padding:8px 10px;text-align:left">Recommendation</th></tr></thead><tbody>' +
        '<tr><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">XR‑5</td><td style="padding:8px 10px;border-bottom:1px solid #eef2f7"><span class="' + xrE.cls + '">' + xrE.text + '</span></td></tr>' +
        '<tr><td style="padding:8px 10px;border-bottom:1px solid #eef2f7">PVC 900gsm</td><td style="padding:8px 10px;border-bottom:1px solid #eef2f7"><span class="' + pvE.cls + '">' + pvE.text + '</span></td></tr>' +
        '<tr><td style="padding:8px 10px">PVC 1370gsm</td><td style="padding:8px 10px"><span class="' + pvE.cls + '">' + pvE.text + '</span></td></tr></tbody></table>';
    });

    var lengthEl = document.getElementById('length');
    var widthEl = document.getElementById('width');
    var heightEl = document.getElementById('height');
    var materialEl = document.getElementById('material');
    var qtyEl = document.getElementById('qty');
    var calcBox = document.getElementById('calc');
    var capOut = document.getElementById('capOut');
    var fpOut = document.getElementById('fpOut');

    function compute() {
      var L = parseFloat(lengthEl.value);
      var W = parseFloat(widthEl.value);
      var Hm = parseFloat(heightEl.value);
      if (!L || !W || !Hm || L < 1 || W < 1 || L > 20 || W > 20 || !hasMaxOneDecimal(lengthEl.value) || !hasMaxOneDecimal(widthEl.value)) {
        calcBox.style.display = 'none';
        return;
      }
      var H = Hm / 1000;
      var litres = L * W * H * 1000;
      calcBox.style.display = 'block';
      capOut.textContent = fmtLitres(litres);
      var allowance = (Math.round(Hm) === 500) ? 0.9 : 0.7;
      fpOut.textContent = fmtMetres(L + allowance) + ' × ' + fmtMetres(W + allowance);
      var fpPill = document.getElementById('fpPill');
      if (fpPill) fpPill.textContent = '+' + allowance.toFixed(1) + ' m each direction';
    }
    [lengthEl, widthEl].forEach(function(el) {
      el.addEventListener('input', compute);
      el.addEventListener('blur', function() { normaliseOneDecimalInput(el); compute(); });
    });
    heightEl.addEventListener('change', compute);

    var accessories = [
      { key: 'Ground Mat', desc: 'Ground mats provide additional longevity for the bund and protect it against abrasion and punctures.' },
      { key: 'Track Belt', desc: 'Track belts lie inside the bund and act as a "buffer" between a vehicle\'s tyres and the bund surface.' },
      { key: 'Drain Port', desc: 'Drain port for attaching compatible drainage fittings (e.g. for controlled emptying or connection to a hose).' },
      { key: 'Self Bailer', desc: 'Self-bailers passively filter hydrocarbons from stormwater in outdoor containment products.' },
      { key: 'Hose Stand', desc: 'Keeps hoses off containment berm sidewalls—helps maintain structural integrity and effective capacity.' },
      { key: 'Repair Kit', desc: '1 × roller, 2 × 0.3 m² pieces of material, 1 × 2.5 m adhesive tape.' }
    ];
    function accessoriesLabel(arr) { return (!arr || !arr.length) ? 'None' : arr.join(', '); }

    document.addEventListener('click', function(e) {
      if (!e.target.closest('.info')) document.querySelectorAll('.info.open').forEach(function(x) { x.classList.remove('open'); });
    });

    var cfgTbody = document.getElementById('cfgTbody');
    var cfgErr = document.getElementById('cfgErr');
    var configs = [];

    function renderConfigs() {
      cfgTbody.innerHTML = '';
      if (configs.length === 0) { cfgTbody.innerHTML = '<tr><td colspan="7" class="fine">No configurations added yet.</td></tr>'; return; }
      configs.forEach(function(c, idx) {
        var tr = document.createElement('tr');
        tr.innerHTML = '<td>' + (idx + 1) + '</td><td>' + c.internal + '</td><td>' + c.material + '</td><td>' + c.capacity + '</td><td>' + c.footprint + '</td><td>' + c.qty + '</td><td><div style="display:flex;flex-direction:column;gap:8px;align-items:flex-end"><div class="mini acc-summary" style="text-align:right"><strong>' + accessoriesLabel(c.accessories) + '</strong></div><div class="row-actions"><button type="button" class="btn secondary small" data-action="editAcc">Add accessories</button><button type="button" class="btn danger small" data-action="remove">Remove</button></div></div></td>';
        cfgTbody.appendChild(tr);
        var editRow = document.createElement('tr');
        editRow.style.display = 'none';
        var td = document.createElement('td');
        td.colSpan = 7;
        td.innerHTML = '<div class="inline-panel"><div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap"><div style="font-weight:800">Accessories for line ' + (idx + 1) + '</div><div class="row-actions"><button type="button" class="btn secondary small" data-action="done">Done</button></div></div><div class="hint" style="margin-top:6px">Accessories are quoted against this specific bund configuration.</div><div class="acc-grid" style="margin-top:10px" id="accGrid_' + c.id + '"></div></div>';
        editRow.appendChild(td);
        cfgTbody.appendChild(editRow);

        function renderAccEditor() {
          var grid = td.querySelector('#accGrid_' + c.id);
          if (!grid) return;
          grid.innerHTML = '';
          accessories.forEach(function(a) {
            var item = document.createElement('div');
            item.className = 'acc-item';
            var id = 'acc_' + c.id + '_' + a.key.replace(/\s+/g, '_');
            var checked = c.accessories.indexOf(a.key) !== -1 ? 'checked' : '';
            item.innerHTML = '<input type="checkbox" id="' + id + '" ' + checked + ' /><div style="flex:1"><div class="acc-label">' + a.key + '</div></div><div class="info"><button type="button" aria-label="Info for ' + a.key + '">i</button><div class="tooltip">' + a.desc + '</div></div>';
            var cb = item.querySelector('input');
            cb.addEventListener('change', function() {
              if (cb.checked) { if (c.accessories.indexOf(a.key) === -1) c.accessories.push(a.key); } else { c.accessories = c.accessories.filter(function(x) { return x !== a.key; }); }
              tr.querySelector('.mini strong').textContent = accessoriesLabel(c.accessories);
            });
            var info = item.querySelector('.info');
            info.querySelector('button').addEventListener('click', function(e) {
              e.preventDefault();
              document.querySelectorAll('.info.open').forEach(function(x) { if (x !== info) x.classList.remove('open'); });
              info.classList.toggle('open');
            });
            grid.appendChild(item);
          });
        }
        renderAccEditor();
        tr.querySelector('[data-action="editAcc"]').addEventListener('click', function(e) {
          var btn = e.currentTarget;
          var isOpen = (editRow.style.display === 'table-row');
          if (isOpen) { editRow.style.display = 'none'; btn.textContent = 'Add accessories'; return; }
          cfgTbody.querySelectorAll('tr').forEach(function(r) {
            var b = r.querySelector && r.querySelector('[data-action="editAcc"]');
            if (b) b.textContent = 'Add accessories';
            if (r.querySelector && r.querySelector('.inline-panel')) r.style.display = 'none';
          });
          editRow.style.display = 'table-row';
          btn.textContent = 'Done';
          renderAccEditor();
          editRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
        tr.querySelector('[data-action="remove"]').addEventListener('click', function() {
          configs.splice(idx, 1);
          renderConfigs();
        });
      });
    }

    function validateBundInputs() {
      var L = parseFloat(lengthEl.value);
      var W = parseFloat(widthEl.value);
      var Hm = parseFloat(heightEl.value);
      var mat = materialEl.value;
      var qty = parseInt(qtyEl.value, 10);
      if (!L || !W || !Hm || !mat || !qty) return { ok: false, msg: 'Please enter length, width, height, material and quantity.' };
      if (!Number.isFinite(qty) || qty < 1) return { ok: false, msg: 'Quantity must be 1 or more.' };
      if (!hasMaxOneDecimal(lengthEl.value) || !hasMaxOneDecimal(widthEl.value)) return { ok: false, msg: 'Length and width must be in 0.1 m increments (one decimal place only).' };
      if (L < 1 || W < 1) return { ok: false, msg: 'Minimum length and width is 1.0 m.' };
      if (L > 20 || W > 20) return { ok: false, msg: 'Maximum length and width is 20.0 m.' };
      return { ok: true };
    }

    document.getElementById('addConfig').addEventListener('click', function() {
      var v = validateBundInputs();
      if (!v.ok) { alert(v.msg); return; }
      var L = parseFloat(lengthEl.value);
      var W = parseFloat(widthEl.value);
      var Hm = parseFloat(heightEl.value);
      var qty = parseInt(qtyEl.value, 10) || 1;
      var H = Hm / 1000;
      var litres = L * W * H * 1000;
      var allowance = (Math.round(Hm) === 500) ? 0.9 : 0.7;
      var id = Math.random().toString(16).slice(2) + Date.now().toString(16);
      configs.push({
        id: id,
        internal: fmtMetres(L) + ' × ' + fmtMetres(W) + ' × ' + Math.round(Hm) + ' mm',
        material: materialEl.value,
        qty: qty,
        capacity: fmtLitres(litres),
        footprint: fmtMetres(L + allowance) + ' × ' + fmtMetres(W + allowance),
        accessories: []
      });
      renderConfigs();
      cfgErr.style.display = 'none';
      lengthEl.value = ''; widthEl.value = ''; heightEl.value = ''; materialEl.value = ''; qtyEl.value = '1';
      calcBox.style.display = 'none';
    });

    function businessDaysBetween(startDate, endDate) {
      var start = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate());
      var end = new Date(endDate.getFullYear(), endDate.getMonth(), endDate.getDate());
      if (end <= start) return 0;
      var days = 0, d = new Date(start);
      while (d < end) {
        d.setDate(d.getDate() + 1);
        if (d.getDay() !== 0 && d.getDay() !== 6) days += 1;
      }
      return days;
    }
    function isWithin10BusinessDays(selectedDate) {
      var today = new Date();
      var bd = businessDaysBetween(today, selectedDate);
      return bd > 0 && bd <= 10;
    }
    var urgentAuto = false;
    var rfqToggleBtn = document.getElementById('rfqToggleBtn');
    var rfqPanel = document.getElementById('rfqPanel');
    var rfqErr = document.getElementById('rfqErr');
    var projectDateEl = document.getElementById('projectDate');
    var urgentNoticeEl = document.getElementById('urgentNotice');
    function updateUrgentFromDate() {
      urgentAuto = false;
      if (!projectDateEl) return;
      var v = projectDateEl.value;
      if (!v) { if (urgentNoticeEl) urgentNoticeEl.style.display = 'none'; return; }
      var sel = new Date(v + 'T00:00:00');
      urgentAuto = isWithin10BusinessDays(sel);
      if (urgentNoticeEl) urgentNoticeEl.style.display = urgentAuto ? 'block' : 'none';
    }
    if (projectDateEl) projectDateEl.addEventListener('change', updateUrgentFromDate);

    rfqToggleBtn.addEventListener('click', function() {
      if (configs.length === 0) { cfgErr.style.display = 'block'; return; }
      rfqPanel.style.display = (rfqPanel.style.display === 'block') ? 'none' : 'block';
      rfqToggleBtn.textContent = (rfqPanel.style.display === 'block') ? 'Hide additional details' : 'Proceed to additional details';
    });

    function validateContact() {
      var firstName = document.getElementById('firstName').value.trim();
      var lastName = document.getElementById('lastName').value.trim();
      var company = document.getElementById('company').value.trim();
      var email = document.getElementById('email').value.trim();
      var phone = document.getElementById('phone').value.trim();
      var state = document.getElementById('state').value.trim();
      var deliveryLocation = document.getElementById('deliveryLocation').value.trim();
      if (!firstName || !lastName || !company || !email || !phone || !state || !deliveryLocation) return null;
      return { firstName: firstName, lastName: lastName, company: company, email: email, phone: phone, state: state, deliveryLocation: deliveryLocation };
    }

    document.getElementById('sendRfq').addEventListener('click', function() {
      var contact = validateContact();
      if (!contact) { rfqErr.style.display = 'block'; return; }
      rfqErr.style.display = 'none';
      var notes = document.getElementById('notes').value.trim();
      var projectDate = document.getElementById('projectDate').value;
      updateUrgentFromDate();
      var filesEl = document.getElementById('attachments');
      var fileNames = filesEl && filesEl.files ? Array.prototype.slice.call(filesEl.files).map(function(f) { return f.name; }) : [];

      var payload = {
        submittedAt: new Date().toISOString(),
        contact: contact,
        configurations: configs.map(function(c) { return { internal: c.internal, material: c.material, capacity: c.capacity, footprint: c.footprint, qty: c.qty, accessories: c.accessories || [] }; }),
        projectDate: projectDate || null,
        urgent: !!urgentAuto,
        attachments: fileNames,
        notes: notes || null
      };

      var btn = document.getElementById('sendRfq');
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }

      if (!ajaxUrl || !nonce) {
        var ok = document.getElementById('rfqSuccess');
        if (ok) { ok.style.display = 'block'; ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        if (btn) { btn.textContent = 'Request submitted'; btn.style.opacity = '0.7'; }
        return;
      }

      var formData = new FormData();
      formData.append('action', 'chatoyer_bund_submit_quote');
      formData.append('nonce', nonce);
      formData.append('payload', JSON.stringify(payload));
      var files = filesEl && filesEl.files ? filesEl.files : [];
      for (var i = 0; i < files.length; i++) {
        formData.append('attachments[]', files[i]);
      }

      fetch(ajaxUrl, { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (data && data.success) {
            var ok = document.getElementById('rfqSuccess');
            if (ok) { ok.style.display = 'block'; ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
            if (btn) { btn.textContent = 'Request submitted'; btn.style.opacity = '0.7'; }
          } else {
            rfqErr.textContent = (data && data.message) ? data.message : 'Something went wrong. Please try again.';
            rfqErr.style.display = 'block';
            if (btn) { btn.disabled = false; btn.textContent = 'Send Quote Request'; }
          }
        })
        .catch(function() {
          rfqErr.textContent = 'Could not send your request. Please check your connection and try again.';
          rfqErr.style.display = 'block';
          if (btn) { btn.disabled = false; btn.textContent = 'Send Quote Request'; }
        });
    });

    asSeed();
  }

  function boot() {
    if (!chemicalDataUrl) {
      runInit({});
      return;
    }
    fetch(chemicalDataUrl)
      .then(function(r) { return r.json(); })
      .then(runInit)
      .catch(function() { runInit({}); });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();

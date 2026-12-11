/* Terraa Hotels B2B Partner Portal — Admin JS (vanilla) */
(function () {
  'use strict';

  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

  function slugify(str) {
    return String(str || '')
      .toLowerCase()
      .trim()
      .replace(/['’`]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '') || 'hotel';
  }

  function hostFromUrl(url) {
    try {
      return new URL(url).hostname.replace(/^www\./i, '');
    } catch (_) {
      return '';
    }
  }

  // 1. Hotels list drag-and-drop reorder (SortableJS if loaded, plus up/down buttons)
  var sortableBody = document.querySelector('[data-sortable-hotels]');
  if (sortableBody) {
    var saveHotelOrder = function () {
      var ids = Array.prototype.slice.call(sortableBody.querySelectorAll('tr[data-hotel-id]'))
        .map(function (tr) { return parseInt(tr.getAttribute('data-hotel-id'), 10); });
      fetch('/admin/hotels/reorder', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
        body: JSON.stringify({ order: ids })
      }).catch(function () {});
    };

    if (typeof window.Sortable === 'function') {
      new window.Sortable(sortableBody, {
        handle: '.drag-handle',
        animation: 150,
        onEnd: saveHotelOrder
      });
    }

    sortableBody.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-move-dir]');
      if (!btn) return;
      var row = btn.closest('tr[data-hotel-id]');
      if (!row) return;
      var dir = btn.getAttribute('data-move-dir');
      if (dir === 'up' && row.previousElementSibling) {
        sortableBody.insertBefore(row, row.previousElementSibling);
        saveHotelOrder();
      } else if (dir === 'down' && row.nextElementSibling) {
        sortableBody.insertBefore(row.nextElementSibling, row);
        saveHotelOrder();
      }
    });
  }

  // 2. Hotel Editor interactions
  var editorForm = document.getElementById('hotel-editor-form');
  if (editorForm) {
    var nameInput = editorForm.querySelector('[name="name"]');
    var slugInput = editorForm.querySelector('[name="slug"]');
    var destSelect = editorForm.querySelector('[name="destination_id"]');
    var descInput = editorForm.querySelector('[name="short_desc"]');
    var descCounter = document.getElementById('short-desc-counter');
    var extUrlInput = editorForm.querySelector('[name="external_url"]');
    var extBtnInput = editorForm.querySelector('[name="external_button_text"]');
    var openNewCheck = editorForm.querySelector('[name="open_new_tab"]');
    var modeRadios = editorForm.querySelectorAll('[name="link_mode"]');
    var internalPanel = document.getElementById('mode-internal-panel');
    var externalPanel = document.getElementById('mode-external-panel');
    var defaultExtBtn = editorForm.getAttribute('data-default-ext-btn') || 'View on main website ↗';
    var urlPattern = editorForm.getAttribute('data-url-pattern') || 'https://terraahotels.com/hotels/{slug}';

    var slugTouched = Boolean(slugInput && slugInput.value.trim() !== '');
    if (slugInput) {
      slugInput.addEventListener('input', function () { slugTouched = true; updatePreview(); });
    }
    if (nameInput) {
      nameInput.addEventListener('input', function () {
        if (slugInput && !slugTouched) {
          slugInput.value = slugify(nameInput.value);
        }
        updatePreview();
      });
    }

    if (descInput && descCounter) {
      var updateCounter = function () {
        descCounter.textContent = descInput.value.length + ' / 120';
      };
      descInput.addEventListener('input', function () { updateCounter(); updatePreview(); });
      updateCounter();
    }

    // Live preview elements
    var pvName = document.getElementById('pv-name');
    var pvPlace = document.getElementById('pv-place');
    var pvDesc = document.getElementById('pv-desc');
    var pvExtBadge = document.getElementById('pv-ext-badge');
    var pvCta = document.getElementById('pv-cta');
    var pvNote = document.getElementById('pv-note');
    var pvDestUrl = document.getElementById('pv-dest-url');
    var pvDestTab = document.getElementById('pv-dest-tab');

    function currentMode() {
      var checked = editorForm.querySelector('[name="link_mode"]:checked');
      return checked ? checked.value : 'internal';
    }

    function updatePreview() {
      var mode = currentMode();
      var nameVal = (nameInput && nameInput.value.trim()) || 'Hotel Name';
      var slugVal = (slugInput && slugInput.value.trim()) || slugify(nameVal);
      var descVal = (descInput && descInput.value.trim()) || 'Short description appears here on the partner listing card.';
      var destLabel = destSelect && destSelect.selectedOptions[0] ? destSelect.selectedOptions[0].textContent.trim() : 'DESTINATION';

      if (pvName) pvName.textContent = nameVal;
      if (pvPlace) pvPlace.textContent = destLabel;
      if (pvDesc) pvDesc.textContent = descVal;

      if (mode === 'external') {
        var urlVal = (extUrlInput && extUrlInput.value.trim()) || '';
        var host = hostFromUrl(urlVal) || 'external-site';
        var btnText = (extBtnInput && extBtnInput.value.trim()) || defaultExtBtn;
        var newTab = !openNewCheck || openNewCheck.checked;
        if (pvExtBadge) {
          pvExtBadge.hidden = false;
          pvExtBadge.textContent = '↗ ' + host;
        }
        if (pvCta) pvCta.textContent = btnText;
        if (pvNote) pvNote.textContent = newTab ? 'Opens in new tab' : 'Main website';
        if (pvDestUrl) pvDestUrl.textContent = urlVal || '(Enter external URL)';
        if (pvDestTab) pvDestTab.textContent = newTab ? 'Opens in a new tab' : 'Opens in the same tab';
      } else {
        if (pvExtBadge) pvExtBadge.hidden = true;
        if (pvCta) pvCta.textContent = 'View hotel details →';
        if (pvNote) pvNote.textContent = 'Fact sheet · Rooms';
        if (pvDestUrl) pvDestUrl.textContent = '/hotel/' + slugVal;
        if (pvDestTab) pvDestTab.textContent = 'Opens in the same tab (built here)';
      }

      modeRadios.forEach(function (r) {
        var card = r.closest('.mode-card');
        if (card) card.classList.toggle('is-selected', r.checked);
      });
      if (internalPanel) internalPanel.hidden = (mode !== 'internal');
      if (externalPanel) externalPanel.hidden = (mode !== 'external');
    }

    modeRadios.forEach(function (r) { r.addEventListener('change', updatePreview); });
    if (destSelect) destSelect.addEventListener('change', updatePreview);
    if (extUrlInput) extUrlInput.addEventListener('input', updatePreview);
    if (extBtnInput) extBtnInput.addEventListener('input', updatePreview);
    if (openNewCheck) openNewCheck.addEventListener('change', updatePreview);
    updatePreview();

    // "Use main website page" button
    var useMainBtn = document.getElementById('btn-use-main-site');
    if (useMainBtn && extUrlInput) {
      useMainBtn.addEventListener('click', function () {
        var slugVal = (slugInput && slugInput.value.trim()) || slugify(nameInput ? nameInput.value : '');
        extUrlInput.value = urlPattern.replace('{slug}', slugVal);
        updatePreview();
      });
    }

    // "Check link" AJAX button
    var checkLinkBtn = document.getElementById('btn-check-link');
    var checkLinkOut = document.getElementById('check-link-result');
    if (checkLinkBtn && extUrlInput && checkLinkOut) {
      checkLinkBtn.addEventListener('click', function () {
        var urlVal = extUrlInput.value.trim();
        var hotelId = editorForm.querySelector('[name="id"]') ? editorForm.querySelector('[name="id"]').value : '';
        if (!urlVal) {
          checkLinkOut.innerHTML = '<span style="color:#A8262C">Enter a URL first.</span>';
          return;
        }
        checkLinkBtn.disabled = true;
        checkLinkOut.textContent = 'Checking link…';
        fetch('/admin/hotels/check-link', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
          body: JSON.stringify({ url: urlVal, hotel_id: hotelId ? parseInt(hotelId, 10) : 0 })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data.ok) {
              var msg = 'Link works (HTTP ' + data.status + ')' + (data.title ? ' — page title: ' + data.title : '');
              checkLinkOut.textContent = msg;
              checkLinkOut.style.color = '#1E6B45';
            } else {
              checkLinkOut.textContent = 'Link error: ' + (data.error || ('HTTP ' + (data.status || 'failed')));
              checkLinkOut.style.color = '#A8262C';
            }
          })
          .catch(function () {
            checkLinkOut.textContent = 'Could not reach check-link endpoint.';
            checkLinkOut.style.color = '#A8262C';
          })
          .finally(function () { checkLinkBtn.disabled = false; });
      });
    }

    // Tabs inside Internal mode
    var tabBtns = editorForm.querySelectorAll('[data-tab-target]');
    var tabPanels = editorForm.querySelectorAll('[data-tab-panel]');
    tabBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab-target');
        tabBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        tabPanels.forEach(function (p) { p.hidden = (p.getAttribute('data-tab-panel') !== target); });
      });
    });

    // Repeatable rows (Rooms, Amenities, Policies)
    document.querySelectorAll('[data-add-row]').forEach(function (addBtn) {
      addBtn.addEventListener('click', function () {
        var tplId = addBtn.getAttribute('data-add-row');
        var listId = addBtn.getAttribute('data-row-list');
        var tpl = document.getElementById(tplId);
        var list = document.getElementById(listId);
        if (tpl && list) {
          var frag = tpl.content.cloneNode(true);
          list.appendChild(frag);
        }
      });
    });

    document.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-remove-row]');
      if (rm) {
        var row = rm.closest('.repeat-row');
        if (row) row.remove();
      }
    });

    // Photo sorting in editor
    var photoGrid = document.querySelector('[data-sortable-photos]');
    if (photoGrid && typeof window.Sortable === 'function') {
      new window.Sortable(photoGrid, {
        animation: 150,
        onEnd: function () {
          var ids = Array.prototype.slice.call(photoGrid.querySelectorAll('[data-photo-id]'))
            .map(function (el) { return parseInt(el.getAttribute('data-photo-id'), 10); });
          fetch('/admin/photos/sort', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ order: ids })
          }).catch(function () {});
        }
      });
    }
  }
})();

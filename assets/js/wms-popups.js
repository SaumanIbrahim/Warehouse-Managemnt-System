
(function(){
  function ensureModal(){
    let overlay = document.getElementById('wmsModalOverlay');
    if (overlay) return overlay;

    overlay = document.createElement('div');
    overlay.id = 'wmsModalOverlay';
    overlay.className = 'wms-modal-overlay';
    overlay.innerHTML = `
      <div class="wms-modal" role="dialog" aria-modal="true">
        <div class="wms-modal-header">
          <div class="wms-modal-icon warning" id="wmsModalIcon">!</div>
          <h3 class="wms-modal-title" id="wmsModalTitle">Confirm Action</h3>
        </div>
        <div class="wms-modal-body" id="wmsModalMessage">Are you sure?</div>
        <div class="wms-modal-actions">
          <button type="button" class="wms-modal-btn cancel" id="wmsModalCancel">Cancel</button>
          <button type="button" class="wms-modal-btn confirm" id="wmsModalConfirm">Confirm</button>
        </div>
      </div>
    `;
    document.body.appendChild(overlay);
    return overlay;
  }

  function addSubmitButtonValue(button){
    if (!button || !button.form || !button.name) return;
    let hidden = button.form.querySelector('input[type="hidden"][data-submit-proxy="'+button.name+'"]');
    if (!hidden) {
      hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = button.name;
      hidden.setAttribute('data-submit-proxy', button.name);
      button.form.appendChild(hidden);
    }
    hidden.value = button.value || '1';
  }

  window.wmsConfirm = function(options){
    return new Promise(resolve => {
      const overlay = ensureModal();
      const title = document.getElementById('wmsModalTitle');
      const msg = document.getElementById('wmsModalMessage');
      const icon = document.getElementById('wmsModalIcon');
      const cancel = document.getElementById('wmsModalCancel');
      const confirm = document.getElementById('wmsModalConfirm');

      options = options || {};
      const type = options.type || 'warning';

      title.textContent = options.title || 'Confirm Action';
      msg.textContent = options.message || 'Please confirm this action.';
      icon.className = 'wms-modal-icon ' + type;
      icon.textContent = options.icon || (type === 'danger' ? '!' : type === 'success' ? '✓' : '!');
      cancel.textContent = options.cancelText || 'Cancel';
      confirm.textContent = options.confirmText || 'Continue';
      confirm.className = 'wms-modal-btn ' + (type === 'danger' ? 'danger' : 'confirm');
      cancel.style.display = '';

      overlay.style.display = 'flex';

      const close = (value) => {
        overlay.style.display = 'none';
        cancel.onclick = null;
        confirm.onclick = null;
        overlay.onclick = null;
        resolve(value);
      };

      cancel.onclick = () => close(false);
      confirm.onclick = () => close(true);
      overlay.onclick = (e) => {
        if (e.target === overlay) close(false);
      };
    });
  };

  window.wmsAlert = function(message, type, title){
    const overlay = ensureModal();
    const modalTitle = document.getElementById('wmsModalTitle');
    const msg = document.getElementById('wmsModalMessage');
    const icon = document.getElementById('wmsModalIcon');
    const cancel = document.getElementById('wmsModalCancel');
    const confirm = document.getElementById('wmsModalConfirm');

    type = type || 'info';
    modalTitle.textContent = title || (type === 'success' ? 'Success' : type === 'danger' ? 'Action Needed' : 'Notice');
    msg.textContent = message || '';
    icon.className = 'wms-modal-icon ' + type;
    icon.textContent = type === 'success' ? '✓' : type === 'danger' ? '!' : 'i';

    cancel.style.display = 'none';
    confirm.textContent = 'OK';
    confirm.className = 'wms-modal-btn confirm';

    overlay.style.display = 'flex';

    const close = () => {
      overlay.style.display = 'none';
      cancel.style.display = '';
      confirm.onclick = null;
      overlay.onclick = null;
    };

    confirm.onclick = close;
    overlay.onclick = (e) => {
      if (e.target === overlay) close();
    };
  };

  window.wmsToast = function(message){
    let toast = document.getElementById('wmsToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'wmsToast';
      toast.className = 'wms-toast';
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.display = 'block';
    clearTimeout(window.__wmsToastTimer);
    window.__wmsToastTimer = setTimeout(() => toast.style.display = 'none', 2800);
  };

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('[data-confirm]').forEach(function(el){
      el.addEventListener('click', async function(e){
        e.preventDefault();

        const ok = await wmsConfirm({
          title: el.getAttribute('data-confirm-title') || 'Confirm Action',
          message: el.getAttribute('data-confirm') || 'Please confirm this action.',
          confirmText: el.getAttribute('data-confirm-ok') || 'Yes, Continue',
          cancelText: el.getAttribute('data-confirm-cancel') || 'Cancel',
          type: el.getAttribute('data-confirm-type') || 'warning',
          icon: el.getAttribute('data-confirm-icon') || null
        });

        if (!ok) return;

        if (el.tagName === 'A' && el.href) {
          window.location.href = el.href;
        } else if (el.form) {
          addSubmitButtonValue(el);
          el.form.submit();
        }
      });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function(form){
      form.addEventListener('submit', async function(e){
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();

        const ok = await wmsConfirm({
          title: form.getAttribute('data-confirm-title') || 'Confirm Action',
          message: form.getAttribute('data-confirm') || 'Please confirm this action.',
          confirmText: form.getAttribute('data-confirm-ok') || 'Yes, Continue',
          cancelText: form.getAttribute('data-confirm-cancel') || 'Cancel',
          type: form.getAttribute('data-confirm-type') || 'warning'
        });

        if (ok) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    });
  });
})();

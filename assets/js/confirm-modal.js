
(function(window, document){
    'use strict';

    // Inject styles once
    const STYLE_ID = 'confirm-modal-styles';
    if (!document.getElementById(STYLE_ID)) {
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
        .cm-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.75);display:flex;align-items:center;justify-content:center;z-index:99999}
        .cm-panel{background:#fff;width:90%;max-width:520px;border-radius:0;box-shadow:0 20px 60px rgba(0,0,0,.3);overflow:hidden;font-family:'Helvetica Neue',Arial,sans-serif}
        .cm-header{background:#000;color:#fff;padding:22px 26px;font-weight:900;text-transform:uppercase;letter-spacing:1px;font-size:18px}
        .cm-body{padding:22px 26px;color:#111;font-size:15px;line-height:1.5}
        .cm-footer{background:#f5f5f5;padding:14px 18px;display:flex;justify-content:flex-end;gap:10px;border-top:1px solid #e5e5e5}
        .cm-btn{padding:10px 20px;border-radius:0;border:0;font-weight:700;cursor:pointer;font-size:13px;text-transform:uppercase;letter-spacing:1px;transition:all .2s ease}
        .cm-btn-cancel{background:#fff;color:#000;border:1px solid #e5e5e5}
        .cm-btn-confirm{background:#000;color:#fff}
        .cm-btn-danger{background:#ff0000;color:#fff}
        @keyframes cmFadeIn{from{opacity:0}to{opacity:1}}@keyframes cmSlideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .cm-backdrop.cm-show{animation:cmFadeIn .18s ease}
        .cm-panel{animation:cmSlideUp .18s ease}
        body.cm-modal-open{overflow:hidden}

        /* Admin Theme Overrides */
        body.admin-theme .cm-backdrop{background:rgba(0,0,0,.5)}
        body.admin-theme .cm-panel{max-width:400px;border-radius:12px}
        body.admin-theme .cm-header{background:#ff6b00;color:#fff;font-weight:700;text-transform:none;letter-spacing:0;border-bottom:none}
        body.admin-theme .cm-body{padding:24px;font-size:14px}
        body.admin-theme .cm-footer{background:#fff;padding:16px 24px;gap:12px;border-top:2px solid #e5e5e5}
        body.admin-theme .cm-btn{border-radius:6px;text-transform:none;letter-spacing:0;font-size:14px;font-weight:600}
        body.admin-theme .cm-btn-cancel{color:#757575;border:2px solid #e5e5e5}
        body.admin-theme .cm-btn-cancel:hover{border-color:#757575}
        body.admin-theme .cm-btn-confirm{background:#ff6b00}
        body.admin-theme .cm-btn-confirm:hover{background:#e55a00}
        body.admin-theme .cm-btn-danger{background:#c62828}
        body.admin-theme .cm-btn-danger:hover{background:#b71c1c}
        `;
        document.head.appendChild(style);
    }

    // Create DOM once
    const ID_BACKDROP = 'cm-backdrop';
    function buildDom(){
        if (document.getElementById(ID_BACKDROP)) return;
        const backdrop = document.createElement('div');
        backdrop.id = ID_BACKDROP;
        backdrop.className = 'cm-backdrop';
        backdrop.style.display = 'none';

        const panel = document.createElement('div');
        panel.className = 'cm-panel';

        const header = document.createElement('div');
        header.className = 'cm-header';
        header.id = 'cm-title';
        panel.appendChild(header);

        const body = document.createElement('div');
        body.className = 'cm-body';
        body.id = 'cm-message';
        panel.appendChild(body);

        const footer = document.createElement('div');
        footer.className = 'cm-footer';

        const btnCancel = document.createElement('button');
        btnCancel.className = 'cm-btn cm-btn-cancel';
        btnCancel.id = 'cm-cancel';
        btnCancel.textContent = 'Cancel';

        const btnConfirm = document.createElement('button');
        btnConfirm.className = 'cm-btn cm-btn-confirm';
        btnConfirm.id = 'cm-confirm';
        btnConfirm.textContent = 'Confirm';

        footer.appendChild(btnCancel);
        footer.appendChild(btnConfirm);

        panel.appendChild(footer);
        backdrop.appendChild(panel);
        document.body.appendChild(backdrop);

        // Events
        backdrop.addEventListener('click', function(e){
            if (e.target === backdrop) {
                // treat as cancel
                triggerCancel();
            }
        });

        btnCancel.addEventListener('click', function(){ triggerCancel(); });
        btnConfirm.addEventListener('click', function(){ triggerConfirm(); });

        // ESC key
        document.addEventListener('keyup', function(e){ if (e.key === 'Escape') { triggerCancel(); } });
    }

    // State
    let _resolve = null, _reject = null;
    let _onConfirm = null, _onCancel = null;

    function show(options){
        buildDom();
        const backdrop = document.getElementById(ID_BACKDROP);
        const titleEl = document.getElementById('cm-title');
        const msgEl = document.getElementById('cm-message');
        const btnConfirm = document.getElementById('cm-confirm');
        const btnCancel = document.getElementById('cm-cancel');

        titleEl.textContent = options.title || '';
        msgEl.textContent = options.message || '';
        btnConfirm.textContent = options.confirmText || 'Confirm';
        btnCancel.textContent = options.cancelText || 'Cancel';

        // Always ensure buttons are enabled when showing a new modal
        btnConfirm.disabled = false;
        btnCancel.disabled = false;

        if (options.isDanger) {
            btnConfirm.classList.add('cm-btn-danger');
            btnConfirm.classList.remove('cm-btn-confirm');
        } else {
            btnConfirm.classList.remove('cm-btn-danger');
            btnConfirm.classList.add('cm-btn-confirm');
        }

        // Handle button visibility
        if (options.cancelText === null || options.cancelText === undefined || options.cancelText === '') {
            btnCancel.style.display = 'none';
        } else {
            btnCancel.style.display = 'inline-block';
        }

        // Store redirect URL if provided
        if (options.redirectUrl) {
            btnConfirm.setAttribute('data-redirect', options.redirectUrl);
        } else {
            btnConfirm.removeAttribute('data-redirect');
        }

        _onConfirm = options.onConfirm || null;
        _onCancel = options.onCancel || null;

        // Show
        backdrop.style.display = 'flex';
        // force reflow for animation
        void backdrop.offsetWidth;
        backdrop.classList.add('cm-show');
        document.body.classList.add('cm-modal-open');
    }

    function close(){
        const backdrop = document.getElementById(ID_BACKDROP);
        if (!backdrop) return;
        backdrop.classList.remove('cm-show');
        backdrop.style.display = 'none';
        document.body.classList.remove('cm-modal-open');
    }

    function triggerConfirm(){
        const btnConfirm = document.getElementById('cm-confirm');
        const redirectUrl = btnConfirm ? btnConfirm.getAttribute('data-redirect') : null;
        
        close();
        
        // If redirect URL is provided, navigate to it
        if (redirectUrl) {
            window.location.href = redirectUrl;
            return;
        }
        
        // Otherwise, call the callback
        if (_onConfirm && typeof _onConfirm === 'function') {
            try { _onConfirm(); } catch(e) { console.error(e); }
        }
        if (_resolve) { _resolve(); }
        clearHandlers();
    }

    function triggerCancel(){
        close();
        if (_onCancel && typeof _onCancel === 'function') {
            try { _onCancel(); } catch(e) { console.error(e); }
        }
        if (_reject) { _reject(); }
        clearHandlers();
    }

    function clearHandlers(){ _resolve = null; _reject = null; _onConfirm = null; _onCancel = null; }

    /**
     * Public API
     *
     * Supported call styles:
     * 1) Callback style:
     *    showConfirmModal(title, message, function(){...}, function(){...}, { ...options })
     *
     * 2) Options-object style (used by cart.php):
     *    showConfirmModal(title, message, {
     *      isDanger: true,
     *      confirmText: 'Remove',
     *      cancelText: 'Cancel',
     *      onConfirm: function(){ ... },
     *      onCancel: function(){ ... }
     *    })
     *
     * 3) Promise style:
     *    showConfirmModal(title, message, { ...options }) returns void (callbacks inside options)
     *    showConfirmModal(title, message) returns a Promise
     */
    function showConfirmModal(title, message, arg3, arg4, arg5) {
        // Base options
        let opts = { title: title, message: message };

        // ------------------------------------------------------------
        // Style (2): showConfirmModal(title, message, optionsObject)
        // ------------------------------------------------------------
        // If 3rd argument is a plain object (not a function), treat it as the options object.
        if (arg3 && typeof arg3 === 'object' && typeof arg3 !== 'function') {
            opts = Object.assign(opts, arg3);
            // If caller provided callbacks inside opts, use them.
            // If they didn't, this is still valid: it will just show the modal.
            show(opts);
            return; // no promise expected in this style
        }

        // ------------------------------------------------------------
        // Style (1): showConfirmModal(title, message, onConfirm, onCancel, optionsOrFlag)
        // ------------------------------------------------------------
        const onConfirm = arg3;
        const onCancel = arg4;
        const optionsOrFlag = arg5;

        // Merge extra options / isDanger flag
        if (typeof optionsOrFlag === 'object') {
            opts = Object.assign(opts, optionsOrFlag);
        } else if (typeof optionsOrFlag !== 'undefined') {
            opts.isDanger = !!optionsOrFlag;
        }

        // Attach callbacks if provided
        if (typeof onConfirm === 'function') opts.onConfirm = onConfirm;
        if (typeof onCancel === 'function') opts.onCancel = onCancel;

        // Promise style only if no callbacks were provided
        const wantsPromise = (typeof onConfirm !== 'function' && typeof onCancel !== 'function');

        if (wantsPromise) {
            return new Promise(function (resolve, reject) {
                _resolve = resolve;
                _reject = reject;
                show(opts);
            });
        }

        // Callback style
        show(opts);
    }

    function closeConfirmModal(){
        close(); clearHandlers();
    }

    // Export to window
    window.showConfirmModal = showConfirmModal;
    window.closeConfirmModal = closeConfirmModal;

})(window, document);

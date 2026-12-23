/**
 * Alert Modal - A reusable modal for displaying alerts/notifications
 * 
 * Usage:
 *   showAlertModal(title, message, onYes, options)
 *   - title: string
 *   - message: string
 *   - onYes: function (optional) - callback when OK is clicked
 *   - options: object (optional) - { type: 'success'|'error'|'warning'|'info', buttonText: 'OK' }
 *   
 * Examples:
 *   showAlertModal('Success!', 'Item added to cart.', null, { type: 'success' });
 *   showAlertModal('Error', 'Failed to add item.', null, { type: 'error' });
 *   showAlertModal('Warning', 'Stock is low.', () => { console.log('acknowledged'); }, { type: 'warning' });
 *   showAlertModal('Info', 'Please select a size.', null, { type: 'info' });
 */

(function (window, document) {
    'use strict';

    // Inject styles once
    const STYLE_ID = 'alert-modal-styles';
    if (!document.getElementById(STYLE_ID)) {
        const style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = `
        .am-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.75);display:flex;align-items:center;justify-content:center;z-index:99999}
        .am-panel{background:#fff;width:90%;max-width:440px;border-radius:0;box-shadow:0 20px 60px rgba(0,0,0,.3);overflow:hidden;font-family:'Helvetica Neue',Arial,sans-serif}
        .am-header{padding:22px 26px;font-weight:900;text-transform:uppercase;letter-spacing:1px;font-size:18px;display:flex;align-items:center;gap:12px}
        .am-header-icon{font-size:24px}
        .am-body{padding:22px 26px 22px 26px;color:#333;font-size:15px;line-height:1.6}
        .am-footer{background:#f5f5f5;padding:14px 18px;display:flex;justify-content:flex-end;border-top:1px solid #e5e5e5}
        .am-btn{padding:12px 28px;border-radius:0;border:0;font-weight:700;cursor:pointer;font-size:13px;text-transform:uppercase;letter-spacing:1px;transition:all .2s ease}
        
        /* Type-specific styles */
        .am-success .am-header{background:#00a859;color:#fff}
        .am-success .am-btn{background:#00a859;color:#fff}
        .am-success .am-btn:hover{background:#008c4a}
        
        .am-error .am-header{background:#f44336;color:#fff}
        .am-error .am-btn{background:#f44336;color:#fff}
        .am-error .am-btn:hover{background:#d32f2f}
        
        .am-warning .am-header{background:#ff9800;color:#fff}
        .am-warning .am-btn{background:#ff9800;color:#fff}
        .am-warning .am-btn:hover{background:#e68900}
        
        .am-info .am-header{background:#000;color:#fff}
        .am-info .am-btn{background:#000;color:#fff}
        .am-info .am-btn:hover{background:#333}
        
        @keyframes amFadeIn{from{opacity:0}to{opacity:1}}
        @keyframes amSlideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
        .am-backdrop.am-show{animation:amFadeIn .18s ease}
        .am-panel{animation:amSlideUp .18s ease}
        body.am-modal-open{overflow:hidden}
        `;
        document.head.appendChild(style);
    }

    // Create DOM once
    const ID_BACKDROP = 'am-backdrop';

    function buildDom() {
        if (document.getElementById(ID_BACKDROP)) return;

        const backdrop = document.createElement('div');
        backdrop.id = ID_BACKDROP;
        backdrop.className = 'am-backdrop';
        backdrop.style.display = 'none';

        const panel = document.createElement('div');
        panel.className = 'am-panel';
        panel.id = 'am-panel';

        const header = document.createElement('div');
        header.className = 'am-header';
        header.id = 'am-header';

        const headerIcon = document.createElement('i');
        headerIcon.className = 'am-header-icon';
        headerIcon.id = 'am-header-icon';

        const headerTitle = document.createElement('span');
        headerTitle.id = 'am-title';

        header.appendChild(headerIcon);
        header.appendChild(headerTitle);
        panel.appendChild(header);

        const body = document.createElement('div');
        body.className = 'am-body';
        body.id = 'am-message';
        panel.appendChild(body);

        const footer = document.createElement('div');
        footer.className = 'am-footer';

        const btnOk = document.createElement('button');
        btnOk.className = 'am-btn';
        btnOk.id = 'am-ok';
        btnOk.textContent = 'OK';

        footer.appendChild(btnOk);
        panel.appendChild(footer);
        backdrop.appendChild(panel);
        document.body.appendChild(backdrop);

        // Events - clicking backdrop does nothing (must click OK)
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                // Optionally close on backdrop click - uncomment if desired
                // triggerOk();
            }
        });

        btnOk.addEventListener('click', function () {
            triggerOk();
        });

        // ESC key to close
        document.addEventListener('keyup', function (e) {
            const bd = document.getElementById(ID_BACKDROP);
            if (bd && bd.style.display !== 'none' && e.key === 'Escape') {
                triggerOk();
            }
        });
    }

    // State
    let _onYes = null;
    let _resolve = null;

    // Icon mapping
    const ICONS = {
        success: 'fas fa-check-circle',
        error: 'fas fa-times-circle',
        warning: 'fas fa-exclamation-triangle',
        info: 'fas fa-info-circle'
    };

    function show(options) {
        buildDom();

        const backdrop = document.getElementById(ID_BACKDROP);
        const panel = document.getElementById('am-panel');
        const titleEl = document.getElementById('am-title');
        const msgEl = document.getElementById('am-message');
        const iconEl = document.getElementById('am-header-icon');
        const btnOk = document.getElementById('am-ok');

        // Set content
        titleEl.textContent = options.title || 'Alert';
        msgEl.innerHTML = options.message || '';
        btnOk.textContent = options.buttonText || 'OK';

        // Set type (default to info)
        const type = options.type || 'info';
        panel.className = 'am-panel am-' + type;

        // Set icon
        iconEl.className = 'am-header-icon ' + (ICONS[type] || ICONS.info);

        // Store callback
        _onYes = options.onYes || null;

        // Show
        backdrop.style.display = 'flex';
        void backdrop.offsetWidth; // force reflow
        backdrop.classList.add('am-show');
        document.body.classList.add('am-modal-open');

        // Focus the OK button for accessibility
        btnOk.focus();
    }

    function close() {
        const backdrop = document.getElementById(ID_BACKDROP);
        if (!backdrop) return;
        backdrop.classList.remove('am-show');
        backdrop.style.display = 'none';
        document.body.classList.remove('am-modal-open');
    }

    function triggerOk() {
        close();

        if (_onYes && typeof _onYes === 'function') {
            try {
                _onYes();
            } catch (e) {
                console.error('Alert modal onYes callback error:', e);
            }
        }

        if (_resolve) {
            _resolve();
        }

        clearHandlers();
    }

    function clearHandlers() {
        _onYes = null;
        _resolve = null;
    }

    /**
     * Public API
     * showAlertModal(title, message, onYes, options)
     * - title: string - Modal title
     * - message: string - Modal message (can include HTML)
     * - onYes: function (optional) - Callback when OK is clicked
     * - options: object (optional) - { type: 'success'|'error'|'warning'|'info', buttonText: 'OK' }
     * 
     * Returns a Promise if no onYes callback is provided
     */
    function showAlertModal(title, message, onYes, options) {
        // Normalize options
        let opts = {
            title: title,
            message: message
        };

        // Handle options object
        if (typeof options === 'object' && options !== null) {
            opts = Object.assign(opts, options);
        } else if (typeof options === 'string') {
            // Allow passing type directly as 4th param
            opts.type = options;
        }

        // Handle callback
        if (typeof onYes === 'function') {
            opts.onYes = onYes;
        } else if (typeof onYes === 'object' && onYes !== null) {
            // Allow passing options as 3rd param if no callback needed
            opts = Object.assign(opts, onYes);
        }

        // If no callback provided, return a Promise
        const wantsPromise = typeof opts.onYes !== 'function';

        if (wantsPromise) {
            return new Promise(function (resolve) {
                _resolve = resolve;
                show(opts);
            });
        }

        // Callback style
        show(opts);
    }

    function closeAlertModal() {
        close();
        clearHandlers();
    }

    // Export to window
    window.showAlertModal = showAlertModal;
    window.closeAlertModal = closeAlertModal;

})(window, document);

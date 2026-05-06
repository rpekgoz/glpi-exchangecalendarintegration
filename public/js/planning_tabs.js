/**
 * Exchange Calendar Integration — planning_tabs.js v6
 */
(function () {
    'use strict';
    if (!window.location.pathname.includes('/planning')) return;

    const PLUGIN_ROOT = (function () {
        const r = (typeof CFG_GLPI !== 'undefined' && CFG_GLPI.root_doc) ? CFG_GLPI.root_doc : '';
        return r + '/plugins/exchangecalendarintegration';
    })();

    const COLORS = ['#4f46e5','#0d9488','#d97706','#dc2626','#7c3aed'];
    const MAX    = 5;
    const DOMAIN = '@ultron.com.tr';

    const TABS = [
        { id:'planning', label:'Planning', icon:'ti-calendar',    color:'#6b7280' },
        { id:'external', label:'External', icon:'ti-brand-office', color:'#4f46e5' },
        { id:'total',    label:'Total',    icon:'ti-arrows-merge', color:'#0d9488' },
    ];

    // Kısa prefix: 'ext' ve 'tot' — her yerde tutarlı
    let fc       = { ext: null, tot: null };
    let cont     = { ext: null, tot: null };
    let glpiCont = null;
    let users    = { ext: new Array(MAX).fill(null), tot: new Array(MAX).fill(null) };
    let allUsers = [];

    function csrf() {
        return (typeof CFG_GLPI !== 'undefined' && CFG_GLPI.csrf_token) ? CFG_GLPI.csrf_token : '';
    }

    // .fc + #planning_container hazir olana kadar bekle
    let _n = 0;
    const _t = setInterval(function () {
        if ((document.querySelector('.fc') && document.getElementById('planning_container')) || _n++ > 150) {
            clearInterval(_t);
            if (document.getElementById('planning_container')) onReady();
        }
    }, 200);

    function onReady() {
        glpiCont = document.getElementById('planning_container');
        if (!glpiCont) return;
        injectCSS();
        injectTabs();
        buildContainers();
        loadUsers();
    }

    /* === CSS === */
    function injectCSS() {
        if (document.getElementById('exc-css')) return;
        const s = document.createElement('style');
        s.id = 'exc-css';
        s.textContent = `
        #exc-tab-bar{display:flex;align-items:center;gap:4px;padding:6px 12px 0;border-bottom:2px solid #e5e7eb;margin-bottom:8px;background:#fff;flex-wrap:wrap;}
        .exc-tab-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 16px;border:none;background:transparent;cursor:pointer;font-size:13px;font-weight:500;color:#6b7280;border-bottom:3px solid transparent;margin-bottom:-2px;border-radius:6px 6px 0 0;transition:all .15s;}
        .exc-tab-btn:hover{background:#f3f4f6;}
        .exc-tab-btn.exc-active{color:var(--tc);border-bottom-color:var(--tc);background:#f8f9ff;}
        .exc-toolbar{padding:10px 12px;background:#f8fafc;border-bottom:1px solid #e5e7eb;display:flex;flex-wrap:wrap;gap:8px;align-items:center;}
        .exc-slot{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:4px 8px;}
        .exc-dot{width:12px;height:12px;border-radius:50%;flex-shrink:0;}
        .exc-sel{min-width:200px;padding:4px 8px;border:1px solid #d1d5db;border-radius:5px;font-size:13px;background:#fff;cursor:pointer;}
        .exc-add{padding:4px 12px;border:1px dashed #9ca3af;background:none;border-radius:6px;cursor:pointer;font-size:12px;color:#6b7280;}
        .exc-add:hover{background:#f3f4f6;}
        .exc-rm{background:none;border:none;cursor:pointer;color:#9ca3af;font-size:18px;line-height:1;padding:0 2px;}
        .exc-rm:hover{color:#dc2626;}
        .exc-wrap{
            padding:8px;
            width:100%;
            height:calc(100vh - 220px);
            overflow-y:auto;
            overflow-x:hidden;
        }
        .exc-cal-div{width:100%;}
        .exc-cont{width:100%;}
        `;
        document.head.appendChild(s);
    }

    /* === TAB BAR === */
    function injectTabs() {
        if (document.getElementById('exc-tab-bar')) return;
        const bar = document.createElement('div');
        bar.id = 'exc-tab-bar';
        TABS.forEach(function (t) {
            const b = document.createElement('button');
            b.className = 'exc-tab-btn' + (t.id === 'planning' ? ' exc-active' : '');
            b.dataset.tab = t.id;
            b.style.setProperty('--tc', t.color);
            b.innerHTML = '<i class="ti ' + t.icon + '"></i>' + t.label;
            b.onclick = function () { switchTab(t.id); };
            bar.appendChild(b);
        });
        glpiCont.parentNode.insertBefore(bar, glpiCont);
    }

    /* === CONTAINERS === */
    function buildContainers() {
        ['ext','tot'].forEach(function (p) {
            const d = document.createElement('div');
            d.id = 'exc-' + p + '-cont';
            d.className = 'exc-cont';
            d.style.display = 'none';
            d.appendChild(buildToolbar(p));
            const w = document.createElement('div');
            w.className = 'exc-wrap';
            const cal = document.createElement('div');
            cal.id = 'exc-' + p + '-cal';
            cal.className = 'exc-cal-div';
            w.appendChild(cal);
            d.appendChild(w);
            cont[p] = d;
        });
        glpiCont.insertAdjacentElement('afterend', cont.tot);
        glpiCont.insertAdjacentElement('afterend', cont.ext);
    }

    /* === TOOLBAR === */
    function buildToolbar(p) {
        const tb = document.createElement('div');
        tb.className = 'exc-toolbar';
        tb.id = 'exc-' + p + '-tb';
        tb.appendChild(buildSlot(p, 0));

        const add = document.createElement('button');
        add.className = 'exc-add';
        add.id = 'exc-' + p + '-add';
        add.style.display = 'none';
        add.innerHTML = '<i class="ti ti-user-plus"></i> Kullanici Ekle';
        add.onclick = function () { addSlot(p); };
        tb.appendChild(add);
        return tb;
    }

    function buildSlot(p, idx) {
        const slot = document.createElement('div');
        slot.className = 'exc-slot';
        slot.id = 'exc-' + p + '-slot-' + idx;

        const dot = document.createElement('span');
        dot.className = 'exc-dot';
        dot.style.background = COLORS[idx];
        slot.appendChild(dot);

        const sel = document.createElement('select');
        sel.className = 'exc-sel';
        sel.id = 'exc-' + p + '-sel-' + idx;
        sel.innerHTML = '<option value="">-- Kullanici secin --</option>';
        sel.onchange = function () { onSelect(p, idx, this.value); };
        slot.appendChild(sel);

        if (idx > 0) {
            const rm = document.createElement('button');
            rm.className = 'exc-rm';
            rm.title = 'Kaldir';
            rm.textContent = '×';
            rm.onclick = function () { removeSlot(p, idx); };
            slot.appendChild(rm);
        }
        return slot;
    }

    function addSlot(p) {
        const filled = users[p].filter(Boolean).length;
        if (filled >= MAX) return;
        const idx = users[p].indexOf(null);
        if (idx < 0) return;
        const tb  = document.getElementById('exc-' + p + '-tb');
        const add = document.getElementById('exc-' + p + '-add');
        const slot = buildSlot(p, idx);
        tb.insertBefore(slot, add);
        fillSelect('exc-' + p + '-sel-' + idx);
        if (users[p].filter(Boolean).length + 1 >= MAX) add.style.display = 'none';
    }

    function removeSlot(p, idx) {
        users[p][idx] = null;
        const el = document.getElementById('exc-' + p + '-slot-' + idx);
        if (el) el.remove();
        const add = document.getElementById('exc-' + p + '-add');
        if (add) add.style.display = '';
        rebuildSources(p);
    }

    function onSelect(p, idx, val) {
        users[p][idx] = val ? (allUsers.find(function (u) { return u.id === parseInt(val, 10); }) || null) : null;
        const filled = users[p].filter(Boolean).length;
        const add = document.getElementById('exc-' + p + '-add');
        if (add) add.style.display = (filled > 0 && filled < MAX) ? '' : 'none';
        rebuildSources(p);
    }

    /* === USERS === */
    function loadUsers() {
        fetch(PLUGIN_ROOT + '/ajax/get_users.php', {
            credentials: 'include',
            headers: { 'X-Glpi-Csrf-Token': csrf(), 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!Array.isArray(data)) return;
            allUsers = data.filter(function (u) { return u.email && u.email.toLowerCase().endsWith(DOMAIN); });
            fillSelect('exc-ext-sel-0');
            fillSelect('exc-tot-sel-0');
        })
        .catch(function (e) { console.error('[EXC] users:', e); });
    }

    function fillSelect(id) {
        const sel = document.getElementById(id);
        if (!sel) return;
        const cur = sel.value;
        sel.innerHTML = '<option value="">-- Kullanici secin --</option>';
        allUsers.forEach(function (u) {
            const o = document.createElement('option');
            o.value = u.id;
            o.textContent = u.label + ' <' + u.email + '>';
            sel.appendChild(o);
        });
        if (cur) sel.value = cur;
    }

    /* === CALENDAR INIT === */
    function initCal(p) {
        const el = document.getElementById('exc-' + p + '-cal');
        if (!el) { console.error('[EXC] cal el not found: exc-' + p + '-cal'); return; }
        if (typeof FullCalendar === 'undefined' || typeof FullCalendar.Calendar !== 'function') {
            el.innerHTML = '<p style="padding:20px;color:red">FullCalendar yuklenemedi.</p>';
            return;
        }
        const cal = new FullCalendar.Calendar(el, {
            plugins: ['dayGrid','timeGrid','list','interaction'],
            defaultView: 'dayGridMonth',
            timeZone: 'UTC',
            firstDay: 1,
            locale: 'tr',
            height: window.innerHeight - 280,
            header: { left:'prev,next today', center:'title', right:'dayGridMonth,timeGridWeek,timeGridDay,listMonth' },
            buttonText: { today:'Bugun', month:'Ay', week:'Hafta', day:'Gun', list:'Liste' },
            listDayAltFormat: false,
            eventSources: [],
        });
        cal.render();
        fc[p] = cal;
        rebuildSources(p);
    }

    /* === EVENT SOURCES === */
    function rebuildSources(p) {
        const cal = fc[p];
        if (!cal) return;
        cal.getEventSources().forEach(function (s) { s.remove(); });

        users[p].forEach(function (user, idx) {
            if (!user) return;
            const color = COLORS[idx];
            cal.addEventSource({
                id: 'ews-' + user.id,
                color: color,
                textColor: '#fff',
                events: (function (u) {
                    return function (info, ok, fail) {
                        fetch(PLUGIN_ROOT + '/ajax/get_ews_events.php?start=' + encodeURIComponent(info.startStr) + '&end=' + encodeURIComponent(info.endStr) + '&user_ids=' + u.id,
                            { credentials:'include', headers:{'X-Glpi-Csrf-Token':csrf(),'X-Requested-With':'XMLHttpRequest'} })
                            .then(function (r) { return r.json(); })
                            .then(function (d) { ok(Array.isArray(d) ? d : []); })
                            .catch(fail);
                    };
                })(user),
            });
        });

        if (p === 'tot') {
            var hasUsers = false;
            users[p].forEach(function (user, idx) {
                if (!user) return;
                hasUsers = true;
                var uColor = COLORS[idx];
                cal.addEventSource({
                    id: 'glpi-' + user.id,
                    color: uColor,
                    textColor: '#fff',
                    events: (function (u) {
                        return function (info, ok, fail) {
                            fetch(PLUGIN_ROOT + '/ajax/get_glpi_events.php?start=' + encodeURIComponent(info.startStr) + '&end=' + encodeURIComponent(info.endStr) + '&user_ids=' + u.id,
                                { credentials:'include', headers:{'X-Glpi-Csrf-Token':csrf(),'X-Requested-With':'XMLHttpRequest'} })
                                .then(function (r) { return r.json(); })
                                .then(function (d) { ok(Array.isArray(d) ? d : []); })
                                .catch(fail);
                        };
                    })(user),
                });
            });
            if (!hasUsers) {
                cal.addEventSource({
                    id: 'glpi-self',
                    color: '#6b7280',
                    textColor: '#fff',
                    events: function (info, ok, fail) {
                        fetch(PLUGIN_ROOT + '/ajax/get_glpi_events.php?start=' + encodeURIComponent(info.startStr) + '&end=' + encodeURIComponent(info.endStr),
                            { credentials:'include', headers:{'X-Glpi-Csrf-Token':csrf(),'X-Requested-With':'XMLHttpRequest'} })
                            .then(function (r) { return r.json(); })
                            .then(function (d) { ok(Array.isArray(d) ? d : []); })
                            .catch(fail);
                    },
                });
            }
        }
    }

    /* === TAB SWITCH === */
    function switchTab(tabId) {
        document.querySelectorAll('.exc-tab-btn').forEach(function (b) {
            const a = b.dataset.tab === tabId;
            b.classList.toggle('exc-active', a);
            if (a) { const t = TABS.find(function (x) { return x.id === tabId; }); if (t) b.style.setProperty('--tc', t.color); }
        });

        // GLPI
        if (glpiCont) {
            if (tabId === 'planning') {
                glpiCont.removeAttribute('hidden');
                glpiCont.style.cssText = '';
                if (typeof GLPIPlanning !== 'undefined' && GLPIPlanning.calendar) {
                    try { GLPIPlanning.calendar.updateSize(); GLPIPlanning.calendar.refetchEvents(); } catch (e) {}
                }
            } else {
                glpiCont.setAttribute('hidden','');
                glpiCont.style.cssText = 'display:none!important';
            }
        }

        ['ext','tot'].forEach(function (p) {
            const tabMatch = (p === 'ext' && tabId === 'external') || (p === 'tot' && tabId === 'total');
            const c = cont[p];
            if (!c) return;
            if (tabMatch) {
                c.removeAttribute('hidden');
                c.style.display = 'block';
                if (!fc[p]) initCal(p);
                else setTimeout(function () { fc[p].updateSize(); }, 100);
            } else {
                c.setAttribute('hidden','');
                c.style.display = 'none';
            }
        });
    }

})();

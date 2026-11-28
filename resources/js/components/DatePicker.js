/* Reusable Admin UI — dependency-free custom date picker. */
(function (window, document) {
    'use strict';
    var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    var initialized = new WeakSet();
    function pad(value) { return String(value).padStart(2, '0'); }
    function toISO(date) { return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()); }
    function parseISO(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return null;
        var p = value.split('-').map(Number), d = new Date(p[0], p[1] - 1, p[2]);
        return d.getFullYear() === p[0] && d.getMonth() === p[1] - 1 && d.getDate() === p[2] ? d : null;
    }
    function formatDate(date, format) {
        var values = { Y: date.getFullYear(), m: pad(date.getMonth() + 1), d: pad(date.getDate()), n: date.getMonth() + 1, j: date.getDate() };
        return String(format || 'Y-m-d').replace(/[Ymdnj]/g, function (t) { return values[t]; });
    }
    function parseDisplay(value, format) {
        if (!value) return null;
        if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return parseISO(value);
        var tokens = String(format || 'Y-m-d').match(/[Ymdnj]/g) || [];
        var parts = value.match(/\d+/g) || [];
        if (tokens.length !== parts.length) return null;
        var values = {};
        tokens.forEach(function (t, i) { values[t] = Number(parts[i]); });
        return parseISO((values.Y || new Date().getFullYear()) + '-' + pad(values.m || values.n || 1) + '-' + pad(values.d || values.j || 1));
    }
    function initPicker(root) {
        if (initialized.has(root)) return;
        var input = root.querySelector('[data-rai-date-picker-input]');
        var calendar = root.querySelector('[data-rai-date-picker-calendar]');
        var days = root.querySelector('[data-rai-date-picker-days]');
        var monthSelect = root.querySelector('[data-rai-date-picker-month]');
        var yearSelect = root.querySelector('[data-rai-date-picker-year]');
        if (!input || !calendar || !days || !monthSelect || !yearSelect) return;
        initialized.add(root);
        var min = parseISO(root.dataset.min || ''), max = parseISO(root.dataset.max || '');
        var disabledDates = [];
        try { disabledDates = JSON.parse(root.dataset.disabledDates || '[]'); } catch (e) {}
        var format = root.dataset.displayFormat || 'Y-m-d';
        var selected = parseDisplay(input.value, format);
        var view = selected ? new Date(selected.getFullYear(), selected.getMonth(), 1) : new Date();
        var today = new Date(); today.setHours(0,0,0,0);
        MONTHS.forEach(function (month, i) { var o=document.createElement('option'); o.value=i; o.textContent=month; monthSelect.appendChild(o); });
        function disabled(date) { return (min && date < min) || (max && date > max) || disabledDates.indexOf(toISO(date)) !== -1; }
        function render() {
            monthSelect.value = String(view.getMonth());
            var y = view.getFullYear(), from = min ? Math.min(min.getFullYear(), y) : y - 100, to = max ? Math.max(max.getFullYear(), y) : y + 20;
            yearSelect.replaceChildren();
            for (var yr=from; yr<=to; yr++) { var op=document.createElement('option'); op.value=yr; op.textContent=yr; yearSelect.appendChild(op); }
            yearSelect.value=String(y); days.replaceChildren();
            var first=new Date(y,view.getMonth(),1), start=new Date(y,view.getMonth(),1-first.getDay());
            for (var i=0;i<42;i++) {
                var date=new Date(start); date.setDate(start.getDate()+i);
                var b=document.createElement('button'); b.type='button'; b.className='rai-date-picker__day'; b.textContent=date.getDate(); b.dataset.date=toISO(date);
                b.setAttribute('aria-label',date.toLocaleDateString(undefined,{year:'numeric',month:'long',day:'numeric'}));
                if(date.getMonth()!==view.getMonth()) b.classList.add('is-outside');
                if(toISO(date)===toISO(today)) b.classList.add('is-today');
                if(selected && toISO(date)===toISO(selected)) { b.classList.add('is-selected'); b.setAttribute('aria-pressed','true'); }
                b.disabled=!!disabled(date); days.appendChild(b);
            }
        }
        function open() { calendar.hidden=false; input.setAttribute('aria-expanded','true'); render(); }
        function close() { calendar.hidden=true; input.setAttribute('aria-expanded','false'); }
        function setDate(date) {
            selected=date; input.value=date?formatDate(date,format):''; input.dataset.isoValue=date?toISO(date):'';
            input.dispatchEvent(new Event('change',{bubbles:true})); input.dispatchEvent(new Event('input',{bubbles:true})); render(); close();
        }
        root.addEventListener('click',function(e) {
            var t=e.target;
            if(t.closest('[data-rai-date-picker-toggle]') || t===input) { e.preventDefault(); calendar.hidden?open():close(); return; }
            if(t.closest('[data-rai-date-picker-prev]')) { view=new Date(view.getFullYear(),view.getMonth()-1,1); render(); return; }
            if(t.closest('[data-rai-date-picker-next]')) { view=new Date(view.getFullYear(),view.getMonth()+1,1); render(); return; }
            if(t.closest('[data-rai-date-picker-clear]')) { setDate(null); return; }
            if(t.closest('[data-rai-date-picker-today]')) { if(!disabled(today)) setDate(new Date(today)); return; }
            var day=t.closest('[data-date]'); if(day && !day.disabled) { var chosen=parseISO(day.dataset.date); view=new Date(chosen.getFullYear(),chosen.getMonth(),1); setDate(chosen); }
        });
        monthSelect.addEventListener('change',function(){ view=new Date(view.getFullYear(),Number(monthSelect.value),1); render(); });
        yearSelect.addEventListener('change',function(){ view=new Date(Number(yearSelect.value),view.getMonth(),1); render(); });
        document.addEventListener('click',function(e){ if(!root.contains(e.target)) close(); });
        root.addEventListener('keydown',function(e){ if(e.key==='Escape'&&!calendar.hidden){close();input.focus();} });
        render();
    }
    function init(scope) { (scope||document).querySelectorAll('[data-rai-date-picker]').forEach(initPicker); }
    window.AdminUiDatePicker=Object.freeze({init:init});
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',function(){init(document);},{once:true}); else init(document);
}(window,document));
(function () {
    'use strict';
    var T = window.I18N || {};
    function fmt(s, p) { return String(s).replace(/\{(\w+)\}/g, function (_, k) { return p[k]; }); }

    // Tabs (contribute page)
    document.querySelectorAll('[data-tabs]').forEach(function (tabs) {
        tabs.addEventListener('click', function (ev) {
            var btn = ev.target.closest('[data-tab]');
            if (!btn) return;
            tabs.querySelectorAll('.tab').forEach(function (t) { t.classList.toggle('active', t === btn); });
            document.querySelectorAll('[data-panel]').forEach(function (p) {
                p.classList.toggle('active', p.dataset.panel === btn.dataset.tab);
            });
        });
    });

    // Pricing calculator (skill page)
    var calc = document.getElementById('price-calc');
    if (calc) {
        var val = function (id) { return parseFloat(document.getElementById(id).value) || 0; };
        var rs = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
        var update = function () {
            var cost = val('c-material') + val('c-hours') * val('c-rate');
            var price = cost * (1 + val('c-margin') / 100);
            var min = +calc.dataset.min, max = +calc.dataset.max;
            document.getElementById('r-cost').textContent = rs(cost);
            document.getElementById('r-price').textContent = rs(price);
            document.getElementById('r-profit').textContent = rs(price - cost);
            var hint = document.getElementById('r-hint');
            var p = { min: min, max: max };
            if (price < min) {
                hint.textContent = '⬆️ ' + fmt(T['js.price_low'], p);
            } else if (price > max) {
                hint.textContent = '⚠️ ' + fmt(T['js.price_high'], p);
            } else {
                hint.textContent = '✅ ' + fmt(T['js.price_ok'], p);
            }
        };
        calc.addEventListener('input', update);
        update();
    }

    // Language switcher
    var langSelect = document.getElementById('lang-select');
    if (langSelect) {
        langSelect.addEventListener('change', function () {
            var u = new URL(location.href);
            u.searchParams.set('lang', langSelect.value);
            location.href = u.toString();
        });
    }

    // AI tutor
    if (!window.TUTOR) return;
    var chat = document.getElementById('chat');
    var form = document.getElementById('ask-form');
    var input = document.getElementById('question');
    var dialect = document.getElementById('dialect');
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    var busy = false;

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function highlight(text, terms) {
        var words = [];
        terms.forEach(function (t) {
            [t.dialect, t.hindi].forEach(function (w) { if (w && w.length > 1 && words.indexOf(w) < 0) words.push(w); });
        });
        if (!words.length) return esc(text);
        words.sort(function (a, b) { return b.length - a.length; });
        var re = new RegExp(words.map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|'), 'g');
        var out = '', last = 0, m;
        while ((m = re.exec(text)) !== null) {
            out += esc(text.slice(last, m.index)) + '<mark>' + esc(m[0]) + '</mark>';
            last = m.index + m[0].length;
        }
        return out + esc(text.slice(last));
    }

    function addBubble(cls, html) {
        var row = document.createElement('div');
        row.className = 'msg ' + cls;
        row.innerHTML = '<div class="bubble ' + cls + '">' + html + '</div>';
        chat.appendChild(row);
        chat.scrollTop = chat.scrollHeight;
        return row;
    }

    function speak(text) {
        if (!('speechSynthesis' in window)) return;
        speechSynthesis.cancel();
        var u = new SpeechSynthesisUtterance(text);
        u.lang = 'hi-IN';
        speechSynthesis.speak(u);
    }

    function renderAnswer(r) {
        var terms = r.terms || [];
        var html = '<div class="answer-text">' + highlight(r.answer, terms) + '</div>';
        if (terms.length) {
            html += '<table class="terms-table"><thead><tr><th>' + esc(r.dialect) + '</th><th>' + esc(T['js.hindi']) + '</th><th>' + esc(T['js.english']) + '</th></tr></thead><tbody>';
            terms.forEach(function (t) {
                html += '<tr><td><b>' + esc(t.dialect) + '</b></td><td>' + esc(t.hindi) + '</td><td>' + esc(t.english) + '</td></tr>';
            });
            html += '</tbody></table>';
        }
        if (r.example) html += '<div class="example">🏡 <b>' + esc(T['js.village_example']) + ':</b> ' + esc(r.example) + '</div>';
        if (r.answer_roman) html += '<details class="en"><summary>' + esc(T['js.read_roman']) + '</summary><p>' + esc(r.answer_roman) + '</p></details>';
        if (r.answer_en) html += '<details class="en"><summary>' + esc(T['js.read_english']) + '</summary><p>' + esc(r.answer_en) + '</p></details>';
        html += '<div class="answer-meta">';
        if (r.source) html += '<span class="tag">📖 ' + esc(r.source) + '</span>';
        if (r.lesson) html += '<span class="tag tag-green">📚 ' + esc(T['js.lesson']) + ': ' + esc(r.lesson.title) + (r.lesson.author ? ' – ' + esc(r.lesson.author) : '') + '</span>';
        html += '<span class="tag tag-alt">' + (r.mode === 'ai' ? '✨ ' + esc(T['js.mode_ai']) : '📘 ' + esc(T['js.mode_offline'])) + '</span>';
        html += '<button type="button" class="speak">🔊 ' + esc(T['js.listen']) + '</button></div>';
        var row = addBubble('bot', html);
        row.querySelector('.speak').addEventListener('click', function () { speak(r.answer); });
    }

    function ask(q) {
        q = q.trim();
        if (!q || busy) return;
        busy = true;
        addBubble('user', esc(q));
        input.value = '';
        var typing = addBubble('bot', '<span class="typing"><span></span><span></span><span></span></span>');
        fetch('api/tutor.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify({ question: q, dialect_id: dialect.value })
        }).then(function (res) {
            return res.json().then(function (data) {
                if (!res.ok) throw new Error(data.error || T['js.error']);
                return data;
            });
        }).then(function (data) {
            typing.remove();
            renderAnswer(data);
        }).catch(function (err) {
            typing.remove();
            addBubble('bot', '⚠️ ' + esc(err.message || T['js.error']));
        }).finally(function () {
            busy = false;
            input.focus();
        });
    }

    form.addEventListener('submit', function (ev) { ev.preventDefault(); ask(input.value); });
    document.querySelectorAll('#chips .chip').forEach(function (c) {
        c.addEventListener('click', function () { ask(c.textContent); });
    });

    var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    var mic = document.getElementById('mic');
    if (SR && mic) {
        mic.hidden = false;
        var rec = new SR();
        rec.lang = 'hi-IN';
        rec.onresult = function (e) { input.value = e.results[0][0].transcript; ask(input.value); };
        rec.onend = function () { mic.classList.remove('listening'); };
        mic.addEventListener('click', function () { mic.classList.add('listening'); rec.start(); });
    }

    if (input.value) ask(input.value);
})();

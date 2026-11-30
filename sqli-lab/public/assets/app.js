/* SQLi-Lab : exécute un scénario via fetch et affiche requête, résultat et temps. */
(function () {
    'use strict';

    var form = document.getElementById('scenario-form');
    if (!form) { return; } // page d'accueil

    var scenario = form.querySelector('input[name="scenario"]').value;
    var input = document.getElementById('scenario-input');
    var button = document.getElementById('run-button');
    var sqlOut = document.getElementById('sql-result');
    var resultBox = document.getElementById('test-result');
    var buttonHtml = button.innerHTML;

    // Nom du paramètre HTTP attendu par chaque scénario pour le champ « input »
    var PARAM = {
        auth: 'username', numeric: 'id', union: 'category_id', errors: 'name',
        blind_boolean: 'id', blind_time: 'id', order_by: 'sort'
    };

    var fieldStyle = 'width:100%;padding:12px 14px;border:1.5px solid var(--line-strong);' +
        'border-radius:var(--radius-sm);background:#fbfcfe;color:var(--ink);font:15px/1.4 var(--font-mono)';

    // Champs complémentaires injectés selon le scénario
    var extra = null;
    var extraGroup = null;
    function addExtra(labelText, el) {
        var group = document.createElement('div');
        group.className = 'form-group';
        var label = document.createElement('label');
        label.textContent = labelText;
        label.htmlFor = el.id;
        group.appendChild(label);
        group.appendChild(el);
        input.closest('.form-group').after(group);
        extraGroup = group;
        return el;
    }
    if (scenario === 'auth') {
        var pwd = document.createElement('input');
        pwd.type = 'text'; pwd.id = 'extra-password'; pwd.autocomplete = 'off';
        pwd.placeholder = 'ex. ahmed123 (laisser vide pour l’injection)';
        pwd.style.cssText = fieldStyle;
        extra = { name: 'password', el: addExtra('Mot de passe de test', pwd) };
    } else if (scenario === 'order_by') {
        var dir = document.createElement('select');
        dir.id = 'extra-dir'; dir.style.cssText = fieldStyle;
        ['ASC', 'DESC'].forEach(function (v) {
            var o = document.createElement('option'); o.value = v; o.textContent = v; dir.appendChild(o);
        });
        extra = { name: 'dir', el: addExtra('Sens du tri', dir), onlyCorrected: true };
    }

    function currentMode() {
        return form.querySelector('input[name="mode"]:checked').value;
    }

    // Le champ « Sens du tri » n'existe qu'en mode corrigé (liste blanche) ;
    // en mode vulnérable, c'est à l'étudiant d'écrire ASC / DESC dans sa saisie.
    function syncExtra() {
        if (!extra || !extra.onlyCorrected) { return; }
        var visible = currentMode() === 'corrected';
        extraGroup.hidden = !visible;
        extraGroup.style.display = visible ? '' : 'none';
    }
    form.querySelectorAll('input[name="mode"]').forEach(function (r) {
        r.addEventListener('change', syncExtra);
    });
    syncExtra();

    function el(tag, text, style) {
        var n = document.createElement(tag);
        if (text !== undefined) { n.textContent = text; }
        if (style) { n.style.cssText = style; }
        return n;
    }

    function render(data, status, roundTrip) {
        // Requête construite
        var sql = data.sql || '(aucune requête)';
        var p = data.params && Object.keys(data.params).length ? data.params : null;
        if (p) {
            sql += '\n\n-- Paramètres liés (transmis séparément de la requête)\n' +
                Object.keys(p).map(function (k) { return k + ' = ' + JSON.stringify(p[k]); }).join('\n');
        }
        sqlOut.textContent = sql;

        // Résultat
        resultBox.replaceChildren();
        resultBox.style.borderStyle = 'solid';
        resultBox.style.color = 'var(--ink)';

        var failed = status >= 400 || data.error;
        resultBox.appendChild(el('p', data.message || '', 'font-weight:700;color:' + (failed ? 'var(--bad)' : 'var(--good)')));
        resultBox.appendChild(el('p',
            'Mode : ' + (data.mode === 'corrected' ? 'corrigé' : 'vulnérable') +
            ' · HTTP ' + status + ' · SQL/PHP : ' + data.elapsed_ms + ' ms · aller-retour : ' + Math.round(roundTrip) + ' ms',
            'margin:6px 0 12px;color:var(--muted);font-size:13.5px'));

        if (data.error) {
            resultBox.appendChild(el('p',
                data.error.leaked ? 'Fuite d’information : le message brut du serveur est exposé.'
                                  : 'Message public générique : rien n’est révélé.',
                'font-weight:600;margin-bottom:6px'));
            var detail = data.error.detail + (data.error.file ? '\n' + data.error.file : '');
            resultBox.appendChild(el('pre', detail,
                'white-space:pre-wrap;overflow-wrap:anywhere;padding:12px;border-radius:8px;background:var(--bad-soft);font-size:13px'));
        }

        if (data.rows && data.rows.length) {
            var cols = Object.keys(data.rows[0]);
            var table = document.createElement('table');
            var thead = table.createTHead().insertRow();
            cols.forEach(function (c) { thead.appendChild(el('th', c)); });
            var tbody = table.createTBody();
            data.rows.forEach(function (row) {
                var tr = tbody.insertRow();
                cols.forEach(function (c) { tr.insertCell().textContent = row[c] === null ? 'NULL' : String(row[c]); });
            });
            var wrap = el('div', undefined, 'overflow-x:auto');
            wrap.appendChild(table);
            resultBox.appendChild(wrap);
        } else if (!data.error) {
            resultBox.appendChild(el('p', 'Aucune ligne affichée.', 'color:var(--muted)'));
        }

        if (scenario === 'blind_time' && data.elapsed_ms >= 900) {
            resultBox.appendChild(el('p',
                'Délai d’environ 1 s observé : la condition injectée a été évaluée par MySQL (canal temporel).',
                'margin-top:12px;font-weight:600;color:var(--bad)'));
        }
    }

    async function run() {
        var params = new URLSearchParams();
        params.set('mode', currentMode());
        params.set(PARAM[scenario] || 'input', input.value);
        if (extra && !(extra.onlyCorrected && currentMode() !== 'corrected')) {
            params.set(extra.name, extra.el.value);
        }

        button.disabled = true;
        button.textContent = 'Exécution…';
        var t0 = performance.now();
        try {
            var res = await fetch('scenarios/' + encodeURIComponent(scenario) + '.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: params
            });
            var data = await res.json();
            render(data, res.status, performance.now() - t0);

            // Garde l'état dans l'URL (rechargement / partage)
            var q = new URLSearchParams({ scenario: scenario, mode: currentMode(), input: input.value });
            history.replaceState(null, '', '?' + q.toString());
        } catch (e) {
            sqlOut.textContent = 'Échec de la requête.';
            resultBox.replaceChildren(el('p', 'Impossible de joindre le scénario : ' + e.message, 'color:var(--bad)'));
        } finally {
            button.disabled = false;
            button.innerHTML = buttonHtml;
        }
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        run();
    });

    // Un exemple cliqué recharge la page avec ?input=… : on lance directement le test
    if (new URLSearchParams(location.search).has('input')) {
        run();
    }
})();
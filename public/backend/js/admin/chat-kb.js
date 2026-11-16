/* Administration de l'assistant : modale d'article (création / édition) et aperçu « ce que répondrait l'assistant ». */
(function () {
    'use strict';

    var modalEl = document.getElementById('kbModal');
    if (!modalEl || !window.bootstrap) { return; }
    // Les modales sont rattachées au <body> : sinon la barre latérale (empilement supérieur) les recouvre en partie.
    Array.prototype.forEach.call(document.querySelectorAll('.modal'), function (m) { document.body.appendChild(m); });
    var form = document.getElementById('kb-form');
    var method = document.getElementById('kb-method');
    var titre = document.getElementById('kbModalTitre');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    var csrf = form.querySelector('input[name="_token"]').value;

    var memo = document.createElement('input');
    memo.type = 'hidden'; memo.name = '_kb_url'; form.appendChild(memo);

    function field(name) { return document.querySelector('[form="kb-form"][name="' + name + '"]'); }

    function reset() {
        form.reset();
        Array.prototype.forEach.call(document.querySelectorAll('[form="kb-form"]'), function (f) {
            if (f.type === 'checkbox') { f.checked = false; } else if (f.tagName === 'SELECT') { f.selectedIndex = 0; } else if (f.type !== 'hidden') { f.value = ''; }
        });
        field('priorite').value = 5; field('ordre').value = 0;
        field('statut').value = 'brouillon'; field('a_valider').checked = true;
        document.getElementById('kb-test-out').textContent = 'Le résultat s’affiche ici.';
    }

    function setMode(url) {
        if (url) { form.action = url; method.disabled = false; titre.textContent = 'Modifier l’article'; }
        else { form.action = modalEl.dataset.urlStore; method.disabled = true; titre.textContent = 'Nouvel article'; }
        memo.value = url || '';
    }

    function fill(d) {
        ['titre', 'question', 'variantes', 'reponse', 'details', 'mots_cles', 'priorite', 'ordre', 'relu_le', 'statut', 'categorie_id'].forEach(function (k) {
            var f = field(k); if (f && d[k] !== undefined && d[k] !== null) { f.value = d[k]; }
        });
        field('a_valider').checked = d.a_valider === true || d.a_valider === '1' || d.a_valider === 1;
        (d.actions || []).forEach(function (a, i) {
            ['type', 'label', 'url', 'service'].forEach(function (k) { var f = field('actions[' + i + '][' + k + ']'); if (f && a[k] !== undefined) { f.value = a[k]; } });
        });
    }

    document.getElementById('kb-nouveau') && document.getElementById('kb-nouveau').addEventListener('click', function () { reset(); setMode(null); modal.show(); });

    Array.prototype.forEach.call(document.querySelectorAll('[data-kb-edit]'), function (b) {
        b.addEventListener('click', function () {
            var d = JSON.parse(b.getAttribute('data-kb-edit'));
            reset(); fill(d); setMode(d.url); modal.show();
        });
    });

    // Création à partir d'une « question sans réponse » : la question est préremplie.
    if (modalEl.dataset.nouvelle) {
        reset(); setMode(null);
        field('question').value = modalEl.dataset.nouvelle;
        field('titre').value = modalEl.dataset.nouvelle.slice(0, 190);
        modal.show();
    }

    // Après une erreur de validation, les champs saisis sont restaurés.
    var oldNode = document.getElementById('kb-old');
    if (oldNode && modalEl.dataset.errors === '1') {
        var old = JSON.parse(oldNode.textContent);
        reset(); fill(old); setMode(old._kb_url || null); modal.show();
    }

    function test(input, out) {
        var q = input.value.trim();
        if (!q) { input.focus(); return; }
        out.textContent = 'Recherche…';
        fetch(modalEl.dataset.urlTest, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ q: q }), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var r = j.reponse, lines = [];
                lines.push((r.sans_reponse ? 'Réponse de repli (confiance sous le seuil de ' + j.seuil + ')' : 'Réponse de l’assistant') + ' :');
                lines.push(r.texte);
                if (r.boutons.length) { lines.push('Boutons : ' + r.boutons.map(function (b) { return b.label; }).join(', ')); }
                if (r.cartes.length) { lines.push('Cartes : ' + r.cartes.map(function (c) { return c.titre; }).join(', ')); }
                lines.push('');
                lines.push('Résultats (score de confiance) :');
                j.resultats.forEach(function (h) { lines.push(' • ' + h.score.toFixed(2) + '  [' + h.type + '] ' + h.titre); });
                if (!j.resultats.length) { lines.push(' (aucun résultat)'); }
                out.textContent = lines.join('\n');
            })
            .catch(function () { out.textContent = 'Test impossible pour le moment.'; });
    }

    function bind(goId, inputId, outId) {
        var go = document.getElementById(goId), input = document.getElementById(inputId), out = document.getElementById(outId);
        go.addEventListener('click', function () { test(input, out); });
        input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); test(input, out); } });
    }
    bind('kb-test-go', 'kb-test-q', 'kb-test-out');
    bind('kb-test2-go', 'kb-test2-q', 'kb-test2-out');
})();

(function () {
    'use strict';
    var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
    var base = (document.querySelector('meta[name="base-url"]') || {}).content || '';

    // Favourite toggle (AJAX)
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.fav-btn');
        if (!btn) return;
        ev.preventDefault();
        var fd = new FormData();
        fd.append('property_id', btn.dataset.id);
        fd.append('csrf', csrf);
        fetch(base + '/favourite.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.login) { window.location.href = base + '/login.php?role=customer'; return; }
                if (!d.ok) return;
                btn.classList.toggle('is-fav', d.fav);
                var i = btn.querySelector('i');
                i.className = 'bi ' + (d.fav ? 'bi-heart-fill' : 'bi-heart');
                if (btn.closest('[data-remove-on-unfav]') && !d.fav) {
                    var col = btn.closest('.col-md-6');
                    if (col) col.remove();
                }
            })
            .catch(function () { window.location.reload(); });
    });

    // Property gallery thumbnails
    var main = document.getElementById('galleryMain');
    document.querySelectorAll('.gallery-thumbs button').forEach(function (b) {
        b.addEventListener('click', function () {
            if (main) { main.src = b.dataset.src; }
            document.querySelectorAll('.gallery-thumbs button').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
        });
    });

    // Confirm dialogs for destructive actions
    document.addEventListener('submit', function (ev) {
        var msg = ev.target.dataset.confirm;
        if (msg && !window.confirm(msg)) ev.preventDefault();
    });

    // Scroll chat threads to the newest message
    var thread = document.getElementById('chatThread');
    if (thread) thread.scrollTop = thread.scrollHeight;

    // Client-side image preview + size check on upload inputs
    var up = document.getElementById('imageInput');
    if (up) {
        up.addEventListener('change', function () {
            var box = document.getElementById('imagePreview');
            if (!box) return;
            box.innerHTML = '';
            Array.prototype.forEach.call(up.files, function (f) {
                if (f.size > 3 * 1024 * 1024) {
                    var w = document.createElement('div');
                    w.className = 'text-danger small';
                    w.textContent = f.name + ' is larger than 3 MB and will be rejected.';
                    box.appendChild(w);
                    return;
                }
                var img = document.createElement('img');
                img.className = 'thumb me-2 mb-2';
                img.src = URL.createObjectURL(f);
                box.appendChild(img);
            });
        });
    }

    // Bootstrap client-side validation
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
            form.classList.add('was-validated');
        });
    });
})();

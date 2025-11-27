(() => {
    const cfg = window.APP_CONFIG;
    let activeVisitor = null;

    const tabs = document.querySelectorAll('.tab');
    const panels = document.querySelectorAll('.tab-panel');
    const identifyAlert = document.getElementById('identify-alert');
    const stepIdentify = document.getElementById('step-identify');
    const stepUpload = document.getElementById('step-upload');

    tabs.forEach(btn => {
        btn.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('form-' + btn.dataset.tab).classList.add('active');
            identifyAlert.classList.add('hidden');
        });
    });

    function showAlert(el, msg, isError = false) {
        el.textContent = msg;
        el.className = 'alert ' + (isError ? 'alert-error' : 'alert-success');
        el.classList.remove('hidden');
    }

    function activateVisitor(visitor, photos) {
        activeVisitor = visitor;
        localStorage.setItem('visitor_code', visitor.code);
        document.getElementById('active-visitor-name').textContent = visitor.name;
        document.getElementById('active-visitor-code').textContent = visitor.code;
        stepIdentify.classList.add('hidden');
        stepUpload.classList.remove('hidden');
        renderGallery(photos || []);
    }

    function renderGallery(photos) {
        const grid = document.getElementById('visitor-gallery');
        document.getElementById('gallery-count').textContent = photos.length;
        grid.innerHTML = photos.map(p => `
            <div class="thumb-card">
                <img src="${p.url}" alt="${p.name}">
                <div class="thumb-meta">
                    <div>${p.name}</div>
                    <small class="muted">Status: ${p.status}</small>
                </div>
            </div>
        `).join('');
    }

    async function postForm(action, formData) {
        formData.append('action', action);
        formData.append('csrf_token', cfg.csrfToken);
        const res = await fetch('api.php', { method: 'POST', body: formData });
        return res.json();
    }

    document.getElementById('form-new').addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = await postForm('register', new FormData(e.target));
        if (!data.ok) return showAlert(identifyAlert, data.error, true);
        activateVisitor(data.visitor, data.photos);
    });

    document.getElementById('form-returning').addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = await postForm('returning', new FormData(e.target));
        if (!data.ok) return showAlert(identifyAlert, data.error, true);
        activateVisitor(data.visitor, data.photos);
    });

    document.getElementById('form-withdraw').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!confirm('Are you sure you want to withdraw consent and permanently delete all your photos?')) return;
        const data = await postForm('withdraw', new FormData(e.target));
        if (!data.ok) return showAlert(identifyAlert, data.error, true);
        localStorage.removeItem('visitor_code');
        showAlert(identifyAlert, data.message, false);
        e.target.reset();
    });

    document.getElementById('btn-switch-visitor').addEventListener('click', () => {
        activeVisitor = null;
        stepUpload.classList.add('hidden');
        stepIdentify.classList.remove('hidden');
        document.getElementById('upload-results').innerHTML = '';
    });

    document.getElementById('form-upload').addEventListener('submit', (e) => {
        e.preventDefault();
        if (!activeVisitor) return;

        const input = document.getElementById('photo-input');
        const files = Array.from(input.files || []);
        const resultsEl = document.getElementById('upload-results');
        resultsEl.innerHTML = '';

        if (files.length === 0) return;
        if (files.length > cfg.maxFilesPerBatch) {
            resultsEl.innerHTML = `<div class="alert alert-error">Select at most ${cfg.maxFilesPerBatch} photos at once.</div>`;
            return;
        }

        const fd = new FormData();
        fd.append('action', 'upload');
        fd.append('csrf_token', cfg.csrfToken);
        fd.append('visitor_code', activeVisitor.code);

        for (const f of files) {
            if (f.size > cfg.maxFileSizeBytes) {
                resultsEl.innerHTML += `<div class="alert alert-error">${f.name}: File too large.</div>`;
                return;
            }
            fd.append('photos[]', f);
        }

        const progressWrap = document.getElementById('progress-wrap');
        const progressFill = document.getElementById('progress-fill');
        const progressText = document.getElementById('progress-text');
        const btnUpload = document.getElementById('btn-upload');

        progressWrap.classList.remove('hidden');
        btnUpload.disabled = true;

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'api.php', true);
        xhr.upload.onprogress = (evt) => {
            if (evt.lengthComputable) {
                const pct = Math.round((evt.loaded / evt.total) * 100);
                progressFill.style.width = pct + '%';
                progressText.textContent = pct + '%';
            }
        };
        xhr.onload = () => {
            btnUpload.disabled = false;
            input.value = '';
            try {
                const res = JSON.parse(xhr.responseText);
                if (!res.ok) {
                    resultsEl.innerHTML = `<div class="alert alert-error">${res.error}</div>`;
                    return;
                }
                resultsEl.innerHTML = res.results.map(r =>
                    r.ok
                        ? `<div class="alert alert-success">✓ ${r.file} added to live slideshow!</div>`
                        : `<div class="alert alert-error">✕ ${r.file}: ${r.error}</div>`
                ).join('');
                renderGallery(res.photos || []);
            } catch {
                resultsEl.innerHTML = `<div class="alert alert-error">Invalid server response.</div>`;
            }
        };
        xhr.onerror = () => {
            btnUpload.disabled = false;
            resultsEl.innerHTML = `<div class="alert alert-error">Network error during upload.</div>`;
        };
        xhr.send(fd);
    });
})();

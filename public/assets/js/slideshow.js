(() => {
    let slides = [];
    let currentIndex = -1;
    let durationMs = 6000;
    let pollMs = 3000;
    let useLayerA = true;
    let slideTimer = null;

    const imgA = document.getElementById('slide-a');
    const imgB = document.getElementById('slide-b');
    const emptyState = document.getElementById('empty-state');
    const titleEl = document.getElementById('kiosk-title');
    const captionEl = document.getElementById('kiosk-caption');
    const counterEl = document.getElementById('kiosk-counter');

    document.getElementById('btn-fullscreen').addEventListener('click', () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else {
            document.exitFullscreen().catch(() => {});
        }
    });

    function showSlide(index) {
        if (slides.length === 0) {
            imgA.classList.remove('visible');
            imgB.classList.remove('visible');
            emptyState.classList.remove('hidden');
            captionEl.textContent = '';
            counterEl.textContent = '0 / 0';
            currentIndex = -1;
            return;
        }

        emptyState.classList.add('hidden');
        currentIndex = index % slides.length;
        const slide = slides[currentIndex];

        const incoming = useLayerA ? imgA : imgB;
        const outgoing = useLayerA ? imgB : imgA;
        useLayerA = !useLayerA;

        const preloader = new Image();
        preloader.onload = () => {
            incoming.src = slide.url;
            incoming.classList.add('visible');
            outgoing.classList.remove('visible');
            captionEl.textContent = `Shared by ${slide.visitor_name}`;
            counterEl.textContent = `${currentIndex + 1} / ${slides.length}`;
        };
        preloader.onerror = () => {
            if (slides.length > 1) showSlide(currentIndex + 1);
        };
        preloader.src = slide.url;
    }

    function resetTimer() {
        if (slideTimer) clearInterval(slideTimer);
        slideTimer = setInterval(() => {
            if (slides.length > 0) {
                showSlide(currentIndex + 1);
            }
        }, durationMs);
    }

    async function syncFeed() {
        try {
            const res = await fetch('api.php?action=feed', { cache: 'no-store' });
            const data = await res.json();
            if (!data.ok) return;

            titleEl.textContent = data.title;
            const newDuration = (data.duration_seconds || 6) * 1000;
            const durationChanged = newDuration !== durationMs;
            durationMs = newDuration;

            const oldIds = new Set(slides.map(s => s.id));
            const newSlides = data.slides || [];
            const firstNewIdx = newSlides.findIndex(s => !oldIds.has(s.id));

            slides = newSlides;

            if (slides.length === 0) {
                showSlide(-1);
            } else if (currentIndex === -1) {
                showSlide(0);
                resetTimer();
            } else if (firstNewIdx !== -1) {
                showSlide(firstNewIdx);
                resetTimer();
            } else if (durationChanged) {
                resetTimer();
            } else {
                counterEl.textContent = `${(currentIndex % slides.length) + 1} / ${slides.length}`;
            }
        } catch {
            // Retain existing slides silently on transient network blip
        }
    }

    syncFeed();
    setInterval(syncFeed, pollMs);
})();

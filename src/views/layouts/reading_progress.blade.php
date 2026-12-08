<!-- Reading Progress Bar -->
<div id="readingProgressContainer" class="reading-progress-container" aria-hidden="true">
    <div id="readingProgressBar" class="reading-progress-bar"></div>
</div>

<style>
.reading-progress-container {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 1.5px;
    background: transparent;
    z-index: 99999999;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.reading-progress-container.is-active {
    opacity: 1;
}
.reading-progress-bar {
    height: 100%;
    width: 0%;
    background: var(--reading-progress-color, linear-gradient(90deg, #2563eb 0%, #3b82f6 50%, #06b6d4 100%));
    box-shadow: 0 0 10px rgba(37, 99, 235, 0.7), 0 0 4px rgba(6, 182, 212, 0.5);
    border-radius: 0 2px 2px 0;
    transition: width 0.1s cubic-bezier(0.1, 0.9, 0.2, 1), background 0.3s ease, box-shadow 0.3s ease;
}
@keyframes progressGlow {
    0%, 100% { box-shadow: 0 0 10px rgba(16, 185, 129, 0.8), 0 0 4px rgba(5, 150, 105, 0.6); }
    50% { box-shadow: 0 0 18px rgba(16, 185, 129, 1), 0 0 8px rgba(5, 150, 105, 0.8); }
}
.reading-progress-bar.is-finished {
    background: linear-gradient(90deg, #10b981 0%, #059669 100%) !important;
    animation: progressGlow 1.5s infinite ease-in-out;
}
</style>

<script>
(function () {
    var prev = window.__readingProgress;
    if (prev && typeof prev.teardown === 'function') {
        prev.teardown();
    }

    var ticking = false;

    function reset(container, bar) {
        container.classList.remove('is-active');
        bar.style.width = '0%';
        bar.classList.remove('is-finished');
    }

    function updateProgress() {
        var container = document.getElementById('readingProgressContainer');
        var bar = document.getElementById('readingProgressBar');
        if (!container || !bar) return;

        var target = document.querySelector('.summernote-content');
        if (!target) {
            reset(container, bar);
            return;
        }

        var rect = target.getBoundingClientRect();
        var windowHeight = window.innerHeight || document.documentElement.clientHeight;

        var headerOffset = 0;
        var header = document.querySelector('header.sticky, header.fixed, nav.sticky, nav.fixed, #main-navbar');
        if (header) {
            headerOffset = Math.max(0, header.getBoundingClientRect().bottom);
        }

        var startPoint = rect.top - headerOffset;
        if (startPoint > 0) {
            reset(container, bar);
            return;
        }

        container.classList.add('is-active');

        var targetHeight = target.offsetHeight;
        var availableHeight = Math.max(1, windowHeight - headerOffset);
        var totalScrollable = targetHeight > availableHeight ? (targetHeight - availableHeight) : targetHeight;
        if (totalScrollable <= 0) totalScrollable = 1;

        var percentage = (Math.max(0, -startPoint) / totalScrollable) * 100;

        var doc = document.documentElement;
        var body = document.body;
        var scrollTop = window.pageYOffset || doc.scrollTop || (body ? body.scrollTop : 0) || 0;
        var scrollHeight = Math.max(
            body ? body.scrollHeight : 0, doc ? doc.scrollHeight : 0,
            body ? body.offsetHeight : 0, doc ? doc.offsetHeight : 0
        );
        if (scrollTop + windowHeight >= scrollHeight - 3) {
            percentage = 100;
        }

        percentage = Math.min(100, Math.max(0, percentage));
        bar.style.width = percentage + '%';
        bar.classList.toggle('is-finished', percentage >= 99);
    }

    function onScroll() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
            ticking = false;
            updateProgress();
        });
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', updateProgress, { passive: true });
    window.addEventListener('load', updateProgress);
    document.addEventListener('lazyloaded', updateProgress);
    document.addEventListener('cms:page-ready', updateProgress);

    window.__readingProgress = {
        update: updateProgress,
        teardown: function () {
            window.removeEventListener('scroll', onScroll, { passive: true });
            window.removeEventListener('resize', updateProgress, { passive: true });
            window.removeEventListener('load', updateProgress);
            document.removeEventListener('lazyloaded', updateProgress);
            document.removeEventListener('cms:page-ready', updateProgress);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', updateProgress);
    } else {
        updateProgress();
    }
})();
</script>

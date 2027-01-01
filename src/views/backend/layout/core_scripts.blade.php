{{-- Script inti panel admin. Saat SPA aktif dimuat di <head> (sekali per sesi);
     saat tidak aktif dimuat di akhir <body> seperti sebelumnya. --}}
<script>
    var panel_theme_config = {
        'dark': { bg: '#1D2327', headerBg: '#111518', listBg: '#000000', font: '#ffffff', headerFont: '#ffffff', muted: '#a0aabf', bodyBg: '#F0F0F1', primary: '#0d6efd', primaryDark: '#0a58ca', hoverBg: 'rgba(255, 255, 255, 0.1)', hoverColor: '#ffffff' },
        'navy': { bg: '#1e293b', headerBg: '#0f172a', listBg: '#0f172a', font: '#f8fafc', headerFont: '#ffffff', muted: '#94a3b8', bodyBg: '#f1f5f9', primary: '#3b82f6', primaryDark: '#2563eb', hoverBg: 'rgba(255, 255, 255, 0.1)', hoverColor: '#ffffff' },
        'purple': { bg: '#4c1d95', headerBg: '#3b0764', listBg: '#2e1065', font: '#f5f3ff', headerFont: '#ffffff', muted: '#c4b5fd', bodyBg: '#f5f3ff', primary: '#8b5cf6', primaryDark: '#7c3aed', hoverBg: 'rgba(255, 255, 255, 0.1)', hoverColor: '#ffffff' },
        'forest': { bg: '#064e3b', headerBg: '#022c22', listBg: '#022c22', font: '#ecfdf5', headerFont: '#ffffff', muted: '#6ee7b7', bodyBg: '#ecfdf5', primary: '#10b981', primaryDark: '#059669', hoverBg: 'rgba(255, 255, 255, 0.1)', hoverColor: '#ffffff' },
        'light': { bg: '#ffffff', headerBg: '#f8f9fa', listBg: '#f1f5f9', font: '#334155', headerFont: '#334155', muted: '#64748b', bodyBg: '#f8f9fa', primary: '#0d6efd', primaryDark: '#0a58ca', hoverBg: 'rgba(0, 0, 0, 0.05)', hoverColor: '#000000' }
    };

    function changePanelTheme(themeName) {
        if (!panel_theme_config[themeName]) return;
        // Gunakan prefix unik agar terikat dengan session login ini (optional tapi localStorage berbasis browser)
        localStorage.setItem('sidebar_theme_{{ request()->user()->id ?? 0 }}', themeName);
        applyPanelTheme(themeName);
    }

    function applyPanelTheme(themeName) {
        const theme = panel_theme_config[themeName];
        if (!theme) return;

        document.documentElement.style.setProperty('--sidebar-bg', theme.bg);
        document.documentElement.style.setProperty('--header-bg', theme.headerBg);
        document.documentElement.dataset.kepala = themeName === 'light' ? 'terang' : 'gelap';
        document.documentElement.style.setProperty('--sidebar-list-bg', theme.listBg);
        document.documentElement.style.setProperty('--sidebar-font', theme.font);
        document.documentElement.style.setProperty('--header-font', theme.headerFont);
        document.documentElement.style.setProperty('--sidebar-muted', theme.muted);
        document.documentElement.style.setProperty('--body-bg', theme.bodyBg);
        document.documentElement.style.setProperty('--theme-primary', theme.primary);
        document.documentElement.style.setProperty('--theme-primary-dark', theme.primaryDark);
        document.documentElement.style.setProperty('--theme-primary-soft', theme.primary + '80');
        document.documentElement.style.setProperty('--sidebar-hover-bg', theme.hoverBg);
        document.documentElement.style.setProperty('--sidebar-hover-color', theme.hoverColor);
    }

    // Apply immediately on load based on user ID
    function applySavedPanelTheme() {
        applyPanelTheme(localStorage.getItem('sidebar_theme_{{ request()->user()->id ?? 0 }}') || 'dark');
    }
    applySavedPanelTheme();
    // Navigasi SPA mengganti atribut <html>, sehingga warna yang tersimpan di sana ikut hilang
    document.addEventListener('livewire:navigating', function (e) {
        if (e.detail && typeof e.detail.onSwap === 'function') e.detail.onSwap(applySavedPanelTheme);
    });

    $(document).on('click', '.copy', function () {
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val($(this).attr('data-copy')).select();
        document.execCommand("copy");
        notif('Copied', 'info');
        $temp.remove();
    });

    function copy($val) {
        var $temp = $("<input>");
        $("body").append($temp);
        $temp.val($val).select();
        document.execCommand("copy");
        notif('Copied', 'info');
        $temp.remove();
    }
</script>

<!-- Essential javascripts for application to work-->
<script src="{{ url('backend/js/popper.min.js') }}"></script>
<script src="{{ url('backend/js/bootstrap.min.js') }}"></script>
{{-- Tooltip ditaruh di body: di dalam deretan tab yang bisa digeser, tempatnya terdesak ke atas tab lalu menutupi klik. --}}
<style>.tooltip { pointer-events: none !important; }</style>
<script>
    (function ($) {
        if (!$ || !$.fn.tooltip || !$.fn.tooltip.Constructor || !$.fn.tooltip.Constructor.Default) return;
        $.extend($.fn.tooltip.Constructor.Default, { container: 'body', boundary: 'window' });
        if (window.__tooltipSiap) return;
        window.__tooltipSiap = true;
        $(document).on('click', '[data-toggle="tooltip"]', function () { $(this).tooltip('hide'); });
        document.addEventListener('livewire:navigating', function () { $('.tooltip').remove(); });
    })(window.jQuery);
</script>
{{-- main.js dibaca langsung dari package agar selalu sama versinya dengan view admin.
     Salinan lama di public/ (belum vendor:publish) mengikat handler sidebar secara
     langsung; di mode SPA file ini dimuat di <head> sebelum sidebar ada, sehingga
     submenu dan tombol sidebar tidak berfungsi. --}}
@if ($cmsMainJs = \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/main.js'))
    <script>{!! $cmsMainJs !!}</script>
@else
    <script src="{{ url('backend/js/main.js') }}?v={{ \Leazycms\Web\Support\SpaNavigate::assetVersion('backend/js/main.js') }}"></script>
@endif
<!-- The javascript plugin to display page loading on top-->
<script src="{{ url('backend/js/plugins/pace.min.js') }}"></script>
<!-- Page specific javascripts-->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Ensure sidebar collapse state persists across page navigation & refresh
    $(document).on('click', '[data-toggle="sidebar"]', function (event) {
        event.preventDefault();
        setTimeout(function() {
            try {
                var isToggled = $('body').hasClass('sidenav-toggled');
                if (window.innerWidth >= 768) {
                    localStorage.setItem('sidebar_collapsed', isToggled ? '1' : '0');
                }
            } catch(e) {}
        }, 50);
    });

    // Ensure state is aligned on DOM ready
    $(document).ready(function() {
        try {
            if (localStorage.getItem('sidebar_collapsed') === '1' && window.innerWidth >= 768) {
                $('body').addClass('sidenav-toggled');
            }
        } catch(e) {}
    });

    // Smart Dynamic Flyout Positioning & Unified Width for Mini Sidebar
    $(document).on('mouseenter', '.sidebar-mini.sidenav-toggled .app-sidebar .app-menu > li', function() {
        if (window.innerWidth < 768) return;
        var $li = $(this);
        var rect = this.getBoundingClientRect();
        var isTreeview = $li.hasClass('treeview');
        var $label = $li.find('> .app-menu__item > .app-menu__label');
        var $menu = $li.find('> .treeview-menu');

        // Temporarily suppress native browser title popup while hovering mini-sidebar
        var $link = $li.find('> .app-menu__item');
        if ($link.attr('title')) {
            $link.data('saved-title', $link.attr('title')).removeAttr('title');
        }

        if (isTreeview && $menu.length) {
            var topPos = rect.top;
            var menuHeight = $menu.outerHeight() || 150;

            // Prevent overflowing below screen viewport
            if (topPos + menuHeight > window.innerHeight) {
                topPos = Math.max(10, window.innerHeight - menuHeight - 10);
            }

            $menu.css({
                'top': topPos + 'px',
                'left': '50px'
            });
        } else if ($label.length) {
            $label.css({
                'top': rect.top + 'px',
                'left': '50px'
            });
        }
    }).on('mouseleave', '.sidebar-mini.sidenav-toggled .app-sidebar .app-menu > li', function() {
        // Restore title on mouseleave
        var $link = $(this).find('> .app-menu__item');
        if ($link.data('saved-title')) {
            $link.attr('title', $link.data('saved-title'));
        }
        // Clean up inline styles
        $(this).find('> .app-menu__item > .app-menu__label, > .treeview-menu').removeAttr('style');
    });

    // Hover Flyout for Sidebar List Header in Mini Mode
    $(document).on('mouseenter', '.sidebar-mini.sidenav-toggled .app-sidebar .sidebar-list-header', function() {
        if (window.innerWidth < 768) return;
        var li = this;
        var rect = li.getBoundingClientRect();
        var $label = $(li).find('.sidebar-header-label');

        var $el = $(li);
        if ($el.attr('title')) {
            $el.data('saved-title', $el.attr('title')).removeAttr('title');
        }

        if ($label.length) {
            $label.css({
                'top': rect.top + 'px',
                'left': '50px'
            });
        }
    }).on('mouseleave', '.sidebar-mini.sidenav-toggled .app-sidebar .sidebar-list-header', function() {
        var $el = $(this);
        if ($el.data('saved-title')) {
            $el.attr('title', $el.data('saved-title'));
        }
        $(this).find('.sidebar-header-label').removeAttr('style');
    });
</script>

<script src="{{ url('backend/js/plugins/bootstrap-notify.min.js') }}"></script>

@include('cms::backend.layout.dialog')

@php
    // Uji coba navigasi SPA (Livewire wire:navigate). Lihat Support/SpaNavigate.php
    $cmsSpa = \Leazycms\Web\Support\SpaNavigate::enabled();
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta name="authord" content="">
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:site" content="">
    <meta property="twitter:creator" content="">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="">
    <meta property="og:title" content="">
    <meta property="og:url" content="">
    <meta property="og:image" content="">
    <meta property="og:description" content="">
@if(config('modules.multisite_enabled'))

  @if(!get_option('favicon_for_all'))

      @if(get_option('favicon') && media_exists(get_option('favicon')))
      <link rel="icon" href="{{ url('favicon.icon') }}" type="image/x-icon">
      <link rel="shortcut icon" href="{{ url('favicon.icon') }}" type="image/x-icon">
      @else 
        @if(file_exists(public_path('favicon.ico')))
          <link rel="icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
          <link rel="shortcut icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
        @else 
          <link rel="icon" href="{{ main_domain('favicon.icon') }}" type="image/x-icon">
          <link rel="shortcut icon" href="{{ main_domain('favicon.icon') }}" type="image/x-icon">
        @endif
      @endif
  @else

    @if(file_exists(public_path('favicon.ico')))
      <link rel="icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
      <link rel="shortcut icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
    @endif
  @endif

@else
  @if(file_exists(public_path('favicon.ico')))
    <link rel="icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ url('favicon.ico') }}" type="image/x-icon">
  @endif
@endif
    <title>
        {{ isset($title) ? $title . ' › Admin Panel ' . (get_option('site_title') ? ' › ' . get_option('site_title') : '') : ('Admin Panel ' . (get_option('site_title') ? ' › ' . get_option('site_title') : '')) }}
    </title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="yes" name="apple-mobile-web-app-capable">
    <meta content="yes" name="apple-touch-fullscreen">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ get_option('icon') ?? noimage() }}">
    <meta name="theme-color" content="#009688">
    <link rel="manifest" href="{{ route('push.manifest', [], false) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ url('backend/css/main.css') }}">
    <!-- Font-icon css-->
    <link rel="stylesheet" type="text/css"
        href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <!-- Ikon merek ada di font tersendiri; tanpa ini class "fa fa-whatsapp" hanya tampil sebagai kotak -->
    <style>
        .fa:is(.fa-facebook, .fa-facebook-f, .fa-facebook-square, .fa-facebook-messenger, .fa-instagram, .fa-twitter, .fa-x-twitter, .fa-youtube, .fa-youtube-play, .fa-tiktok, .fa-whatsapp, .fa-telegram, .fa-linkedin, .fa-linkedin-in, .fa-pinterest, .fa-threads, .fa-google, .fa-google-drive, .fa-google-play, .fa-github, .fa-android, .fa-apple, .fa-chrome, .fa-windows, .fa-linux, .fa-wordpress, .fa-paypal, .fa-spotify) { font-family: "Font Awesome 6 Brands"; font-weight: 400; }
        .fa.fa-youtube-play::before { content: "\f167"; }
    </style>
    <!-- Select2 css -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js" async></script>

    <style>
        .pointer {
            cursor: pointer;
        }

        /* Modern Button Styles */
        .btn {
            border-radius: 8px;
            font-weight: 500;
            letter-spacing: 0.3px;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease, color 0.3s ease, border-color 0.3s ease;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
            border: 1px solid transparent;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn:active {
            transform: translateY(0);
        }

        /* Premium Gradients */
        .btn-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%) !important;
            border: none !important;
            color: #fff !important;
        }

        .btn-info {
            background: linear-gradient(135deg, #0dcaf0 0%, #087990 100%) !important;
            border: none !important;
            color: #fff !important;
        }

        .btn-success {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%) !important;
            border: none !important;
            color: #fff !important;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%) !important;
            border: none !important;
            color: #fff !important;
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%) !important;
            border: none !important;
            color: #212529 !important;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%) !important;
            border: none !important;
            color: #fff !important;
        }

        /* Outline Overrides */
        .btn-outline-primary {
            background: transparent !important;
            border: 2px solid #0d6efd !important;
            color: #0d6efd !important;
        }

        .btn-outline-warning {
            border: 2px solid #fd8d0d !important;
            color: #fd3d0d !important;
            background: transparent !important;
        }
        
        .btn-outline-warning:hover,
        .btn-outline-warning.active {
            background: #fd8d0d !important;
            color: #fff !important;
        }

        .btn-outline-primary:hover,
        .btn-outline-primary.active {
            background: #0d6efd !important;
            color: #fff !important;
        }

        .btn-outline-info {
            background: transparent !important;
            border: 2px solid #0dcaf0 !important;
            color: #087990 !important;
        }

        .btn-outline-info:hover,
        .btn-outline-info.active {
            background: #0dcaf0 !important;
            color: #fff !important;
        }

        .btn-outline-danger {
            background: transparent !important;
            border: 2px solid #dc3545 !important;
            color: #dc3545 !important;
        }

        .btn-outline-danger:hover,
        .btn-outline-danger.active {
            background: #dc3545 !important;
            color: #fff !important;
        }

        .btn-outline-success {
            background: transparent !important;
            border: 2px solid #198754 !important;
            color: #198754 !important;
        }

        .btn-outline-success:hover,
        .btn-outline-success.active {
            background: #198754 !important;
            color: #fff !important;
        }

        /* Fix for btn-group border radius */
        .btn-group > .btn,
        .btn-group > .btn-group > .btn {
            border-radius: 0 !important;
            margin-right: -1px;
            /* Overlap borders slightly to avoid double borders */
        }

        .btn-group > .btn:first-child,
        .btn-group > .btn-group:first-child > .btn:first-child {
            border-top-left-radius: 8px !important;
            border-bottom-left-radius: 8px !important;
        }

        .btn-group > .btn:last-child,
        .btn-group > .btn.dropdown-toggle:nth-last-child(2),
        .btn-group > .btn-group:last-child > .btn:last-child,
        .btn-group > .btn-group:last-child > .btn.dropdown-toggle:nth-last-child(2) {
            border-top-right-radius: 8px !important;
            border-bottom-right-radius: 8px !important;
            margin-right: 0;
        }

        .btn-group > .btn:hover,
        .btn-group > .btn-group > .btn:hover {
            z-index: 2;
            /* Ensure the hovered button overlaps properly */
            transform: none;
        }

        /* Responsive DataTables */
        @media (max-width: 768px) {
            div.dataTables_wrapper>div.row:first-child {
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                justify-content: space-between;
                align-items: center;
            }

            div.dataTables_wrapper>div.row:first-child>div {
                width: 50% !important;
                flex: 0 0 50%;
                padding: 0 5px;
            }

            div.dataTables_wrapper div.dataTables_length {
                text-align: left !important;
                margin-top: 0;
            }

            div.dataTables_wrapper div.dataTables_filter {
                text-align: right !important;
                margin-top: 0;
            }

            div.dataTables_wrapper div.dataTables_filter label,
            div.dataTables_wrapper div.dataTables_length label {
                display: flex;
                align-items: center;
                margin-bottom: 0;
                white-space: nowrap;
                font-size: 12px;
            }

            div.dataTables_wrapper div.dataTables_filter label {
                justify-content: flex-end;
            }

            div.dataTables_wrapper div.dataTables_filter input {
                width: 100%;
                max-width: 120px;
                margin-left: 5px;
            }

            div.dataTables_wrapper div.dataTables_length select {
                width: auto;
                margin: 0 5px;
            }
        }
    </style>
    @unless($cmsSpa)
    @if (\Session::has('success'))
        <script>
            window.onload = function () {
                notif("{{ Session::get('success') }}", "success");
            };
        </script>
    @endif

    @if (\Session::has('warning'))
        <script>
            window.onload = function () {
                notif("{{ Session::get('warning') }}", "warning");
            };
        </script>
    @endif
    @if (\Session::has('danger'))
        <script>
            window.onload = function () {
                notif("{{ Session::get('danger') }}", "danger");
            };
        </script>
    @endif

    @stack('styles')
    @endunless
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    @if($cmsSpa)
        {{-- Mode SPA: script inti di <head> agar dimuat sekali dan tidak dijalankan ulang saat navigasi --}}
        @livewireStyles
        @include('cms::backend.layout.spa')
        <script>window.paceOptions = { restartOnPushState: false };</script>
        @include('cms::backend.layout.core_scripts')
    @endif
    <style>
        :root {
            --sidebar-bg: #1D2327;
            --header-bg: #111518;
            --sidebar-list-bg: #000000;
            --sidebar-font: #ffffff;
            --header-font: #ffffff;
            --sidebar-muted: #a0aabf;
            --body-bg: #F0F0F1;
            --theme-primary: #0d6efd;
            --theme-primary-dark: #0a58ca;
            --theme-primary-soft: #0d6efd80;
            --sidebar-hover-bg: rgba(255, 255, 255, 0.1);
            --sidebar-hover-color: #ffffff;
        }

        /* Dynamic Sidebar & Header Overrides */
        .app-sidebar {
            background: var(--sidebar-bg) !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }

        @media (min-width: 768px) {
            .sidebar-mini.sidenav-toggled .app-sidebar,
            .sidebar-mini.sidenav-toggled .app-sidebar:hover {
                overflow-y: auto !important;
                overflow-x: hidden !important;
                scrollbar-width: none !important;
                -ms-overflow-style: none !important;
            }

            .sidebar-mini.sidenav-toggled .app-sidebar::-webkit-scrollbar {
                display: none !important;
                width: 0 !important;
            }
        }

        .app-header {
            background: var(--header-bg) !important;
        }

        .app-header__logo {
            background: var(--header-bg) !important;
            color: var(--header-font) !important;
        }

        .app-sidebar__toggle {
            background-color: var(--header-bg) !important;
            color: var(--header-font) !important;
            transition: background-color 0.2s ease-in-out;
        }

        .app-sidebar__toggle:focus,
        .app-sidebar__toggle:hover {
            background-color: var(--sidebar-hover-bg, rgba(255, 255, 255, 0.15)) !important;
            color: var(--header-font) !important;
            text-decoration: none;
        }

        .app-sidebar__user-name,
        .app-sidebar__user-designation {
            color: var(--sidebar-font) !important;
        }

        .sidebar-list-header,
        .treeview-menu {
            background: var(--sidebar-list-bg) !important;
            color: var(--sidebar-muted) !important;
        }

        .app-menu__item,
        .app-menu__label,
        .treeview-indicator,
        .treeview-item {
            color: var(--sidebar-font) !important;
        }

        .treeview-item:hover,
        .app-menu__item:hover,
        .app-menu__item.active,
        .treeview-item.active,
        .treeview.is-expanded>.app-menu__item {
            background: var(--sidebar-hover-bg, rgba(255, 255, 255, 0.1)) !important;
            color: var(--sidebar-hover-color, #fff) !important;
        }

        .treeview-item:hover *,
        .app-menu__item:hover *,
        .app-menu__item.active *,
        .treeview-item.active *,
        .treeview.is-expanded>.app-menu__item * {
            color: var(--sidebar-hover-color, #fff) !important;
        }

        /* Dynamic Primary Color Override */
        .text-primary {
            color: var(--theme-primary) !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--theme-primary) 0%, var(--theme-primary-dark) 100%) !important;
            border-color: var(--theme-primary) !important;
        }

        .bg-primary {
            background-color: var(--theme-primary) !important;
        }

        /* Sidebar Menu & Submenu Hover and Active Border */
        .app-menu__item {
            border-left: 3px solid transparent !important;
            transition: background-color 0.2s ease, border-left-color 0.2s ease !important;
        }

        .app-menu__item:hover,
        .app-menu__item:focus,
        .app-menu__item.active,
        .treeview-item.active,
        .treeview.is-expanded > .app-menu__item,
        .treeview:hover > .app-menu__item {
            border-left-color: var(--theme-primary) !important;
        }

        body {
            font-family: 'Outfit', sans-serif !important;
            background-color: var(--body-bg);
        }

        .text-stroke {
            text-decoration: line-through;
        }

        a:hover {
            text-decoration: none;
        }

        .btop {
            margin-top: -80px;
            right: 0;
            position: absolute;
        }

        input[type=text] {
            background-color: rgb(255, 255, 255, .8);
        }

        #editor {
            background-color: rgb(255, 255, 255, .8);

        }

        label.myLabel input[type="file"] {
            position: absolute;
            top: -1000px;
        }


        /***** Example custom styling *****/

        .myLabel {
            border: 1px solid #000;
            padding: 2px 5px;
            margin: 2px;
            background: #fff;
            font-size: 9px;
            cursor: pointer;
            display: inline-block;
        }

        .myLabel:hover {
            background: red;
        }

        .myLabel:active {
            background: #CCF;
        }

        .myLabel:invalid+span {
            color: #fff;
        }

        .myLabel:valid+span {
            color: #fff;
        }

        .card-list {
            position: relative;
            background: #ffffff;
            border-radius: 3px;
            padding: 10px;
            -webkit-box-shadow: 0 2px 2px 0 rgba(0, 0, 0, 0.14), 0 1px 5px 0 rgba(0, 0, 0, 0.12), 0 3px 1px -2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 2px 2px 0 rgba(0, 0, 0, 0.14), 0 1px 5px 0 rgba(0, 0, 0, 0.12), 0 3px 1px -2px rgba(0, 0, 0, 0.2);
            margin-bottom: 10px;
            -webkit-transition: all 0.3s ease-in-out;
            -o-transition: all 0.3s ease-in-out;
            transition: all 0.3s ease-in-out;
        }
    </style>
</head>

<body id="body" class="app sidebar-mini">
    <script>
        (function() {
            try {
                if (localStorage.getItem('sidebar_collapsed') === '1' && window.innerWidth >= 768) {
                    document.body.classList.add('sidenav-toggled');
                }
            } catch(e) {}
        })();
    </script>
    @if($cmsSpa)
        {{-- Style halaman di <body> agar ikut terganti saat navigasi (tidak menumpuk di <head>) --}}
        {!! \Leazycms\Web\Support\SpaNavigate::deferScripts($__env->yieldPushContent('styles')) !!}
        <script type="application/json" id="cms-flash">@json(\Leazycms\Web\Support\SpaNavigate::flashes())</script>
    @endif
    @include('cms::backend.layout.header')
    @include('cms::backend.layout.sidebar')


    <main class="app-content">
        @if(\Leazycms\Web\Support\DemoMode::aktif())
            @include('cms::backend.layout.demo')
        @endif



        @if($cmsSpa)
            {!! \Leazycms\Web\Support\SpaNavigate::deferScripts($__env->yieldContent('content')) !!}
        @else
            @yield('content')
        @endif

    </main>

    @if($cmsSpa)
        {!! \Leazycms\Web\Support\SpaNavigate::deferScripts($__env->yieldPushContent('scripts')) !!}
    @else
        @include('cms::backend.layout.core_scripts')

        @stack('scripts')
    @endif

    <!-- Global Media Modal -->

    <script>
    document.cookie = 'lz_panel=1;max-age=2592000;path=/;SameSite=Lax'; // lihat AdminBar::penyegar
    function confirmLogout(event) {
        event.preventDefault();
        konfirmasi({ title: 'Keluar dari akun ini?', confirmButtonText: 'Ya, keluar' }, function (ya) {
            if (!ya) return;
            var f = document.createElement('form'), t = document.createElement('input');
            f.method = 'POST';
            f.action = '{{ route('logout') }}';
            f.style.display = 'none';
            t.type = 'hidden';
            t.name = '_token';
            t.value = '{{ csrf_token() }}';
            f.appendChild(t);
            document.body.appendChild(f);
            f.submit();
        });
    }
    </script>
    @if($cmsSpa)
        <script>window.CmsSpa && window.CmsSpa.pageEnd();</script>
        @livewireScripts
    @endif
</body>

</html>
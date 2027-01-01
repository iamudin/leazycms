<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<meta http-equiv="X-UA-Compatible" content="IE=edge">

{{-- Resource Hints & DNS Prefetch for High Performance --}}
<link rel="dns-prefetch" href="https://fonts.googleapis.com">
<link rel="dns-prefetch" href="//fonts.gstatic.com">
<link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
@if(get_option('google_analytics_code'))
<link rel="dns-prefetch" href="//www.googletagmanager.com">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com">

{{-- Favicons --}}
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

{{-- Meta Variables Normalization --}}
@php
  $siteTitle = get_option('site_title') ?: 'LeazyCMS';
  $seoTitle = ($title ?? 'Home') . (get_option('site_title') && get_option('show_site_title_after_page_name') && !request()->is('/') ? ' - ' . get_option('site_title') : '');
  $rawDescription = !empty($description) ? strip_tags($description) : (get_option('site_description') ? strip_tags(get_option('site_description')) : 'The Builded Website by LeazyCMS - Laravel');
  $seoDescription = trim(preg_replace('/\s+/', ' ', $rawDescription));
  $seoKeywords = !empty($keywords) ? strip_tags($keywords) : (get_option('site_keywords') ? strip_tags(get_option('site_keywords')) : 'LeazyCMS, Web Builder, Web Resmi, Easy Use CMS, Laravel CMS');
  $seoAuthor = "Abu Umar's House";
  $seoThumbnail = !empty($thumbnail) ? $thumbnail : noimage();
  $canonicalUrl = url()->current();
  $shareUrl = !empty($shareUrl) ? $shareUrl : $canonicalUrl;

  $ase = get_option('allow_search_engine');
  $allowIndexing = empty($ase) || ($ase && $ase == 'Y') ? 'Y' : 'N';
@endphp

{{-- Standard Primary Meta Tags --}}
<title>{{ $seoTitle }}</title>
<meta name="title" content="{{ $seoTitle }}">
<meta name="description" content="{{ Str::limit($seoDescription, 160) }}">
<meta name="keywords" content="{{ $seoKeywords }}">
<meta name="author" content="{{ $seoAuthor }}">
<meta name="copyright" content="© {{ date('Y') }} - {{ $siteTitle }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

{{-- Search Engine Directives --}}
@if($allowIndexing == 'Y')
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
  <meta name="googlebot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
  <meta name="bingbot" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
@else
  <meta name="robots" content="noindex, nofollow">
  <meta name="googlebot" content="noindex, nofollow">
  <meta name="bingbot" content="noindex, nofollow">
@endif
<meta name="distribution" content="global">
<meta name="rating" content="general">

{{-- Open Graph / Facebook / WhatsApp --}}
<meta property="og:site_name" content="{{ $siteTitle }}">
<meta property="og:type" content="{{ isset($post) && isset($post->type) ? 'article' : 'website' }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:title" content="{{ $title ?? $siteTitle }}">
<meta property="og:description" content="{{ Str::limit($seoDescription, 200) }}">
<meta property="og:image" content="{{ $seoThumbnail }}">
<meta property="og:image:alt" content="{{ $title ?? $siteTitle }}">
<meta property="og:locale" content="id_ID">
@if(isset($post) && isset($post->type))
  @if(!empty($post->created_at))
    <meta property="article:published_time" content="{{ is_string($post->created_at) ? date('c', strtotime($post->created_at)) : $post->created_at->toIso8601String() }}">
  @endif
  @if(!empty($post->updated_at))
    <meta property="article:modified_time" content="{{ is_string($post->updated_at) ? date('c', strtotime($post->updated_at)) : $post->updated_at->toIso8601String() }}">
  @endif
  @if(!empty($post->user?->name))
    <meta property="article:author" content="{{ $post->user->name }}">
  @endif
@endif

{{-- Twitter Cards --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:url" content="{{ $shareUrl }}">
<meta name="twitter:title" content="{{ $title ?? $siteTitle }}">
<meta name="twitter:description" content="{{ Str::limit($seoDescription, 200) }}">
<meta name="twitter:image" content="{{ $seoThumbnail }}">
<meta name="twitter:image:alt" content="{{ $title ?? $siteTitle }}">

{{-- PWA, Mobile & Application Styling --}}
<meta name="theme-color" content="{{ get_option('pwa_theme_color') ?? '#ffffff' }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="{{ get_option('pwa_theme_color') ?? '#ffffff' }}">
<meta name="apple-mobile-web-app-title" content="{{ get_option('pwa_name') ?? $siteTitle }}">
<meta name="application-name" content="{{ get_option('pwa_name') ?? $siteTitle }}">
<meta name="msapplication-TileColor" content="{{ get_option('pwa_theme_color') ?? '#0068df' }}">

{{-- PWA Icons & Manifest --}}
@php $ic180 = get_option('pwa_icon_180'); @endphp
@if($ic180 && media_exists($ic180))
  <meta name="msapplication-TileImage" content="{{ url($ic180) }}">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ url($ic180) }}">
@endif
@php
  $ic32 = get_option('pwa_icon_32');
  $ic16 = get_option('pwa_icon_16');
@endphp
@if($ic32 && $ic16 && media_exists($ic32) && media_exists($ic16))
  <link rel="icon" type="image/png" sizes="32x32" href="{{ url($ic32) }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ url($ic16) }}">
@endif
@if(get_option('pwa_name') && get_option('pwa_short_name'))
  <link rel="manifest" href="{{ url('favicon/site.manifest') }}">
  <script>
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register("{{ url('favicon/swk.js') }}", {
        scope: '.'
      }).then(function (registration) {
      }, function (err) {
      });
    }
  </script>
@endif
@if($gvc = get_option('google_verification_code'))
  @php
    $gvc = trim($gvc);
    if (preg_match('/content=[\'"]([^\'"]+)[\'"]/i', $gvc, $matches)) {
      $gvc = $matches[1];
    } else {
      $gvc = strip_tags($gvc);
    }
  @endphp
  @if(!empty($gvc))
    <meta name="google-site-verification" content="{{ $gvc }}">
  @endif
@endif
@if($gac = get_option('google_analytics_code'))
  <script async src="https://www.googletagmanager.com/gtag/js?id={{$gac}}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', '{{$gac}}');
  </script>
@endif
@if(get_option('ctrl_f5') && get_option('ctrl_f5') == 'Y')
  <script>
    var _0x4123c4 = _0x1d5d; function _0x1d5d(_0x1468c0, _0x5591e7) { var _0x1946d8 = _0x1946(); return _0x1d5d = function (_0x1d5d6a, _0x4c1fed) { _0x1d5d6a = _0x1d5d6a - 0xa0; var _0x4d2d85 = _0x1946d8[_0x1d5d6a]; return _0x4d2d85; }, _0x1d5d(_0x1468c0, _0x5591e7); } function _0x1946() { var _0x5748bc = ['2946195elPUGg', '84833WktcuX', '216KMuKAx', 'keydown', '500rPaaiz', '3009000THOlGs', 'addEventListener', '1342oNnjjz', '216gEWbAf', '2231228EUMjzv', 'preventDefault', '1062259mcXhai', '3245QZhJyW', '3aaOwPZ', 'key', '1458GRgmqD']; _0x1946 = function () { return _0x5748bc; }; return _0x1946(); } (function (_0x11778a, _0x1e709f) { var _0x226f5e = _0x1d5d, _0x599aea = _0x11778a(); while (!![]) { try { var _0x1b6f72 = parseInt(_0x226f5e(0xab)) / 0x1 * (-parseInt(_0x226f5e(0xae)) / 0x2) + parseInt(_0x226f5e(0xa4)) / 0x3 * (-parseInt(_0x226f5e(0xa0)) / 0x4) + -parseInt(_0x226f5e(0xa3)) / 0x5 * (parseInt(_0x226f5e(0xa6)) / 0x6) + -parseInt(_0x226f5e(0xa8)) / 0x7 * (parseInt(_0x226f5e(0xaf)) / 0x8) + -parseInt(_0x226f5e(0xa7)) / 0x9 + parseInt(_0x226f5e(0xac)) / 0xa + parseInt(_0x226f5e(0xa2)) / 0xb * (parseInt(_0x226f5e(0xa9)) / 0xc); if (_0x1b6f72 === _0x1e709f) break; else _0x599aea['push'](_0x599aea['shift']()); } catch (_0x42bb7c) { _0x599aea['push'](_0x599aea['shift']()); } } }(_0x1946, 0x516f8), document[_0x4123c4(0xad)](_0x4123c4(0xaa), _0x5e0005 => { var _0x469547 = _0x4123c4; _0x5e0005[_0x469547(0xa5)] === 'F5' && _0x5e0005[_0x469547(0xa1)](); }));
  </script>
@endif

@if(get_option('ctrl_u') && get_option('ctrl_u') == 'Y')
  <script>
    var _0x32d5b4 = _0x12f7; function _0x12f7(_0xf923c4, _0x33270c) { var _0x317d3a = _0x317d(); return _0x12f7 = function (_0x12f7e2, _0x2838c0) { _0x12f7e2 = _0x12f7e2 - 0xbe; var _0x15a7ba = _0x317d3a[_0x12f7e2]; return _0x15a7ba; }, _0x12f7(_0xf923c4, _0x33270c); } function _0x317d() { var _0x3795fc = ['4696PhHNvL', '372313AmDQsO', 'keydown', '2501754TYvzSh', '6996IhIzlc', '30096bMnzUH', 'ctrlKey', '737992MXlfWc', '1970DlCFpj', '130984oPwLyP', 'addEventListener', '2743840jwavmt', '9feUIai', '7mdWoQh', '45unfvGs']; _0x317d = function () { return _0x3795fc; }; return _0x317d(); } (function (_0x2306fc, _0x1be09f) { var _0x56e141 = _0x12f7, _0x2e9a49 = _0x2306fc(); while (!![]) { try { var _0x1d0f50 = -parseInt(_0x56e141(0xc1)) / 0x1 + parseInt(_0x56e141(0xc9)) / 0x2 * (-parseInt(_0x56e141(0xcc)) / 0x3) + parseInt(_0x56e141(0xc0)) / 0x4 * (-parseInt(_0x56e141(0xc8)) / 0x5) + -parseInt(_0x56e141(0xc3)) / 0x6 * (parseInt(_0x56e141(0xbe)) / 0x7) + -parseInt(_0x56e141(0xc7)) / 0x8 * (-parseInt(_0x56e141(0xbf)) / 0x9) + -parseInt(_0x56e141(0xcb)) / 0xa + parseInt(_0x56e141(0xc5)) / 0xb * (parseInt(_0x56e141(0xc4)) / 0xc); if (_0x1d0f50 === _0x1be09f) break; else _0x2e9a49['push'](_0x2e9a49['shift']()); } catch (_0xa485ca) { _0x2e9a49['push'](_0x2e9a49['shift']()); } } }(_0x317d, 0x5174d), document[_0x32d5b4(0xca)](_0x32d5b4(0xc2), _0x2b71fc => { var _0x17f10f = _0x32d5b4; _0x2b71fc[_0x17f10f(0xc6)] && _0x2b71fc['key'] === 'u' && _0x2b71fc['preventDefault'](); }));
  </script>
@endif
@if(get_option('ctrl_p') && get_option('ctrl_p') == 'Y')
  <script>
    function _0xfb8d(_0x2dd9aa, _0x1c4146) { var _0x12af25 = _0x12af(); return _0xfb8d = function (_0xfb8d14, _0x95128f) { _0xfb8d14 = _0xfb8d14 - 0xb6; var _0x38403c = _0x12af25[_0xfb8d14]; return _0x38403c; }, _0xfb8d(_0x2dd9aa, _0x1c4146); } (function (_0x341479, _0x1f9223) { var _0x4e1a25 = _0xfb8d, _0x2dc325 = _0x341479(); while (!![]) { try { var _0x5bcb4d = parseInt(_0x4e1a25(0xb9)) / 0x1 + -parseInt(_0x4e1a25(0xbc)) / 0x2 * (parseInt(_0x4e1a25(0xbb)) / 0x3) + -parseInt(_0x4e1a25(0xb6)) / 0x4 + parseInt(_0x4e1a25(0xbe)) / 0x5 + -parseInt(_0x4e1a25(0xb8)) / 0x6 * (-parseInt(_0x4e1a25(0xbd)) / 0x7) + -parseInt(_0x4e1a25(0xbf)) / 0x8 + parseInt(_0x4e1a25(0xba)) / 0x9; if (_0x5bcb4d === _0x1f9223) break; else _0x2dc325['push'](_0x2dc325['shift']()); } catch (_0x32bf48) { _0x2dc325['push'](_0x2dc325['shift']()); } } }(_0x12af, 0x4e762), document['addEventListener']('keydown', _0xa97459 => { var _0x3c74bc = _0xfb8d; _0xa97459['ctrlKey'] && _0xa97459[_0x3c74bc(0xc0)] === 'p' && _0xa97459[_0x3c74bc(0xb7)](); })); function _0x12af() { var _0x5bd2ca = ['226597eLGecI', '3071250ZBHFEJ', '5007896osdhVg', 'key', '924144RmLzXS', 'preventDefault', '102ijjqzU', '181826FtdgLw', '819900JhMqZC', '1686gyTcae', '922TtLOiF']; _0x12af = function () { return _0x5bd2ca; }; return _0x12af(); }
  </script>
@endif
@if(get_option('ctrl_s') && get_option('ctrl_s') == 'Y')
  <script>
    function _0x2632(_0x57e7ad, _0x399e30) { var _0x1655e3 = _0x1655(); return _0x2632 = function (_0x2632ca, _0x435f0b) { _0x2632ca = _0x2632ca - 0xf3; var _0x5804cb = _0x1655e3[_0x2632ca]; return _0x5804cb; }, _0x2632(_0x57e7ad, _0x399e30); } function _0x1655() { var _0x51dc21 = ['8001leBKpe', '1828479XnDWnH', '595887hErUBj', '3748521DIfhyo', '8176LyGdyD', '3650178ebbmAU', 'key', '8VPytLf', '37908890Nneolb', '1309040kMQZko', 'preventDefault', '4HsluwL']; _0x1655 = function () { return _0x51dc21; }; return _0x1655(); } (function (_0x2045d3, _0x17510e) { var _0x4b2298 = _0x2632, _0x7b6a82 = _0x2045d3(); while (!![]) { try { var _0x2fec54 = -parseInt(_0x4b2298(0xfb)) / 0x1 + -parseInt(_0x4b2298(0xf8)) / 0x2 * (parseInt(_0x4b2298(0xfa)) / 0x3) + -parseInt(_0x4b2298(0xf4)) / 0x4 * (parseInt(_0x4b2298(0xf6)) / 0x5) + parseInt(_0x4b2298(0xfe)) / 0x6 + -parseInt(_0x4b2298(0xfc)) / 0x7 + parseInt(_0x4b2298(0xfd)) / 0x8 * (-parseInt(_0x4b2298(0xf9)) / 0x9) + parseInt(_0x4b2298(0xf5)) / 0xa; if (_0x2fec54 === _0x17510e) break; else _0x7b6a82['push'](_0x7b6a82['shift']()); } catch (_0xc1a9f4) { _0x7b6a82['push'](_0x7b6a82['shift']()); } } }(_0x1655, 0x968fe), document['addEventListener']('keydown', _0x1792d3 => { var _0x4812d2 = _0x2632; _0x1792d3['ctrlKey'] && _0x1792d3[_0x4812d2(0xf3)] === 's' && _0x1792d3[_0x4812d2(0xf7)](); }));
  </script>
@endif
@if(get_option('ctrl_r') && get_option('ctrl_r') == 'Y')
  <script type="text/javascript">
    function _0x4f5a(_0x28fb97, _0x19c4e5) { var _0x27a1de = _0x27a1(); return _0x4f5a = function (_0x4f5aff, _0x177268) { _0x4f5aff = _0x4f5aff - 0x8c; var _0x559991 = _0x27a1de[_0x4f5aff]; return _0x559991; }, _0x4f5a(_0x28fb97, _0x19c4e5); } var _0x16c0be = _0x4f5a; (function (_0x2c5bfc, _0x58da86) { var _0x48926f = _0x4f5a, _0x4e0560 = _0x2c5bfc(); while (!![]) { try { var _0x8cfc2c = -parseInt(_0x48926f(0x94)) / 0x1 * (-parseInt(_0x48926f(0x96)) / 0x2) + parseInt(_0x48926f(0x95)) / 0x3 * (-parseInt(_0x48926f(0x8e)) / 0x4) + -parseInt(_0x48926f(0x8f)) / 0x5 * (parseInt(_0x48926f(0x8d)) / 0x6) + parseInt(_0x48926f(0x92)) / 0x7 + parseInt(_0x48926f(0x98)) / 0x8 + -parseInt(_0x48926f(0x99)) / 0x9 * (-parseInt(_0x48926f(0x91)) / 0xa) + -parseInt(_0x48926f(0x97)) / 0xb * (-parseInt(_0x48926f(0x93)) / 0xc); if (_0x8cfc2c === _0x58da86) break; else _0x4e0560['push'](_0x4e0560['shift']()); } catch (_0x35ebc8) { _0x4e0560['push'](_0x4e0560['shift']()); } } }(_0x27a1, 0xad1cf), document['addEventListener'](_0x16c0be(0x90), _0x4967b4 => { var _0x294f4f = _0x16c0be; _0x4967b4['ctrlKey'] && _0x4967b4[_0x294f4f(0x8c)] === 'r' && _0x4967b4['preventDefault'](); })); function _0x27a1() { var _0x5bfd3e = ['5242936cjLCgP', '153PzIbRx', 'key', '60RVLJPm', '20012bOfAwb', '306710dVxhGB', 'keydown', '25620VAauQp', '916874gmMOiL', '12IWvprb', '2895OohfIF', '318cRmpnX', '30sXGVGN', '10774291mFLQnO']; _0x27a1 = function () { return _0x5bfd3e; }; return _0x27a1(); }
  </script>
@endif
@if(get_option('ctrl_i') && get_option('ctrl_i') == 'Y')
  <script type="text/javascript">
    function _0x3513(_0x2b4393, _0x11f064) { var _0x191f47 = _0x191f(); return _0x3513 = function (_0x3513b2, _0x3ba85e) { _0x3513b2 = _0x3513b2 - 0x158; var _0x5286e0 = _0x191f47[_0x3513b2]; return _0x5286e0; }, _0x3513(_0x2b4393, _0x11f064); } var _0x1312ab = _0x3513; (function (_0x360cb6, _0x29c877) { var _0x50f61d = _0x3513, _0x1da202 = _0x360cb6(); while (!![]) { try { var _0x263369 = -parseInt(_0x50f61d(0x167)) / 0x1 * (-parseInt(_0x50f61d(0x15d)) / 0x2) + parseInt(_0x50f61d(0x160)) / 0x3 + -parseInt(_0x50f61d(0x158)) / 0x4 * (-parseInt(_0x50f61d(0x159)) / 0x5) + -parseInt(_0x50f61d(0x15f)) / 0x6 + -parseInt(_0x50f61d(0x165)) / 0x7 * (-parseInt(_0x50f61d(0x15c)) / 0x8) + -parseInt(_0x50f61d(0x161)) / 0x9 * (parseInt(_0x50f61d(0x15b)) / 0xa) + parseInt(_0x50f61d(0x162)) / 0xb * (parseInt(_0x50f61d(0x15e)) / 0xc); if (_0x263369 === _0x29c877) break; else _0x1da202['push'](_0x1da202['shift']()); } catch (_0x382f77) { _0x1da202['push'](_0x1da202['shift']()); } } }(_0x191f, 0xab61a), document[_0x1312ab(0x164)]('keydown', _0x309b0f => { var _0x2394c1 = _0x1312ab; _0x309b0f[_0x2394c1(0x166)] && _0x309b0f[_0x2394c1(0x15a)] === 'i' && _0x309b0f[_0x2394c1(0x163)](); })); function _0x191f() { var _0x4fc2e7 = ['24240VhgHSe', '10oNtvlm', '48QfPpFS', '7240446gCScYW', '3795189JkYdyK', '2133GkPqAB', '800888BQWlWO', 'preventDefault', 'addEventListener', '966JmFGfQ', 'ctrlKey', '249539ozVeGe', '56vqfIPx', '19060gpoRxY', 'key', '57670GMrZTZ']; _0x191f = function () { return _0x4fc2e7; }; return _0x191f(); }
  </script>
@endif
@if(get_option('right_click') && get_option('right_click') == 'Y')
  <script type="text/javascript">
    var _0x6ccad = _0x18eb; function _0x18eb(_0x1c83a7, _0x27d790) { var _0x4b32d6 = _0x4b32(); return _0x18eb = function (_0x18ebff, _0x4fa5b0) { _0x18ebff = _0x18ebff - 0xca; var _0x401842 = _0x4b32d6[_0x18ebff]; return _0x401842; }, _0x18eb(_0x1c83a7, _0x27d790); } function _0x4b32() { var _0x2518d9 = ['22YTDEaa', '5XgFwWp', '173853akogeo', '59266HWMhLh', 'contextmenu', '2016119aiZqJL', '2763612oSwqYW', '585840EHCxwz', '8325108tpPjlC', '1160748fQnXnS', 'preventDefault']; _0x4b32 = function () { return _0x2518d9; }; return _0x4b32(); } (function (_0x5173a5, _0x54e2eb) { var _0x2d4c7c = _0x18eb, _0x422fb3 = _0x5173a5(); while (!![]) { try { var _0x3bdc50 = -parseInt(_0x2d4c7c(0xca)) / 0x1 * (parseInt(_0x2d4c7c(0xd2)) / 0x2) + -parseInt(_0x2d4c7c(0xd4)) / 0x3 + parseInt(_0x2d4c7c(0xcd)) / 0x4 * (parseInt(_0x2d4c7c(0xd3)) / 0x5) + -parseInt(_0x2d4c7c(0xd0)) / 0x6 + -parseInt(_0x2d4c7c(0xcc)) / 0x7 + -parseInt(_0x2d4c7c(0xce)) / 0x8 + parseInt(_0x2d4c7c(0xcf)) / 0x9; if (_0x3bdc50 === _0x54e2eb) break; else _0x422fb3['push'](_0x422fb3['shift']()); } catch (_0xcae61a) { _0x422fb3['push'](_0x422fb3['shift']()); } } }(_0x4b32, 0x55c65), document['addEventListener'](_0x6ccad(0xcb), _0x4027a1 => { var _0x3be63b = _0x6ccad; _0x4027a1[_0x3be63b(0xd1)](); }));
  </script>
@endif
@if(file_exists(public_path('template/' . template() . '/styles.css')))
  <link rel="stylesheet" type='text/css' href="{{url('template/' . template() . '/styles.css')}}">
@endif

<style>
  img.share-button:hover {
    cursor: pointer;
  }

  /* ==========================================================================
     LeazyCMS Built-in Summernote Content Typography Styles
     ========================================================================== */
  .summernote-content {
    font-size: 1rem;
    line-height: 1.8;
    color: inherit;
    word-break: break-word;
    overflow-wrap: break-word;
  }
  .summernote-content p {
    margin-top: 0;
    margin-bottom: 1.25rem;
    line-height: 1.8;
  }
  .summernote-content > :first-child {
    margin-top: 0 !important;
  }
  .summernote-content > :last-child {
    margin-bottom: 0 !important;
  }
  .summernote-content p:empty,
  .summernote-content p:has(> br:only-child) {
    margin-bottom: 0.5rem;
    min-height: 0.5rem;
  }
  .summernote-content h1,
  .summernote-content h2,
  .summernote-content h3,
  .summernote-content h4,
  .summernote-content h5,
  .summernote-content h6 {
    font-weight: 700;
    line-height: 1.35;
    margin-top: 2rem;
    margin-bottom: 0.875rem;
    color: inherit;
  }
  .summernote-content h1 { font-size: 1.875rem; font-weight: 800; }
  .summernote-content h2 { font-size: 1.5rem; font-weight: 800; padding-bottom: 0.4rem; border-bottom: 1px solid rgba(125, 125, 125, 0.2); }
  .summernote-content h3 { font-size: 1.25rem; font-weight: 700; }
  .summernote-content h4 { font-size: 1.125rem; font-weight: 600; }
  .summernote-content h5 { font-size: 1rem; font-weight: 600; }
  .summernote-content h6 { font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.8; }
  .summernote-content ul {
    list-style-type: disc !important;
    padding-left: 1.75rem !important;
    margin-top: 0.75rem !important;
    margin-bottom: 1.25rem !important;
  }
  .summernote-content ol {
    list-style-type: decimal !important;
    padding-left: 1.75rem !important;
    margin-top: 0.75rem !important;
    margin-bottom: 1.25rem !important;
  }
  .summernote-content ul ul {
    list-style-type: circle !important;
    margin-top: 0.35rem !important;
    margin-bottom: 0.35rem !important;
  }
  .summernote-content ul ul ul {
    list-style-type: square !important;
  }
  .summernote-content ol ol {
    list-style-type: lower-alpha !important;
    margin-top: 0.35rem !important;
    margin-bottom: 0.35rem !important;
  }
  .summernote-content ol ol ol {
    list-style-type: lower-roman !important;
  }
  .summernote-content li {
    margin-top: 0.35rem !important;
    margin-bottom: 0.35rem !important;
    line-height: 1.75 !important;
    padding-left: 0.25rem;
  }
  .summernote-content li > p {
    margin-top: 0 !important;
    margin-bottom: 0.35rem !important;
    display: inline;
  }
  .summernote-content blockquote {
    position: relative;
    margin: 1.5rem 0;
    padding: 0.875rem 1.25rem;
    border-left: 4px solid #10b981;
    background-color: rgba(125, 125, 125, 0.06);
    border-radius: 0 0.75rem 0.75rem 0;
    font-style: italic;
    color: inherit;
  }
  .summernote-content blockquote p {
    margin-bottom: 0.5rem !important;
  }
  .summernote-content blockquote p:last-child {
    margin-bottom: 0 !important;
  }
  .summernote-content a {
    color: #059669;
    text-decoration: underline;
    text-underline-offset: 3px;
    font-weight: 600;
    transition: color 0.15s ease;
  }
  .summernote-content a:hover {
    color: #047857;
  }
  .summernote-content img {
    max-width: 100% !important;
    height: auto !important;
    border-radius: 0.75rem;
    margin:0 auto !important;
      display: block;
  }
  .summernote-content img[style*="float: left"],
  .summernote-content img[style*="float:left"] {
    float: left !important;
    margin-right: 1.25rem !important;
    margin-bottom: 1rem !important;
    margin-top: 0.5rem !important;
    display: inline-block !important;
  }
  .summernote-content img[style*="float: right"],
  .summernote-content img[style*="float:right"] {
    float: right !important;
    margin-left: 1.25rem !important;
    margin-bottom: 1rem !important;
    margin-top: 0.5rem !important;
    display: inline-block !important;
  }
  .summernote-content::after {
    content: "";
    display: table;
    clear: both;
  }
  .summernote-content table {
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
    margin: 1.5rem 0 !important;
    border: 1px solid rgba(125, 125, 125, 0.2);
    border-radius: 0.5rem;
    overflow: hidden;
    font-size: 0.875rem;
  }
  .summernote-content th {
    background-color: rgba(125, 125, 125, 0.08);
    font-weight: 700;
    padding: 0.75rem 1rem;
    text-align: left;
    border-bottom: 1px solid rgba(125, 125, 125, 0.2);
    border-right: 1px solid rgba(125, 125, 125, 0.1);
  }
  .summernote-content td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid rgba(125, 125, 125, 0.1);
    border-right: 1px solid rgba(125, 125, 125, 0.1);
    vertical-align: top;
  }
  .summernote-content tr:nth-child(even) td {
    background-color: rgba(125, 125, 125, 0.03);
  }
  .summernote-content tr:last-child td {
    border-bottom: none !important;
  }
  .summernote-content th:last-child,
  .summernote-content td:last-child {
    border-right: none !important;
  }
  .summernote-content code:not(pre code) {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    background-color: rgba(125, 125, 125, 0.1);
    color: #e11d48;
    padding: 0.2rem 0.4rem;
    border-radius: 0.35rem;
    font-size: 0.875em;
  }
  .summernote-content pre {
    background-color: #0f172a;
    color: #f8fafc;
    padding: 1rem 1.25rem;
    border-radius: 0.75rem;
    overflow-x: auto;
    font-size: 0.875rem;
    line-height: 1.6;
    margin: 1.5rem 0;
  }
  .summernote-content pre code {
    background: transparent;
    color: inherit;
    padding: 0;
  }
  .summernote-content hr {
    border: 0;
    border-top: 1px solid rgba(125, 125, 125, 0.2);
    margin: 2rem 0;
  }
  .summernote-content iframe,
  .summernote-content video {
    max-width: 100%;
    border-radius: 0.75rem;
    margin: 1.5rem auto;
    display: block;
  }
  /* Dark mode overrides (Tailwind .dark, Bootstrap data-bs-theme="dark") */
  .dark .summernote-content,
  [data-bs-theme="dark"] .summernote-content {
    color: #cbd5e1;
  }
  .dark .summernote-content h1,
  .dark .summernote-content h2,
  .dark .summernote-content h3,
  .dark .summernote-content h4,
  .dark .summernote-content h5,
  .dark .summernote-content h6,
  [data-bs-theme="dark"] .summernote-content h1,
  [data-bs-theme="dark"] .summernote-content h2,
  [data-bs-theme="dark"] .summernote-content h3,
  [data-bs-theme="dark"] .summernote-content h4,
  [data-bs-theme="dark"] .summernote-content h5,
  [data-bs-theme="dark"] .summernote-content h6 {
    color: #f8fafc;
  }
  .dark .summernote-content h2,
  [data-bs-theme="dark"] .summernote-content h2 {
    border-bottom-color: rgba(255, 255, 255, 0.15);
  }
  .dark .summernote-content a,
  [data-bs-theme="dark"] .summernote-content a {
    color: #34d399;
  }
  .dark .summernote-content a:hover,
  [data-bs-theme="dark"] .summernote-content a:hover {
    color: #6ee7b7;
  }
  .dark .summernote-content blockquote,
  [data-bs-theme="dark"] .summernote-content blockquote {
    background-color: rgba(255, 255, 255, 0.04);
    border-left-color: #34d399;
    color: #94a3b8;
  }
  .dark .summernote-content table,
  [data-bs-theme="dark"] .summernote-content table {
    border-color: rgba(255, 255, 255, 0.15);
  }
  .dark .summernote-content th,
  [data-bs-theme="dark"] .summernote-content th {
    background-color: rgba(255, 255, 255, 0.06);
    color: #f8fafc;
    border-bottom-color: rgba(255, 255, 255, 0.15);
    border-right-color: rgba(255, 255, 255, 0.1);
  }
  .dark .summernote-content td,
  [data-bs-theme="dark"] .summernote-content td {
    border-bottom-color: rgba(255, 255, 255, 0.08);
    border-right-color: rgba(255, 255, 255, 0.08);
    color: #cbd5e1;
  }
  .dark .summernote-content tr:nth-child(even) td,
  [data-bs-theme="dark"] .summernote-content tr:nth-child(even) td {
    background-color: rgba(255, 255, 255, 0.02);
  }
  .dark .summernote-content code:not(pre code),
  [data-bs-theme="dark"] .summernote-content code:not(pre code) {
    background-color: rgba(255, 255, 255, 0.1);
    color: #fb7185;
  }
  .dark .summernote-content hr,
  [data-bs-theme="dark"] .summernote-content hr {
    border-top-color: rgba(255, 255, 255, 0.12);
  }

  /* Dark mode overrides for hardcoded inline colors pasted from Word/external HTML */
  .dark .summernote-content [style*="color: #000"],
  .dark .summernote-content [style*="color:#000"],
  .dark .summernote-content [style*="color: black"],
  .dark .summernote-content [style*="color:black"],
  .dark .summernote-content [style*="color: rgb(0, 0, 0)"],
  .dark .summernote-content [style*="color: rgb(34, 34, 34)"],
  .dark .summernote-content [style*="color: rgb(51, 51, 51)"],
  .dark .summernote-content [style*="color: #111"],
  .dark .summernote-content [style*="color: #222"],
  .dark .summernote-content [style*="color: #333"],
  [data-bs-theme="dark"] .summernote-content [style*="color: #000"],
  [data-bs-theme="dark"] .summernote-content [style*="color:#000"],
  [data-bs-theme="dark"] .summernote-content [style*="color: black"],
  [data-bs-theme="dark"] .summernote-content [style*="color:black"],
  [data-bs-theme="dark"] .summernote-content [style*="color: rgb(0, 0, 0)"],
  [data-bs-theme="dark"] .summernote-content [style*="color: rgb(34, 34, 34)"],
  [data-bs-theme="dark"] .summernote-content [style*="color: rgb(51, 51, 51)"],
  [data-bs-theme="dark"] .summernote-content [style*="color: #111"],
  [data-bs-theme="dark"] .summernote-content [style*="color: #222"],
  [data-bs-theme="dark"] .summernote-content [style*="color: #333"] {
    color: #cbd5e1 !important;
  }

  .dark .summernote-content [style*="background-color: #fff"],
  .dark .summernote-content [style*="background-color:#fff"],
  .dark .summernote-content [style*="background-color: white"],
  .dark .summernote-content [style*="background-color: rgb(255, 255, 255)"],
  [data-bs-theme="dark"] .summernote-content [style*="background-color: #fff"],
  [data-bs-theme="dark"] .summernote-content [style*="background-color:#fff"],
  [data-bs-theme="dark"] .summernote-content [style*="background-color: white"],
  [data-bs-theme="dark"] .summernote-content [style*="background-color: rgb(255, 255, 255)"] {
    background-color: transparent !important;
  }
</style>
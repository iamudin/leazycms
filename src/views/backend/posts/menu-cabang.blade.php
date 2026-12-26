@foreach($tautan->get((string) $induk, []) as $i)
@php
    $anak = $tingkat < 6 && $tautan->has((string) $i['menu_id']) && (string) $i['menu_id'] !== (string) $induk;
    $alamat = trim((string) ($i['menu_link'] ?? ''));
@endphp
<li><div><b>{{ trim(strip_tags((string) ($i['menu_name'] ?? ''))) ?: 'Tanpa nama' }}</b>@if($alamat !== '' && $alamat !== '#')<span title="{{ $alamat }}">{{ $alamat }}</span>@elseif(!$anak)<span class="kosong">belum ada tautan</span>@endif</div>
@if($anak)<ul>@include('cms::backend.posts.menu-cabang', ['induk' => $i['menu_id'], 'tingkat' => $tingkat + 1])</ul>@endif</li>
@endforeach

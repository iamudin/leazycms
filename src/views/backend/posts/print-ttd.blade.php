<table class="ttd"><tr><td></td><td class="isi">
    {{ $ttd['tempat'] !== '' ? $ttd['tempat'] . ', ' : '' }}{{ now()->translatedFormat('j F Y') }}<br>{{ $ttd['jabatan'] }}
    <div class="ruang"></div>
    <b>{{ $ttd['nama'] }}&nbsp;</b>@if($ttd['nip'] !== '')<br>{{ $ttd['nip'] }}@endif
</td></tr></table>

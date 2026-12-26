@php
    $huruf = Str::upper(Str::substr(trim((string) $user?->name), 0, 1)) ?: '?';
    $adaFoto = $user?->photo && media_exists($user->photo);
@endphp
<span class="usr-foto {{ $besar ?? false ? 'usr-foto--besar' : '' }}" data-huruf="{{ $huruf }}" aria-hidden="true">@if($adaFoto)<img src="{{ $user->photo_user }}" alt="">@else{{ $huruf }}@endif</span>

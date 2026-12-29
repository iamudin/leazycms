<section class="cms-ikut not-prose" aria-label="Polling">
    @foreach($polling as $p)<div class="cms-polling" id="polling-{{ $p['kunci'] }}">{!! $p['isi'] !!}</div>@endforeach
</section>

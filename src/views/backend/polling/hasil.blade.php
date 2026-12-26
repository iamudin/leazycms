{{-- Hasil satu polling: persen dan jumlah suara tiap pilihan. $p dari PollingTopic::denganHasil(). --}}
@once
@push('styles')
<style>
    .pol-hasil { margin: 0; padding: 0; list-style: none; }
    .pol-hasil li { margin-bottom: 12px; } .pol-hasil li:last-child { margin-bottom: 0; }
    .pol-hasil li > div:first-child { display: flex; gap: 12px; justify-content: space-between; font-size: 13px; }
    .pol-hasil span:first-child { min-width: 0; overflow-wrap: anywhere; }
    .pol-hasil span:last-child { flex: none; font-variant-numeric: tabular-nums; }
    .pol-batang { height: 8px; margin-top: 5px; border-radius: 99px; background: #e8edf3; overflow: hidden; }
    .pol-batang i { display: block; height: 100%; border-radius: 99px; background: #93b4ec; }
    .pol-hasil .unggul { font-weight: 700; } .pol-hasil .unggul .pol-batang i { background: #2563eb; }
</style>
@endpush
@endonce
@php $total = $p->options->sum('responses_count'); $puncak = $p->options->max('responses_count'); @endphp
<ul class="pol-hasil">
    @forelse($p->options as $o)
        @php $persen = $total ? round($o->responses_count / $total * 100, 1) : 0; @endphp
        <li class="{{ $puncak && $o->responses_count === $puncak ? 'unggul' : '' }}"><div><span>{{ $o->name }}</span><span>{{ str_replace('.', ',', $persen) }}% · {{ number_format($o->responses_count, 0, ',', '.') }}</span></div><div class="pol-batang"><i style="width:{{ $persen }}%"></i></div></li>
    @empty
        <li class="tnt-redup">Belum ada pilihan jawaban. <a wire:navigate href="{{ route('polling.edit', $p->id) }}">Tambahkan sekarang</a></li>
    @endforelse
</ul>

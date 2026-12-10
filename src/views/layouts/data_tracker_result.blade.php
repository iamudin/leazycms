@php
    $statusText = $status_text ?? 'Aktif';
    $statusType = 'info';
    $statusLower = strtolower($statusText);
    // Penolakan diperiksa lebih dulu supaya 'Tidak Lulus' atau 'Tidak Diterima' tidak tampil hijau
    if (\Illuminate\Support\Str::contains($statusLower, ['tolak', 'gugur', 'tidak', 'batal'])) {
        $statusType = 'danger';
    } elseif (str_contains($statusLower, 'belum')) {
        $statusType = 'warning';
    } elseif (\Illuminate\Support\Str::contains($statusLower, ['terima', 'lulus', 'aktif', 'sukses', 'selesai', 'publish'])) {
        $statusType = 'success';
    } elseif (\Illuminate\Support\Str::contains($statusLower, ['proses', 'tunggu', 'review', 'pending', 'verifikasi'])) {
        $statusType = 'warning';
    }
@endphp

<div class="lz-result-card" style="margin-top: 1rem;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; padding-bottom: 0.875rem; border-bottom: 1px solid #e2e8f0;">
        <div>
            <span style="font-size: 0.75rem; font-weight: 700; color: #0d9488; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 0.25rem;">
                Hasil Ditemukan
            </span>
            <h4 style="font-size: 1.125rem; font-weight: 800; margin: 0; color: inherit;">
                {{ $post->title }}
            </h4>
        </div>
        <span class="lz-badge lz-badge-{{ $statusType }}">
            @if($statusType === 'success')
                <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            @elseif($statusType === 'warning')
                <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            @elseif($statusType === 'danger')
                <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            @else
                <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            @endif
            <span>{{ $statusText }}</span>
        </span>
    </div>

    <table class="lz-track-table">
        <tbody>
            <tr>
                <td class="lz-track-label">Tanggal Masuk:</td>
                <td class="lz-track-val">{{ $post->created_at ? $post->created_at->translatedFormat('d F Y, H:i') : '-' }}</td>
            </tr>
            @if(!empty($post->category))
                <tr>
                    <td class="lz-track-label">Kategori:</td>
                    <td class="lz-track-val">{{ is_object($post->category) ? $post->category->name : $post->category }}</td>
                </tr>
            @endif

            @foreach($fields_data as $fLabel => $fVal)
                @if(!empty($fVal) && !is_array($fVal))
                    <tr>
                        <td class="lz-track-label">{{ $fLabel }}:</td>
                        <td class="lz-track-val">
                            @if(str_starts_with((string)$fVal, 'http://') || str_starts_with((string)$fVal, 'https://'))
                                <a href="{{ $fVal }}" target="_blank" rel="noopener noreferrer" style="color: #0d9488; text-decoration: underline;">
                                    Buka Tautan <i class="fa fa-external-link"></i>
                                </a>
                            @else
                                <span style="white-space: pre-line;">{{ $fVal }}</span>
                            @endif
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    @php
        // Draft dan modul tanpa halaman detail tidak punya alamat publik
        $hasDetail = $post->status === 'publish' && !empty($mod->web->detail) && (!empty($post->web_url) || !empty($post->url));
    @endphp
    @if($hasDetail || !empty($print_url))
        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 1rem;">
            @if(!empty($print_url))
                <a href="{{ $print_url }}" class="lz-track-link" style="font-size: 0.8125rem; font-weight: 700; color: #0d9488; text-decoration: none; display: inline-flex; align-items: center; gap: 0.375rem;">
                    <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"></path></svg>
                    <span>Unduh PDF</span>
                </a>
            @endif
            @if($hasDetail)
            <a href="{{ url($post->url) }}" class="lz-track-link" style="font-size: 0.8125rem; font-weight: 700; color: #0d9488; text-decoration: none; display: inline-flex; align-items: center; gap: 0.375rem;">
                <span>Lihat Informasi Selengkapnya</span>
                <svg style="width: 0.875rem; height: 0.875rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
            @endif
        </div>
    @endif
</div>

{{-- Gaya baris komentar: halaman Komentar dan jendela komentar di daftar modul --}}
@push('styles')
<style>
    .kmt { display: grid; grid-template-columns: auto auto minmax(0, 1fr); gap: 0 12px; padding: 16px; border-top: 1px solid #eef2f6; }
    .kmt > .dft-pilih { margin-top: 12px; }
    .kmt-foto { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%; color: #fff; font-weight: 700; }
    .kmt-atas { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: center; }
    .kmt-atas b { font-size: 15px; overflow-wrap: anywhere; }
    .kmt-info { display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 2px; color: var(--tnt-redup); font-size: 13px; overflow-wrap: anywhere; }
    .kmt-info a { color: inherit; } .kmt-info a:hover { color: var(--tnt-utama); }
    .kmt-isi { margin: 10px 0; line-height: 1.6; overflow-wrap: anywhere; max-width: 90ch; }
    .kmt-meta { display: flex; flex-wrap: wrap; gap: 4px 18px; margin: 0 0 10px; padding: 0; list-style: none; font-size: 13px; }
    .kmt-meta b { margin-right: 4px; color: var(--tnt-redup); font-weight: 600; }
    .kmt-balasan { margin: 0 0 10px; padding: 10px 14px; border-radius: 10px; background: #f1f5f9; }
    .kmt-balasan .kmt-isi { margin: 4px 0; }
    .kmt-aksi { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .kmt-aksi .tnt-tombol { min-height: 34px; padding: 6px 12px; font-size: 13px; }
    .kmt-tulis { margin-top: 12px; max-width: 720px; }
    .kmt-tulis > div { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 8px; }
    .kmt-tampil { color: #15803d; } .kmt-hapus { color: #b42318; }
    @media (max-width: 767px) { .kmt { grid-template-columns: auto minmax(0, 1fr); } .kmt-foto { display: none; } }
</style>
@endpush

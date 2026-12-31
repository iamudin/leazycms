{{-- Gaya halaman pemesanan. Dasarnya sama dengan formulir komentar, jadi warnanya mengikuti template. --}}
@include('cms::layouts.interaksi.gaya')
<style>
.cms-psn{max-width:880px;margin:0 auto}
.cms-psn h1{margin:0 0 8px;font-size:clamp(26px,4vw,36px);font-weight:800;line-height:1.2;color:inherit}
.cms-psn h2{margin:0 0 14px;font-size:19px;font-weight:700;line-height:1.35;color:inherit}
.cms-psn p{margin:0 0 12px;color:inherit}
.cms-psn .cms-form{margin-top:18px;padding:22px}
.cms-psn .cms-form fieldset{min-width:0;margin:0;padding:0;border:0}
.cms-psn legend{display:block;float:none;width:auto;margin:0 0 14px;padding:0;border:0;font-size:19px;font-weight:700;line-height:1.35;color:inherit}
.cms-psn select{display:block;width:100%;height:auto;margin:0;padding:11px 13px;border:1px solid rgba(128,128,128,.55);border-radius:10px;background:rgba(128,128,128,.07);color:inherit;font:inherit;font-size:16px;line-height:1.5}
.cms-psn select option{background:#fff;color:#1f2937}
.cms-psn-ruang{display:grid;grid-template-columns:minmax(0,1fr);gap:10px}
.cms-form label.cms-psn-pilih{position:relative;display:flex;gap:14px;align-items:flex-start;margin:0;padding:15px 16px;border:1px solid rgba(128,128,128,.4);border-radius:12px;font-weight:400;cursor:pointer}
.cms-form label.cms-psn-pilih:has(input:checked){border-color:currentColor;box-shadow:inset 0 0 0 1px currentColor}
.cms-psn-pilih:has(input:focus-visible){outline:2px solid currentColor;outline-offset:3px}
.cms-form .cms-psn-pilih input,.cms-form .cms-psn-setuju input{flex:none;display:inline-block;width:20px;height:20px;margin:2px 0 0;padding:0;accent-color:#2563eb;box-shadow:none}
.cms-form .cms-psn-pilih span,.cms-form .cms-psn-setuju span{font-weight:400;opacity:1}
.cms-psn-pilih .isi{flex:1;min-width:0}
.cms-psn-pilih b{display:block;font-weight:700}
.cms-psn-pilih small,.cms-psn small{display:block;font-size:14px;line-height:1.5;opacity:.75}
.cms-psn-pilih .hrg{flex:none;text-align:right;font-weight:700}
.cms-psn-pilih .hrg i{display:block;font-style:normal;white-space:nowrap}
.cms-form label.cms-psn-setuju{display:flex;gap:10px;align-items:flex-start;margin:0;font-weight:400;cursor:pointer}
.cms-psn-baris{margin-top:16px}
.cms-psn-total{display:flex;flex-wrap:wrap;gap:4px 16px;align-items:baseline;justify-content:space-between;margin-top:18px;padding-top:16px;border-top:1px solid rgba(128,128,128,.3)}
.cms-psn-total b{font-size:24px}
.cms-psn-lihat{display:block;max-width:100%;max-height:260px;margin:12px 0 0;border-radius:10px}
/* Pratinjau dari pemeriksa berkas CMS */
.cms-psn .file-preview-image{max-width:min(100%,360px)!important;max-height:240px;margin:12px 0 0!important}
.cms-psn-galat{margin:6px 0 0!important;color:#b42318!important;font-size:14px;font-weight:600}
.cms-psn-galat{padding:4px 10px;border-radius:8px;background:#fdecea}
.cms-psn-ketentuan{max-height:200px;margin:0 0 12px;padding:12px 14px;overflow:auto;border-radius:10px;background:rgba(128,128,128,.1);font-size:14px;white-space:pre-line}
.cms-psn-info{margin:14px 0 0;padding:12px 16px;border-left:4px solid #d08700;border-radius:8px;background:#fdf0d5;color:#5c3800;font-size:15px;line-height:1.5}
.cms-psn-info b{font-weight:700}
.cms-psn-info--bentrok{border-left-color:#d92d20;background:#fdecea;color:#8f1d14}
.cms-psn-info button{display:inline-block;margin:8px 0 0;padding:7px 14px;border:1px solid currentColor;border-radius:8px;background:#fff;color:inherit;font:inherit;font-weight:600;cursor:pointer}
.cms-psn small.cms-psn-pakai{display:inline-block;margin-top:6px;padding:2px 10px;border-radius:10px;background:#fdf0d5;color:#5c3800;font-weight:600;opacity:1}
.cms-form label.cms-psn-pilih:has(input:disabled){opacity:.6;cursor:not-allowed}
.cms-psn-cap{display:inline-block;margin:0 0 10px;padding:4px 12px;border-radius:99px;background:#e2e8f0;color:#1f2937;font-size:14px;font-weight:700}
.cms-psn-cap--baik{background:#dcf5e5;color:#14532d}.cms-psn-cap--tunggu{background:#fdf0d5;color:#6b4100}.cms-psn-cap--buruk{background:#fdecea;color:#8f1d14}
.cms-psn dl{display:grid;grid-template-columns:minmax(110px,auto) minmax(0,1fr);gap:8px 18px;margin:0}
.cms-psn dt{margin:0;font-weight:400;opacity:.75}.cms-psn dd{margin:0;font-weight:600;overflow-wrap:anywhere}
.cms-psn-bayar{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:20px;align-items:start}
.cms-psn-bayar img{display:block;width:100%;max-width:280px;height:auto;padding:10px;border:1px solid rgba(128,128,128,.35);border-radius:12px;background:#fff}
.cms-psn-nominal{display:block;margin:0 0 12px;font-size:28px;font-weight:800;line-height:1.2}
.cms-psn-rek{white-space:pre-line;font-weight:600;overflow-wrap:anywhere}
.cms-psn-simpan{display:flex;gap:10px;margin-top:10px}.cms-psn-simpan input{flex:1;min-width:0}
.cms-psn a:not(.cms-tombol){color:inherit;text-decoration:underline;text-underline-offset:3px}
.cms-psn .cms-tombol{text-decoration:none}
.cms-psn .cms-jebak{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
@media (max-width:560px){.cms-psn .cms-form{padding:18px 15px}.cms-form label.cms-psn-pilih{flex-wrap:wrap}.cms-psn-pilih .hrg{flex:1 1 100%;min-width:0;padding-left:34px;text-align:left}.cms-psn-pilih .hrg i{display:inline-block;margin-right:14px}}
</style>

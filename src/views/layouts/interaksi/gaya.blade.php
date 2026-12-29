{{-- Gaya komentar dan polling yang dipasang CMS. Huruf dan warna teks mengikuti template; class not-prose melepasnya dari gaya isi tulisan. --}}
<style>
.cms-ikut{box-sizing:border-box;width:100%;max-width:820px;margin:48px auto;padding:0 16px;font:inherit;font-size:16px;line-height:1.6;color:inherit;text-align:left;clear:both}
.cms-ikut--dalam{max-width:none;padding:0}
.cms-ikut *,.cms-ikut *::before{box-sizing:border-box}
.cms-ikut [hidden]{display:none!important}
.cms-judul{margin:0 0 16px;font-size:22px;font-weight:700;line-height:1.3}
.cms-redup{opacity:.72;font-size:14px}
.cms-form{padding:18px;border:1px solid rgba(128,128,128,.35);border-radius:14px}
.cms-form label{display:block;margin:0 0 6px;padding:0;font-size:14px;font-weight:600;color:inherit}
.cms-form label span{font-weight:400;opacity:.72}
.cms-form input,.cms-form textarea{display:block;width:100%;height:auto;margin:0;padding:11px 13px;border:1px solid rgba(128,128,128,.55);border-radius:10px;background:rgba(128,128,128,.07);color:inherit;font:inherit;font-size:16px;line-height:1.5;box-shadow:none}
.cms-form textarea{min-height:96px;resize:vertical}
.cms-form input::placeholder,.cms-form textarea::placeholder{color:inherit;opacity:.55}
.cms-form input:focus,.cms-form textarea:focus,.cms-tombol:focus-visible{outline:2px solid currentColor;outline-offset:2px}
.cms-baris{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px;margin-top:14px}
.cms-kode{display:flex;gap:10px;align-items:center}
.cms-kode img{flex:none;width:118px;height:44px;margin:0;border-radius:8px;background:#f5f7fa;object-fit:cover}
.cms-kode input{flex:1;min-width:0}
.cms-ganti{display:inline-block;margin:6px 0 0;padding:4px 0;border:0;background:none;color:inherit;font:inherit;font-size:13px;text-decoration:underline;cursor:pointer}
.cms-kirim{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;margin-top:16px}
.cms-tombol{display:inline-block;min-height:44px;margin:0;padding:10px 22px;border:0;border-radius:10px;background:currentColor;color:inherit;font:inherit;font-weight:600;line-height:1.5;cursor:pointer}
.cms-tombol>span{color:inherit;filter:invert(1) grayscale(1) contrast(9)}
.cms-tombol:disabled{opacity:.55;cursor:default}
.cms-salah{margin:12px 0 0;padding:10px 14px;border-radius:10px;background:#fdecea;color:#8f1d14;font-size:14px}
.cms-terima{padding:18px;border-radius:14px;background:#e7f6ec;color:#14532d}
.cms-terima button{color:inherit}
.cms-komen{display:flex;gap:12px;margin:0;padding:18px 0;border-bottom:1px solid rgba(128,128,128,.25)}
.cms-komen:last-child{border-bottom:0}
.cms-komen .cms-komen{padding:14px 0 0;border:0}
.cms-huruf{display:flex;flex:none;align-items:center;justify-content:center;width:40px;height:40px;border-radius:50%;background:rgba(128,128,128,.2);font-weight:700}
.cms-komen .cms-komen .cms-huruf{width:32px;height:32px;font-size:14px}
.cms-isi{flex:1;min-width:0;overflow-wrap:anywhere}
.cms-nama{font-weight:700}
.cms-cap{display:inline-block;margin-left:4px;padding:1px 9px;border:1px solid currentColor;border-radius:99px;font-size:12px;font-weight:600}
.cms-ikut details>summary{padding:12px 0;font-weight:600;cursor:pointer}
.cms-polling{max-width:560px;margin:0 auto 20px;padding:22px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;color:#1f2937;scroll-margin-top:110px}
.cms-polling:last-child{margin-bottom:0}
.cms-ikut--dalam .cms-polling{max-width:none}
/* Sebagian template menggayai .polling-form untuk tempatnya sendiri; di kartu ini latarnya selalu putih */
.cms-polling .polling-form{max-width:none;margin:0!important;padding:0!important;border:0!important;background:none!important;box-shadow:none!important}
.cms-polling .polling-title{color:inherit!important}
</style>
@include('cms::layouts.interaksi.kontras')

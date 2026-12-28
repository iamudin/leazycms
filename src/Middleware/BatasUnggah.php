<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Support\MediaQuota;

/** Satu batas ukuran berkas untuk semua formulir: panel admin, formulir publik, template, dan plugin. */
class BatasUnggah
{
    /** Berkas pemulihan dikirim per potongan kecil dan ukuran utuhnya memang bisa ratusan MB. */
    private const KECUALI = '/\.unggah$/';

    public function handle(Request $request, Closure $next)
    {
        if (!$request->files->count() || preg_match(self::KECUALI, (string) $request->route()?->getName())) {
            return $next($request);
        }
        $galat = [];
        foreach (Arr::dot($request->allFiles()) as $isian => $berkas) {
            if (!$berkas instanceof UploadedFile) {
                continue;
            }
            // Melebihi batas PHP: berkasnya sudah dibuang PHP, jadi ukurannya tidak diketahui lagi
            $pesan = in_array($berkas->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Berkas terlalu besar, batasnya ' . size_as_kb(MediaQuota::maxBytes()) . ' per berkas.'
                : MediaQuota::terlaluBesar((int) $berkas->getSize());
            if ($pesan) {
                $galat[$isian] = $pesan;
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return $next($request);
    }
}

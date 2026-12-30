<?php

namespace Leazycms\Web\Support;

use Leazycms\Web\Models\Post;

/**
 * Mengenali tulisan, banner, dan menu yang mempromosikan judi online atau barang ilegal, dari kata dan tautannya.
 * Yang dicari adalah ciri promosi, bukan topiknya: berita dan penyuluhan tentang judi tetap lolos.
 * Hanya menilai isi; keputusan dan catatannya ada di ContentGuard.
 */
class ContentScanner
{
    public const TOLAK = 'tolak';

    public const TAHAN = 'tahan';

    /** Isian yang tampil di website dan ikut diperiksa. */
    public const KOLOM = ['title', 'slug', 'description', 'keyword', 'media_description', 'content', 'data_field', 'data_loop', 'redirect_to'];

    private const NAMA = ['judi' => 'judi online', 'obat' => 'obat terlarang', 'dokumen' => 'dokumen atau uang palsu', 'pinjol' => 'pinjaman ilegal', 'asusila' => 'konten asusila', 'senjata' => 'senjata'];

    /** Kalimat yang hampir hanya dipakai promosi. */
    private const KUAT = [
        'judi' => 'slot gacor|gacor slot|situs slot|bandar slot|agen slot|akun slot|slot\d{2,4}|slot (?:dana|deposit|depo|thailand|kamboja|pulsa|qris|pragmatic|zeus|maxwin|terpercaya|resmi)|(?:gampang|mudah|auto|pasti) (?:maxwin|menang slot|jackpot)|maxwin|rtp (?:slot|live|gacor|tertinggi)|live rtp|bocoran (?:slot|rtp|togel|sgp|hk)|pola (?:gacor|slot)|scatter hitam|anti rungkad|mahjong ways|gates of olympus|sweet bonanza|starlight princess|pragmatic play|pg soft|joker ?123|sbobet|idn ?poker|pkv games?|domino ?qq|bandar ?qq|poker ?qq|toto (?:macau|slot|togel|gelap)|situs toto|bandar toto|(?:bandar|agen|prediksi|situs|angka) togel|togel online|(?:keluaran|result|live draw|data) (?:sgp|hk|sdy|hongkong|togel|macau)|mix parlay|bonus new member|free ?bet|judi online (?:terpercaya|resmi|terbaik|gacor)|situs judi (?:online )?(?:terpercaya|resmi|terbaik|gacor)',
        'obat' => '(?:jual|beli|pesan|agen|apotek|harga|order)(?: \w+){0,3} (?:cytotec|misoprostol|gastrul|aborsi|penggugur kandungan)|obat (?:aborsi|penggugur(?: kandungan)?) (?:ampuh|asli|manjur|tuntas|original)|(?:jasa|klinik) aborsi|(?:jual|beli|order|ready)(?: \w+){0,2} (?:sabu|ganja|ekstasi|inex|kokain|heroin|tembakau (?:sintetis|gorila)|pil koplo|tramadol|hexymer)',
        'dokumen' => '(?:jual|jasa|beli|pembuatan|bikin|buat|terima)(?: \w+){0,3} (?:ijazah|ktp|sim|sertifikat|buku nikah|akta|paspor|skck|transkrip|surat dokter)(?: \w+){0,2} (?:palsu|aspal|tembak|tanpa kuliah|tanpa ujian|tanpa tes)|(?:jual|beli) (?:ijazah|skripsi asli|uang palsu|upal|rekening bank|data nasabah|data pribadi)|uang palsu (?:berkualitas|kualitas|kw)',
        'pinjol' => '(?:pinjol|pinjaman|dana)(?: \w+){0,4} (?:tanpa (?:bi checking|slik|ojk|verifikasi)|pasti cair|langsung cair tanpa)|pinjol ilegal (?:cepat )?cair',
        'asusila' => '(?:video|film|link|situs|nonton|download|streaming) (?:\w+ )?(?:bokep|porno|xxx)|bokep (?:indo|jepang|viral|terbaru|jav)|open bo|(?:jasa|layanan) vcs|wanita panggilan|pijat plus plus',
        'senjata' => '(?:jual|beli|ready|order)(?: \w+){0,2} (?:senjata api|senpi|pistol rakitan|amunisi|bahan peledak)',
    ];

    /** Kata yang juga dipakai berita, jadi baru berarti bila bersama ciri lain. */
    private const SEDANG = [
        'judi' => 'judi online|judol|judi slot|judi bola|situs judi|agen judi|bandar judi|slot online|link slot|daftar slot|casino online|kasino online|live casino|togel|agen bola|poker online|taruhan (?:bola|online)|link alternatif',
    ];

    private const AJAKAN = 'daftar (?:sekarang|di ?sini|segera)|klik (?:di ?sini|link|tautan)|link (?:daftar|login|resmi|alternatif)|deposit|depo|withdraw|terpercaya|klaim|bonus|(?:gabung|main|order|pesan) sekarang|modal receh|jackpot|pasti (?:menang|bayar|cair)|hubungi|promo|cuan|cod|bisa kirim|privasi (?:aman|terjaga)';

    /** Ciri berita, penyuluhan, dan penindakan. Dua kata berbeda sudah cukup. */
    private const PENYEIMBANG = 'polisi|polres\w*|polda|polsek|bareskrim|polri|kejaksaan|jaksa|hakim|tersangka|terdakwa|ditangkap|penangkapan|digerebek|penggerebekan|razia|bahaya|dampak|cegah|mencegah|pencegahan|berantas|memberantas|pemberantasan|larangan|dilarang|melarang|ilegal|sosialisasi|penyuluhan|edukasi|imbau\w*|mengimbau|himbau\w*|waspada\w*|korban|kominfo|komdigi|bnn|bpom|ojk|ppatk|blokir|memblokir|diblokir|pemblokiran|pidana|penjara|undang undang|hukum(?:an)?|pasal|haram|dosa|kecanduan|rehabilitasi|melaporkan|laporkan|stop|jauhi|hindari|tolak|perangi';

    private const KONTAK = '#wa\.me/|whatsapp\.com|(?<!\w)t\.me/|(?<!\d)(?:\+?62|0)8\d{1,2}[\s.-]?\d{3,4}[\s.-]?\d{3,5}(?!\d)#i';

    private const SITUS_PASTI = '/(?<!fo|au)togel|slot(?:gacor|online|dana|pulsa|deposit|depo|maxwin|thailand|kamboja|qris|gampang|resmi|terpercaya|demo|pragmatic|\d{2,})|(?:situs|link|agen|bandar|daftar|rtp|raja|dewa|akun|bola|bos|king|toto|judi|pola|pusat|mpo|gacor)slot|gacor(?:\d{2,}|maxwin|toto|bet|hoki)|(?:rtp|pola|link|situs|raja|toto)gacor|maxwin(?!d)|judi(?:online|slot|bola|qq|poker|resmi|\d)|(?:situs|agen|bandar|link)judi|sbobet|sbotop|dominoqq|bandarqq?(?![a-z])|pokerqq|idnpoker|pkvgame|agenbola|bandarbola|totomacau|situstoto|bandartoto|totosgp|(?:casino|kasino)(?:online|slot|\d)|livecasino|bet365|1xbet|188bet|fun88|dafabet|cmd368|joker123|ibcbet|pragmaticplay|pgsoft|(?:hoki|cuan|mpo|sultan|raja|dewa|naga|zeus|olympus)(?:bet|toto|qq)(?![a-z])|(?<![a-z0-9])[mw]88(?![a-z0-9])/';

    private const SITUS_CURIGA = '/^slot|^judi(?!th|ci|ka|on|an|s|t)|gacor|casino|kasino|^(?:poker|toto|hoki|cuan|jp|qq|bet|win|mpo)\d{2,4}$|(?:bet|slot|toto|qq|hoki)\d{2,4}$|^poker$|slot$/';

    private const LEMBAGA = '/\.(?:go|mil|desa|sch|ac)\.id$/';

    private const TERSEMBUNYI = '/display\s*:\s*none|visibility\s*:\s*hidden|opacity\s*:\s*0(?:\.0+)?\s*(?:;|$)|font-size\s*:\s*[01](?:px|pt|em|rem|%)?\s*(?:;|$)|(?:left|top|right|text-indent|margin-left)\s*:\s*-\d{3,}|(?:max-)?height\s*:\s*[01](?:px)?\s*(?:;|$)|color\s*:\s*transparent/i';

    /** @var array<int, array{host: string, alamat: string, teks: string, klik: bool}> */
    private array $tautan = [];

    private array $teks = [];

    /** @var array<string, array{kunci: string, tingkat: string, teks: string}> */
    private array $alasan = [];

    /**
     * @param  array<int, string>  $aman  situs yang boleh ditautkan, termasuk website ini sendiri
     * @param  array<int, string>  $kataSendiri  kata tambahan dari admin utama; tulisan yang memuatnya selalu ditahan
     */
    private function __construct(private array $aman, private array $kataSendiri)
    {
    }

    /** @return array<string, array{kunci: string, tingkat: string, teks: string}> kosong bila tidak ada yang mencurigakan */
    public static function nilai(Post $post, array $aman = [], array $kataSendiri = []): array
    {
        $ini = new self($aman, $kataSendiri);
        $ini->kumpulkan($post);
        $ini->periksaTautan();
        $ini->periksaKata(self::rapikan((string) $post->title));

        return $ini->alasan;
    }

    /** @return array<int, string> situs luar yang dituju langsung oleh banner atau pengalihan */
    public static function situsTujuan(Post $post, array $aman = []): array
    {
        return array_values(array_filter(self::hostDi((string) $post->redirect_to), fn ($h) => !self::termasuk($h, $aman)));
    }

    /** Isi yang diperiksa, untuk mengetahui apakah tulisan berubah sejak dilihat admin. */
    public static function sidik(Post $post): string
    {
        return sha1((string) json_encode(array_map(fn ($k) => $k === 'content' ? $post->getRawOriginal('content') : $post->getAttribute($k), self::KOLOM), JSON_PARTIAL_OUTPUT_ON_ERROR));
    }

    /** Alamat yang dipakai browser: huruf kendali dibuang, "https:\\situs" dan "https:situs" dianggap alamat penuh. */
    public static function hostDi(string $alamat): array
    {
        $alamat = preg_replace('/[\x00-\x20]+/', '', html_entity_decode(mb_scrub($alamat), ENT_QUOTES | ENT_HTML5));
        $alamat = str_replace('\\', '/', $alamat);
        if (preg_match('#^(?:https?:)?//#i', $alamat) || preg_match('#^https?:#i', $alamat)) {
            $alamat = 'https://' . preg_replace('#^(?:https?:)?/*#i', '', $alamat);
        } elseif (preg_match('/^[a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,}(?:[\/?#:]|$)/i', $alamat) && !preg_match('/^[^\/?#]+\.(?:html?|php|pdf|jpe?g|png|webp|gif|docx?|xlsx?|pptx?|zip)$/i', $alamat)) {
            $alamat = 'https://' . $alamat;
        } else {
            return [];
        }
        // Situs tujuan bisa disembunyikan di dalam alamat pengalih, misalnya google.com/url?q=https://…
        preg_match_all('#https?://(?:[^/?\#@\s]*@)?([^/?\#:&\s"\'<>]+)#i', $alamat . ' ' . rawurldecode(rawurldecode($alamat)), $m);

        return array_values(array_unique(array_filter(array_map(function ($h) {
            $h = trim(strtolower($h), '.');
            if (str_contains($h, 'xn--') && function_exists('idn_to_utf8')) {
                $h = idn_to_utf8($h) ?: $h;
            }

            return preg_replace('/^www\d?\./', '', $h);
        }, $m[1]))));
    }

    /** @return string|null TOLAK bila jelas situs judi, TAHAN bila hanya mirip */
    public static function golongan(string $host): ?string
    {
        if (preg_match(self::LEMBAGA, '.' . $host)) {
            return null;
        }
        $label = explode('.', self::samakanHuruf($host));
        array_pop($label);
        if (count($label) > 1 && in_array(end($label), ['co', 'com', 'net', 'org', 'or', 'web', 'my', 'biz'], true)) {
            array_pop($label);
        }
        $nama = implode('.', $label);
        $angka = strtr($nama, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't']);
        foreach (array_unique([$nama, $angka]) as $n) {
            if (preg_match(self::SITUS_PASTI, str_replace('-', '', $n))) {
                return self::TOLAK;
            }
        }
        foreach (preg_split('/[.-]/', $nama . '.' . $angka) as $bagian) {
            if (preg_match(self::SITUS_CURIGA, $bagian)) {
                return self::TAHAN;
            }
        }

        return null;
    }

    public static function termasuk(string $host, array $daftar): bool
    {
        foreach ($daftar as $d) {
            if ($d !== '' && ($host === $d || str_ends_with($host, '.' . $d))) {
                return true;
            }
        }

        return false;
    }

    /** Huruf kecil, huruf mirip (Kiril, huruf hias) disamakan, dan karakter tak terlihat dibuang. */
    private static function samakanHuruf(string $teks): string
    {
        $teks = mb_scrub($teks);
        if (class_exists(\Normalizer::class)) {
            $teks = \Normalizer::normalize($teks, \Normalizer::FORM_KD) ?: $teks;
        }
        $teks = preg_replace('/[\p{Mn}\p{Cf}\x{00AD}\x{034F}\x{115F}\x{1160}\x{3164}]+/u', '', $teks) ?? $teks;

        return strtr(mb_strtolower($teks), [
            'а' => 'a', 'е' => 'e', 'ѕ' => 's', 'і' => 'i', 'ј' => 'j', 'о' => 'o', 'р' => 'p', 'с' => 'c', 'у' => 'y', 'х' => 'x', 'ԁ' => 'd', 'ɡ' => 'g', 'ɢ' => 'g', 'ʟ' => 'l', 'ı' => 'i', 'ο' => 'o', 'α' => 'a', 'ε' => 'e', 'ι' => 'i', 'τ' => 't', 'т' => 't', 'м' => 'm', 'к' => 'k', 'в' => 'b', 'н' => 'h', 'ѡ' => 'w',
            'ᴀ' => 'a', 'ᴄ' => 'c', 'ᴏ' => 'o', 'ʀ' => 'r', 'ꜱ' => 's', 'ᴛ' => 't', 'ᴊ' => 'j', 'ᴜ' => 'u', 'ᴅ' => 'd', 'ɪ' => 'i', 'ᴇ' => 'e', 'ᴍ' => 'm', 'ᴡ' => 'w', 'ɴ' => 'n', 'ʙ' => 'b', 'ᴋ' => 'k', 'ᴘ' => 'p',
        ]);
    }

    /** Teks polos untuk dicocokkan: tanda baca menjadi spasi, "s l o t" dan "s.l.o.t" disambung. */
    private static function rapikan(string $teks): string
    {
        if (str_contains($teks, '<')) {
            $teks = strip_tags(preg_replace('#<(?:/?(?:p|div|li|ul|ol|h[1-6]|td|tr|table|blockquote|figure|figcaption|section|article)|br|hr|img)\b[^>]*>#i', ' ', $teks) ?? $teks);
        }
        $teks = self::samakanHuruf(html_entity_decode($teks, ENT_QUOTES | ENT_HTML5));
        $teks = preg_replace('/(?<=\pL)@(?=\pL)/u', 'a', $teks);
        $teks = preg_replace('/(?<=\pL)\$(?=\pL)/u', 's', $teks);
        $teks = preg_replace_callback('/(?<![\pL\pN])\pL(?:[\s.\-_*|]{1,3}\pL){3,}(?![\pL\pN])/u', fn ($m) => preg_replace('/[^\pL]+/u', '', $m[0]), $teks) ?? $teks;
        $teks = preg_replace('/(\pL)\1{2,}/u', '$1', $teks);

        return trim(preg_replace('/[^\pL\pN]+/u', ' ', $teks) ?? '');
    }

    /** Angka pengganti huruf (sl0t, g4c0r) dikembalikan. Ditambahkan sebagai salinan, karena "slot88" harus tetap terbaca. */
    private static function denganAngkaDibaca(string $teks): string
    {
        $lain = preg_replace_callback('/(?<![\pL\pN])(?=[\pL\pN]*\pL)(?=[\pL\pN]*\d)[\pL\pN]+/u', fn ($m) => strtr($m[0], ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't']), $teks) ?? $teks;

        return $lain === $teks ? $teks : $teks . "\n" . $lain;
    }

    private function kumpulkan(Post $post): void
    {
        foreach (['title', 'description', 'keyword', 'media_description'] as $k) {
            $this->teks[] = (string) $post->getAttribute($k);
        }
        $this->teks[] = str_replace('-', ' ', (string) $post->slug);
        $this->html((string) ($post->getAttributes()['content'] ?? ''));
        $this->baris((array) $post->data_field);
        $this->baris((array) $post->data_loop);
        $this->tambahTautan((string) $post->redirect_to, (string) $post->title);
    }

    /** Isian tambahan: alamat dianggap tautan, isian lain di baris yang sama dianggap tulisannya (nama menu dan sejenisnya). */
    private function baris(array $isi): void
    {
        $label = [];
        $alamat = [];
        foreach ($isi as $v) {
            if (is_array($v)) {
                $this->baris($v);
            } elseif (is_string($v) && trim($v) !== '') {
                if (!preg_match('/\s/', trim($v)) && self::hostDi($v)) {
                    $alamat[] = $v;
                } else {
                    $label[] = $v;
                    $this->html($v);
                }
            }
        }
        foreach ($alamat as $a) {
            $this->tambahTautan($a, mb_substr(implode(' ', $label), 0, 300));
        }
    }

    private function html(string $isi): void
    {
        $this->teks[] = $isi;
        if (!str_contains($isi, '<') || !preg_match('/<\s*(?:a|iframe|img|area)\b|style\s*=|\shidden\b/i', $isi)) {
            return;
        }
        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . mb_scrub($isi) . '</div>');
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
        foreach (['a' => 'href', 'area' => 'href', 'iframe' => 'src', 'img' => 'src'] as $tag => $atribut) {
            foreach ($dom->getElementsByTagName($tag) as $el) {
                $gambar = $tag === 'a' ? implode(' ', array_map(fn ($g) => $g->getAttribute('alt'), iterator_to_array($el->getElementsByTagName('img')))) : '';
                $this->tambahTautan($el->getAttribute($atribut), $tag === 'a' ? $el->textContent . ' ' . $gambar . ' ' . $el->getAttribute('title') : $el->getAttribute('alt'), $tag !== 'img');
            }
        }
        foreach ($dom->getElementsByTagName('*') as $el) {
            if (!$el->hasAttribute('hidden') && !preg_match(self::TERSEMBUNYI, $el->getAttribute('style'))) {
                continue;
            }
            $host = [];
            foreach ([$el, ...iterator_to_array($el->getElementsByTagName('a'))] as $a) {
                array_push($host, ...array_filter(self::hostDi($a->getAttribute('href')), fn ($h) => !self::termasuk($h, $this->aman)));
            }
            $kata = self::cocok(self::denganAngkaDibaca(self::rapikan($el->textContent)), implode('|', array_merge(array_values(self::KUAT), array_values(self::SEDANG))));
            if ($host || $kata) {
                $apa = $host[0] ?? $kata[0];
                $this->tambah('sembunyi:' . $apa, self::TAHAN, ($host ? 'Tautan ke ' : 'Tulisan “') . $apa . ($host ? '' : '”') . ' disembunyikan dari pembaca');
            }
        }
    }

    private function tambahTautan(string $alamat, string $teks, bool $bisaDiklik = true): void
    {
        foreach (self::hostDi($alamat) as $host) {
            if (!self::termasuk($host, $this->aman)) {
                $this->tautan[] = ['host' => $host, 'alamat' => $alamat, 'teks' => $teks, 'klik' => $bisaDiklik];
            }
        }
    }

    private function periksaTautan(): void
    {
        foreach ($this->tautan as $t) {
            match (self::golongan($t['host'])) {
                self::TOLAK => $this->tambah('situs:' . $t['host'], self::TOLAK, 'Tautan ke situs judi: ' . $t['host']),
                self::TAHAN => $this->tambah('mirip:' . $t['host'], self::TAHAN, 'Tautan ke situs yang mirip situs judi: ' . $t['host']),
                default => null,
            };
        }
    }

    private function periksaKata(string $judul): void
    {
        $teks = self::denganAngkaDibaca(implode("\n", array_map(self::rapikan(...), array_filter($this->teks))));
        $judul = self::denganAngkaDibaca($judul);
        $penyeimbang = count(self::cocok($teks, self::PENYEIMBANG));

        foreach ($this->kataSendiri as $kata) {
            $k = self::rapikan($kata);
            if ($k !== '' && self::cocok($teks, preg_quote($k, '/'))) {
                $this->tambah('sendiri:' . $k, self::TAHAN, 'Memuat kata yang Anda larang: “' . $k . '”');
            }
        }

        $luar = array_filter($this->tautan, fn ($t) => $t['klik']);
        $kontak = (bool) preg_match(self::KONTAK, implode("\n", $this->teks));
        $ajakan = min(2, count(self::cocok($teks, self::AJAKAN)));
        foreach (self::KUAT as $jenis => $pola) {
            $kuat = self::cocok($teks, $pola);
            $sedang = isset(self::SEDANG[$jenis]) ? self::cocok($teks, self::SEDANG[$jenis]) : [];
            if (!$kuat && !$sedang) {
                continue;
            }
            $semua = implode('|', array_filter([$pola, self::SEDANG[$jenis] ?? null]));
            $nilai = count($kuat) * 3 + count($sedang) + $ajakan + ($luar || $kontak ? 1 : 0);
            if (self::cocok($judul, $pola) && !self::cocok($judul, self::PENYEIMBANG)) {
                $nilai += 2;
            }
            $tautanPromosi = false;
            // Tautan ke situs luar yang tulisannya sendiri memuat kata promosi
            foreach ($luar as $t) {
                $tulisan = self::denganAngkaDibaca(self::rapikan($t['teks'] . ' ' . rawurldecode((string) parse_url($t['alamat'], PHP_URL_PATH))));
                if (self::cocok($tulisan, $semua) && !self::cocok($tulisan, self::PENYEIMBANG)) {
                    $nilai += 3;
                    $tautanPromosi = true;
                    break;
                }
            }
            // Berita dan penyuluhan boleh menyebut semua istilahnya, asal tidak mengajak lewat tautan atau nomor kontak
            $berita = $penyeimbang >= ($kontak ? 3 : 2) && count($kuat) <= $penyeimbang * 2;
            if ($nilai < 4 || ($berita && !$tautanPromosi)) {
                continue;
            }
            foreach (array_slice(array_merge($kuat, $sedang), 0, 8) as $kata) {
                $this->tambah('kata:' . $kata, self::TAHAN, 'Ciri promosi ' . self::NAMA[$jenis] . ': “' . $kata . '”');
            }
        }
    }

    private function tambah(string $kunci, string $tingkat, string $teks): void
    {
        $this->alasan[$kunci] ??= ['kunci' => $kunci, 'tingkat' => $tingkat, 'teks' => $teks];
    }

    /** @return array<int, string> kata berbeda yang ditemukan */
    private static function cocok(string $teks, string $pola): array
    {
        preg_match_all('/(?<![\pL\pN])(?:' . $pola . ')(?![\pL\pN])/u', $teks, $m);

        return array_values(array_unique($m[0] ?? []));
    }
}

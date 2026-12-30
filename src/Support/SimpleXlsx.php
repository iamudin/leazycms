<?php

namespace Leazycms\Web\Support;

use ZipArchive;

/**
 * Penulis berkas Excel satu lembar, baris demi baris, jadi ribuan data tidak menumpuk di memori.
 * Teks selalu ditulis sebagai teks, sehingga isian berawalan "=" tidak menjadi rumus dan nol di depan nomor tidak hilang.
 */
class SimpleXlsx
{
    private const KEPALA = 1, ANGKA = 2, WAKTU = 3, TEBAL = 4, ANGKA_TEBAL = 5, LIPAT = 6;

    /**
     * @param array<int, array{nama: string, lebar: int}> $kolom
     * @param iterable<int, array<int, string|int|float|\DateTimeInterface|null>> $baris
     * @param array<int, string|int|float|null>|null $total baris penutup, di luar saringan Excel
     * @return string lokasi berkas sementara
     */
    public static function tulis(string $lembar, array $kolom, iterable $baris, ?array $total = null): string
    {
        $isi = tempnam(sys_get_temp_dir(), 'lz-lembar');
        $hasil = tempnam(sys_get_temp_dir(), 'lz-xlsx');
        $f = fopen($isi, 'w');
        try {
            $akhir = self::huruf(count($kolom));
            fwrite($f, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>');
            foreach ($kolom as $i => $k) {
                fwrite($f, '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $k['lebar'] . '" customWidth="1"/>');
            }
            fwrite($f, '</cols><sheetData>' . self::baris(1, array_column($kolom, 'nama'), self::KEPALA));
            $n = 1;
            foreach ($baris as $b) {
                fwrite($f, self::baris(++$n, $b));
            }
            $terakhir = $n;
            if ($total) {
                fwrite($f, self::baris(++$n, $total, self::TEBAL));
            }
            fwrite($f, '</sheetData><autoFilter ref="A1:' . $akhir . $terakhir . '"/></worksheet>');
            fclose($f);

            $zip = new ZipArchive();
            if ($zip->open($hasil, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Berkas Excel tidak bisa dibuat.');
            }
            foreach (self::kerangka($lembar) as $nama => $teks) {
                $zip->addFromString($nama, $teks);
            }
            $zip->addFile($isi, 'xl/worksheets/sheet1.xml');
            if (!$zip->close()) {
                throw new \RuntimeException('Berkas Excel tidak bisa disimpan.');
            }

            return $hasil;
        } catch (\Throwable $e) {
            @unlink($hasil);
            throw $e;
        } finally {
            if (is_resource($f)) {
                fclose($f);
            }
            @unlink($isi);
        }
    }

    private static function baris(int $n, array $isi, ?int $gaya = null): string
    {
        $xml = '<row r="' . $n . '">';
        foreach (array_values($isi) as $i => $nilai) {
            $sel = self::huruf($i + 1) . $n;
            if ($nilai === null || $nilai === '') {
                continue;
            }
            if ($nilai instanceof \DateTimeInterface) {
                $xml .= '<c r="' . $sel . '" s="' . self::WAKTU . '"><v>' . (25569 + ($nilai->getTimestamp() + $nilai->getOffset()) / 86400) . '</v></c>';
            } elseif (is_int($nilai) || is_float($nilai)) {
                $xml .= '<c r="' . $sel . '" s="' . ($gaya === self::TEBAL ? self::ANGKA_TEBAL : self::ANGKA) . '"><v>' . $nilai . '</v></c>';
            } else {
                $xml .= '<c r="' . $sel . '" s="' . ($gaya ?? self::LIPAT) . '" t="inlineStr"><is><t xml:space="preserve">' . self::teks((string) $nilai) . '</t></is></c>';
            }
        }

        return $xml . '</row>';
    }

    private static function teks(string $teks): string
    {
        // Batas satu sel Excel 32.767 huruf, dan huruf kendali membuat berkasnya dianggap rusak
        $teks = mb_substr(mb_scrub($teks, 'UTF-8'), 0, 32000);

        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $teks), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function huruf(int $n): string
    {
        for ($h = ''; $n > 0; $n = intdiv($n - 1, 26)) {
            $h = chr(65 + ($n - 1) % 26) . $h;
        }

        return $h;
    }

    private static function kerangka(string $lembar): array
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $paket = 'http://schemas.openxmlformats.org/package/2006/';
        $dok = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $utama = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $jenis = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $lembar = self::teks(mb_substr(trim(preg_replace('~[\\\\/?*\[\]:\']+~u', ' ', $lembar)) ?: 'Data', 0, 31));
        $tengah = '<alignment vertical="top"/>';

        return [
            '[Content_Types].xml' => $xml . '<Types xmlns="' . $paket . 'content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . $jenis . 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $jenis . 'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="' . $jenis . 'styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="' . $paket . 'relationships"><Relationship Id="rId1" Type="' . $dok . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $utama . '" xmlns:r="' . $dok . '"><sheets><sheet name="' . $lembar . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="' . $paket . 'relationships"><Relationship Id="rId1" Type="' . $dok . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $dok . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $xml . '<styleSheet xmlns="' . $utama . '"><numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy\ hh:mm"/></numFmts>'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill></fills>'
                . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="7"><xf/>'
                . '<xf fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf numFmtId="3" applyNumberFormat="1" applyAlignment="1">' . $tengah . '</xf><xf numFmtId="164" applyNumberFormat="1" applyAlignment="1">' . $tengah . '</xf>'
                . '<xf fontId="1" applyFont="1"/><xf numFmtId="3" fontId="1" applyNumberFormat="1" applyFont="1"/><xf applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs></styleSheet>',
        ];
    }
}

<?php
/**
 * Renderer: mengubah data kartu menjadi halaman HTML siap cetak.
 * Posisi indensi memakai satuan "ch" (lebar 1 karakter huruf monospace)
 * sehingga setara dengan ketukan mesin tik.
 */
class KKA_Renderer
{
    private $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    private function e($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    public function card(array $c)
    {
        $titleMain = $c['main_type'] === KKA_CatalogCard::MAIN_TITLE;
        $h = '<div class="kk-card" data-kind="' . $this->e($c['kind']) . '">';
        $h .= '<div class="kk-kind">' . $this->e($c['kind']) . '</div>';
        $h .= '<div class="kk-inner">';

        // nomor panggil (margin kiri): baris ke-2 (3 huruf) sejajar dengan tajuk entri utama
        // (atau baris judul bila entri utama judul); nomor klas naik satu baris di atasnya.
        $callHtml = '';
        $anchorCls = '';
        if ($c['call']) {
            $twoUp = count($c['call']) >= 2;
            $callHtml = '<span class="kk-call' . ($twoUp ? ' kk-call-up' : '') . '">';
            foreach ($c['call'] as $l) $callHtml .= '<span>' . $this->e($l) . '</span>';
            $callHtml .= '</span>';
            $anchorCls = ' kk-anchor';
            // satu baris untuk nomor klas di atas tajuk; pada kartu tambahan, tajuk tambahan
            // berada di atas baris nomor klas (posisi nomor panggil sama dengan kartu utama)
            if ($twoUp) $anchorCls .= ' kk-anchor-gap';
        }

        // tajuk entri tambahan (di atas tajuk entri utama, indensi kedua)
        if ($c['added_head'] !== null) {
            $cls = $c['added_kind'] === 'subject' ? 'kk-added kk-subject' : 'kk-added';
            $h .= '<p class="' . $cls . '">' . $this->e($c['added_head']) . '</p>';
        }

        // tajuk entri utama (indensi pertama)
        if (!$titleMain && $c['heading'] !== null) {
            $h .= '<p class="kk-heading' . $anchorCls . '">' . $callHtml . $this->e($c['heading']) . '</p>';
            $callHtml = '';
        }

        // deskripsi
        foreach ($c['body'] as $i => $p) {
            $anchor = ($i === 0 && $callHtml !== '') ? $anchorCls : '';
            $lead = $anchor !== '' ? $callHtml : '';
            if ($i === 0 && $titleMain) {
                // indensi gantung (hanging indention) bila entri utama judul
                $h .= '<p class="kk-hanging' . $anchor . '">' . $lead . $this->e($p) . '</p>';
            } elseif ($titleMain) {
                // paragraf berikutnya tetap menggantung di indensi kedua
                $h .= '<p class="kk-hang-para">' . $this->e($p) . '</p>';
            } else {
                $h .= '<p class="kk-para' . ($i === 0 ? ' kk-title' : '') . $anchor . '">' . $lead . $this->e($p) . '</p>';
            }
        }
        foreach ($c['extra'] as $x) {
            $h .= '<p class="' . ($titleMain ? 'kk-hang-para' : 'kk-para') . ' kk-extra">' . $this->e($x) . '</p>';
        }
        if ($c['tracing'] !== '') {
            $h .= '<p class="kk-tracing' . ($titleMain ? ' kk-tracing-hang' : '') . '">' . $this->e($c['tracing']) . '</p>';
        }
        $h .= '</div>';
        if (!empty($this->cfg['show_hole_guide'])) $h .= '<div class="kk-hole"></div>';
        $h .= '<div class="kk-warn">isi terlalu panjang — perlu kartu lanjutan</div>';
        $h .= '</div>';
        return $h;
    }

    /**
     * @param array  $cards
     * @param string $paper 'card' | 'a4l' | 'f4'
     * @param bool   $cutLines
     */
    public function page(array $cards, $paper = 'a4l', $cutLines = true, $title = 'Kartu Katalog AACR2')
    {
        $c = $this->cfg;
        $w = (float)$c['card_width_mm'];
        $hgt = (float)$c['card_height_mm'];
        $pc = max(1, (int)$c['pos_call_number']) - 1;
        $i1 = max(1, (int)$c['pos_indent1']) - 1;
        $i2 = max(1, (int)$c['pos_indent2']) - 1;
        $diff = $i2 - $i1;
        $callW = max(1, $i1 - $pc);
        $fs = (float)$c['font_size_pt'];
        $fsMin = (float)$c['font_size_min_pt'];

        switch ($paper) {
            case 'card':
                $pageCss = "@page{size:{$w}mm {$hgt}mm;margin:0}";
                $perPage = 1; $cols = 1; break;
            case 'f4':
                $pageCss = "@page{size:215mm 330mm;margin:12mm 0 0 0}";
                $perPage = 4; $cols = 1; break;
            case 'a4p':
                $pageCss = "@page{size:210mm 297mm;margin:12mm 0 0 0}";
                $perPage = 3; $cols = 1; break;
            default: // A4 landscape, 2 x 2
                $pageCss = "@page{size:297mm 210mm;margin:25mm 0 0 0}";
                $perPage = 4; $cols = 2;
        }
        $sheetW = $cols * $w;
        $border = $paper === 'card' ? 'none' : ($cutLines ? '0.2mm dashed #999' : 'none');

        $css = <<<CSS
{$pageCss}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#e9e7e1;font-family:{$c['font_family']};color:#111}
.kk-toolbar{position:sticky;top:0;z-index:5;background:#1f3a5f;color:#fff;padding:10px 16px;font:14px/1.4 system-ui,Segoe UI,Arial,sans-serif;display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.kk-toolbar button{font:inherit;padding:6px 14px;border:0;border-radius:4px;background:#f2c14e;color:#222;cursor:pointer;font-weight:600}
.kk-toolbar .muted{opacity:.8}
.kk-sheet{width:{$sheetW}mm;margin:12px auto;display:grid;grid-template-columns:repeat({$cols},{$w}mm);background:#fff;box-shadow:0 1px 6px rgba(0,0,0,.2)}
.kk-card{position:relative;width:{$w}mm;height:{$hgt}mm;overflow:hidden;border:{$border};background:#fffef8;font-size:{$fs}pt;line-height:1.22}
.kk-kind{position:absolute;top:1.2mm;right:2.5mm;font:6.5pt system-ui,Arial,sans-serif;color:#9a8f7a;text-transform:uppercase;letter-spacing:.04em}
.kk-inner{position:absolute;left:0;right:4mm;top:5mm;bottom:12mm}
.kk-inner p{margin:0;overflow-wrap:anywhere}
.kk-anchor{position:relative}
.kk-anchor-gap{margin-top:1.22em !important}
.kk-call{position:absolute;left:{$pc}ch;top:0;width:{$callW}ch;text-indent:0;overflow-wrap:anywhere}
.kk-call span{display:block}
.kk-call-up{top:-1.22em}
.kk-added{padding-left:{$i2}ch}
.kk-subject{font-weight:normal}
.kk-heading{padding-left:{$i1}ch}
.kk-para{padding-left:{$i1}ch;text-indent:{$diff}ch}
.kk-hanging{padding-left:{$i2}ch;text-indent:-{$diff}ch}
.kk-para + .kk-para,.kk-hanging + .kk-para{margin-top:0}
.kk-hang-para{padding-left:{$i2}ch;text-indent:0}
.kk-tracing{padding-left:{$i1}ch;white-space:pre-wrap;margin-top:1.22em !important}
.kk-tracing-hang{padding-left:{$i2}ch}
.kk-hole{position:absolute;left:50%;bottom:3mm;width:7mm;height:7mm;margin-left:-3.5mm;border:0.2mm dashed #bbb;border-radius:50%}
.kk-warn{display:none;position:absolute;left:0;right:0;bottom:0;background:#c0392b;color:#fff;font:7pt system-ui,Arial,sans-serif;text-align:center;padding:.5mm}
.kk-card.overflow .kk-warn{display:block}
@media print{
  html,body{background:#fff}
  .kk-toolbar,.kk-kind,.kk-warn{display:none !important}
  .kk-sheet{margin:0 auto;box-shadow:none;page-break-after:always;break-after:page}
  .kk-sheet:last-child{page-break-after:auto;break-after:auto}
  .kk-card{background:#fff}
}
CSS;

        $total = count($cards);
        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . $this->e($title) . '</title>';
        $html .= '<style>' . $css . '</style></head><body>';
        $html .= '<div class="kk-toolbar"><strong>' . $this->e($title) . '</strong>'
              . '<span class="muted">' . $total . ' kartu · ukuran ' . $w / 10 . ' × ' . $hgt / 10 . ' cm</span>'
              . '<button onclick="window.print()">Cetak</button>'
              . '<span class="muted" id="kk-status"></span></div>';

        if (!$cards) {
            $html .= '<p style="font-family:sans-serif;padding:20px">Tidak ada kartu untuk dicetak.</p>';
        }
        foreach (array_chunk($cards, $perPage) as $chunk) {
            $html .= '<div class="kk-sheet">';
            foreach ($chunk as $card) $html .= $this->card($card);
            $html .= '</div>';
        }

        // pengecilan huruf otomatis bila isi melebihi kartu
        $html .= '<script>(function(){var min=' . $fsMin . ',bad=0;'
              . 'document.querySelectorAll(".kk-card").forEach(function(c){var inner=c.querySelector(".kk-inner"),fs=' . $fs . ';'
              . 'while(inner.scrollHeight>inner.clientHeight+1&&fs>min){fs-=0.25;c.style.fontSize=fs+"pt";}'
              . 'if(inner.scrollHeight>inner.clientHeight+1){c.classList.add("overflow");bad++;}});'
              . 'var s=document.getElementById("kk-status");if(s)s.textContent=bad?("⚠ "+bad+" kartu terlalu panjang (ditandai merah)"):"";'
              . '})();</script>';
        $html .= '</body></html>';
        return $html;
    }
}

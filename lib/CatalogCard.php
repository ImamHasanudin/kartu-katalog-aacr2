<?php
/**
 * CatalogCard
 * Menyusun data kartu katalog dari satu cantuman bibliografi
 * berdasarkan AACR2 (Bab 1 deskripsi, Bab 21 penentuan titik akses) dan tanda baca ISBD.
 *
 * Kelas ini murni logika (tanpa database) sehingga mudah diuji.
 */
class KKA_CatalogCard
{
    const MAIN_PERSON    = 'person';
    const MAIN_CORPORATE = 'corporate';
    const MAIN_MEETING   = 'meeting';
    const MAIN_TITLE     = 'title';

    // level pada tabel biblio_author SLiMS
    const LEVEL_PRIMARY    = 1;
    const LEVEL_ADDITIONAL = 2;
    const LEVEL_EDITOR     = 3;
    const LEVEL_TRANSLATOR = 4;

    private $cfg;

    public function __construct(array $cfg)
    {
        $this->cfg = $cfg;
    }

    /* ------------------------------------------------------------------ */
    /*  Penentuan entri utama (AACR2 Bab 21)                               */
    /* ------------------------------------------------------------------ */

    /**
     * @param array $authors [ ['name'=>, 'year'=>, 'type'=>'p|o|c', 'level'=>int], ... ]
     * @return array ['type'=>..., 'author'=>array|null, 'reason'=>string, 'persons'=>array]
     */
    public function mainEntry(array $authors)
    {
        $persons = $this->filter($authors, ['p'], [self::LEVEL_PRIMARY, self::LEVEL_ADDITIONAL]);
        $corps   = $this->filter($authors, ['o'], [self::LEVEL_PRIMARY, self::LEVEL_ADDITIONAL]);
        $meeting = $this->filter($authors, ['c'], [self::LEVEL_PRIMARY]);
        $max     = (int)$this->cfg['max_authors_main_entry'];
        $n       = count($persons);

        if ($meeting) {
            return ['type' => self::MAIN_MEETING, 'author' => $meeting[0], 'persons' => $persons,
                    'reason' => 'Nama pertemuan/konferensi (AACR2 21.1B2d)'];
        }
        if ($n >= 1 && $n <= $max) {
            $why = $n === 1 ? 'Satu pengarang (AACR2 21.4A)' : $n . ' pengarang, entri di bawah pengarang pertama (AACR2 21.6C1)';
            return ['type' => self::MAIN_PERSON, 'author' => $persons[0], 'persons' => $persons, 'reason' => $why];
        }
        if ($n > $max) {
            return ['type' => self::MAIN_TITLE, 'author' => null, 'persons' => $persons,
                    'reason' => $n . ' pengarang (> ' . $max . '), entri utama judul (AACR2 21.6C2)'];
        }
        if ($corps && !empty($this->cfg['corporate_main_entry'])) {
            return ['type' => self::MAIN_CORPORATE, 'author' => $corps[0], 'persons' => $persons,
                    'reason' => 'Badan korporasi (AACR2 21.1B2)'];
        }
        $editors = $this->filter($authors, null, [self::LEVEL_EDITOR]);
        return ['type' => self::MAIN_TITLE, 'author' => null, 'persons' => $persons,
                'reason' => $editors ? 'Karya suntingan/kompilasi, entri utama judul (AACR2 21.7)'
                                     : 'Tanpa pengarang, entri utama judul (AACR2 21.5A)'];
    }

    /* ------------------------------------------------------------------ */
    /*  Susun semua kartu untuk satu cantuman                              */
    /* ------------------------------------------------------------------ */

    /**
     * @param array $rec   data cantuman (lihat index.php -> kka_fetch_records)
     * @param array $types ['main','title','author','subject','series','shelf']
     * @param int   $mainCopies jumlah salinan kartu utama
     * @return array daftar kartu
     */
    public function build(array $rec, array $types, $mainCopies = 1)
    {
        $main      = $this->mainEntry($rec['authors']);
        $heading   = $this->mainHeading($main, $rec);
        $body      = $this->description($rec, $main);
        $added     = $this->addedEntries($rec, $main);   // entri tambahan (romawi)
        $subjects  = $rec['subjects'];
        $tracing   = $this->tracing($subjects, $added);
        $callLines = $this->cardCallNumber($rec, $main);

        $base = [
            'biblio_id'  => $rec['biblio_id'],
            'call'       => $callLines,
            'main_type'  => $main['type'],
            'heading'    => $heading,          // null bila entri utama judul
            'body'       => $body,
            'tracing'    => $tracing,
            'added_head' => null,
            'added_kind' => null,
            'extra'      => [],
        ];

        $cards = [];
        if (in_array('main', $types)) {
            for ($i = 0; $i < max(1, (int)$mainCopies); $i++) {
                $cards[] = $base + ['kind' => 'Kartu Utama'];
            }
        }
        $notrace = empty($this->cfg['tracing_on_added_cards']);
        $mk = function ($kind, $head, $headKind) use ($base, $notrace) {
            $c = $base;
            $c['kind'] = $kind;
            $c['added_head'] = $head;
            $c['added_kind'] = $headKind;
            if ($notrace) $c['tracing'] = '';
            return $c;
        };

        foreach ($added as $a) {
            if ($a['role'] === 'title' && in_array('title', $types)) {
                $cards[] = $mk('Kartu Judul', $a['heading'], 'title');
            } elseif ($a['role'] === 'series' && in_array('series', $types)) {
                $cards[] = $mk('Kartu Seri', $a['heading'], 'title');
            } elseif (in_array($a['role'], ['author', 'editor', 'translator', 'corporate']) && in_array('author', $types)) {
                $cards[] = $mk('Kartu Pengarang Tambahan', $a['heading'], 'name');
            }
        }
        if (in_array('subject', $types)) {
            foreach ($subjects as $s) {
                $h = !empty($this->cfg['subject_uppercase']) ? $this->upper($s) : $s;
                $cards[] = $mk('Kartu Subjek', $h, 'subject');
            }
        }
        if (in_array('shelf', $types)) {
            $c = $base;
            $c['kind'] = 'Shelf List';
            $inv = [];
            foreach ($rec['items'] as $it) {
                $label = $it['item_code'];
                if (!empty($it['inventory_code']) && $it['inventory_code'] !== $it['item_code']) {
                    $label .= ' (' . $it['inventory_code'] . ')';
                }
                $inv[] = $label;
            }
            $c['extra'] = $inv ? ['No. Induk/Eksemplar: ' . implode(', ', $inv) . '  [' . count($inv) . ' eks.]']
                               : ['No. Induk/Eksemplar: -'];
            $cards[] = $c;
        }
        return $cards;
    }

    /* ------------------------------------------------------------------ */
    /*  Komponen kartu                                                     */
    /* ------------------------------------------------------------------ */

    public function mainHeading(array $main, array $rec)
    {
        if ($main['type'] === self::MAIN_TITLE) return null;
        return $this->headingForm($main['author']);
    }

    /** Bentuk tajuk: nama terbalik sebagaimana di daftar kendali SLiMS (+ tahun) */
    public function headingForm(array $a)
    {
        $h = trim($a['name']);
        if (!empty($this->cfg['include_author_dates']) && !empty($a['year'])) {
            $h = rtrim($h, ' ,') . ', ' . trim($a['year']);
        }
        return $h;
    }

    /**
     * Daerah deskripsi (ISBD):
     *  P1: Judul [GMD] : anak judul / pernyataan tanggung jawab. — Edisi. — Tempat : Penerbit, Tahun.
     *  P2: Kolasi. — (Seri)
     *  P3: Catatan
     *  P4: ISBN
     */
    public function description(array $rec, array $main)
    {
        $title = $this->clean($rec['title']);
        if (!empty($this->cfg['show_gmd']) && !empty($rec['gmd'])) {
            // GMD diletakkan setelah judul sebenarnya (AACR2 1.1C)
            $parts = preg_split('/\s+:\s+/', $title, 2);
            $title = $parts[0] . ' [' . $rec['gmd'] . ']' . (isset($parts[1]) ? ' : ' . $parts[1] : '');
        }
        $sor = $this->statementOfResponsibility($rec, $main);
        $p1  = $title . ($sor !== '' ? ' / ' . $sor : '');
        $p1  = $this->endWith($p1);

        if (trim((string)$rec['edition']) !== '') {
            $p1 .= ' — ' . $this->endWith($this->clean($rec['edition']));
        }
        $place = trim((string)$rec['place']) !== '' ? $this->clean($rec['place']) : $this->cfg['no_place'];
        $pub   = trim((string)$rec['publisher']) !== '' ? $this->clean($rec['publisher']) : $this->cfg['no_publisher'];
        $year  = trim((string)$rec['year']) !== '' ? $this->clean($rec['year']) : $this->cfg['no_year'];
        $p1 .= ' — ' . $place . ' : ' . $pub . ', ' . $this->endWith($year);

        $paras = [$p1];

        $col = $this->clean((string)$rec['collation']);
        $ser = $this->clean((string)$rec['series']);
        if ($col !== '' || $ser !== '') {
            $p2 = $col !== '' ? $col : '';
            if ($ser !== '') {
                $p2 = ($p2 !== '' ? $this->endWith($p2) . ' — ' : '') . '(' . $ser . ')';
            } else {
                $p2 = $this->endWith($p2);
            }
            $paras[] = $p2;
        }

        foreach (preg_split('/\r\n|\r|\n/', (string)$rec['notes']) as $n) {
            $n = $this->clean($n);
            if ($n !== '') $paras[] = $n;
        }

        if (trim((string)$rec['isbn']) !== '') {
            $paras[] = 'ISBN ' . $this->clean($rec['isbn']);
        }
        return $paras;
    }

    /**
     * Pernyataan tanggung jawab.
     * - Pakai isian "Pernyataan Tanggung Jawab" (sor) SLiMS bila ada.
     * - Bila kosong, dibentuk dari data pengarang:
     *   1–3 pengarang : semua ditulis (urutan langsung)
     *   > 3 pengarang : pengarang pertama + "... [et al.]" (AACR2 1.1F5)
     */
    public function statementOfResponsibility(array $rec, array $main)
    {
        if (trim((string)$rec['sor']) !== '') return $this->clean($rec['sor']);

        $persons = $main['persons'];
        $max = (int)$this->cfg['max_authors_main_entry'];
        $names = [];
        if ($persons) {
            if (count($persons) > $max) {
                $names[] = $this->directOrder($persons[0]['name']) . ' ' . $this->cfg['et_al'];
            } else {
                $tmp = [];
                foreach ($persons as $p) $tmp[] = $this->directOrder($p['name']);
                $names[] = implode(', ', $tmp);
            }
        } elseif ($main['author']) {
            $names[] = $this->directOrder($main['author']['name']);
        }
        $eds = $this->filter($rec['authors'], null, [self::LEVEL_EDITOR]);
        if ($eds) {
            $names[] = $this->cfg['label_editor'] . ', ' . $this->namesShort($eds);
        }
        $trs = $this->filter($rec['authors'], null, [self::LEVEL_TRANSLATOR]);
        if ($trs) {
            $names[] = $this->cfg['label_translator'] . ', ' . $this->namesShort($trs);
        }
        return implode(' ; ', $names);
    }

    /** Entri tambahan (ditandai angka Romawi pada jejakan) */
    public function addedEntries(array $rec, array $main)
    {
        $out = [];
        $seen = [];
        $push = function ($role, array $a) use (&$out, &$seen) {
            $h = $this->headingForm($a);
            $k = mb_strtolower($h);
            if (isset($seen[$k])) return;
            $seen[$k] = 1;
            $out[] = ['role' => $role, 'heading' => $h];
        };
        $persons = $main['persons'];
        $max = (int)$this->cfg['max_authors_main_entry'];

        if ($main['type'] === self::MAIN_PERSON) {
            // pengarang ke-2 dan ke-3 (AACR2 21.6C1)
            foreach (array_slice($persons, 1) as $p) $push('author', $p);
        } elseif ($main['type'] === self::MAIN_TITLE && count($persons) > $max) {
            // hanya pengarang pertama (AACR2 21.6C2)
            $push('author', $persons[0]);
        } elseif ($main['type'] !== self::MAIN_PERSON) {
            foreach ($persons as $p) $push('author', $p);
        }
        // badan korporasi yang bukan entri utama
        foreach ($this->filter($rec['authors'], ['o'], null) as $c) {
            if ($main['author'] && $main['author']['name'] === $c['name']) continue;
            $push('corporate', $c);
        }
        $lim = (int)$this->cfg['max_added_per_role'];
        if (!empty($this->cfg['added_entry_editors'])) {
            foreach (array_slice($this->filter($rec['authors'], ['p'], [self::LEVEL_EDITOR]), 0, $lim) as $e) $push('editor', $e);
        }
        if (!empty($this->cfg['added_entry_translators'])) {
            foreach (array_slice($this->filter($rec['authors'], ['p'], [self::LEVEL_TRANSLATOR]), 0, $lim) as $t) $push('translator', $t);
        }
        if ($main['type'] !== self::MAIN_TITLE) {
            $out[] = ['role' => 'title', 'heading' => $this->titleProper($rec['title']), 'trace' => $this->cfg['label_title']];
        }
        if (trim((string)$rec['series']) !== '') {
            $out[] = ['role' => 'series', 'heading' => $this->seriesHeading($rec['series']), 'trace' => $this->cfg['label_series']];
        }
        return $out;
    }

    /** Jejakan: subjek angka Arab, entri tambahan angka Romawi */
    public function tracing(array $subjects, array $added)
    {
        $parts = [];
        $i = 1;
        foreach ($subjects as $s) $parts[] = ($i++) . '. ' . $this->clean($s);
        $r = 1;
        foreach ($added as $a) {
            $label = isset($a['trace']) ? $a['trace'] : $a['heading'];
            $parts[] = $this->roman($r++) . '. ' . $label;
        }
        return $parts ? $this->endWith(implode('  ', $parts)) : '';
    }

    /**
     * Nomor panggil di kartu.
     * Entri utama judul (mis. > 3 pengarang): nomor klas + 3 huruf pertama judul (kapital)
     * saja (tanpa huruf kecil, karena 3 huruf itu sudah dari judul); kata sandang awal
     * (The, A, An, ...) dilewati. Contoh: "Metodologi penelitian kualitatif", klas 001.42 -> 001.42 / MET
     * Entri utama pengarang (bila diaktifkan): klas + 3 huruf nama + 1 huruf judul (kecil).
     */
    public function cardCallNumber(array $rec, array $main)
    {
        $lines = $this->callNumberLines($rec['call_number']);
        $auto = $main['type'] === self::MAIN_TITLE
            ? !empty($this->cfg['auto_call_number_title_main'])
            : !empty($this->cfg['auto_call_number_author_main']);
        if (!$auto) return $lines;

        // awalan (R, REF, S, ...) dan nomor klas dari nomor panggil yang ada / kolom klasifikasi
        $prefix = [];
        $class = '';
        foreach ($lines as $l) {
            if (preg_match('/^\d/', $l)) { $class = $l; break; }
            if (count($prefix) < 2 && mb_strlen($l) <= 4 && !$class) $prefix[] = $l;
        }
        if ($class === '' && !empty($rec['classification'])) {
            $c = trim(preg_split('/\s+/', trim($rec['classification']))[0]);
            if (preg_match('/^\d/', $c)) $class = $c;
        }
        if ($class === '') return $lines;   // tidak ada nomor klas: biarkan apa adanya

        $titleWord = $this->filingTitle($rec['title']);
        if ($main['type'] === self::MAIN_TITLE) {
            $letters = $this->firstLetters($titleWord, 3);
        } else {
            $surname = trim(explode(',', $main['author']['name'], 2)[0]);
            $letters = $this->firstLetters($surname, 3);
        }
        if ($letters === '') return $lines;
        $out = array_merge($prefix, [$class, mb_strtoupper($letters, 'UTF-8')]);
        if ($main['type'] !== self::MAIN_TITLE && !empty($this->cfg['call_title_letter'])) {
            $out[] = mb_strtolower($this->firstLetters($titleWord, 1), 'UTF-8');
        }
        return $out;
    }

    /** Judul tanpa kata sandang awal (aturan penjajaran) */
    public function filingTitle($title)
    {
        $t = $this->titleProper($title);
        $arts = isset($this->cfg['initial_articles']) ? $this->cfg['initial_articles'] : [];
        foreach ($arts as $a) {
            $a = trim($a);
            if ($a === '') continue;
            $sep = mb_substr($a, -1) === "'" ? '' : '\s+';
            if (preg_match('/^' . preg_quote($a, '/') . $sep . '/iu', $t, $m)) {
                $rest = trim(mb_substr($t, mb_strlen($m[0])));
                if ($rest !== '') return $rest;
            }
        }
        return $t;
    }

    private function firstLetters($s, $n)
    {
        $only = preg_replace('/[^\p{L}\p{N}]+/u', '', (string)$s);
        return mb_substr($only, 0, $n, 'UTF-8');
    }

    public function callNumberLines($cn)
    {
        $cn = trim((string)$cn);
        if ($cn === '') return [];
        return preg_split('/\s+/', $cn);
    }

    /* ------------------------------------------------------------------ */
    /*  Utilitas                                                          */
    /* ------------------------------------------------------------------ */

    private function filter(array $authors, $types = null, $levels = null)
    {
        $o = [];
        foreach ($authors as $a) {
            if ($types !== null && !in_array($a['type'], $types)) continue;
            if ($levels !== null && !in_array((int)$a['level'], $levels)) continue;
            $o[] = $a;
        }
        return $o;
    }

    private function namesShort(array $list)
    {
        $max = (int)$this->cfg['max_authors_main_entry'];
        if (count($list) > $max) return $this->directOrder($list[0]['name']) . ' ' . $this->cfg['et_al'];
        $t = [];
        foreach ($list as $a) $t[] = $this->directOrder($a['name']);
        return implode(', ', $t);
    }

    /** "Hartono, Sunaryati" -> "Sunaryati Hartono" */
    public function directOrder($name)
    {
        $name = trim($name);
        $p = explode(',', $name, 2);
        if (count($p) === 2 && trim($p[1]) !== '') return trim($p[1]) . ' ' . trim($p[0]);
        return $name;
    }

    public function titleProper($t)
    {
        $t = $this->clean($t);
        $p = preg_split('/\s+[:=\/]\s+/', $t, 2);
        return rtrim($p[0], ' .');
    }

    private function seriesHeading($s)
    {
        // buang penomoran seri "; no. 3"
        $p = preg_split('/\s*;\s*/', $this->clean($s), 2);
        return rtrim($p[0], ' .');
    }

    private function clean($s)
    {
        $s = preg_replace('/\s+/u', ' ', (string)$s);
        return trim($s);
    }

    /** akhiri dengan titik tanpa menggandakan tanda baca */
    public function endWith($s, $p = '.')
    {
        $s = rtrim($s);
        if ($s === '') return $s;
        $last = mb_substr($s, -1);
        if (in_array($last, ['.', '?', '!'])) return $s;
        return $s . $p;
    }

    private function upper($s)
    {
        return mb_strtoupper($this->clean($s), 'UTF-8');
    }

    public function roman($n)
    {
        $m = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90,
              'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
        $r = '';
        foreach ($m as $k => $v) { while ($n >= $v) { $r .= $k; $n -= $v; } }
        return $r;
    }
}

<?php
/**
 * Pengambilan data dari database SLiMS 9 (mysqli $dbs).
 */
class KKA_Repository
{
    private $db;

    public function __construct($dbs)
    {
        $this->db = $dbs;
    }

    private function ids(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        return $ids ? implode(',', $ids) : '0';
    }

    /** Ambil cantuman lengkap untuk dibuatkan kartu */
    public function records(array $ids)
    {
        $in = $this->ids($ids);
        $recs = [];
        $sql = "SELECT b.biblio_id, b.title, b.sor, b.edition, b.isbn_issn, b.publish_year, b.collation,
                       b.series_title, b.call_number, b.classification, b.notes, p.publisher_name, pl.place_name, g.gmd_name
                FROM biblio b
                LEFT JOIN mst_publisher p ON p.publisher_id = b.publisher_id
                LEFT JOIN mst_place pl ON pl.place_id = b.publish_place_id
                LEFT JOIN mst_gmd g ON g.gmd_id = b.gmd_id
                WHERE b.biblio_id IN ($in)";
        $q = $this->db->query($sql);
        while ($q && $r = $q->fetch_assoc()) {
            $recs[(int)$r['biblio_id']] = [
                'biblio_id'   => (int)$r['biblio_id'],
                'title'       => $r['title'],
                'sor'         => $r['sor'],
                'edition'     => $r['edition'],
                'isbn'        => $r['isbn_issn'],
                'year'        => $r['publish_year'],
                'collation'   => $r['collation'],
                'series'      => $r['series_title'],
                'call_number' => $r['call_number'],
                'classification' => isset($r['classification']) ? $r['classification'] : '',
                'notes'       => $r['notes'],
                'publisher'   => $r['publisher_name'],
                'place'       => $r['place_name'],
                'gmd'         => $r['gmd_name'],
                'authors'     => [],
                'subjects'    => [],
                'items'       => [],
            ];
        }
        if (!$recs) return [];
        foreach ($this->authors(array_keys($recs)) as $bid => $list) $recs[$bid]['authors'] = $list;

        $q = $this->db->query("SELECT bt.biblio_id, t.topic FROM biblio_topic bt
                               JOIN mst_topic t ON t.topic_id = bt.topic_id
                               WHERE bt.biblio_id IN ($in) ORDER BY bt.biblio_id, bt.level, t.topic_id");
        while ($q && $r = $q->fetch_assoc()) $recs[(int)$r['biblio_id']]['subjects'][] = $r['topic'];

        $q = $this->db->query("SELECT biblio_id, item_code, inventory_code FROM item
                               WHERE biblio_id IN ($in) ORDER BY biblio_id, item_code");
        while ($q && $r = $q->fetch_assoc()) $recs[(int)$r['biblio_id']]['items'][] = $r;

        // pertahankan urutan pilihan pengguna
        $ordered = [];
        foreach ($ids as $id) if (isset($recs[(int)$id])) $ordered[] = $recs[(int)$id];
        return $ordered;
    }

    public function authors(array $ids)
    {
        $in = $this->ids($ids);
        $out = [];
        $q = $this->db->query("SELECT ba.biblio_id, a.author_name, a.author_year, a.authority_type, ba.level
                               FROM biblio_author ba JOIN mst_author a ON a.author_id = ba.author_id
                               WHERE ba.biblio_id IN ($in) ORDER BY ba.biblio_id, ba.level, a.author_id");
        while ($q && $r = $q->fetch_assoc()) {
            $out[(int)$r['biblio_id']][] = [
                'name'  => $r['author_name'],
                'year'  => $r['author_year'],
                'type'  => $r['authority_type'] ?: 'p',
                'level' => (int)$r['level'],
            ];
        }
        return $out;
    }

    /** Daftar bibliografi untuk halaman pemilihan */
    public function search($keywords, $offset, $limit, &$total)
    {
        $where = '1';
        $keywords = trim((string)$keywords);
        if ($keywords !== '') {
            $k = $this->db->escape_string($keywords);
            $where = "(b.title LIKE '%$k%' OR b.isbn_issn LIKE '%$k%' OR b.call_number LIKE '%$k%'
                       OR b.biblio_id IN (SELECT ba.biblio_id FROM biblio_author ba
                                          JOIN mst_author a ON a.author_id = ba.author_id
                                          WHERE a.author_name LIKE '%$k%'))";
        }
        $q = $this->db->query("SELECT COUNT(*) FROM biblio b WHERE $where");
        $total = $q ? (int)$q->fetch_row()[0] : 0;
        $rows = [];
        $offset = max(0, (int)$offset);
        $limit = max(1, (int)$limit);
        $q = $this->db->query("SELECT b.biblio_id, b.title, b.call_number, b.classification, b.publish_year
                               FROM biblio b WHERE $where
                               ORDER BY b.last_update DESC, b.biblio_id DESC LIMIT $offset, $limit");
        while ($q && $r = $q->fetch_assoc()) $rows[] = $r;
        return $rows;
    }
}

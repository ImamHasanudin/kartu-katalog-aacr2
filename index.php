<?php
/**
 * Kartu Katalog AACR2 — halaman admin (modul Bibliografi)
 */
defined('INDEX_AUTH') OR die('Direct access not allowed!');

// IP based access limitation
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');
// start the session
require SB . 'admin/default/session.inc.php';

// privileges checking
$can_read = utility::havePrivilege('bibliography', 'r');
if (!$can_read) {
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

require_once __DIR__ . '/lib/CatalogCard.php';
require_once __DIR__ . '/lib/Renderer.php';
require_once __DIR__ . '/lib/Repository.php';

$kka_cfg  = require __DIR__ . '/config.php';
$kka_repo = new KKA_Repository($dbs);
$kka_max  = 200; // batas cantuman per sekali cetak

// URL dasar plugin (plugin_container.php?mod=...&id=...)
$kka_base = [
    'mod' => isset($_GET['mod']) ? $_GET['mod'] : 'bibliography',
    'id'  => isset($_GET['id']) ? $_GET['id'] : '',
];
$kka_url = function (array $extra = []) use ($kka_base) {
    return $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($kka_base, $extra));
};
$kka_e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

/* ======================================================================
 *  CETAK (dibuka di jendela/tab baru)
 * ==================================================================== */
if (isset($_GET['action']) && $_GET['action'] === 'print') {
    $ids = isset($_POST['biblio']) ? (array)$_POST['biblio'] : [];
    if (!$ids && isset($_GET['biblio'])) $ids = explode(',', (string)$_GET['biblio']);
    $ids = array_slice(array_values(array_filter(array_map('intval', $ids))), 0, $kka_max);

    $allowedTypes = ['main', 'title', 'author', 'subject', 'series', 'shelf'];
    $types = isset($_POST['types']) ? array_values(array_intersect((array)$_POST['types'], $allowedTypes)) : ['main'];
    $paper = isset($_POST['paper']) && in_array($_POST['paper'], ['a4l', 'a4p', 'f4', 'card']) ? $_POST['paper'] : 'a4l';
    $copies = isset($_POST['main_copies']) ? max(1, min(5, (int)$_POST['main_copies'])) : 1;
    $cut = !empty($_POST['cutlines']);
    if (isset($_POST['font_size'])) {
        $fs = (float)$_POST['font_size'];
        if ($fs >= 6 && $fs <= 12) $kka_cfg['font_size_pt'] = $fs;
    }
    $kka_cfg['tracing_on_added_cards'] = !empty($_POST['unit_card']);

    $builder = new KKA_CatalogCard($kka_cfg);
    $cards = [];
    foreach ($kka_repo->records($ids) as $rec) {
        foreach ($builder->build($rec, $types, $copies) as $c) $cards[] = $c;
    }
    $renderer = new KKA_Renderer($kka_cfg);

    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/html; charset=utf-8');
    echo $renderer->page($cards, $paper, $cut);
    exit;
}

/* ======================================================================
 *  HALAMAN PEMILIHAN
 * ==================================================================== */
$keywords = isset($_GET['keywords']) ? trim((string)$_GET['keywords']) : '';
$perPage  = isset($_GET['per']) ? max(10, min(100, (int)$_GET['per'])) : 20;
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total    = 0;
$rows     = $kka_repo->search($keywords, ($page - 1) * $perPage, $perPage, $total);
$authorsByBiblio = $rows ? $kka_repo->authors(array_column($rows, 'biblio_id')) : [];
$builder  = new KKA_CatalogCard($kka_cfg);
$pages    = max(1, (int)ceil($total / $perPage));
?>
<div class="menuBox">
  <div class="menuBoxInner printIcon">
    <div class="per_title"><h2>Kartu Katalog AACR2</h2></div>
    <div class="sub_section">
      <form name="search" action="<?= $kka_e($kka_url()) ?>" id="search" method="get" class="form-inline">
        <input type="hidden" name="mod" value="<?= $kka_e($kka_base['mod']) ?>">
        <input type="hidden" name="id" value="<?= $kka_e($kka_base['id']) ?>">
        <?= __('Search') ?>
        <input type="text" name="keywords" value="<?= $kka_e($keywords) ?>" class="form-control col-md-3"
               placeholder="Judul / pengarang / ISBN / no. panggil">
        <select name="per" class="form-control">
          <?php foreach ([20, 50, 100] as $n): ?>
            <option value="<?= $n ?>" <?= $n === $perPage ? 'selected' : '' ?>><?= $n ?> / halaman</option>
          <?php endforeach; ?>
        </select>
        <input type="submit" value="<?= __('Search') ?>" class="s-btn btn btn-default">
      </form>
    </div>
    <div class="infoBox">
      Kartu berukuran <strong>12,5 × 7,5 cm</strong>. Entri utama ditentukan otomatis menurut AACR2:
      1–3 pengarang &rarr; pengarang pertama; lebih dari 3 &rarr; judul (pengarang pertama jadi entri tambahan,
      pernyataan tanggung jawab disingkat &ldquo;... [et al.]&rdquo;).
    </div>
  </div>
</div>

<form id="kkaPrintForm" method="post" action="<?= $kka_e($kka_url(['action' => 'print'])) ?>" target="_blank" class="notAJAX">
  <div class="p-3" style="background:#f7f7f7;border-bottom:1px solid #ddd">
    <div class="row">
      <div class="col-md-5">
        <strong>Jenis kartu</strong><br>
        <?php
        $typeOpts = ['main' => 'Kartu utama', 'title' => 'Kartu judul', 'author' => 'Pengarang tambahan',
                     'subject' => 'Kartu subjek', 'series' => 'Kartu seri', 'shelf' => 'Shelf list'];
        foreach ($typeOpts as $k => $lbl): ?>
          <label style="margin-right:10px;font-weight:normal">
            <input type="checkbox" name="types[]" value="<?= $k ?>" <?= $k !== 'shelf' ? 'checked' : '' ?>> <?= $lbl ?>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="col-md-3">
        <strong>Kertas</strong>
        <select name="paper" class="form-control form-control-sm">
          <option value="a4l">A4 landscape (4 kartu/lembar)</option>
          <option value="f4">F4/Folio (4 kartu/lembar)</option>
          <option value="a4p">A4 portrait (3 kartu/lembar)</option>
          <option value="card">Kartu 12,5 × 7,5 cm (1 kartu/halaman)</option>
        </select>
      </div>
      <div class="col-md-4">
        <strong>Opsi</strong><br>
        <label style="font-weight:normal">Salinan kartu utama
          <input type="number" name="main_copies" value="1" min="1" max="5" style="width:50px"></label>
        <label style="font-weight:normal;margin-left:8px">Huruf (pt)
          <input type="number" name="font_size" value="<?= $kka_e($kka_cfg['font_size_pt']) ?>" min="6" max="12" step="0.5" style="width:55px"></label><br>
        <label style="font-weight:normal"><input type="checkbox" name="cutlines" value="1" checked> Garis potong</label>
        <label style="font-weight:normal;margin-left:8px"><input type="checkbox" name="unit_card" value="1" <?= $kka_cfg['tracing_on_added_cards'] ? 'checked' : '' ?>> Jejakan di kartu tambahan</label>
      </div>
    </div>
    <div class="mt-2">
      <button type="submit" class="btn btn-success">Cetak Kartu Terpilih</button>
      <span class="text-muted ml-2">Maks. <?= $kka_max ?> judul per cetak. Hasil terbuka di tab baru.</span>
    </div>
  </div>

  <table class="s-table table table-sm table-striped">
    <thead>
      <tr>
        <th style="width:30px"><input type="checkbox" id="kkaCheckAll" title="Pilih semua"></th>
        <th>Judul</th>
        <th>Pengarang</th>
        <th>No. Panggil</th>
        <th>Entri Utama (AACR2)</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="5" class="text-center text-muted p-3">Tidak ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r):
        $bid = (int)$r['biblio_id'];
        $auths = isset($authorsByBiblio[$bid]) ? $authorsByBiblio[$bid] : [];
        $me = $builder->mainEntry($auths);
        $names = array_map(function ($a) { return $a['name']; }, $auths);
        $badge = $me['type'] === KKA_CatalogCard::MAIN_TITLE ? 'badge-warning' : 'badge-info';
        $label = [
            KKA_CatalogCard::MAIN_PERSON => 'Pengarang', KKA_CatalogCard::MAIN_CORPORATE => 'Badan korporasi',
            KKA_CatalogCard::MAIN_MEETING => 'Pertemuan', KKA_CatalogCard::MAIN_TITLE => 'Judul',
        ][$me['type']];
    ?>
      <tr>
        <td><input type="checkbox" class="kkaItem" name="biblio[]" value="<?= $bid ?>"></td>
        <td><?= $kka_e($r['title']) ?><?= $r['publish_year'] ? ' <span class="text-muted">(' . $kka_e($r['publish_year']) . ')</span>' : '' ?></td>
        <td><?= $kka_e(implode('; ', $names)) ?></td>
        <td><?= $kka_e($r['call_number']) ?></td>
        <td><span class="badge <?= $badge ?>"><?= $label ?></span><br><small class="text-muted"><?= $kka_e($me['reason']) ?></small>
          <?php $cardCall = implode(' ', $builder->cardCallNumber(['call_number' => $r['call_number'], 'classification' => isset($r['classification']) ? $r['classification'] : '', 'title' => $r['title']], $me)); ?>
          <?php if ($cardCall !== '' && $cardCall !== trim((string)$r['call_number'])): ?>
            <br><small>No. panggil di kartu: <strong><?= $kka_e($cardCall) ?></strong></small>
          <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</form>

<?php if ($pages > 1): ?>
<div class="p-2">
  Halaman:
  <?php
  $from = max(1, $page - 5); $to = min($pages, $page + 5);
  if ($from > 1) echo '<a href="' . $kka_e($kka_url(['keywords' => $keywords, 'per' => $perPage, 'page' => 1])) . '">1</a> … ';
  for ($p = $from; $p <= $to; $p++) {
      if ($p === $page) echo '<strong>' . $p . '</strong> ';
      else echo '<a href="' . $kka_e($kka_url(['keywords' => $keywords, 'per' => $perPage, 'page' => $p])) . '">' . $p . '</a> ';
  }
  if ($to < $pages) echo '… <a href="' . $kka_e($kka_url(['keywords' => $keywords, 'per' => $perPage, 'page' => $pages])) . '">' . $pages . '</a>';
  ?>
  <span class="text-muted">(<?= $total ?> judul)</span>
</div>
<?php endif; ?>

<script>
(function () {
  var all = document.getElementById('kkaCheckAll');
  if (all) all.addEventListener('change', function () {
    document.querySelectorAll('#kkaPrintForm .kkaItem').forEach(function (c) { c.checked = all.checked; });
  });
  var f = document.getElementById('kkaPrintForm');
  if (f) f.addEventListener('submit', function (ev) {
    if (!f.querySelector('.kkaItem:checked')) { ev.preventDefault(); alert('Pilih minimal satu judul.'); return; }
    if (!f.querySelector('input[name="types[]"]:checked')) { ev.preventDefault(); alert('Pilih minimal satu jenis kartu.'); }
  });
})();
</script>

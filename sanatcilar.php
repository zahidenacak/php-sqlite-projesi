<?php
require_once __DIR__ . '/config/baglanti.php';

$db = get_db();

function bas_harf_bul(string $adSoyad): string
{
    $parcalar = preg_split('//u', trim($adSoyad), 2, PREG_SPLIT_NO_EMPTY);
    $ilk = $parcalar[0] ?? '';

    $harita = [
        'É' => 'E', 'é' => 'E', 'È' => 'E', 'è' => 'E', 'Ê' => 'E', 'ê' => 'E',
        'Ä' => 'A', 'ä' => 'A', 'Á' => 'A', 'á' => 'A',
        'i' => 'İ', 'İ' => 'İ', 'ı' => 'I', 'I' => 'I',
        'ç' => 'Ç', 'Ç' => 'Ç', 'ğ' => 'G', 'Ğ' => 'G',
        'ö' => 'Ö', 'Ö' => 'Ö', 'ş' => 'Ş', 'Ş' => 'Ş',
        'ü' => 'Ü', 'Ü' => 'Ü',
    ];

    return $harita[$ilk] ?? strtoupper($ilk);
}

$akimlar = $db->query("SELECT id, ad, renk FROM akimlar ORDER BY id ASC")->fetchAll();

$seciliHarf = trim($_GET['harf'] ?? '');
$seciliSanatciId = (int) ($_GET['id'] ?? 0);
$duzenleId = (int) ($_GET['duzenle'] ?? 0);
$formAcik = isset($_GET['yeni']) || $duzenleId > 0;

$mesaj = '';
$hata = '';

// Silme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'sil') {
    $silId = (int) ($_POST['id'] ?? 0);
    if ($silId > 0) {
        $stmt = $db->prepare("DELETE FROM sanatcilar WHERE id = :id");
        $stmt->execute([':id' => $silId]);
        header('Location: sanatcilar.php?durum=silindi');
        exit;
    }
}

// Ekleme veya Güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['islem'] ?? ''), ['ekle', 'guncelle'], true)) {
    $islem = $_POST['islem'];
    $id = (int) ($_POST['id'] ?? 0);
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $ulke = trim($_POST['ulke'] ?? '');
    $dogumOlum = trim($_POST['dogum_olum'] ?? '');
    $anaAkimId = (int) ($_POST['ana_akim_id'] ?? 0);
    $biyografi = trim($_POST['biyografi'] ?? '');

    if ($adSoyad === '' || $ulke === '' || $dogumOlum === '' || $biyografi === '') {
        $hata = 'Lütfen sanatçı adı, ülke, doğum–ölüm yılları ve biyografi alanlarını eksiksiz doldurun.';
        $formAcik = true;
    } else {
        try {
            if ($islem === 'guncelle' && $id > 0) {
                $stmt = $db->prepare("UPDATE sanatcilar
                    SET ad_soyad = :ad, ulke = :ulke, dogum_olum = :yil, ana_akim_id = :akim_id, biyografi = :bio
                    WHERE id = :id");
                $stmt->execute([
                    ':id' => $id,
                    ':ad' => $adSoyad,
                    ':ulke' => $ulke,
                    ':yil' => $dogumOlum,
                    ':akim_id' => $anaAkimId > 0 ? $anaAkimId : null,
                    ':bio' => $biyografi,
                ]);
                header('Location: sanatcilar.php?id=' . $id . '&durum=guncellendi');
                exit;
            }

            if ($islem === 'ekle') {
                $stmt = $db->prepare("INSERT INTO sanatcilar (ad_soyad, ulke, dogum_olum, ana_akim_id, biyografi)
                    VALUES (:ad, :ulke, :yil, :akim_id, :bio)");
                $stmt->execute([
                    ':ad' => $adSoyad,
                    ':ulke' => $ulke,
                    ':yil' => $dogumOlum,
                    ':akim_id' => $anaAkimId > 0 ? $anaAkimId : null,
                    ':bio' => $biyografi,
                ]);
                $yeniId = (int) $db->lastInsertId();
                header('Location: sanatcilar.php?id=' . $yeniId . '&durum=eklendi');
                exit;
            }
        } catch (PDOException $e) {
            $hata = str_contains($e->getMessage(), 'UNIQUE')
                ? 'Bu sanatçı zaten kayıtlı.'
                : 'Veritabanı işlemi sırasında bir hata oluştu.';
            $formAcik = true;
        }
    }
}

$duzenlenenSanatci = null;
if ($duzenleId > 0) {
    $stmt = $db->prepare("SELECT * FROM sanatcilar WHERE id = :id");
    $stmt->execute([':id' => $duzenleId]);
    $duzenlenenSanatci = $stmt->fetch() ?: null;
}

if (isset($_GET['durum'])) {
    $mesaj = match ($_GET['durum']) {
        'eklendi' => 'Yeni sanatçı kataloğa eklendi.',
        'guncellendi' => 'Sanatçı bilgileri güncellendi.',
        'silindi' => 'Sanatçı kaydı silindi.',
        default => '',
    };
}

$tumSanatcilar = $db->query("SELECT s.*, a.ad AS akim_ad, a.renk AS akim_renk,
        (SELECT COUNT(*) FROM eserler e WHERE e.sanatci_id = s.id) AS eser_sayisi
    FROM sanatcilar s
    LEFT JOIN akimlar a ON s.ana_akim_id = a.id
    ORDER BY s.ad_soyad ASC")->fetchAll();

// Mevcut baş harfleri hesapla
$mevcutHarfler = [];
foreach ($tumSanatcilar as $sn) {
    $h = bas_harf_bul($sn['ad_soyad']);
    $mevcutHarfler[$h] = ($mevcutHarfler[$h] ?? 0) + 1;
}

$alfabe = ['A', 'B', 'C', 'Ç', 'D', 'E', 'F', 'G', 'H', 'I', 'İ', 'J', 'K', 'L', 'M', 'N', 'O', 'Ö', 'P', 'R', 'S', 'Ş', 'T', 'U', 'Ü', 'V', 'W', 'Y', 'Z'];

$listelenenSanatcilar = [];
foreach ($tumSanatcilar as $sn) {
    if ($seciliHarf === '' || bas_harf_bul($sn['ad_soyad']) === $seciliHarf) {
        $listelenenSanatcilar[] = $sn;
    }
}

// Seçili sanatçı detayı ve eserleri
$seciliSanatci = null;
$sanatciEserleri = [];
if ($seciliSanatciId > 0) {
    foreach ($tumSanatcilar as $sn) {
        if ((int) $sn['id'] === $seciliSanatciId) {
            $seciliSanatci = $sn;
            break;
        }
    }
    if ($seciliSanatci) {
        $eStmt = $db->prepare("SELECT e.*, a.ad AS akim_ad, m.ad AS muze_ad, m.sehir AS muze_sehir
            FROM eserler e
            INNER JOIN akimlar a ON e.akim_id = a.id
            INNER JOIN muzeler m ON e.muze_id = m.id
            WHERE e.sanatci_id = :id
            ORDER BY e.yil ASC");
        $eStmt->execute([':id' => $seciliSanatciId]);
        $sanatciEserleri = $eStmt->fetchAll();
    }
}

$sayfaBasligi = 'Sanatçılar — Sanat Kataloğu';
$aktifSayfa = 'sanatcilar';
require_once __DIR__ . '/includes/header.php';
?>

<header class="gallery-header">
    <span class="eyebrow">Alfabetik Sanatçı Dizini</span>
    <h1>Sanatçılar</h1>
    <p class="subtitle">Katalogda kayıtlı <?= count($tumSanatcilar) ?> sanatçının biyografileri ve eser seçkileri</p>
</header>

<?php if ($mesaj !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($mesaj) ?></div>
<?php endif; ?>

<?php if ($hata !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($hata) ?></div>
<?php endif; ?>

<!-- Alfabetik Dizin ve Yeni Sanatçı Ekleme -->
<section class="card">
    <div class="section-header">
        <h2 class="card-title">Alfabetik Dizin (A – Z)</h2>
        <button type="button" class="btn-accent" onclick="togglePanel('sanatciFormPanel')">
            <?= $duzenlenenSanatci ? 'Düzenleme Formunu Aç / Kapat' : '+ Yeni Sanatçı Ekle' ?>
        </button>
    </div>

    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
        <a href="sanatcilar.php" class="btn-link <?= $seciliHarf === '' ? 'btn-primary' : 'btn-secondary' ?>" style="padding: 6px 12px; font-size: 0.82rem;">
            Tümü (<?= count($tumSanatcilar) ?>)
        </a>
        <?php foreach ($alfabe as $harf): ?>
            <?php $adet = $mevcutHarfler[$harf] ?? 0; ?>
            <?php if ($adet > 0): ?>
                <a
                    href="sanatcilar.php?harf=<?= urlencode($harf) ?>"
                    class="btn-link <?= $seciliHarf === $harf ? 'btn-primary' : 'btn-secondary' ?>"
                    style="padding: 6px 11px; font-size: 0.82rem;"
                >
                    <?= htmlspecialchars($harf) ?>
                </a>
            <?php else: ?>
                <span style="padding: 6px 10px; font-size: 0.82rem; color: #b8b0a2; border: 1px solid var(--border); border-radius: 8px;">
                    <?= htmlspecialchars($harf) ?>
                </span>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <div id="sanatciFormPanel" class="collapsible-panel <?= $formAcik ? 'open' : '' ?>">
        <h3 class="card-title" style="margin-bottom: 14px;">
            <?= $duzenlenenSanatci ? 'Sanatçı Bilgilerini Düzenle: ' . htmlspecialchars($duzenlenenSanatci['ad_soyad']) : 'Yeni Sanatçı Ekle' ?>
        </h3>

        <form method="post" action="sanatcilar.php">
            <input type="hidden" name="islem" value="<?= $duzenlenenSanatci ? 'guncelle' : 'ekle' ?>">
            <?php if ($duzenlenenSanatci): ?>
                <input type="hidden" name="id" value="<?= (int) $duzenlenenSanatci['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Ad Soyad</label>
                    <input type="text" name="ad_soyad" placeholder="Örn. Osman Hamdi Bey" value="<?= htmlspecialchars($duzenlenenSanatci['ad_soyad'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Ülke</label>
                    <input type="text" name="ulke" placeholder="Örn. Türkiye" value="<?= htmlspecialchars($duzenlenenSanatci['ulke'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Doğum – Ölüm Yılları</label>
                    <input type="text" name="dogum_olum" placeholder="Örn. 1842 – 1910" value="<?= htmlspecialchars($duzenlenenSanatci['dogum_olum'] ?? '') ?>" required>
                </div>

                <div class="form-group full-span">
                    <label>Bağlı Olduğu Ana Sanat Akımı</label>
                    <?php $seciliAnaAkim = (int) ($duzenlenenSanatci['ana_akim_id'] ?? 0); ?>
                    <select name="ana_akim_id">
                        <option value="0">-- Akım Seçin (Opsiyonel) --</option>
                        <?php foreach ($akimlar as $ak): ?>
                            <option value="<?= (int) $ak['id'] ?>" <?= $seciliAnaAkim === (int) $ak['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ak['ad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-span">
                    <label>Biyografi ve Sanat Anlayışı</label>
                    <textarea name="biyografi" rows="4" placeholder="Sanatçının hayatı, üslubu ve öne çıkan çalışmaları..." required><?= htmlspecialchars($duzenlenenSanatci['biyografi'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <?= $duzenlenenSanatci ? 'Değişiklikleri Kaydet' : 'Sanatçıyı Kaydet' ?>
                </button>
                <a href="sanatcilar.php<?= $seciliSanatciId > 0 ? '?id=' . $seciliSanatciId : '' ?>" class="btn-link btn-secondary">İptal</a>
            </div>
        </form>
    </div>
</section>

<!-- Seçili Sanatçı Biyografisi ve Eserleri -->
<?php if ($seciliSanatci): ?>
    <section class="card" style="border-left: 5px solid <?= htmlspecialchars($seciliSanatci['akim_renk'] ?? '#9a7b4f') ?>;">
        <div class="section-header">
            <div>
                <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 6px; flex-wrap: wrap;">
                    <span class="akim-tag"><?= htmlspecialchars($seciliSanatci['ulke']) ?> • <?= htmlspecialchars($seciliSanatci['dogum_olum']) ?></span>
                    <?php if (!empty($seciliSanatci['akim_ad'])): ?>
                        <a href="akimlar.php?id=<?= (int) $seciliSanatci['ana_akim_id'] ?>" class="akim-tag" style="text-decoration: none; background: <?= htmlspecialchars($seciliSanatci['akim_renk']) ?>; color: #fff;">
                            <?= htmlspecialchars($seciliSanatci['akim_ad']) ?>
                        </a>
                    <?php endif; ?>
                </div>
                <h2 class="card-title" style="font-size: 1.75rem;">
                    <?= htmlspecialchars($seciliSanatci['ad_soyad']) ?>
                </h2>
            </div>

            <div style="display: flex; gap: 8px;">
                <a href="sanatcilar.php?id=<?= (int) $seciliSanatci['id'] ?>&duzenle=<?= (int) $seciliSanatci['id'] ?>" class="btn-link btn-edit">Düzenle</a>
                <a href="sanatcilar.php" class="btn-link btn-secondary">Kapat</a>
            </div>
        </div>

        <p style="color: var(--muted); margin-bottom: 18px;">
            <?= nl2br(htmlspecialchars($seciliSanatci['biyografi'])) ?>
        </p>

        <h3 class="card-title" style="font-size: 1.1rem; margin-bottom: 12px;">
            Katalogdaki Eserleri (<?= count($sanatciEserleri) ?>)
        </h3>

        <?php if (count($sanatciEserleri) === 0): ?>
            <p style="color: var(--muted); font-size: 0.9rem;">Bu sanatçıya ait henüz eser eklenmemiş.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Orijinal Adı</th>
                            <th>Türkçe Adı</th>
                            <th>Akım</th>
                            <th>Müze / Şehir</th>
                            <th>Yıl</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sanatciEserleri as $es): ?>
                            <tr>
                                <td class="col-original"><?= htmlspecialchars($es['orijinal_ad']) ?></td>
                                <td><?= htmlspecialchars($es['turkce_ad']) ?></td>
                                <td><span class="akim-tag"><?= htmlspecialchars($es['akim_ad']) ?></span></td>
                                <td><?= htmlspecialchars($es['muze_ad']) ?> (<?= htmlspecialchars($es['muze_sehir']) ?>)</td>
                                <td><span class="year-tag"><?= (int) $es['yil'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<!-- Sanatçı Kartları -->
<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px;">
    <?php foreach ($listelenenSanatcilar as $sn): ?>
        <article class="card" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span class="akim-tag"><?= htmlspecialchars($sn['ulke']) ?> • <?= htmlspecialchars($sn['dogum_olum']) ?></span>
                    <span style="font-size: 0.78rem; color: var(--muted);"><?= (int) $sn['eser_sayisi'] ?> eser</span>
                </div>
                <h3 class="card-title" style="margin-bottom: 6px;">
                    <a href="sanatcilar.php?id=<?= (int) $sn['id'] ?>" style="color: inherit; text-decoration: none;">
                        <?= htmlspecialchars($sn['ad_soyad']) ?>
                    </a>
                </h3>
                <?php if (!empty($sn['akim_ad'])): ?>
                    <div style="font-size: 0.8rem; font-weight: 600; color: <?= htmlspecialchars($sn['akim_renk'] ?? '#9a7b4f') ?>; margin-bottom: 8px;">
                        <?= htmlspecialchars($sn['akim_ad']) ?>
                    </div>
                <?php endif; ?>
                <p style="font-size: 0.88rem; color: var(--muted); margin: 0 0 14px;">
                    <?= htmlspecialchars($sn['biyografi']) ?>
                </p>
            </div>

            <div class="actions-cell" style="padding-top: 10px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                <a href="sanatcilar.php?id=<?= (int) $sn['id'] ?>" class="btn-link btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">
                    Biyografi ve Eserler
                </a>

                <div>
                    <button type="button" class="btn-manage" onclick="toggleRowActions(this)">Düzenle / Sil</button>
                    <div class="row-action-buttons">
                        <a href="sanatcilar.php?duzenle=<?= (int) $sn['id'] ?>" class="btn-link btn-edit">Düzenle</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Bu sanatçıyı silmek bağlı eserlerini de silecektir. Emin misiniz?');">
                            <input type="hidden" name="islem" value="sil">
                            <input type="hidden" name="id" value="<?= (int) $sn['id'] ?>">
                            <button type="submit" class="btn-delete">Sil</button>
                        </form>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
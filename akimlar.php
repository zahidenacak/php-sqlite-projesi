<?php
require_once __DIR__ . '/config/baglanti.php';

$db = get_db();

$seciliId = (int) ($_GET['id'] ?? 0);
$duzenleId = (int) ($_GET['duzenle'] ?? 0);
$formAcik = isset($_GET['yeni']) || $duzenleId > 0;

$mesaj = '';
$hata = '';

// Silme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'sil') {
    $silId = (int) ($_POST['id'] ?? 0);
    if ($silId > 0) {
        $stmt = $db->prepare("DELETE FROM akimlar WHERE id = :id");
        $stmt->execute([':id' => $silId]);
        header('Location: akimlar.php?durum=silindi');
        exit;
    }
}

// Ekleme veya Güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['islem'] ?? ''), ['ekle', 'guncelle'], true)) {
    $islem = $_POST['islem'];
    $id = (int) ($_POST['id'] ?? 0);
    $ad = trim($_POST['ad'] ?? '');
    $donem = trim($_POST['donem'] ?? '');
    $renk = trim($_POST['renk'] ?? '#2c5e4f');
    $kisaAciklama = trim($_POST['kisa_aciklama'] ?? '');
    $detayliBilgi = trim($_POST['detayli_bilgi'] ?? '');

    if ($ad === '' || $donem === '' || $kisaAciklama === '' || $detayliBilgi === '') {
        $hata = 'Lütfen akım adı, dönem aralığı, kısa açıklama ve detaylı bilgi alanlarını eksiksiz doldurun.';
        $formAcik = true;
    } else {
        try {
            if ($islem === 'guncelle' && $id > 0) {
                $stmt = $db->prepare("UPDATE akimlar
                    SET ad = :ad, donem = :donem, renk = :renk, kisa_aciklama = :kisa, detayli_bilgi = :detay
                    WHERE id = :id");
                $stmt->execute([
                    ':id' => $id,
                    ':ad' => $ad,
                    ':donem' => $donem,
                    ':renk' => $renk,
                    ':kisa' => $kisaAciklama,
                    ':detay' => $detayliBilgi,
                ]);
                header('Location: akimlar.php?id=' . $id . '&durum=guncellendi');
                exit;
            }

            if ($islem === 'ekle') {
                $stmt = $db->prepare("INSERT INTO akimlar (ad, donem, renk, kisa_aciklama, detayli_bilgi)
                    VALUES (:ad, :donem, :renk, :kisa, :detay)");
                $stmt->execute([
                    ':ad' => $ad,
                    ':donem' => $donem,
                    ':renk' => $renk,
                    ':kisa' => $kisaAciklama,
                    ':detay' => $detayliBilgi,
                ]);
                $yeniId = (int) $db->lastInsertId();
                header('Location: akimlar.php?id=' . $yeniId . '&durum=eklendi');
                exit;
            }
        } catch (PDOException $e) {
            $hata = str_contains($e->getMessage(), 'UNIQUE')
                ? 'Bu isimde bir sanat akımı zaten kayıtlı.'
                : 'İşlem sırasında bir veritabanı hatası oluştu.';
            $formAcik = true;
        }
    }
}

$duzenlenenAkim = null;
if ($duzenleId > 0) {
    $stmt = $db->prepare("SELECT * FROM akimlar WHERE id = :id");
    $stmt->execute([':id' => $duzenleId]);
    $duzenlenenAkim = $stmt->fetch() ?: null;
}

if (isset($_GET['durum'])) {
    $mesaj = match ($_GET['durum']) {
        'eklendi' => 'Yeni sanat akımı kataloğa eklendi.',
        'guncellendi' => 'Sanat akımı bilgileri güncellendi.',
        'silindi' => 'Sanat akımı kaydı silindi.',
        default => '',
    };
}

$akimlar = $db->query("SELECT a.*,
        (SELECT COUNT(*) FROM eserler e WHERE e.akim_id = a.id) AS eser_sayisi,
        (SELECT COUNT(*) FROM sanatcilar s WHERE s.ana_akim_id = a.id) AS sanatci_sayisi
    FROM akimlar a
    ORDER BY a.id ASC")->fetchAll();

$seciliAkim = null;
$akimSanatcilari = [];
if ($seciliId > 0) {
    foreach ($akimlar as $ak) {
        if ((int) $ak['id'] === $seciliId) {
            $seciliAkim = $ak;
            break;
        }
    }
    if ($seciliAkim) {
        $sStmt = $db->prepare("SELECT id, ad_soyad, ulke, dogum_olum FROM sanatcilar WHERE ana_akim_id = :id ORDER BY ad_soyad ASC");
        $sStmt->execute([':id' => $seciliId]);
        $akimSanatcilari = $sStmt->fetchAll();
    }
}

$sayfaBasligi = 'Sanat Akımları — Sanat Kataloğu';
$aktifSayfa = 'akimlar';
require_once __DIR__ . '/includes/header.php';
?>

<header class="gallery-header">
    <span class="eyebrow">Dönemler ve Üsluplar</span>
    <h1>Sanat Akımları</h1>
    <p class="subtitle">Toplam <?= count($akimlar) ?> sanat akımının tarihsel gelişimi, temel özellikleri ve temsilcileri</p>
</header>

<?php if ($mesaj !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($mesaj) ?></div>
<?php endif; ?>

<?php if ($hata !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($hata) ?></div>
<?php endif; ?>

<section class="card">
    <div class="section-header" style="margin-bottom: 0;">
        <h2 class="card-title">Sanat Akımı Yönetimi</h2>
        <button type="button" class="btn-accent" onclick="togglePanel('akimFormPanel')">
            <?= $duzenlenenAkim ? 'Düzenleme Formunu Aç / Kapat' : '+ Yeni Sanat Akımı Ekle' ?>
        </button>
    </div>

    <div id="akimFormPanel" class="collapsible-panel <?= $formAcik ? 'open' : '' ?>">
        <h3 class="card-title" style="margin-bottom: 14px;">
            <?= $duzenlenenAkim ? 'Sanat Akımını Düzenle: ' . htmlspecialchars($duzenlenenAkim['ad']) : 'Yeni Sanat Akımı Ekle' ?>
        </h3>

        <form method="post" action="akimlar.php">
            <input type="hidden" name="islem" value="<?= $duzenlenenAkim ? 'guncelle' : 'ekle' ?>">
            <?php if ($duzenlenenAkim): ?>
                <input type="hidden" name="id" value="<?= (int) $duzenlenenAkim['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Akım Adı</label>
                    <input type="text" name="ad" placeholder="Örn. Fovizm" value="<?= htmlspecialchars($duzenlenenAkim['ad'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Dönem Aralığı</label>
                    <input type="text" name="donem" placeholder="Örn. 1905 – 1910" value="<?= htmlspecialchars($duzenlenenAkim['donem'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Tema Rengi</label>
                    <input type="color" name="renk" style="height: 40px; padding: 4px;" value="<?= htmlspecialchars($duzenlenenAkim['renk'] ?? '#2c5e4f') ?>">
                </div>

                <div class="form-group full-span">
                    <label>Kısa Açıklama (Özet)</label>
                    <input type="text" name="kisa_aciklama" placeholder="Akımın temel özelliğini özetleyen tek cümle..." value="<?= htmlspecialchars($duzenlenenAkim['kisa_aciklama'] ?? '') ?>" required>
                </div>

                <div class="form-group full-span">
                    <label>Detaylı Tarihsel ve Sanatsal Bilgi</label>
                    <textarea name="detayli_bilgi" rows="4" placeholder="Akımın doğuşu, felsefesi, teknik özellikleri ve sanat tarihindeki yeri..." required><?= htmlspecialchars($duzenlenenAkim['detayli_bilgi'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <?= $duzenlenenAkim ? 'Değişiklikleri Kaydet' : 'Akımı Kaydet' ?>
                </button>
                <a href="akimlar.php<?= $seciliId > 0 ? '?id=' . $seciliId : '' ?>" class="btn-link btn-secondary">İptal</a>
            </div>
        </form>
    </div>
</section>

<?php if ($seciliAkim): ?>
    <section class="card" style="border-left: 5px solid <?= htmlspecialchars($seciliAkim['renk']) ?>;">
        <div class="section-header">
            <div>
                <span class="akim-tag" style="margin-bottom: 6px;"><?= htmlspecialchars($seciliAkim['donem']) ?></span>
                <h2 class="card-title" style="font-size: 1.75rem; color: <?= htmlspecialchars($seciliAkim['renk']) ?>;">
                    <?= htmlspecialchars($seciliAkim['ad']) ?>
                </h2>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="index.php?akim=<?= (int) $seciliAkim['id'] ?>" class="btn-link btn-primary">
                    Eserlerini Gör (<?= (int) $seciliAkim['eser_sayisi'] ?>)
                </a>
                <a href="akimlar.php?id=<?= (int) $seciliAkim['id'] ?>&duzenle=<?= (int) $seciliAkim['id'] ?>" class="btn-link btn-edit">Düzenle</a>
                <a href="akimlar.php" class="btn-link btn-secondary">Tüm Akımlar</a>
            </div>
        </div>

        <p style="font-weight: 600; color: var(--ink); margin-bottom: 10px;">
            <?= htmlspecialchars($seciliAkim['kisa_aciklama']) ?>
        </p>
        <p style="color: var(--muted); margin-bottom: 18px;">
            <?= nl2br(htmlspecialchars($seciliAkim['detayli_bilgi'])) ?>
        </p>

        <?php if (count($akimSanatcilari) > 0): ?>
            <div style="padding-top: 14px; border-top: 1px solid var(--border);">
                <strong style="font-size: 0.85rem; color: var(--muted); display: block; margin-bottom: 8px;">
                    Öne Çıkan Temsilciler (<?= count($akimSanatcilari) ?> sanatçı):
                </strong>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <?php foreach ($akimSanatcilari as $sn): ?>
                        <a href="sanatcilar.php?id=<?= (int) $sn['id'] ?>" class="btn-link btn-secondary" style="font-size: 0.82rem; padding: 6px 12px;">
                            <?= htmlspecialchars($sn['ad_soyad']) ?> (<?= htmlspecialchars($sn['ulke']) ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 18px;">
    <?php foreach ($akimlar as $ak): ?>
        <article class="card" style="margin-bottom: 0; border-left: 4px solid <?= htmlspecialchars($ak['renk']) ?>; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                    <span class="akim-tag"><?= htmlspecialchars($ak['donem']) ?></span>
                    <span style="font-size: 0.8rem; color: var(--muted);">
                        <?= (int) $ak['sanatci_sayisi'] ?> sanatçı • <?= (int) $ak['eser_sayisi'] ?> eser
                    </span>
                </div>
                <h3 class="card-title" style="color: <?= htmlspecialchars($ak['renk']) ?>; margin-bottom: 8px;">
                    <?= htmlspecialchars($ak['ad']) ?>
                </h3>
                <p style="font-size: 0.9rem; color: var(--muted); margin: 0 0 14px;">
                    <?= htmlspecialchars($ak['kisa_aciklama']) ?>
                </p>
            </div>

            <div class="actions-cell" style="padding-top: 12px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; gap: 6px;">
                    <a href="akimlar.php?id=<?= (int) $ak['id'] ?>" class="btn-link btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">Detaylı Bilgi</a>
                    <a href="index.php?akim=<?= (int) $ak['id'] ?>" class="btn-link btn-secondary" style="padding: 6px 12px; font-size: 0.8rem;">Eserler</a>
                </div>

                <div>
                    <button type="button" class="btn-manage" onclick="toggleRowActions(this)">Düzenle / Sil</button>
                    <div class="row-action-buttons">
                        <a href="akimlar.php?duzenle=<?= (int) $ak['id'] ?>" class="btn-link btn-edit">Düzenle</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Bu akımı silmek bağlı eserleri de silecektir. Emin misiniz?');">
                            <input type="hidden" name="islem" value="sil">
                            <input type="hidden" name="id" value="<?= (int) $ak['id'] ?>">
                            <button type="submit" class="btn-delete">Sil</button>
                        </form>
                    </div>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
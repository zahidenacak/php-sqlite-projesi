<?php
require_once __DIR__ . '/config/baglanti.php';

$db = get_db();

$akimlar = $db->query("SELECT * FROM akimlar ORDER BY id ASC")->fetchAll();
$akimMap = [];
foreach ($akimlar as $a) {
    $akimMap[(int) $a['id']] = $a;
}

$sanatcilar = $db->query("SELECT id, ad_soyad, ana_akim_id FROM sanatcilar ORDER BY ad_soyad ASC")->fetchAll();
$muzeler = $db->query("SELECT id, ad, sehir, ulke FROM muzeler ORDER BY ad ASC")->fetchAll();

$seciliAkimId = (int) ($_GET['akim'] ?? 0);
if ($seciliAkimId > 0 && !isset($akimMap[$seciliAkimId])) {
    $seciliAkimId = 0;
}

$arama = trim($_GET['q'] ?? '');
$tumunuGoster = isset($_GET['tumunu']);

$mesaj = '';
$hata = '';
$formAcik = false;

// Silme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'sil') {
    $silId = (int) ($_POST['id'] ?? 0);
    $donusAkim = (int) ($_POST['donus_akim'] ?? 0);
    $donusArama = trim($_POST['donus_arama'] ?? '');

    if ($silId > 0) {
        $stmt = $db->prepare("DELETE FROM eserler WHERE id = :id");
        $stmt->execute([':id' => $silId]);

        $params = ['durum' => 'silindi'];
        if ($donusAkim > 0) {
            $params['akim'] = $donusAkim;
        }
        if ($donusArama !== '') {
            $params['q'] = $donusArama;
        }
        header('Location: index.php?' . http_build_query($params));
        exit;
    }
}

// Ekleme veya Güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['islem'] ?? ''), ['ekle', 'guncelle'], true)) {
    $islem = $_POST['islem'];
    $id = (int) ($_POST['id'] ?? 0);
    $akimId = (int) ($_POST['akim_id'] ?? 0);
    $sanatciId = (int) ($_POST['sanatci_id'] ?? 0);
    $muzeId = (int) ($_POST['muze_id'] ?? 0);
    $orijinalAd = trim($_POST['orijinal_ad'] ?? '');
    $turkceAd = trim($_POST['turkce_ad'] ?? '');
    $yil = (int) ($_POST['yil'] ?? 0);
    $teknik = trim($_POST['teknik'] ?? 'Tuval üzerine yağlıboya');

    // Listede yoksa yeni akım oluştur
    $yeniAkimAd = trim($_POST['yeni_akim_ad'] ?? '');
    $yeniAkimDonem = trim($_POST['yeni_akim_donem'] ?? '');
    if ($yeniAkimAd !== '') {
        $akimBul = $db->prepare("SELECT id FROM akimlar WHERE LOWER(ad) = LOWER(:ad)");
        $akimBul->execute([':ad' => $yeniAkimAd]);
        $varOlanAkimId = $akimBul->fetchColumn();

        if ($varOlanAkimId) {
            $akimId = (int) $varOlanAkimId;
        } else {
            $akimEkle = $db->prepare("INSERT INTO akimlar (ad, donem, renk, kisa_aciklama, detayli_bilgi) VALUES (:ad, :donem, :renk, :kisa, :detay)");
            $akimEkle->execute([
                ':ad' => $yeniAkimAd,
                ':donem' => $yeniAkimDonem !== '' ? $yeniAkimDonem : 'Belirtilmedi',
                ':renk' => '#4a6b5d',
                ':kisa' => $yeniAkimAd . ' sanat akımına ait seçkin eserler.',
                ':detay' => $yeniAkimAd . ' akımı hakkında detaylı açıklamayı Sanat Akımları sayfasından düzenleyebilirsiniz.',
            ]);
            $akimId = (int) $db->lastInsertId();
        }
    }

    // Listede yoksa yeni sanatçı oluştur
    $yeniSanatciAd = trim($_POST['yeni_sanatci_ad'] ?? '');
    $yeniSanatciUlke = trim($_POST['yeni_sanatci_ulke'] ?? '');
    if ($yeniSanatciAd !== '') {
        $sanatciBul = $db->prepare("SELECT id FROM sanatcilar WHERE LOWER(ad_soyad) = LOWER(:ad)");
        $sanatciBul->execute([':ad' => $yeniSanatciAd]);
        $varOlanSanatciId = $sanatciBul->fetchColumn();

        if ($varOlanSanatciId) {
            $sanatciId = (int) $varOlanSanatciId;
        } else {
            $sanatciEkle = $db->prepare("INSERT INTO sanatcilar (ad_soyad, ulke, dogum_olum, ana_akim_id, biyografi) VALUES (:ad, :ulke, :yil, :akim_id, :bio)");
            $sanatciEkle->execute([
                ':ad' => $yeniSanatciAd,
                ':ulke' => $yeniSanatciUlke !== '' ? $yeniSanatciUlke : 'Belirtilmedi',
                ':yil' => 'Belirtilmedi',
                ':akim_id' => $akimId > 0 ? $akimId : null,
                ':bio' => $yeniSanatciAd . ' biyografisini Sanatçılar sayfasından düzenleyebilirsiniz.',
            ]);
            $sanatciId = (int) $db->lastInsertId();
        }
    }

    // Listede yoksa yeni müze oluştur
    $yeniMuzeAd = trim($_POST['yeni_muze_ad'] ?? '');
    $yeniMuzeSehir = trim($_POST['yeni_muze_sehir'] ?? '');
    $yeniMuzeUlke = trim($_POST['yeni_muze_ulke'] ?? '');
    if ($yeniMuzeAd !== '' && $yeniMuzeSehir !== '' && $yeniMuzeUlke !== '') {
        $muzeBul = $db->prepare("SELECT id FROM muzeler WHERE LOWER(ad) = LOWER(:ad)");
        $muzeBul->execute([':ad' => $yeniMuzeAd]);
        $varOlanMuzeId = $muzeBul->fetchColumn();

        if ($varOlanMuzeId) {
            $muzeId = (int) $varOlanMuzeId;
        } else {
            $muzeEkle = $db->prepare("INSERT INTO muzeler (ad, sehir, ulke) VALUES (:ad, :sehir, :ulke)");
            $muzeEkle->execute([
                ':ad' => $yeniMuzeAd,
                ':sehir' => $yeniMuzeSehir,
                ':ulke' => $yeniMuzeUlke,
            ]);
            $muzeId = (int) $db->lastInsertId();
        }
    }

    if ($akimId <= 0 || $sanatciId <= 0 || $muzeId <= 0 || $orijinalAd === '' || $turkceAd === '' || $yil < 1200 || $yil > 2026) {
        $hata = 'Lütfen akım, sanatçı, müze, eser adları ve geçerli bir yıl (1200–2026) bilgilerini eksiksiz girin.';
        $formAcik = true;
    } else {
        try {
            if ($islem === 'guncelle' && $id > 0) {
                $stmt = $db->prepare("UPDATE eserler
                    SET akim_id = :akim_id, sanatci_id = :sanatci_id, muze_id = :muze_id,
                        orijinal_ad = :orijinal_ad, turkce_ad = :turkce_ad, yil = :yil, teknik = :teknik
                    WHERE id = :id");
                $stmt->execute([
                    ':id' => $id,
                    ':akim_id' => $akimId,
                    ':sanatci_id' => $sanatciId,
                    ':muze_id' => $muzeId,
                    ':orijinal_ad' => $orijinalAd,
                    ':turkce_ad' => $turkceAd,
                    ':yil' => $yil,
                    ':teknik' => $teknik !== '' ? $teknik : 'Tuval üzerine yağlıboya',
                ]);
                header('Location: index.php?akim=' . $akimId . '&durum=guncellendi');
                exit;
            }

            if ($islem === 'ekle') {
                $kontrolStmt = $db->prepare("SELECT COUNT(*) FROM eserler
                    WHERE sanatci_id = :sanatci_id
                      AND LOWER(orijinal_ad) = LOWER(:orijinal_ad)
                      AND yil = :yil");
                $kontrolStmt->execute([
                    ':sanatci_id' => $sanatciId,
                    ':orijinal_ad' => $orijinalAd,
                    ':yil' => $yil,
                ]);

                if ((int) $kontrolStmt->fetchColumn() > 0) {
                    $hata = 'Bu sanatçıya ait bu eser koleksiyonda zaten mevcut.';
                    $formAcik = true;
                } else {
                    $stmt = $db->prepare("INSERT INTO eserler (akim_id, sanatci_id, muze_id, orijinal_ad, turkce_ad, yil, teknik)
                        VALUES (:akim_id, :sanatci_id, :muze_id, :orijinal_ad, :turkce_ad, :yil, :teknik)");
                    $stmt->execute([
                        ':akim_id' => $akimId,
                        ':sanatci_id' => $sanatciId,
                        ':muze_id' => $muzeId,
                        ':orijinal_ad' => $orijinalAd,
                        ':turkce_ad' => $turkceAd,
                        ':yil' => $yil,
                        ':teknik' => $teknik !== '' ? $teknik : 'Tuval üzerine yağlıboya',
                    ]);
                    header('Location: index.php?akim=' . $akimId . '&durum=eklendi');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $hata = str_contains($e->getMessage(), 'UNIQUE')
                ? 'Bu eser koleksiyonda zaten mevcut.'
                : 'Veritabanı işlemi sırasında bir hata oluştu.';
            $formAcik = true;
        }
    }
}

// Düzenlenecek kaydı getir
$duzenlenenEser = null;
if (isset($_GET['duzenle'])) {
    $duzenleId = (int) $_GET['duzenle'];
    if ($duzenleId > 0) {
        $stmt = $db->prepare("SELECT * FROM eserler WHERE id = :id");
        $stmt->execute([':id' => $duzenleId]);
        $duzenlenenEser = $stmt->fetch() ?: null;
        if ($duzenlenenEser) {
            $formAcik = true;
            if ($seciliAkimId === 0) {
                $seciliAkimId = (int) $duzenlenenEser['akim_id'];
            }
        }
    }
}

if (isset($_GET['durum'])) {
    $mesaj = match ($_GET['durum']) {
        'eklendi' => 'Yeni eser koleksiyona eklendi.',
        'guncellendi' => 'Eser bilgileri güncellendi.',
        'silindi' => 'Eser kaydı koleksiyondan kaldırıldı.',
        default => '',
    };
}

// Akım bazlı eser sayıları
$sayacSorgu = $db->query("SELECT akim_id, COUNT(*) AS adet FROM eserler GROUP BY akim_id")->fetchAll();
$akimSayilari = [];
$toplamEser = 0;
foreach ($sayacSorgu as $satir) {
    $akimSayilari[(int) $satir['akim_id']] = (int) $satir['adet'];
    $toplamEser += (int) $satir['adet'];
}

// Eserleri JOIN ile getir
$eserler = [];
$listeAktif = ($seciliAkimId > 0 || $arama !== '' || $tumunuGoster);

if ($listeAktif) {
    $sql = "SELECT
                e.id,
                e.orijinal_ad,
                e.turkce_ad,
                e.yil,
                e.teknik,
                a.id AS akim_id,
                a.ad AS akim_ad,
                a.renk AS akim_renk,
                s.id AS sanatci_id,
                s.ad_soyad AS sanatci_ad,
                m.ad AS muze_ad,
                m.sehir AS muze_sehir,
                m.ulke AS muze_ulke
            FROM eserler e
            INNER JOIN akimlar a ON e.akim_id = a.id
            INNER JOIN sanatcilar s ON e.sanatci_id = s.id
            INNER JOIN muzeler m ON e.muze_id = m.id
            WHERE 1=1";

    $params = [];

    if ($seciliAkimId > 0) {
        $sql .= " AND e.akim_id = :akim_id";
        $params[':akim_id'] = $seciliAkimId;
    }

    if ($arama !== '') {
        $sql .= " AND (
            e.orijinal_ad LIKE :q
            OR e.turkce_ad LIKE :q
            OR s.ad_soyad LIKE :q
            OR a.ad LIKE :q
            OR m.ad LIKE :q
            OR m.sehir LIKE :q
            OR CAST(e.yil AS TEXT) LIKE :q
        )";
        $params[':q'] = '%' . $arama . '%';
    }

    $sql .= " ORDER BY e.yil ASC, e.id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $eserler = $stmt->fetchAll();
}

$aktifAkim = $seciliAkimId > 0 ? $akimMap[$seciliAkimId] : null;
$aktifRenk = $aktifAkim ? $aktifAkim['renk'] : '#2c5e4f';

$sayfaBasligi = 'Sanat Kataloğu';
$aktifSayfa = 'eserler';
require_once __DIR__ . '/includes/header.php';
?>

<style>
    :root {
        --active-accent: <?= htmlspecialchars($aktifRenk) ?>;
    }
</style>

<header class="gallery-header">
    <span class="eyebrow">Dijital Sanat Koleksiyonu</span>
    <h1>Sanat Kataloğu</h1>
    <p class="subtitle">
        <?= count($akimlar) ?> sanat akımı • <?= count($sanatcilar) ?> sanatçı • <?= count($muzeler) ?> müze • Arşivde toplam <?= $toplamEser ?> eser
    </p>
</header>

<?php if ($mesaj !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($mesaj) ?></div>
<?php endif; ?>

<?php if ($hata !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($hata) ?></div>
<?php endif; ?>

<!-- Arama ve Açılır Ekleme Çubuğu -->
<section class="card">
    <div class="toolbar">
        <form method="get" action="index.php" class="search-form">
            <?php if ($seciliAkimId > 0): ?>
                <input type="hidden" name="akim" value="<?= $seciliAkimId ?>">
            <?php endif; ?>
            <input
                type="text"
                name="q"
                placeholder="Eser adı, sanatçı, müze, şehir veya yıl ara..."
                value="<?= htmlspecialchars($arama) ?>"
            >
            <button type="submit" class="btn-primary">Ara</button>
            <?php if ($arama !== ''): ?>
                <a href="index.php<?= $seciliAkimId > 0 ? '?akim=' . $seciliAkimId : '' ?>" class="btn-link btn-secondary">Temizle</a>
            <?php endif; ?>
        </form>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="index.php?tumunu=1" class="btn-link btn-secondary">Tüm Eserler (<?= $toplamEser ?>)</a>
            <button type="button" class="btn-accent" onclick="togglePanel('eserFormPanel')">
                <?= $duzenlenenEser ? 'Düzenleme Formunu Aç / Kapat' : '+ Yeni Eser Ekle' ?>
            </button>
        </div>
    </div>

    <div id="eserFormPanel" class="collapsible-panel <?= $formAcik ? 'open' : '' ?>">
        <h3 class="card-title" style="margin-bottom: 14px;">
            <?= $duzenlenenEser ? 'Eser Kaydını Düzenle (#' . (int) $duzenlenenEser['id'] . ')' : 'Koleksiyona Yeni Eser Ekle' ?>
        </h3>

        <form method="post" action="index.php">
            <input type="hidden" name="islem" value="<?= $duzenlenenEser ? 'guncelle' : 'ekle' ?>">
            <?php if ($duzenlenenEser): ?>
                <input type="hidden" name="id" value="<?= (int) $duzenlenenEser['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Sanat Akımı</label>
                    <?php $formAkim = (int) ($duzenlenenEser['akim_id'] ?? ($seciliAkimId > 0 ? $seciliAkimId : ($akimlar[0]['id'] ?? 1))); ?>
                    <select name="akim_id">
                        <?php foreach ($akimlar as $ak): ?>
                            <option value="<?= (int) $ak['id'] ?>" <?= $formAkim === (int) $ak['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ak['ad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sanatçı</label>
                    <?php $formSanatci = (int) ($duzenlenenEser['sanatci_id'] ?? 0); ?>
                    <select name="sanatci_id">
                        <option value="">-- Sanatçı Seçin --</option>
                        <?php foreach ($sanatcilar as $sn): ?>
                            <option value="<?= (int) $sn['id'] ?>" <?= $formSanatci === (int) $sn['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sn['ad_soyad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sergilendiği Müze</label>
                    <?php $formMuze = (int) ($duzenlenenEser['muze_id'] ?? 0); ?>
                    <select name="muze_id">
                        <option value="">-- Müze Seçin --</option>
                        <?php foreach ($muzeler as $mz): ?>
                            <option value="<?= (int) $mz['id'] ?>" <?= $formMuze === (int) $mz['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mz['ad']) ?> (<?= htmlspecialchars($mz['sehir']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Orijinal Eser Adı</label>
                    <input type="text" name="orijinal_ad" placeholder="Örn. Impression, soleil levant" value="<?= htmlspecialchars($duzenlenenEser['orijinal_ad'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Türkçe Eser Adı</label>
                    <input type="text" name="turkce_ad" placeholder="Örn. İzlenim: Gün Doğumu" value="<?= htmlspecialchars($duzenlenenEser['turkce_ad'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Yapım Yılı</label>
                    <input type="number" name="yil" min="1200" max="2026" placeholder="1872" value="<?= htmlspecialchars((string) ($duzenlenenEser['yil'] ?? '')) ?>" required>
                </div>

                <div class="form-group">
                    <label>Teknik / Malzeme</label>
                    <input type="text" name="teknik" placeholder="Tuval üzerine yağlıboya" value="<?= htmlspecialchars($duzenlenenEser['teknik'] ?? 'Tuval üzerine yağlıboya') ?>">
                </div>

                <div class="form-group">
                    <label>Listede Yoksa Yeni Akım (Opsiyonel)</label>
                    <div style="display: grid; grid-template-columns: 1.3fr 1fr; gap: 6px;">
                        <input type="text" name="yeni_akim_ad" placeholder="Akım adı">
                        <input type="text" name="yeni_akim_donem" placeholder="1910 – 1930">
                    </div>
                </div>

                <div class="form-group">
                    <label>Listede Yoksa Yeni Sanatçı (Opsiyonel)</label>
                    <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 6px;">
                        <input type="text" name="yeni_sanatci_ad" placeholder="Ad Soyad">
                        <input type="text" name="yeni_sanatci_ulke" placeholder="Ülke">
                    </div>
                </div>

                <div class="form-group full-span">
                    <label>Listede Yoksa Yeni Müze Ekle (Opsiyonel: Müze Adı / Şehir / Ülke)</label>
                    <div style="display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 8px;">
                        <input type="text" name="yeni_muze_ad" placeholder="Müze adı">
                        <input type="text" name="yeni_muze_sehir" placeholder="Şehir">
                        <input type="text" name="yeni_muze_ulke" placeholder="Ülke">
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <?= $duzenlenenEser ? 'Değişiklikleri Kaydet' : 'Eseri Koleksiyona Ekle' ?>
                </button>
                <a href="index.php<?= $seciliAkimId > 0 ? '?akim=' . $seciliAkimId : '' ?>" class="btn-link btn-secondary">İptal</a>
            </div>
        </form>
    </div>
</section>

<!-- Sanat Akımı Kartları -->
<section class="card">
    <div class="section-header">
        <h2 class="card-title">Sanat Akımına Göre Filtrele</h2>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="akimlar.php?yeni=1" class="btn-link btn-secondary" style="padding: 6px 12px; font-size: 0.82rem;">+ Yeni Akım Ekle</a>
            <?php if ($listeAktif): ?>
                <a href="index.php" class="btn-link btn-secondary" style="padding: 6px 12px; font-size: 0.82rem;">Seçimi Temizle</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="movement-grid">
        <?php foreach ($akimlar as $ak): ?>
            <?php $akId = (int) $ak['id']; ?>
            <a
                href="index.php?akim=<?= $akId ?>"
                class="movement-card <?= $seciliAkimId === $akId ? 'active' : '' ?>"
                style="--card-accent: <?= htmlspecialchars($ak['renk']) ?>;"
            >
                <div>
                    <div class="movement-name"><?= htmlspecialchars($ak['ad']) ?></div>
                    <div class="movement-period"><?= htmlspecialchars($ak['donem']) ?></div>
                </div>
                <span class="movement-badge"><?= $akimSayilari[$akId] ?? 0 ?> eser</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Eser Listesi -->
<section class="card">
    <?php if (!$listeAktif): ?>
        <div class="empty-state">
            <div class="empty-state-title">Bir Sergi Salonu Seçin veya Arama Yapın</div>
            Eserleri ve bulundukları müzeleri görmek için yukarıdan bir <strong>sanat akımı</strong> seçin, <strong>arama</strong> yapın veya <strong>Tüm Eserler</strong> tuşuna basın.
        </div>
    <?php else: ?>
        <?php if ($aktifAkim): ?>
            <div class="exhibition-banner">
                <div>
                    <h2 class="exhibition-title"><?= htmlspecialchars($aktifAkim['ad']) ?></h2>
                    <p class="exhibition-desc"><?= htmlspecialchars($aktifAkim['kisa_aciklama']) ?></p>
                </div>
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                    <span class="exhibition-pill"><?= htmlspecialchars($aktifAkim['donem']) ?> • <?= count($eserler) ?> eser</span>
                    <a href="akimlar.php?id=<?= (int) $aktifAkim['id'] ?>" class="btn-link btn-secondary">Akım Detayı</a>
                </div>
            </div>
        <?php else: ?>
            <div class="section-header">
                <h2 class="card-title">
                    <?= $arama !== '' ? '“' . htmlspecialchars($arama) . '” için Arama Sonuçları' : 'Tüm Koleksiyon Eserleri' ?>
                </h2>
                <span class="akim-tag"><?= count($eserler) ?> kayıt bulundu</span>
            </div>
        <?php endif; ?>

        <?php if (count($eserler) === 0): ?>
            <div class="empty-state">Aradığınız kriterlere uygun eser bulunamadı.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Sanatçı</th>
                            <th>Orijinal Eser Adı</th>
                            <th>Türkçe Adı</th>
                            <th>Akım</th>
                            <th>Müze / Şehir</th>
                            <th>Yıl</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eserler as $eser): ?>
                            <tr>
                                <td class="col-id">#<?= (int) $eser['id'] ?></td>
                                <td class="col-artist">
                                    <a href="sanatcilar.php?id=<?= (int) $eser['sanatci_id'] ?>">
                                        <?= htmlspecialchars($eser['sanatci_ad']) ?>
                                    </a>
                                </td>
                                <td class="col-original">
                                    <?= htmlspecialchars($eser['orijinal_ad']) ?>
                                    <div style="font-family: inherit; font-style: normal; font-size: 0.76rem; color: var(--muted);">
                                        <?= htmlspecialchars($eser['teknik']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($eser['turkce_ad']) ?></td>
                                <td>
                                    <a href="index.php?akim=<?= (int) $eser['akim_id'] ?>" class="akim-tag" style="text-decoration: none;">
                                        <?= htmlspecialchars($eser['akim_ad']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="museum-info">
                                        <span class="museum-name"><?= htmlspecialchars($eser['muze_ad']) ?></span>
                                        <span class="museum-loc"><?= htmlspecialchars($eser['muze_sehir']) ?>, <?= htmlspecialchars($eser['muze_ulke']) ?></span>
                                    </div>
                                </td>
                                <td><span class="year-tag"><?= (int) $eser['yil'] ?></span></td>
                                <td class="actions-cell">
                                    <button type="button" class="btn-manage" onclick="toggleRowActions(this)">Düzenle / Sil</button>
                                    <div class="row-action-buttons">
                                        <a href="index.php?<?= http_build_query(array_filter(['akim' => $seciliAkimId, 'q' => $arama, 'duzenle' => (int) $eser['id']])) ?>" class="btn-link btn-edit">Düzenle</a>
                                        <form method="post" class="inline-form" onsubmit="return confirm('Bu eseri silmek istediğinize emin misiniz?');">
                                            <input type="hidden" name="islem" value="sil">
                                            <input type="hidden" name="id" value="<?= (int) $eser['id'] ?>">
                                            <input type="hidden" name="donus_akim" value="<?= $seciliAkimId ?>">
                                            <input type="hidden" name="donus_arama" value="<?= htmlspecialchars($arama) ?>">
                                            <button type="submit" class="btn-delete">Sil</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
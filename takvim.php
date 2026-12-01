<?php
// takvim.php
$pdo = new PDO('sqlite:' . __DIR__ . '/database/sanat_akimlari.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tablodaki mevcut sütunları otomatik algıla
$tabloBilgisi = $pdo->query("PRAGMA table_info(etkinlikler)")->fetchAll(PDO::FETCH_ASSOC);
$mevcutSutunlar = array_column($tabloBilgisi, 'name');

$urlSutunu = null;
foreach (['detay_url', 'link', 'url', 'kaynak_url'] as $aday) {
    if (in_array($aday, $mevcutSutunlar, true)) {
        $urlSutunu = $aday;
        break;
    }
}

// Yeni etkinlik ekleme ve silme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'ekle' && trim($_POST['baslik'] ?? '') !== '') {
        $veri = [
            'baslik'           => trim($_POST['baslik']),
            'tur'              => trim($_POST['tur'] ?? 'Sergi'),
            'sehir'            => trim($_POST['sehir'] ?? 'Ankara'),
            'mekan'            => trim($_POST['mekan'] ?? ''),
            'baslangic_tarihi' => trim($_POST['baslangic_tarihi'] ?? date('Y-m-d')),
            'bitis_tarihi'     => trim($_POST['bitis_tarihi'] ?? ($_POST['baslangic_tarihi'] ?? date('Y-m-d'))),
            'aciklama'         => trim($_POST['aciklama'] ?? '')
        ];

        $eklenecek = [];
        foreach ($tabloBilgisi as $col) {
            $ad = $col['name'];
            if ($col['pk'] == 1) continue;
            if (isset($veri[$ad])) {
                $eklenecek[$ad] = $veri[$ad];
            } elseif ($col['notnull'] == 1 && $col['dflt_value'] === null) {
                $eklenecek[$ad] = 'Belirtilmemiş';
            }
        }

        $sutunAdlari = implode(', ', array_keys($eklenecek));
        $soruIsaretleri = implode(', ', array_fill(0, count($eklenecek), '?'));
        $pdo->prepare("INSERT INTO etkinlikler ($sutunAdlari) VALUES ($soruIsaretleri)")->execute(array_values($eklenecek));

        header('Location: takvim.php');
        exit;
    }

    if ($islem === 'sil' && !empty($_POST['id'])) {
        $pdo->prepare("DELETE FROM etkinlikler WHERE id = ?")->execute([(int)$_POST['id']]);
        header('Location: takvim.php');
        exit;
    }
}

// Filtre değerleri
$arama = trim($_GET['arama'] ?? '');
$sehir = trim($_GET['sehir'] ?? '');
$tur   = trim($_GET['tur'] ?? '');
$tarih = trim($_GET['tarih'] ?? '');

// Açılır listeler için temiz şehir ve tür listesi
$sehirler = $pdo->query("SELECT DISTINCT TRIM(sehir) FROM etkinlikler WHERE sehir IS NOT NULL AND TRIM(sehir) != '' AND TRIM(sehir) NOT GLOB '[0-9]*' ORDER BY 1 ASC")->fetchAll(PDO::FETCH_COLUMN);
$turler   = $pdo->query("SELECT DISTINCT TRIM(tur) FROM etkinlikler WHERE tur IS NOT NULL AND TRIM(tur) != '' AND TRIM(tur) NOT GLOB '[0-9]*' ORDER BY 1 ASC")->fetchAll(PDO::FETCH_COLUMN);

// SQL filtre koşulları
$kosullar = ["1=1"];
$params = [];

if ($arama !== '') {
    $kosullar[] = "(baslik LIKE :arama OR mekan LIKE :arama OR sehir LIKE :arama)";
    $params[':arama'] = '%' . $arama . '%';
}
if ($sehir !== '') {
    $kosullar[] = "LOWER(TRIM(sehir)) = LOWER(TRIM(:sehir))";
    $params[':sehir'] = $sehir;
}
if ($tur !== '') {
    $kosullar[] = "LOWER(TRIM(tur)) = LOWER(TRIM(:tur))";
    $params[':tur'] = $tur;
}
if ($tarih !== '') {
    $trTarih = date('d.m.Y', strtotime($tarih));
    $kosullar[] = "((baslangic_tarihi <= :t_iso AND bitis_tarihi >= :t_iso) OR baslangic_tarihi LIKE :t_iso_like OR baslangic_tarihi LIKE :t_tr_like)";
    $params[':t_iso'] = $tarih;
    $params[':t_iso_like'] = '%' . $tarih . '%';
    $params[':t_tr_like']  = '%' . $trTarih . '%';
}

$whereSql = implode(' AND ', $kosullar);

// Sayfalama hesaplamaları (Sayfa başına 18 kart = 6 satır x 3 sütun)
$sayfaBasina = 18;
$aktifSayfa = max(1, (int)($_GET['sayfa'] ?? 1));

$sayacStmt = $pdo->prepare("SELECT COUNT(*) FROM etkinlikler WHERE $whereSql");
$sayacStmt->execute($params);
$toplamKayit = (int)$sayacStmt->fetchColumn();

$toplamSayfa = max(1, (int)ceil($toplamKayit / $sayfaBasina));
if ($aktifSayfa > $toplamSayfa) {
    $aktifSayfa = $toplamSayfa;
}
$baslangicKayit = ($aktifSayfa - 1) * $sayfaBasina;

// Yalnızca ilgili sayfanın 18 kaydını çek
$sql = "SELECT * FROM etkinlikler WHERE $whereSql ORDER BY baslangic_tarihi ASC, id DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $sayfaBasina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $baslangicKayit, PDO::PARAM_INT);
$stmt->execute();
$etkinlikler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Sayfa geçişlerinde mevcut filtreleri koruyan bağlantı üretici
function sayfaLinki(int $sayfaNo): string {
    $sorgu = $_GET;
    $sorgu['sayfa'] = $sayfaNo;
    return 'takvim.php?' . http_build_query($sorgu);
}

if (file_exists(__DIR__ . '/includes/header.php')) {
    require_once __DIR__ . '/includes/header.php';
}
?>

<style>
    .takvim-alan { max-width: 1260px; margin: 0 auto; padding: 32px 20px 60px; color: #1f1e1b; }
    .takvim-baslik { text-align: center; margin-bottom: 26px; }
    .takvim-baslik small { color: #9c7a44; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; }
    .takvim-baslik h1 { font-size: 36px; margin: 6px 0; }
    .takvim-baslik p { color: #6b655c; margin: 0; }

    /* Tek Satırlık Sade Filtre Çubuğu */
    .filtre-cubugu {
        background: #fff; border: 1px solid #e4dfd5; border-radius: 12px;
        padding: 14px; margin-bottom: 22px;
        display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
    }
    .filtre-cubugu input[type="text"] { flex: 1; min-width: 210px; padding: 9px 12px; border: 1px solid #dcd5c9; border-radius: 8px; }
    .filtre-cubugu select, .filtre-cubugu input[type="date"] { padding: 9px 12px; border: 1px solid #dcd5c9; border-radius: 8px; background: #fdfcfa; }
    .btn-siyah { background: #1f1e1b; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: 500; }
    .btn-altin { background: #9c7a44; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: 500; }
    .btn-gri { background: #f3efe6; color: #1f1e1b; border: 1px solid #dcd5c9; padding: 9px 14px; border-radius: 8px; text-decoration: none; font-size: 14px; }

    /* Satır ve Sütunlu Kart Düzeni (3 Sütun) */
    .kart-izgara { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .kart {
        background: #fff; border: 1px solid #e4dfd5; border-left: 4px solid #9c7a44;
        border-radius: 12px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between;
    }
    .rozetler { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; font-size: 12px; }
    .rozet { padding: 3px 9px; border-radius: 999px; font-weight: 600; background: #f3efe6; color: #5c5346; }
    .rozet.durum { background: #e6f2ec; color: #246143; }
    .kart h3 { font-size: 18px; margin: 0 0 8px; line-height: 1.35; }
    .kart-yer { font-size: 13px; font-weight: 600; color: #9c7a44; margin-bottom: 8px; }
    .kart-ozet { font-size: 13px; color: #5e5951; margin: 0 0 14px; line-height: 1.45; }
    .kart-alt { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f0ece3; padding-top: 10px; }

    /* Sayfalama Çubuğu */
    .sayfalama {
        display: flex; justify-content: center; align-items: center; flex-wrap: wrap;
        gap: 6px; margin-top: 32px;
    }
    .sayfa-btn {
        padding: 8px 13px; border-radius: 8px; border: 1px solid #dcd5c9;
        background: #fff; color: #1f1e1b; text-decoration: none; font-size: 14px; font-weight: 500;
    }
    .sayfa-btn:hover { background: #f3efe6; }
    .sayfa-btn.aktif { background: #1f1e1b; color: #fff; border-color: #1f1e1b; }
    .sayfa-nokta { padding: 6px 4px; color: #8c8478; }

    .ekle-kutu { display: none; background: #fff; border: 1px solid #e4dfd5; border-radius: 12px; padding: 18px; margin-bottom: 22px; }
    .ekle-kutu.acik { display: block; }
    .ekle-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .ekle-grid input { width: 100%; padding: 8px 10px; border: 1px solid #dcd5c9; border-radius: 8px; }

    @media (max-width: 980px) { .kart-izgara, .ekle-grid { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 640px) { .kart-izgara, .ekle-grid { grid-template-columns: 1fr; } }
</style>

<div class="takvim-alan">
    <div class="takvim-baslik">
        <small>Sergiler, Sempozyumlar ve Kültür Ajandası</small>
        <h1>Sanat Takvimi</h1>
        <p>Güncel müze sergileri, akademik sempozyumlar ve sanat etkinlikleri programı</p>
    </div>

    <!-- Tek Satırlık Arama ve Filtreleme Formu -->
    <form method="GET" action="takvim.php" class="filtre-cubugu">
        <input type="text" name="arama" value="<?= htmlspecialchars($arama) ?>" placeholder="Etkinlik adı veya mekân ara...">
        <button type="submit" class="btn-siyah">Ara</button>

        <select name="sehir">
            <option value="">Tüm Şehirler</option>
            <?php foreach ($sehirler as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $sehir === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="tur">
            <option value="">Tüm Türler</option>
            <?php foreach ($turler as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $tur === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="tarih" value="<?= htmlspecialchars($tarih) ?>">

        <button type="submit" class="btn-siyah">Filtrele</button>
        <?php if ($arama !== '' || $sehir !== '' || $tur !== '' || $tarih !== ''): ?>
            <a href="takvim.php" class="btn-gri">Temizle</a>
        <?php endif; ?>
        <button type="button" class="btn-altin" onclick="document.getElementById('ekleKutu').classList.toggle('acik')">+ Yeni Etkinlik</button>
    </form>

    <!-- Yeni Etkinlik Ekleme Formu -->
    <div id="ekleKutu" class="ekle-kutu">
        <form method="POST" action="takvim.php">
            <input type="hidden" name="islem" value="ekle">
            <div class="ekle-grid">
                <input type="text" name="baslik" placeholder="Etkinlik Adı *" required>
                <input type="text" name="tur" placeholder="Tür (Sergi, Konser...)" required>
                <input type="text" name="sehir" placeholder="Şehir (Ankara, İstanbul...)" required>
                <input type="text" name="mekan" placeholder="Mekân *" required>
                <input type="date" name="baslangic_tarihi" required>
                <input type="date" name="bitis_tarihi" required>
            </div>
            <div style="margin-top:10px; display:flex; gap:10px;">
                <input type="text" name="aciklama" placeholder="Kısa açıklama" style="flex:1; padding:8px 10px; border:1px solid #dcd5c9; border-radius:8px;">
                <button type="submit" class="btn-siyah">Kaydet</button>
            </div>
        </form>
    </div>

    <p style="font-size:13px; color:#6b655c; margin-bottom:14px;">
        Toplam <strong><?= $toplamKayit ?></strong> etkinlikten
        <strong><?= $toplamKayit > 0 ? ($baslangicKayit + 1) : 0 ?>–<?= min($baslangicKayit + $sayfaBasina, $toplamKayit) ?></strong>
        arası gösteriliyor (Sayfa <?= $aktifSayfa ?> / <?= $toplamSayfa ?>).
    </p>

    <?php if (empty($etkinlikler)): ?>
        <div class="filtre-cubugu" style="justify-content:center; padding:32px;">
            Arama kriterlerine uygun etkinlik bulunamadı.
        </div>
    <?php else: ?>
        <div class="kart-izgara">
            <?php foreach ($etkinlikler as $e): ?>
                <?php
                    $b1 = $e['baslangic_tarihi'] ?? '';
                    $b2 = $e['bitis_tarihi'] ?? '';
                    $tarihMetni = ($b2 && $b2 !== $b1) ? "$b1 – $b2" : $b1;
                    $durumMetni = ($b1 !== '' && $b1 <= date('Y-m-d')) ? 'Devam Ediyor' : 'Yaklaşan';
                    $detayLink = $urlSutunu ? ($e[$urlSutunu] ?? '') : '';
                ?>
                <div class="kart">
                    <div>
                        <div class="rozetler">
                            <span class="rozet durum"><?= $durumMetni ?></span>
                            <span class="rozet"><?= htmlspecialchars($e['tur'] ?? 'Etkinlik') ?></span>
                            <span class="rozet"><?= htmlspecialchars($tarihMetni) ?></span>
                        </div>
                        <h3><?= htmlspecialchars($e['baslik']) ?></h3>
                        <div class="kart-yer"><?= htmlspecialchars($e['mekan'] ?? '') ?> • <?= htmlspecialchars($e['sehir'] ?? '') ?></div>
                        <p class="kart-ozet"><?= htmlspecialchars($e['aciklama'] ?? '') ?></p>
                    </div>
                    <div class="kart-alt">
                        <?php if ($detayLink !== ''): ?>
                            <a href="<?= htmlspecialchars($detayLink) ?>" target="_blank" class="btn-gri" style="padding:5px 10px; font-size:12px;">Etkinlik Sayfası ↗</a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                        <form method="POST" action="takvim.php" onsubmit="return confirm('Silinsin mi?');" style="margin:0;">
                            <input type="hidden" name="islem" value="sil">
                            <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                            <button type="submit" class="btn-gri" style="padding:5px 10px; font-size:12px; cursor:pointer;">Sil</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Sayfalama Bağlantıları -->
        <?php if ($toplamSayfa > 1): ?>
            <nav class="sayfalama" aria-label="Sayfalama">
                <?php if ($aktifSayfa > 1): ?>
                    <a href="<?= htmlspecialchars(sayfaLinki($aktifSayfa - 1)) ?>" class="sayfa-btn">← Önceki</a>
                <?php endif; ?>

                <?php
                    $baslangicNo = max(1, $aktifSayfa - 2);
                    $bitisNo = min($toplamSayfa, $aktifSayfa + 2);

                    if ($baslangicNo > 1) {
                        echo '<a href="' . htmlspecialchars(sayfaLinki(1)) . '" class="sayfa-btn">1</a>';
                        if ($baslangicNo > 2) echo '<span class="sayfa-nokta">...</span>';
                    }

                    for ($i = $baslangicNo; $i <= $bitisNo; $i++) {
                        $aktifSinif = ($i === $aktifSayfa) ? ' aktif' : '';
                        echo '<a href="' . htmlspecialchars(sayfaLinki($i)) . '" class="sayfa-btn' . $aktifSinif . '">' . $i . '</a>';
                    }

                    if ($bitisNo < $toplamSayfa) {
                        if ($bitisNo < $toplamSayfa - 1) echo '<span class="sayfa-nokta">...</span>';
                        echo '<a href="' . htmlspecialchars(sayfaLinki($toplamSayfa)) . '" class="sayfa-btn">' . $toplamSayfa . '</a>';
                    }
                ?>

                <?php if ($aktifSayfa < $toplamSayfa): ?>
                    <a href="<?= htmlspecialchars(sayfaLinki($aktifSayfa + 1)) ?>" class="sayfa-btn">Sonraki →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
if (file_exists(__DIR__ . '/includes/footer.php')) {
    require_once __DIR__ . '/includes/footer.php';
}
?>
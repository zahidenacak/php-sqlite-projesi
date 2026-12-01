<?php
require_once __DIR__ . '/config/baglanti.php';

$db = get_db();

$akimlar = $db->query("SELECT id, ad, donem, renk, kisa_aciklama FROM akimlar ORDER BY id ASC")->fetchAll();
$sanatcilar = $db->query("SELECT s.id, s.ad_soyad, s.ulke, s.dogum_olum, s.ana_akim_id, a.ad AS akim_ad
    FROM sanatcilar s
    INNER JOIN akimlar a ON s.ana_akim_id = a.id")->fetchAll();
$eserler = $db->query("SELECT e.id, e.orijinal_ad, e.turkce_ad, e.yil, e.teknik,
        a.id AS akim_id, a.ad AS akim_ad,
        s.id AS sanatci_id, s.ad_soyad AS sanatci_ad,
        m.ad AS muze_ad, m.sehir AS muze_sehir
    FROM eserler e
    INNER JOIN akimlar a ON e.akim_id = a.id
    INNER JOIN sanatcilar s ON e.sanatci_id = s.id
    INNER JOIN muzeler m ON e.muze_id = m.id")->fetchAll();

function secenekleri_hazirla(string $dogruCevap, array $havuz, int $adet = 4): array
{
    $yanlislar = [];
    foreach ($havuz as $aday) {
        if ($aday !== $dogruCevap && !in_array($aday, $yanlislar, true)) {
            $yanlislar[] = $aday;
        }
    }
    shuffle($yanlislar);
    $secenekler = array_merge([$dogruCevap], array_slice($yanlislar, 0, max(0, $adet - 1)));
    shuffle($secenekler);
    return $secenekler;
}

function test_sorulari_uret(array $akimlar, array $sanatcilar, array $eserler, int $soruSayisi = 10): array
{
    $sorular = [];
    if (count($akimlar) < 4 || count($eserler) < 4) {
        return $sorular;
    }

    $akimAdlari = array_column($akimlar, 'ad');
    $sanatciAdlari = array_column($sanatcilar, 'ad_soyad');

    $karisikEserler = $eserler;
    shuffle($karisikEserler);

    $karisikSanatcilar = $sanatcilar;
    shuffle($karisikSanatcilar);

    $karisikAkimlar = $akimlar;
    shuffle($karisikAkimlar);

    $eserIndex = 0;
    $sanatciIndex = 0;
    $akimIndex = 0;

    for ($i = 0; $i < $soruSayisi; $i++) {
        $tip = $i % 4;

        if ($tip === 0 && isset($karisikEserler[$eserIndex])) {
            $es = $karisikEserler[$eserIndex++];
            $sorular[] = [
                'kategori' => 'Eser → Sanat Akımı',
                'soru' => '“' . $es['orijinal_ad'] . '” (' . $es['turkce_ad'] . ', ' . $es['yil'] . ') adlı eser hangi sanat akımına aittir?',
                'ipucu' => 'Sanatçı: ' . $es['sanatci_ad'] . ' • Sergilendiği yer: ' . $es['muze_ad'],
                'secenekler' => secenekleri_hazirla($es['akim_ad'], $akimAdlari),
                'dogru_cevap' => $es['akim_ad'],
                'aciklama' => $es['sanatci_ad'] . ' tarafından ' . $es['yil'] . ' yılında üretilen bu eser ' . $es['akim_ad'] . ' akımı kapsamındadır (' . $es['muze_ad'] . ', ' . $es['muze_sehir'] . ').',
                'akim_id' => (int) $es['akim_id'],
            ];
        } elseif ($tip === 1 && isset($karisikSanatcilar[$sanatciIndex])) {
            $sn = $karisikSanatcilar[$sanatciIndex++];
            $sorular[] = [
                'kategori' => 'Sanatçı → Sanat Akımı',
                'soru' => $sn['ad_soyad'] . ' (' . $sn['ulke'] . ', ' . $sn['dogum_olum'] . ') ağırlıklı olarak hangi sanat akımının temsilcisidir?',
                'ipucu' => 'Sanatçının katalogdaki ana akım eşleşmesini seçin.',
                'secenekler' => secenekleri_hazirla($sn['akim_ad'], $akimAdlari),
                'dogru_cevap' => $sn['akim_ad'],
                'aciklama' => $sn['ad_soyad'] . ', ' . $sn['akim_ad'] . ' akımının önde gelen sanatçıları arasında yer alır.',
                'akim_id' => (int) $sn['ana_akim_id'],
            ];
        } elseif ($tip === 2 && isset($karisikAkimlar[$akimIndex])) {
            $ak = $karisikAkimlar[$akimIndex++];
            $sorular[] = [
                'kategori' => 'Dönem ve Üslup → Sanat Akımı',
                'soru' => '“' . $ak['kisa_aciklama'] . '” (' . $ak['donem'] . ') tanımı hangi sanat akımına aittir?',
                'ipucu' => 'Dönem aralığı: ' . $ak['donem'],
                'secenekler' => secenekleri_hazirla($ak['ad'], $akimAdlari),
                'dogru_cevap' => $ak['ad'],
                'aciklama' => $ak['ad'] . ' (' . $ak['donem'] . '): ' . $ak['kisa_aciklama'],
                'akim_id' => (int) $ak['id'],
            ];
        } elseif (isset($karisikEserler[$eserIndex])) {
            $es = $karisikEserler[$eserIndex++];
            $sorular[] = [
                'kategori' => 'Eser → Sanatçı',
                'soru' => $es['yil'] . ' tarihli “' . $es['orijinal_ad'] . '” (' . $es['turkce_ad'] . ') adlı eser hangi sanatçıya aittir?',
                'ipucu' => 'Sanat Akımı: ' . $es['akim_ad'] . ' • Teknik: ' . $es['teknik'],
                'secenekler' => secenekleri_hazirla($es['sanatci_ad'], $sanatciAdlari),
                'dogru_cevap' => $es['sanatci_ad'],
                'aciklama' => 'Eser ' . $es['sanatci_ad'] . ' imzasını taşır ve günümüzde ' . $es['muze_ad'] . ' (' . $es['muze_sehir'] . ') koleksiyonundadır.',
                'akim_id' => (int) $es['akim_id'],
            ];
        }
    }

    return $sorular;
}

$testTamamlandi = false;
$sorular = [];
$kullaniciCevaplari = [];
$dogruSayisi = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['sorular_payload'])) {
    $cozulen = json_decode((string) base64_decode((string) $_POST['sorular_payload'], true), true);
    if (is_array($cozulen) && count($cozulen) > 0) {
        $sorular = $cozulen;
        $kullaniciCevaplari = $_POST['cevap'] ?? [];
        $testTamamlandi = true;

        foreach ($sorular as $idx => $s) {
            $verilen = (string) ($kullaniciCevaplari[$idx] ?? '');
            if ($verilen !== '' && $verilen === $s['dogru_cevap']) {
                $dogruSayisi++;
            }
        }
    }
}

if (!$testTamamlandi) {
    $sorular = test_sorulari_uret($akimlar, $sanatcilar, $eserler, 10);
}

$toplamSoru = count($sorular);
$basariYuzdesi = $toplamSoru > 0 ? (int) round(($dogruSayisi / $toplamSoru) * 100) : 0;
$payload = base64_encode((string) json_encode($sorular, JSON_UNESCAPED_UNICODE));

$sayfaBasligi = 'Bilgi Testi — Sanat Kataloğu';
$aktifSayfa = 'test';
require_once __DIR__ . '/includes/header.php';
?>

<style>
    .quiz-option {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: var(--surface);
        cursor: pointer;
        transition: all 0.15s ease;
        font-size: 0.93rem;
    }

    .quiz-option:hover {
        background: #fff;
        border-color: var(--brass);
    }

    .quiz-option input[type="radio"] {
        accent-color: var(--ink);
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .quiz-options-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin-top: 12px;
    }

    @media (max-width: 680px) {
        .quiz-options-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<header class="gallery-header">
    <span class="eyebrow">Sanat Tarihi Değerlendirmesi</span>
    <h1>Sanat Akımları ve Eserler Testi</h1>
    <p class="subtitle">Katalogdaki <?= count($eserler) ?> eser ve <?= count($akimlar) ?> sanat akımı üzerinden rastgele oluşturulan 10 soruluk bilgi testi</p>
</header>

<?php if ($testTamamlandi): ?>
    <section class="card" style="border-left: 5px solid <?= $basariYuzdesi >= 70 ? '#2c5e4f' : '#9a7b4f' ?>;">
        <div class="section-header" style="margin-bottom: 8px;">
            <div>
                <span class="akim-tag" style="margin-bottom: 6px;">Test Sonucu</span>
                <h2 class="card-title" style="font-size: 1.7rem;">
                    <?= $dogruSayisi ?> / <?= $toplamSoru ?> Doğru (%<?= $basariYuzdesi ?> Başarı)
                </h2>
            </div>
            <a href="test.php" class="btn-link btn-primary">Yeni Test Başlat</a>
        </div>
        <p style="margin: 0; color: var(--muted);">
            <?php if ($basariYuzdesi >= 80): ?>
                Sanat akımları, temsilcileri ve dönem eserleri konusunda oldukça güçlü bir hâkimiyet sergilediniz.
            <?php elseif ($basariYuzdesi >= 50): ?>
                İyi bir sonuç! Hatalı yanıtladığınız eser ve akımların detaylarını aşağıdan inceleyerek bilgilerinizi pekiştirebilirsiniz.
            <?php else: ?>
                Sanat Akımları ve Sanatçılar sekmelerindeki özetleri inceledikten sonra yeni bir test oluşturarak tekrar deneyebilirsiniz.
            <?php endif; ?>
        </p>
    </section>

    <div style="display: flex; flex-direction: column; gap: 14px;">
        <?php foreach ($sorular as $idx => $s): ?>
            <?php
            $verilen = (string) ($kullaniciCevaplari[$idx] ?? '');
            $bildiMi = ($verilen !== '' && $verilen === $s['dogru_cevap']);
            ?>
            <article class="card" style="margin-bottom: 0; border-left: 4px solid <?= $bildiMi ? '#2c5e4f' : '#9e3333' ?>;">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; flex-wrap: wrap;">
                    <span class="akim-tag">Soru <?= $idx + 1 ?> • <?= htmlspecialchars($s['kategori']) ?></span>
                    <span class="akim-tag" style="<?= $bildiMi ? 'background: #ebf4ef; color: #21493d;' : 'background: #fbeded; color: #9e3333;' ?>">
                        <?= $bildiMi ? 'Doğru' : 'Yanlış' ?>
                    </span>
                </div>

                <h3 class="card-title" style="font-size: 1.12rem; margin-bottom: 10px;">
                    <?= htmlspecialchars($s['soru']) ?>
                </h3>

                <div style="font-size: 0.9rem; margin-bottom: 6px;">
                    <strong>Sizin Cevabınız:</strong>
                    <span style="color: <?= $bildiMi ? '#21493d' : '#9e3333' ?>;">
                        <?= $verilen !== '' ? htmlspecialchars($verilen) : 'Boş bırakıldı' ?>
                    </span>
                </div>

                <?php if (!$bildiMi): ?>
                    <div style="font-size: 0.9rem; margin-bottom: 6px;">
                        <strong>Doğru Cevap:</strong>
                        <span style="color: #21493d; font-weight: 600;">
                            <?= htmlspecialchars($s['dogru_cevap']) ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span style="font-size: 0.86rem; color: var(--muted);">
                        <?= htmlspecialchars($s['aciklama']) ?>
                    </span>
                    <?php if (!empty($s['akim_id'])): ?>
                        <a href="akimlar.php?id=<?= (int) $s['akim_id'] ?>" class="btn-link btn-secondary" style="padding: 5px 11px; font-size: 0.78rem;">
                            Akımı İncele
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div style="margin-top: 20px; text-align: center;">
        <a href="test.php" class="btn-link btn-primary">Yeni Sorularla Tekrar Çöz</a>
    </div>
<?php else: ?>
    <form method="post" action="test.php">
        <input type="hidden" name="sorular_payload" value="<?= htmlspecialchars($payload) ?>">

        <div style="display: flex; flex-direction: column; gap: 16px;">
            <?php foreach ($sorular as $idx => $s): ?>
                <article class="card" style="margin-bottom: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; flex-wrap: wrap;">
                        <span class="akim-tag">Soru <?= $idx + 1 ?> / <?= $toplamSoru ?></span>
                        <span style="font-size: 0.8rem; color: var(--muted);"><?= htmlspecialchars($s['kategori']) ?></span>
                    </div>

                    <h2 class="card-title" style="font-size: 1.15rem; margin-bottom: 4px;">
                        <?= htmlspecialchars($s['soru']) ?>
                    </h2>
                    <div style="font-size: 0.82rem; color: var(--muted);">
                        <?= htmlspecialchars($s['ipucu']) ?>
                    </div>

                    <div class="quiz-options-grid">
                        <?php foreach ($s['secenekler'] as $secenek): ?>
                            <label class="quiz-option">
                                <input type="radio" name="cevap[<?= $idx ?>]" value="<?= htmlspecialchars($secenek) ?>" required>
                                <span><?= htmlspecialchars($secenek) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="card" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <span style="font-size: 0.9rem; color: var(--muted);">
                Tüm soruları yanıtladıktan sonra sonuç ekranında doğru açıklamaları görebilirsiniz.
            </span>
            <div style="display: flex; gap: 10px;">
                <a href="test.php" class="btn-link btn-secondary">Soruları Yenile</a>
                <button type="submit" class="btn-primary">Testi Bitir ve Sonuçları Gör</button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
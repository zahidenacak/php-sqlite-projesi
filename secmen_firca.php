<?php
require_once __DIR__ . '/config/baglanti.php';

$db = get_db();

$akimlar = $db->query("SELECT * FROM akimlar ORDER BY id ASC")->fetchAll();
$akimAdMap = [];
foreach ($akimlar as $ak) {
    $akimAdMap[$ak['ad']] = $ak;
}

$profilYorumlari = [
    'Rönesans' => [
        'unvan' => 'Dengenin ve Merakın Mimarı',
        'ozet' => 'Dünyayı anlamlandırırken sezgilerin kadar aklın düzenine, oran duygusuna ve derinliğe önem veriyorsun. Kaosun içinde bile tutarlı bir yapı kurabilen, öğrenmeye açık ve çok yönlü bir zihnin var.',
        'ozellikler' => ['Analitik merak', 'Ölçü ve denge arayışı', 'Klasik derinlik', 'Çok yönlü düşünce'],
    ],
    'Barok' => [
        'unvan' => 'Tutkunun ve Dramatik Işığın Ruhu',
        'ozet' => 'Yarım kalan duygular ya da silik ifadeler sana göre değil. Yaşadığın her anı yoğunluğuyla hisseden, karanlık ile aydınlık arasındaki güçlü kontrastlardan beslenen etkileyici bir mizaca sahipsin.',
        'ozellikler' => ['Yüksek duygusal yoğunluk', 'Güçlü ifade', 'Sahne enerjisi', 'Derin bağlılık'],
    ],
    'Neoklasisizm' => [
        'unvan' => 'Asaletin ve İlkenin Temsilcisi',
        'ozet' => 'Gösterişten uzak ama sarsılmaz bir duruşun var. Netlik, tarihsel bilinç, zihinsel berraklık ve ilkelerine sadakat senin en belirgin karakter çizgilerini oluşturuyor.',
        'ozellikler' => ['Sade asalet', 'İlkelere bağlılık', 'Zihinsel berraklık', 'Ölçülü duruş'],
    ],
    'Romantizm' => [
        'unvan' => 'Yüce Duyguların ve Özgürlüğün Gezgini',
        'ozet' => 'Kalıplara sığmayan, iç dünyası geniş ve melankoliyle coşkuyu aynı derinlikte taşıyan bir ruhun var. Doğa karşısında huşu duyan, sezgilerine güvenen ve kalbinin sesini dinleyen bir yapıdasın.',
        'ozellikler' => ['Özgür ruh', 'Güçlü sezgi', 'Doğaya ve hüzne duyarlılık', 'Coşkun iç dünya'],
    ],
    'Realizm' => [
        'unvan' => 'Süssüz Hakikatin Gözlemcisi',
        'ozet' => 'Olayları ve insanları romantize etmeden, oldukları yalın gerçeklikle görebiliyorsun. Ayakları yere sağlam basan, ayrıntıları kaçırmayan, dürüst ve toplumsal duyarlılığı yüksek bir karakterin var.',
        'ozellikler' => ['Keskin gözlem', 'Dürüst bakış', 'Gerçekçilik', 'Toplumsal duyarlılık'],
    ],
    'Empresyonizm' => [
        'unvan' => 'Anın ve Işığın İzleyici Ruhu',
        'ozet' => 'Hayatın büyük gürültüsünden çok, bir sabah ışığının değişiminde ya da kısa bir bakışta gizli olan atmosferi yakalıyorsun. Esnek, dingin, anın geçiciliğine değer veren zarif bir algın var.',
        'ozellikler' => ['Atmosfer duyarlılığı', 'Anı yakalama', 'Dingin gözlem', 'Estetik esneklik'],
    ],
    'Post-Empresyonizm' => [
        'unvan' => 'Kendi Rengini Arayan Özgün Yolcu',
        'ozet' => 'Gördüğünle yetinmeyip ona kendi iç anlamını ve karakterini katmak istiyorsun. Kalabalıkların gittiği yoldan ziyade kendi özgün dilini inşa etmeye odaklanan derinlikli bir yapıdasın.',
        'ozellikler' => ['Özgün karakter', 'Sembolik derinlik', 'İçsel tutarlılık', 'Kendi yolunu çizme'],
    ],
    'Ekspresyonizm' => [
        'unvan' => 'İçsel Fırtınaların ve Empatinin Sesi',
        'ozet' => 'Dış dünyanın kurallarından çok iç dünyanın gerçekliği senin için belirleyici. Yüksek empati gücünle hem kendi duygularını hem başkalarının görünmeyen yüklerini derinden hissedebiliyorsun.',
        'ozellikler' => ['Yüksek empati', 'Maskesiz samimiyet', 'İçsel yoğunluk', 'Duygusal cesaret'],
    ],
    'Kübizm' => [
        'unvan' => 'Çok Boyutlu Zihnin Kurucusu',
        'ozet' => 'Hiçbir meseleye tek bir açıdan bakmıyorsun. Alışılmış kalıpları zihninde parçalara ayırıp farklı perspektiflerden yeniden inşa edebilen, yenilikçi ve keskin bir zekân var.',
        'ozellikler' => ['Çok perspektifli bakış', 'Analitik kurgu', 'Yenilikçilik', 'Kalıp dışı düşünce'],
    ],
    'Sürrealizm' => [
        'unvan' => 'Rüyaların ve Bilinçaltının Kâşifi',
        'ozet' => 'Mantığın sınırlarının bittiği yerde senin hayal gücün başlıyor. Semboller, rüyalar, beklenmedik çağrışımlar ve gizemli ayrıntılarla beslenen sınır tanımaz bir iç dünyaya sahipsin.',
        'ozellikler' => ['Sınırsız hayal gücü', 'Sembolik düşünce', 'Gizeme merak', 'Özgün çağrışımlar'],
    ],
];

$sorular = [
    [
        'soru' => 'Yağmurlu bir akşamüstü tek başına kaldığında zihnin seni en çok nereye götürür?',
        'secenekler' => [
            ['metin' => 'Pencereden süzülen ışığın ve damlaların oluşturduğu geçici atmosfere', 'puan' => ['Empresyonizm' => 3, 'Post-Empresyonizm' => 1]],
            ['metin' => 'Eski anılara, yarım kalmış hikâyelere ve uzak manzaralara', 'puan' => ['Romantizm' => 3, 'Barok' => 1]],
            ['metin' => 'Gündelik hayatın sessiz gerçeklerine ve insanların küçük ayrıntılarına', 'puan' => ['Realizm' => 3, 'Neoklasisizm' => 1]],
            ['metin' => 'Rüya gibi tuhaf çağrışımlara ve mantık sınırını aşan düşüncelere', 'puan' => ['Sürrealizm' => 3, 'Ekspresyonizm' => 1]],
        ],
    ],
    [
        'soru' => 'Büyük bir müze salonuna girdiğinde adımlarını ilk durduran eser hangisi olur?',
        'secenekler' => [
            ['metin' => 'Kusursuz perspektifi, dengesi ve dingin bilgeliğiyle öne çıkan bir kompozisyon', 'puan' => ['Rönesans' => 3, 'Neoklasisizm' => 2]],
            ['metin' => 'Karanlığın içinden fırlayan dramatik ışık ve güçlü bir hareket sahnesi', 'puan' => ['Barok' => 3, 'Romantizm' => 1]],
            ['metin' => 'Alışıldık biçimleri parçalayıp konuyu aynı anda farklı açılardan gösteren bir çalışma', 'puan' => ['Kübizm' => 3, 'Post-Empresyonizm' => 1]],
            ['metin' => 'Bakan kişiye doğrudan yoğun bir iç sıkıntı ya da coşku geçiren çarpıcı renkler', 'puan' => ['Ekspresyonizm' => 3, 'Post-Empresyonizm' => 2]],
        ],
    ],
    [
        'soru' => 'Karmaşık bir sorunla karşılaştığında doğal tepkin nasıl olur?',
        'secenekler' => [
            ['metin' => 'Sorunu parçalarına ayırır, farklı açılardan yeniden kurgularım', 'puan' => ['Kübizm' => 3, 'Rönesans' => 2]],
            ['metin' => 'Süslenmiş bahaneleri bir kenara bırakır, somut gerçeklere odaklanırım', 'puan' => ['Realizm' => 3, 'Neoklasisizm' => 2]],
            ['metin' => 'Önce iç sesimi dinler, bu durumun bende uyandırdığı hissi anlamaya çalışırım', 'puan' => ['Ekspresyonizm' => 2, 'Post-Empresyonizm' => 2, 'Romantizm' => 1]],
            ['metin' => 'Alışılmışın dışında, beklenmedik ve yaratıcı bir çıkış yolu ararım', 'puan' => ['Sürrealizm' => 3, 'Kübizm' => 1]],
        ],
    ],
    [
        'soru' => 'Bir dostun veya bir kitap karakteri seni en çok hangi yönüyle etkiler?',
        'secenekler' => [
            ['metin' => 'Zor zamanlarda bile ilkelerinden ve vakarından ödün vermemesiyle', 'puan' => ['Neoklasisizm' => 3, 'Rönesans' => 1]],
            ['metin' => 'Duygularını saklamadan, tüm çıplaklığı ve samimiyetiyle yaşamasıyla', 'puan' => ['Ekspresyonizm' => 3, 'Barok' => 2]],
            ['metin' => 'Kimseye benzemeyen kendi özgün yolunu sabırla inşa etmesiyle', 'puan' => ['Post-Empresyonizm' => 3, 'Romantizm' => 1]],
            ['metin' => 'Hayatı olduğu gibi, abartısız ve dürüstçe karşılamasıyla', 'puan' => ['Realizm' => 3, 'Empresyonizm' => 1]],
        ],
    ],
    [
        'soru' => 'Senin için en huzurlu çalışma veya dinlenme ortamı hangisidir?',
        'secenekler' => [
            ['metin' => 'Sabah güneşinin vurduğu, hafif esintili açık bir bahçe veya pencere kenarı', 'puan' => ['Empresyonizm' => 3, 'Rönesans' => 1]],
            ['metin' => 'Sade, düzenli, dikkat dağıtıcı fazlalıklardan arındırılmış klasik bir çalışma masası', 'puan' => ['Neoklasisizm' => 3, 'Rönesans' => 2]],
            ['metin' => 'Loş ışıklı, kitaplarla dolu, dış dünyadan soyutlanmış sakin bir oda', 'puan' => ['Romantizm' => 2, 'Sürrealizm' => 2, 'Barok' => 1]],
            ['metin' => 'Notların, eskizlerin ve farklı fikirlerin bir arada durduğu dinamik bir atölye köşesi', 'puan' => ['Kübizm' => 2, 'Post-Empresyonizm' => 2]],
        ],
    ],
    [
        'soru' => 'Doğa manzarasına baktığında gözün ilk neyi seçer?',
        'secenekler' => [
            ['metin' => 'Fırtına öncesi bulutların görkemini ve doğanın insanı aşan gücünü', 'puan' => ['Romantizm' => 3, 'Barok' => 2]],
            ['metin' => 'Suyun üzerindeki titreşimi ve dakikalar içinde değişen renk tonlarını', 'puan' => ['Empresyonizm' => 3, 'Post-Empresyonizm' => 1]],
            ['metin' => 'Ağaçların ve tepelerin oluşturduğu geometrik ritmi ve yapısal düzeni', 'puan' => ['Post-Empresyonizm' => 2, 'Kübizm' => 2, 'Rönesans' => 1]],
            ['metin' => 'O coğrafyada yaşayan insanların emeğini ve doğayla kurduğu gerçek bağı', 'puan' => ['Realizm' => 3]],
        ],
    ],
    [
        'soru' => 'İnsan ilişkilerinde seni en çok yoran şey nedir?',
        'secenekler' => [
            ['metin' => 'Yüzeysel nezaket maskeleri ve gerçek duyguların gizlenmesi', 'puan' => ['Ekspresyonizm' => 3, 'Realizm' => 1]],
            ['metin' => 'Ölçüsüzlük, tutarsızlık ve temel nezaket kurallarının yok sayılması', 'puan' => ['Neoklasisizm' => 3, 'Rönesans' => 2]],
            ['metin' => 'Tekdüzelik, hayal gücünden yoksun kalıplar ve sıradanlık', 'puan' => ['Sürrealizm' => 3, 'Romantizm' => 2]],
            ['metin' => 'Tutkusuzluk ve her şeye kayıtsız kalan soğuk bir tavır', 'puan' => ['Barok' => 3, 'Post-Empresyonizm' => 1]],
        ],
    ],
    [
        'soru' => 'Zamanla kurduğun ilişkiyi en iyi hangi cümle anlatır?',
        'secenekler' => [
            ['metin' => 'Geçmişin mirasını bugünün aklıyla birleştirip kalıcı olanı ararım.', 'puan' => ['Rönesans' => 3, 'Neoklasisizm' => 2]],
            ['metin' => 'Hiçbir an bir daha aynı ışıkla geri gelmeyecek; önemli olan şu anı hissetmektir.', 'puan' => ['Empresyonizm' => 3, 'Barok' => 1]],
            ['metin' => 'Zaman düz bir çizgi değil; rüyalar, anılar ve sezgilerle iç içe geçer.', 'puan' => ['Sürrealizm' => 3, 'Kübizm' => 2]],
            ['metin' => 'İçimde biriken her şeyin zamanla kendi özgün biçimini bulacağına inanırım.', 'puan' => ['Post-Empresyonizm' => 3, 'Ekspresyonizm' => 1]],
        ],
    ],
];

$sonucHazir = false;
$hata = '';
$birincilAkim = null;
$ikincilAkim = null;
$ilkUc = [];
$onerilenSanatcilar = [];
$onerilenEserler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cevaplar = $_POST['q'] ?? [];
    if (count($cevaplar) < count($sorular)) {
        $hata = 'Ruhuna en yakın sanat akımını belirleyebilmemiz için lütfen tüm soruları yanıtla.';
    } else {
        $puanlar = [];
        foreach (array_keys($profilYorumlari) as $akimAdi) {
            $puanlar[$akimAdi] = 0;
        }

        foreach ($sorular as $sIdx => $soru) {
            $secilenIdx = isset($cevaplar[$sIdx]) ? (int) $cevaplar[$sIdx] : -1;
            if (isset($soru['secenekler'][$secilenIdx])) {
                foreach ($soru['secenekler'][$secilenIdx]['puan'] as $akimAdi => $deger) {
                    $puanlar[$akimAdi] = ($puanlar[$akimAdi] ?? 0) + $deger;
                }
            }
        }

        arsort($puanlar);
        $siraliAdlar = array_keys($puanlar);
        $birincilAd = $siraliAdlar[0];
        $ikincilAd = $siraliAdlar[1];

        $birincilAkim = $akimAdMap[$birincilAd] ?? null;
        $ikincilAkim = $akimAdMap[$ikincilAd] ?? null;

        $ilkUcAdlar = array_slice($siraliAdlar, 0, 3);
        $ilkUcToplam = 0;
        foreach ($ilkUcAdlar as $ad) {
            $ilkUcToplam += max(1, $puanlar[$ad]);
        }
        foreach ($ilkUcAdlar as $ad) {
            $ilkUc[] = [
                'ad' => $ad,
                'yuzde' => (int) round((max(1, $puanlar[$ad]) / $ilkUcToplam) * 100),
                'renk' => $akimAdMap[$ad]['renk'] ?? '#9a7b4f',
            ];
        }

        if ($birincilAkim) {
            $akimId = (int) $birincilAkim['id'];

            $sStmt = $db->prepare("SELECT id, ad_soyad, ulke, dogum_olum FROM sanatcilar WHERE ana_akim_id = :id ORDER BY ad_soyad ASC LIMIT 4");
            $sStmt->execute([':id' => $akimId]);
            $onerilenSanatcilar = $sStmt->fetchAll();

            $eStmt = $db->prepare("SELECT e.orijinal_ad, e.turkce_ad, e.yil, s.ad_soyad AS sanatci_ad, m.ad AS muze_ad, m.sehir AS muze_sehir
                FROM eserler e
                INNER JOIN sanatcilar s ON e.sanatci_id = s.id
                INNER JOIN muzeler m ON e.muze_id = m.id
                WHERE e.akim_id = :id
                ORDER BY RANDOM()
                LIMIT 3");
            $eStmt->execute([':id' => $akimId]);
            $onerilenEserler = $eStmt->fetchAll();
        }

        $sonucHazir = true;
    }
}

$sayfaBasligi = 'Seçmen Fırça — Sanat Kataloğu';
$aktifSayfa = 'secmen_firca';
require_once __DIR__ . '/includes/header.php';
?>

<style>
    .trait-pill {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        background: var(--surface);
        border: 1px solid var(--border);
        color: var(--ink);
    }

    .persona-option {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: var(--surface);
        cursor: pointer;
        transition: all 0.15s ease;
        font-size: 0.93rem;
    }

    .persona-option:hover {
        background: #fff;
        border-color: var(--brass);
    }

    .persona-option input[type="radio"] {
        margin-top: 3px;
        accent-color: var(--ink);
        width: 16px;
        height: 16px;
        cursor: pointer;
    }

    .bar-track {
        width: 100%;
        height: 8px;
        background: #ede7dc;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 6px;
    }

    .bar-fill {
        height: 100%;
        border-radius: 999px;
    }
</style>

<header class="gallery-header">
    <span class="eyebrow">Hangi Akıma Aitsin?</span>
    <h1>Seçmen Fırça</h1>
    <p class="subtitle">Bakış açın, estetik sezgilerin ve düşünce biçimin seni sanat tarihinin hangi akımına yerleştiriyor?</p>
</header>

<?php if ($hata !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($hata) ?></div>
<?php endif; ?>

<?php if ($sonucHazir && $birincilAkim): ?>
    <?php
    $akimAdi = $birincilAkim['ad'];
    $yorum = $profilYorumlari[$akimAdi];
    $temaRengi = $birincilAkim['renk'];
    ?>
    <section class="card" style="border-left: 6px solid <?= htmlspecialchars($temaRengi) ?>;">
        <div class="section-header">
            <div>
                <span class="eyebrow" style="color: <?= htmlspecialchars($temaRengi) ?>;">Seçmen Fırçanın Kararı</span>
                <h2 class="card-title" style="font-size: 2.1rem; color: <?= htmlspecialchars($temaRengi) ?>;">
                    <?= htmlspecialchars($akimAdi) ?>
                </h2>
                <div style="font-family: Georgia, serif; font-style: italic; font-size: 1.05rem; color: var(--muted); margin-top: 2px;">
                    <?= htmlspecialchars($yorum['unvan']) ?> • <?= htmlspecialchars($birincilAkim['donem']) ?>
                </div>
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="akimlar.php?id=<?= (int) $birincilAkim['id'] ?>" class="btn-link btn-primary">Akımı Keşfet</a>
                <a href="index.php?akim=<?= (int) $birincilAkim['id'] ?>" class="btn-link btn-secondary">Eserlerini Gör</a>
            </div>
        </div>

        <p style="font-size: 1rem; color: var(--ink); line-height: 1.7; margin: 14px 0 18px;">
            <?= htmlspecialchars($yorum['ozet']) ?>
        </p>

        <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px;">
            <?php foreach ($yorum['ozellikler'] as $ozellik): ?>
                <span class="trait-pill"><?= htmlspecialchars($ozellik) ?></span>
            <?php endforeach; ?>
        </div>

        <?php if ($ikincilAkim): ?>
            <div style="padding: 14px 16px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border); margin-bottom: 18px;">
                <strong>İkincil Eğilimin:</strong>
                <a href="akimlar.php?id=<?= (int) $ikincilAkim['id'] ?>" style="color: <?= htmlspecialchars($ikincilAkim['renk']) ?>; font-weight: 700; text-decoration: none;">
                    <?= htmlspecialchars($ikincilAkim['ad']) ?>
                </a>
                <span style="color: var(--muted); font-size: 0.9rem;">
                    — <?= htmlspecialchars($ikincilAkim['kisa_aciklama']) ?>
                </span>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; padding-top: 14px; border-top: 1px solid var(--border);">
            <?php foreach ($ilkUc as $item): ?>
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 600;">
                        <span><?= htmlspecialchars($item['ad']) ?></span>
                        <span>%<?= (int) $item['yuzde'] ?></span>
                    </div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: <?= (int) $item['yuzde'] ?>%; background: <?= htmlspecialchars($item['renk']) ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <div style="display: grid; grid-template-columns: 1fr 1.4fr; gap: 18px;">
        <section class="card" style="margin-bottom: 0;">
            <h3 class="card-title" style="font-size: 1.2rem; margin-bottom: 12px;">Aynı Akımdan Sanatçılar</h3>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($onerilenSanatcilar as $sn): ?>
                    <a href="sanatcilar.php?id=<?= (int) $sn['id'] ?>" style="text-decoration: none; color: inherit; padding: 10px 12px; border-radius: 8px; background: var(--surface); border: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-weight: 600;"><?= htmlspecialchars($sn['ad_soyad']) ?></span>
                        <span style="font-size: 0.8rem; color: var(--muted);"><?= htmlspecialchars($sn['ulke']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card" style="margin-bottom: 0;">
            <h3 class="card-title" style="font-size: 1.2rem; margin-bottom: 12px;">Senin İçin Seçilen 3 Eser</h3>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($onerilenEserler as $es): ?>
                    <div style="padding: 10px 12px; border-radius: 8px; background: var(--surface); border: 1px solid var(--border);">
                        <div style="font-family: Georgia, serif; font-style: italic; font-weight: 600; color: var(--ink);">
                            <?= htmlspecialchars($es['orijinal_ad']) ?> <span style="font-style: normal; font-weight: 400; color: var(--muted);">— <?= htmlspecialchars($es['turkce_ad']) ?> (<?= (int) $es['yil'] ?>)</span>
                        </div>
                        <div style="font-size: 0.82rem; color: var(--muted); margin-top: 3px;">
                            <?= htmlspecialchars($es['sanatci_ad']) ?> • <?= htmlspecialchars($es['muze_ad']) ?>, <?= htmlspecialchars($es['muze_sehir']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div style="margin-top: 22px; text-align: center;">
        <a href="secmen_firca.php" class="btn-link btn-primary">Yeniden Dene</a>
    </div>
<?php else: ?>
    <form method="post" action="secmen_firca.php">
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <?php foreach ($sorular as $sIdx => $soru): ?>
                <article class="card" style="margin-bottom: 0;">
                    <span class="akim-tag" style="margin-bottom: 8px;">Soru <?= $sIdx + 1 ?> / <?= count($sorular) ?></span>
                    <h2 class="card-title" style="font-size: 1.15rem; margin-bottom: 12px;">
                        <?= htmlspecialchars($soru['soru']) ?>
                    </h2>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ($soru['secenekler'] as $oIdx => $secenek): ?>
                            <?php $seciliMi = isset($_POST['q'][$sIdx]) && (int) $_POST['q'][$sIdx] === $oIdx; ?>
                            <label class="persona-option">
                                <input type="radio" name="q[<?= $sIdx ?>]" value="<?= $oIdx ?>" <?= $seciliMi ? 'checked' : '' ?> required>
                                <span><?= htmlspecialchars($secenek['metin']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="card" style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <span style="font-size: 0.9rem; color: var(--muted);">
                8 soruyu tamamladığında Seçmen Fırça sana en uygun akımı belirleyecektir.
            </span>
            <button type="submit" class="btn-primary">Akımımı Belirle</button>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php

function veritabanini_hazirla(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS akimlar (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ad TEXT NOT NULL UNIQUE,
        donem TEXT NOT NULL,
        renk TEXT NOT NULL DEFAULT '#2c5e4f',
        kisa_aciklama TEXT NOT NULL,
        detayli_bilgi TEXT NOT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS sanatcilar (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ad_soyad TEXT NOT NULL UNIQUE,
        ulke TEXT NOT NULL,
        dogum_olum TEXT NOT NULL,
        ana_akim_id INTEGER,
        biyografi TEXT NOT NULL,
        FOREIGN KEY (ana_akim_id) REFERENCES akimlar(id) ON DELETE SET NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS muzeler (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ad TEXT NOT NULL UNIQUE,
        sehir TEXT NOT NULL,
        ulke TEXT NOT NULL
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS eserler (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        akim_id INTEGER NOT NULL,
        sanatci_id INTEGER NOT NULL,
        muze_id INTEGER NOT NULL,
        orijinal_ad TEXT NOT NULL,
        turkce_ad TEXT NOT NULL,
        yil INTEGER NOT NULL,
        teknik TEXT NOT NULL DEFAULT 'Tuval üzerine yağlıboya',
        UNIQUE(sanatci_id, orijinal_ad, yil),
        FOREIGN KEY (akim_id) REFERENCES akimlar(id) ON DELETE CASCADE,
        FOREIGN KEY (sanatci_id) REFERENCES sanatcilar(id) ON DELETE CASCADE,
        FOREIGN KEY (muze_id) REFERENCES muzeler(id) ON DELETE RESTRICT
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS etkinlikler (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        baslik TEXT NOT NULL,
        mekan TEXT NOT NULL,
        sehir TEXT NOT NULL,
        baslangic_tarihi TEXT NOT NULL,
        bitis_tarihi TEXT,
        kategori TEXT NOT NULL DEFAULT 'Sergi',
        kaynak TEXT,
        aciklama TEXT,
        kaydedildi INTEGER NOT NULL DEFAULT 0,
        akim_id INTEGER,
        sanatci_id INTEGER,
        muze_id INTEGER,
        eser_id INTEGER,
        FOREIGN KEY (akim_id) REFERENCES akimlar(id) ON DELETE SET NULL,
        FOREIGN KEY (sanatci_id) REFERENCES sanatcilar(id) ON DELETE SET NULL,
        FOREIGN KEY (muze_id) REFERENCES muzeler(id) ON DELETE SET NULL,
        FOREIGN KEY (eser_id) REFERENCES eserler(id) ON DELETE SET NULL
    )");

    $mevcutAkimSayisi = (int) $db->query("SELECT COUNT(*) FROM akimlar")->fetchColumn();
    if ($mevcutAkimSayisi > 0) {
        $db->exec("UPDATE akimlar SET renk = '#2f6b68' WHERE ad = 'Neoklasisizm' AND renk = '#3b5266'");
        $db->exec("UPDATE akimlar SET renk = '#263c5e' WHERE ad = 'Romantizm'");
        return;
    }

    $db->beginTransaction();

    try {
        // 1. SANAT AKIMLARI (10 Akım)
        $akimVerileri = [
            [
                'Rönesans', '1400 – 1600', '#8b3a2b',
                'Antik Yunan ve Roma mirasının yeniden keşfi, perspektif ustalığı ve insan merkezli doğa gözlemi.',
                '14. yüzyıl sonlarında İtalya’da başlayıp Avrupa’ya yayılan Rönesans; hümanizm düşüncesini, matematiksel doğrusal perspektifi, anatomi bilgisini ve ışık-gölge (sfumato) uyumunu merkeze alır. Sanatçı artık zanaatkâr değil, bilimsel gözlem yapan entelektüel bir yaratıcı olarak konumlanır.'
            ],
            [
                'Barok', '1600 – 1750', '#6e4726',
                'Dramatik ışık-gölge (chiaroscuro) karşıtlıkları, hareket, duygu yoğunluğu ve görkemli kompozisyonlar.',
                '17. yüzyılda Roma’da doğan Barok üslup; durağan Rönesans dengesinin yerine diyagonal kompozisyonları, teatral ışık huzmelerini ve izleyiciyi doğrudan sahnenin içine çeken duygusal gerilimi getirir. Hollanda Altın Çağı’nda ise gündelik yaşam ve iç mekân ışığı ustalığa ulaşmıştır.'
            ],
            [
                'Neoklasisizm', '1760 – 1830', '#3b5266',
                'Antik dönem erdemlerine dönüş, yalın çizgiler, akılcılık ve tarihsel kahramanlık sahneleri.',
                'Pompei ve Herculaneum kazılarının etkisiyle Barok ve Rokoko’nun aşırı süslemeciliğine tepki olarak doğmuştur. Net konturlar, dengeli mimari arka planlar, sade renk paleti ve yurttaşlık erdemi temaları ön plandadır.'
            ],
            [
                'Romantizm', '1780 – 1850', '#2b4560',
                'Bireysel duygu, yüce doğa manzaraları, hayal gücü ve tarihsel dramların coşkulu anlatımı.',
                'Sanayi Devrimi ve Aydınlanma’nın katı akılcılığına karşı bireyin iç dünyasını, tutkuyu, melankoliyi ve insan karşısındaki sınırsız doğa gücünü (Yüce / Sublime) yücelten akımdır.'
            ],
            [
                'Realizm', '1840 – 1880', '#5c4d3c',
                'İdealleştirmeden uzak, gündelik yaşamı, emekçileri ve toplumsal gerçekliği olduğu gibi yansıtma anlayışı.',
                '1848 devrimleri sonrasında Fransa’da Gustave Courbet öncülüğünde gelişen Realizm; mitolojik ve tarihi yüceltmeleri reddederek sıradan insanların, köylülerin ve işçilerin yaşamını anıtsal bir ciddiyetle tuvale taşımıştır.'
            ],
            [
                'Empresyonizm', '1860 – 1890', '#2c5e4f',
                'Açık havada anlık gün ışığı değişimlerini, atmosferi ve görünür fırça darbelerini yakalama arayışı.',
                'Adını Claude Monet’nin "İzlenim: Gün Doğumu" tablosundan alan akım; atölye dışına (plein air) çıkarak ışığın nesneler üzerindeki geçici etkilerini saf renk yan yanalıkları ve hızlı fırça vuruşlarıyla kaydetmiştir.'
            ],
            [
                'Post-Empresyonizm', '1886 – 1905', '#9c6615',
                'İzlenimciliğin ötesine geçerek sembolik renkler, geometrik biçimler ve yoğun içsel ifadeye yöneliş.',
                'Empresyonizmin anlık ışık kaydını yetersiz bulan sanatçılar; Cézanne ile yapısal geometriye, Van Gogh ve Gauguin ile duygusal ve sembolik renklere, Seurat ile ise bilimsel noktacılık (puantilizm) tekniğine yönelmiştir.'
            ],
            [
                'Ekspresyonizm', '1905 – 1925', '#8c2f39',
                'Dış dünyanın nesnel görünümü yerine sanatçının içsel kaygı, coşku ve ruh halinin çarpıcı renklerle dışavurumu.',
                '20. yüzyıl başında Almanya ve Kuzey Avrupa’da gelişen Dışavurumculuk; modern kent yaşamının yabancılaşmasını, varoluşsal kaygıyı ve yoğun duyguları deforme edilmiş biçimler ve zıt renklerle ifade eder.'
            ],
            [
                'Kübizm', '1907 – 1922', '#4a5568',
                'Nesnelerin tek bir bakış açısı yerine eşzamanlı çoklu açılardan parçalanarak geometrik düzlemlerde yeniden kurgulanması.',
                'Pablo Picasso ve Georges Braque tarafından geliştirilen Kübizm, Rönesans’tan beri süregelen tek kaçış noktalı perspektifi yıkarak üç boyutlu hacmi iki boyutlu yüzeyde parçalara ayırmış ve modern soyut sanatın önünü açmıştır.'
            ],
            [
                'Sürrealizm', '1920 – 1960', '#543864',
                'Bilinçaltı, rüya imgeleri ve mantığın sınırlarını aşan beklenmedik sembolik birleşimler.',
                'André Breton’un 1924 manifestosuyla şekillenen Gerçeküstücülük; psikanaliz kuramlarından beslenerek aklın denetimi dışındaki düşleri, arzuları ve mantık dışı çağrışımları hem gerçekçi hem soyut tekniklerle görünür kılmıştır.'
            ],
        ];

        $akimStmt = $db->prepare("INSERT INTO akimlar (ad, donem, renk, kisa_aciklama, detayli_bilgi) VALUES (?, ?, ?, ?, ?)");
        $akimIdMap = [];
        foreach ($akimVerileri as $a) {
            $akimStmt->execute($a);
            $akimIdMap[$a[0]] = (int) $db->lastInsertId();
        }

        // 2. MÜZELER (50 Müze)
        $muzeVerileri = [
            ['Louvre Müzesi', 'Paris', 'Fransa'],
            ['Orsay Müzesi (Musée d\'Orsay)', 'Paris', 'Fransa'],
            ['Orangerie Müzesi (Musée de l\'Orangerie)', 'Paris', 'Fransa'],
            ['Marmottan Monet Müzesi', 'Paris', 'Fransa'],
            ['Centre Pompidou', 'Paris', 'Fransa'],
            ['Uffizi Galerisi', 'Floransa', 'İtalya'],
            ['Accademia Galerisi', 'Floransa', 'İtalya'],
            ['Vatikan Müzeleri', 'Vatikan', 'Vatikan'],
            ['Borghese Galerisi', 'Roma', 'İtalya'],
            ['Santa Maria delle Grazie', 'Milano', 'İtalya'],
            ['Pinacoteca di Brera', 'Milano', 'İtalya'],
            ['Gallerie dell\'Accademia', 'Venedik', 'İtalya'],
            ['Prado Müzesi', 'Madrid', 'İspanya'],
            ['Reina Sofía Müzesi', 'Madrid', 'İspanya'],
            ['Thyssen-Bornemisza Müzesi', 'Madrid', 'İspanya'],
            ['National Gallery', 'Londra', 'Birleşik Krallık'],
            ['Tate Modern', 'Londra', 'Birleşik Krallık'],
            ['Tate Britain', 'Londra', 'Birleşik Krallık'],
            ['Courtauld Galerisi', 'Londra', 'Birleşik Krallık'],
            ['Rijksmuseum', 'Amsterdam', 'Hollanda'],
            ['Van Gogh Müzesi', 'Amsterdam', 'Hollanda'],
            ['Mauritshuis', 'Lahey', 'Hollanda'],
            ['Kröller-Müller Müzesi', 'Otterlo', 'Hollanda'],
            ['Kunsthistorisches Museum', 'Viyana', 'Avusturya'],
            ['Belvedere Sarayı', 'Viyana', 'Avusturya'],
            ['Alte Pinakothek', 'Münih', 'Almanya'],
            ['Gemäldegalerie', 'Berlin', 'Almanya'],
            ['Hamburger Kunsthalle', 'Hamburg', 'Almanya'],
            ['Ermitaj Müzesi', 'Sankt-Peterburg', 'Rusya'],
            ['Puşkin Güzel Sanatlar Müzesi', 'Moskova', 'Rusya'],
            ['Tretyakov Devlet Galerisi', 'Moskova', 'Rusya'],
            ['Modern Sanat Müzesi (MoMA)', 'New York', 'ABD'],
            ['Metropolitan Sanat Müzesi (The Met)', 'New York', 'ABD'],
            ['Guggenheim Müzesi', 'New York', 'ABD'],
            ['Art Institute of Chicago', 'Chicago', 'ABD'],
            ['National Gallery of Art', 'Washington, D.C.', 'ABD'],
            ['Philadelphia Sanat Müzesi', 'Philadelphia', 'ABD'],
            ['Museum of Fine Arts', 'Boston', 'ABD'],
            ['Dalí Tiyatro ve Müzesi', 'Figueres', 'İspanya'],
            ['Magritte Müzesi', 'Brüksel', 'Belçika'],
            ['Frida Kahlo Müzesi (Casa Azul)', 'Meksiko', 'Meksika'],
            ['Munch Müzesi', 'Oslo', 'Norveç'],
            ['Kunstmuseum Basel', 'Basel', 'İsviçre'],
            ['İstanbul Modern', 'İstanbul', 'Türkiye'],
            ['Pera Müzesi', 'İstanbul', 'Türkiye'],
            ['Sakıp Sabancı Müzesi', 'İstanbul', 'Türkiye'],
            ['Arter', 'İstanbul', 'Türkiye'],
            ['CerModern', 'Ankara', 'Türkiye'],
            ['Ankara Resim ve Heykel Müzesi', 'Ankara', 'Türkiye'],
            ['Özel Koleksiyon', 'Çeşitli', 'Uluslararası'],
        ];

        $muzeStmt = $db->prepare("INSERT INTO muzeler (ad, sehir, ulke) VALUES (?, ?, ?)");
        $muzeIdMap = [];
        foreach ($muzeVerileri as $m) {
            $muzeStmt->execute($m);
            $muzeIdMap[$m[0]] = (int) $db->lastInsertId();
        }

        // 3. SANATÇILAR (48 Sanatçı)
        $sanatciVerileri = [
            // Rönesans
            ['Leonardo da Vinci', 'İtalya', '1452 – 1519', 'Rönesans', 'Yüksek Rönesans’ın çok yönlü dehası; sfumato tekniği, anatomi çalışmaları ve psikolojik derinliği yüksek portreleriyle resim sanatını dönüştürmüştür.'],
            ['Sandro Botticelli', 'İtalya', '1445 – 1510', 'Rönesans', 'Erken Rönesans Floransa okulunun önde gelen ustası; zarif çizgiselliği ve mitolojik alegorileriyle tanınır.'],
            ['Michelangelo Buonarroti', 'İtalya', '1475 – 1564', 'Rönesans', 'Heykel, resim ve mimaride insan bedeninin dramatik gücünü ve anatomik anıtsallığını zirveye taşıyan Yüksek Rönesans ustası.'],
            ['Raffaello Sanzio', 'İtalya', '1483 – 1520', 'Rönesans', 'Dengeli kompozisyonları, berrak mekân kurgusu ve uyumlu figürleriyle Yüksek Rönesans estetiğinin simge ismidir.'],
            ['Tiziano Vecellio', 'İtalya', '1488 – 1576', 'Rönesans', 'Venedik okulunun en büyük renk ustası; zengin pigment kullanımı ve dokusal fırça işçiliğiyle sonraki yüzyılları etkilemiştir.'],
            ['Albrecht Dürer', 'Almanya', '1471 – 1528', 'Rönesans', 'Kuzey Rönesansı’nın en önemli temsilcisi; gravür tekniği, doğa etütleri ve otoportreleriyle çığır açmıştır.'],

            // Barok
            ['Johannes Vermeer', 'Hollanda', '1632 – 1675', 'Barok', 'Delftli usta; iç mekânlarda pencereden süzülen doğal ışığı ve sessiz gündelik anları olağanüstü bir berraklıkla resmetmiştir.'],
            ['Rembrandt van Rijn', 'Hollanda', '1606 – 1669', 'Barok', 'Hollanda Altın Çağı’nın en büyük ustası; derin psikolojik portreleri ve altın tonlu ışık-gölge kullanımıyla tanınır.'],
            ['Caravaggio', 'İtalya', '1571 – 1610', 'Barok', 'Tenebrizm olarak bilinen keskin karanlık-aydınlık karşıtlığı ve sıradan insanları kutsal sahnelere taşıyan gerçekçiliğiyle Barok devrimi başlatmıştır.'],
            ['Diego Velázquez', 'İspanya', '1599 – 1660', 'Barok', 'İspanya Kralı IV. Philip’in saray ressamı; atmosferik derinlik ve izleyiciyle bakışma oyunları kuran kompozisyonlarıyla bilinir.'],
            ['Peter Paul Rubens', 'Belçika', '1577 – 1640', 'Barok', 'Flaman Barok resminin en üretken ustası; dinamik hareket, canlı renkler ve görkemli mitolojik-dini sahneleriyle öne çıkar.'],

            // Neoklasisizm
            ['Jacques-Louis David', 'Fransa', '1748 – 1825', 'Neoklasisizm', 'Fransız Neoklasisizminin kurucusu; antik Roma erdemlerini ve Fransız Devrimi’nin tarihsel anlarını keskin çizgilerle ölümsüzleştirmiştir.'],
            ['Jean-Auguste-Dominique Ingres', 'Fransa', '1780 – 1867', 'Neoklasisizm', 'David’in öğrencisi olan Ingres, kusursuz desen disiplini ve pürüzsüz yüzey işçiliğiyle akademik geleneğin en büyük savunucularındandır.'],
            ['Antonio Canova', 'İtalya', '1757 – 1822', 'Neoklasisizm', 'Mermere kazandırdığı yumuşaklık ve ideal klasik oranlarla Neoklasik heykel sanatının Avrupa’daki en büyük ustası kabul edilir.'],
            ['Angelica Kauffman', 'İsviçre', '1741 – 1807', 'Neoklasisizm', 'Londra Kraliyet Akademisi’nin kurucu üyelerinden olan sanatçı, tarihsel ve mitolojik sahneleri zarif bir duyarlılıkla yorumlamıştır.'],

            // Romantizm
            ['Caspar David Friedrich', 'Almanya', '1774 – 1840', 'Romantizm', 'Alman Romantizminin öncüsü; sisli dağ zirveleri ve uçsuz bucaksız manzaralar karşısındaki yalnız insan figürleriyle tanınır.'],
            ['Eugène Delacroix', 'Fransa', '1798 – 1863', 'Romantizm', 'Fransız Romantizminin lideri; tutkulu renk kullanımı ve özgürlük mücadelelerini konu alan coşkulu fırça darbeleriyle bilinir.'],
            ['Francisco Goya', 'İspanya', '1746 – 1828', 'Romantizm', 'Savaşın yıkıcılığını ve insan ruhunun karanlık yönlerini tavizsiz bir gerçeklikle yansıtan İspanyol usta.'],
            ['J.M.W. Turner', 'Birleşik Krallık', '1775 – 1851', 'Romantizm', 'Işık ve atmosferi soyutlamaya varan bir özgürlükle resmederek Empresyonizmin hazırlayıcılarından biri olmuştur.'],
            ['Théodore Géricault', 'Fransa', '1791 – 1824', 'Romantizm', 'Dramatik insan trajedilerini ve hareket halindeki figürleri anıtsal boyutlarda ele alan Fransız Romantik ressam.'],

            // Realizm
            ['Gustave Courbet', 'Fransa', '1819 – 1877', 'Realizm', 'Realizm akımının öncüsü; yalnızca gözüyle gördüğü somut gerçekliği resmetmeyi savunarak akademik kurallara meydan okumuştur.'],
            ['Jean-François Millet', 'Fransa', '1814 – 1875', 'Realizm', 'Barbizon okulunun kurucularından; toprakla uğraşan köylülerin emeğini sade ve saygın bir ışık altında betimlemiştir.'],
            ['İlya Repin', 'Rusya', '1844 – 1930', 'Realizm', 'Rus Gerçekçiliği ve Geziciler (Peredvijniki) grubunun en güçlü ismi; toplumsal eşitsizlikleri ve Rus tarihini derin gözlemle aktarmıştır.'],
            ['Honoré Daumier', 'Fransa', '1808 – 1879', 'Realizm', 'Toplumsal eleştiri içeren litografileri ve kent yaşamındaki yoksul sınıfları konu alan resimleriyle Realizmin öncülerindendir.'],

            // Empresyonizm
            ['Claude Monet', 'Fransa', '1840 – 1926', 'Empresyonizm', 'Empresyonizmin kurucusu; aynı manzarayı günün farklı saatlerinde ve mevsimlerde resmederek ışığın doğasını çözümlemiştir.'],
            ['Pierre-Auguste Renoir', 'Fransa', '1841 – 1919', 'Empresyonizm', 'Paris’in neşeli sosyal yaşamını, sıcak gün ışığını ve insan figürlerindeki canlılığı titreşimli fırça darbeleriyle yansıtmıştır.'],
            ['Edgar Degas', 'Fransa', '1834 – 1917', 'Empresyonizm', 'Balerinler, at yarışları ve sahne arkası anlarını alışılmadık kadraj açıları ve hareket duygusuyla yakalayan usta.'],
            ['Camille Pissarro', 'Fransa', '1830 – 1903', 'Empresyonizm', 'Tüm Empresyonist sergilere katılan tek sanatçı; kırsal peyzajları ve Paris bulvarlarını doğal bir samimiyetle resmetmiştir.'],
            ['Berthe Morisot', 'Fransa', '1841 – 1895', 'Empresyonizm', 'Empresyonist grubun kurucu kadın sanatçısı; ışık dolu fırça darbeleriyle aile yaşamı ve kadın portrelerine odaklanmıştır.'],
            ['Édouard Manet', 'Fransa', '1832 – 1883', 'Empresyonizm', 'Realizm ile Empresyonizm arasında köprü kuran öncü ressam; modern Paris yaşamını cesur renk lekeleriyle ele almıştır.'],

            // Post-Empresyonizm
            ['Vincent van Gogh', 'Hollanda', '1853 – 1890', 'Post-Empresyonizm', 'Kıvrımlı kalın fırça darbeleri (impasto) ve yoğun renk karşıtlıklarıyla iç dünyasını tuvale aktaran Hollandalı deha.'],
            ['Paul Cézanne', 'Fransa', '1839 – 1906', 'Post-Empresyonizm', 'Doğayı silindir, küre ve koni gibi temel geometrik biçimlere indirgeyerek Kübizm’in yolunu açan modern sanat öncüsü.'],
            ['Paul Gauguin', 'Fransa', '1848 – 1903', 'Post-Empresyonizm', 'Batı uygarlığından uzaklaşarak Tahiti’nin parlak renkleri ve sembolik mitolojisiyle Sentetizm üslubunu geliştirmiştir.'],
            ['Georges Seurat', 'Fransa', '1859 – 1891', 'Post-Empresyonizm', 'Renk kuramlarını bilimsel bir titizlikle uygulayarak küçük renk noktalarından oluşan Puantilizm (Noktacılık) tekniğini yaratmıştır.'],
            ['Henri de Toulouse-Lautrec', 'Fransa', '1864 – 1901', 'Post-Empresyonizm', 'Montmartre kabarelerini, tiyatro sanatçılarını ve gece yaşamını çarpıcı çizgiler ve afiş estetiğiyle belgelemiştir.'],

            // Ekspresyonizm
            ['Edvard Munch', 'Norveç', '1863 – 1944', 'Ekspresyonizm', 'Yalnızlık, kaygı, aşk ve ölüm temalarını dalgalı çizgiler ve çarpıcı renklerle işleyerek Dışavurumculuğa ilham vermiştir.'],
            ['Wassily Kandinsky', 'Rusya', '1866 – 1944', 'Ekspresyonizm', 'Mavi Süvari grubunun kurucusu ve soyut resmin öncüsü; renk ve biçimlerin müzik gibi doğrudan ruha seslendiğini savunmuştur.'],
            ['Ernst Ludwig Kirchner', 'Almanya', '1880 – 1938', 'Ekspresyonizm', 'Die Brücke (Köprü) grubunun kurucusu; keskin açılı figürler ve çiğ renklerle modern Berlin sokaklarının gerilimini yansıtmıştır.'],
            ['Egon Schiele', 'Avusturya', '1890 – 1918', 'Ekspresyonizm', 'Viyana Dışavurumculuğunun en çarpıcı ismi; gergin çizgiler ve kırılgan beden duruşlarıyla yoğun psikolojik otoportreler üretmiştir.'],

            // Kübizm
            ['Pablo Picasso', 'İspanya', '1881 – 1973', 'Kübizm', '20. yüzyıl sanatının en etkili figürü; Georges Braque ile birlikte Kübizm’i geliştirerek geleneksel perspektifi kökten değiştirmiştir.'],
            ['Georges Braque', 'Fransa', '1882 – 1963', 'Kübizm', 'Analitik ve Sentetik Kübizm’in kurucularından; müzik aletleri ve natürmortları geometrik düzlemler ve kolajlarla yeniden kurgulamıştır.'],
            ['Juan Gris', 'İspanya', '1887 – 1927', 'Kübizm', 'Sentetik Kübizm’e parlak renk uyumu ve berrak mimari düzen kazandıran İspanyol kübist ressam.'],
            ['Fernand Léger', 'Fransa', '1881 – 1955', 'Kübizm', 'Modern makine çağını, kent ritmini ve emekçileri silindirik ve cesur renkli biçimlerle yorumlayan Fransız sanatçı.'],

            // Sürrealizm
            ['Salvador Dalí', 'İspanya', '1904 – 1989', 'Sürrealizm', 'Bilinçaltı imgelerini kusursuz bir akademik gerçekçilikle birleştiren, eriyen saatler ve düşsel peyzajlarıyla ünlü Katalan sürrealist.'],
            ['René Magritte', 'Belçika', '1898 – 1967', 'Sürrealizm', 'Gündelik nesneleri beklenmedik bağlamlara yerleştirerek algı, dil ve gerçeklik üzerine felsefi sorular soran Belçikalı usta.'],
            ['Frida Kahlo', 'Meksika', '1907 – 1954', 'Sürrealizm', 'Meksika halk kültürünü, kişisel acılarını ve kimlik arayışını güçlü sembollerle otoportrelerine taşıyan ikonik ressam.'],
            ['Joan Miró', 'İspanya', '1893 – 1983', 'Sürrealizm', 'Biyomorfik biçimler, yıldızlar ve saf temel renklerle şiirsel bir görsel alfabe yaratan Katalan sürrealist.'],
            ['Max Ernst', 'Almanya', '1891 – 1976', 'Sürrealizm', 'Dada ve Sürrealizm’in öncülerinden; frotaj ve kolaj teknikleriyle gizemli, düşsel yaratıklar ve manzaralar kurgulamıştır.'],
        ];

        $sanatciStmt = $db->prepare("INSERT INTO sanatcilar (ad_soyad, ulke, dogum_olum, ana_akim_id, biyografi) VALUES (?, ?, ?, ?, ?)");
        $sanatciIdMap = [];
        foreach ($sanatciVerileri as $s) {
            $sanatciStmt->execute([$s[0], $s[1], $s[2], $akimIdMap[$s[3]], $s[4]]);
            $sanatciIdMap[$s[0]] = (int) $db->lastInsertId();
        }

        // 4. ESERLER (262 Eser — Akım, Sanatçı, Müze İlişkili)
        $eserVerileri = [
            // RÖNESANS
            ['Rönesans', 'Leonardo da Vinci', 'Louvre Müzesi', 'La Gioconda (Mona Lisa)', 'Mona Lisa', 1503, 'Kavak panel üzerine yağlıboya'],
            ['Rönesans', 'Leonardo da Vinci', 'Santa Maria delle Grazie', 'L\'Ultima Cena', 'Son Akşam Yemeği', 1498, 'Duvar üzerine tempera'],
            ['Rönesans', 'Leonardo da Vinci', 'Louvre Müzesi', 'La Vergine delle Rocce', 'Kayalıklar Bakiresi', 1486, 'Panel üzerine yağlıboya'],
            ['Rönesans', 'Leonardo da Vinci', 'Özel Koleksiyon', 'Dama con l\'ermellino', 'Kakımlı Kadın', 1490, 'Ceviz panel üzerine yağlıboya'],
            ['Rönesans', 'Leonardo da Vinci', 'Özel Koleksiyon', 'Salvator Mundi', 'Dünyanın Kurtarıcısı', 1500, 'Ceviz panel üzerine yağlıboya'],
            ['Rönesans', 'Leonardo da Vinci', 'Louvre Müzesi', 'San Giovanni Battista', 'Vaftizci Yahya', 1516, 'Ceviz panel üzerine yağlıboya'],

            ['Rönesans', 'Sandro Botticelli', 'Uffizi Galerisi', 'La Nascita di Venere', 'Venüs’ün Doğuşu', 1485, 'Tuval üzerine tempera'],
            ['Rönesans', 'Sandro Botticelli', 'Uffizi Galerisi', 'Primavera', 'İlkbahar', 1482, 'Panel üzerine tempera'],
            ['Rönesans', 'Sandro Botticelli', 'Uffizi Galerisi', 'Pallade e il Centauro', 'Pallas ve Kentaur', 1482, 'Tuval üzerine tempera'],
            ['Rönesans', 'Sandro Botticelli', 'National Gallery', 'Venere e Marte', 'Venüs ve Mars', 1483, 'Panel üzerine tempera ve yağlıboya'],
            ['Rönesans', 'Sandro Botticelli', 'Uffizi Galerisi', 'Adorazione dei Magi', 'Müneccim Kralların Tapınması', 1475, 'Panel üzerine tempera'],

            ['Rönesans', 'Michelangelo Buonarroti', 'Vatikan Müzeleri', 'Creazione di Adamo', 'Adem’in Yaratılışı', 1512, 'Fresk'],
            ['Rönesans', 'Michelangelo Buonarroti', 'Vatikan Müzeleri', 'Il Giudizio Universale', 'Son Yargı', 1541, 'Fresk'],
            ['Rönesans', 'Michelangelo Buonarroti', 'Uffizi Galerisi', 'Tondo Doni', 'Doni Tondo', 1507, 'Panel üzerine yağlıboya ve tempera'],
            ['Rönesans', 'Michelangelo Buonarroti', 'Vatikan Müzeleri', 'La Pietà', 'Pietà', 1499, 'Carrara mermeri'],
            ['Rönesans', 'Michelangelo Buonarroti', 'Accademia Galerisi', 'David', 'Davut', 1504, 'Mermer heykel'],

            ['Rönesans', 'Raffaello Sanzio', 'Vatikan Müzeleri', 'Scuola di Atene', 'Atina Okulu', 1511, 'Fresk'],
            ['Rönesans', 'Raffaello Sanzio', 'Gemäldegalerie', 'Madonna Sistina', 'Sistina Madonnası', 1512, 'Tuval üzerine yağlıboya'],
            ['Rönesans', 'Raffaello Sanzio', 'Vatikan Müzeleri', 'Il Trionfo di Galatea', 'Galatea’nın Zaferi', 1514, 'Fresk'],
            ['Rönesans', 'Raffaello Sanzio', 'Pinacoteca di Brera', 'Lo Sposalizio della Vergine', 'Meryem’in Evlenmesi', 1504, 'Panel üzerine yağlıboya'],
            ['Rönesans', 'Raffaello Sanzio', 'Borghese Galerisi', 'La Fornarina', 'Fırıncı Kız', 1520, 'Panel üzerine yağlıboya'],

            ['Rönesans', 'Tiziano Vecellio', 'Uffizi Galerisi', 'Venere di Urbino', 'Urbino Venüsü', 1538, 'Tuval üzerine yağlıboya'],
            ['Rönesans', 'Tiziano Vecellio', 'Gallerie dell\'Accademia', 'Assunzione della Vergine', 'Meryem’in Göğe Yükselişi', 1518, 'Panel üzerine yağlıboya'],
            ['Rönesans', 'Tiziano Vecellio', 'National Gallery', 'Bacco e Arianna', 'Baküs ve Ariadne', 1523, 'Tuval üzerine yağlıboya'],
            ['Rönesans', 'Tiziano Vecellio', 'Borghese Galerisi', 'Amor Sacro e Amor Profano', 'Kutsal ve Dünyevi Aşk', 1514, 'Tuval üzerine yağlıboya'],
            ['Rönesans', 'Tiziano Vecellio', 'Prado Müzesi', 'Ritratto di Carlo V a cavallo', 'V. Karl At Üstünde', 1548, 'Tuval üzerine yağlıboya'],

            ['Rönesans', 'Albrecht Dürer', 'Alte Pinakothek', 'Selbstbildnis im Pelzrock', 'Kürklü Otoportre', 1500, 'Ihlamur panel üzerine yağlıboya'],
            ['Rönesans', 'Albrecht Dürer', 'Kunsthistorisches Museum', 'Feldhase', 'Yabani Tavşan', 1502, 'Kâğıt üzerine suluboya ve guaj'],
            ['Rönesans', 'Albrecht Dürer', 'Metropolitan Sanat Müzesi (The Met)', 'Melencolia I', 'Melankoli I', 1514, 'Bakır gravür'],
            ['Rönesans', 'Albrecht Dürer', 'National Gallery of Art', 'Ritter, Tod und Teufel', 'Şövalye, Ölüm ve Şeytan', 1513, 'Bakır gravür'],
            ['Rönesans', 'Albrecht Dürer', 'Alte Pinakothek', 'Die vier Apostel', 'Dört Havari', 1526, 'Panel üzerine yağlıboya'],

            // BAROK
            ['Barok', 'Johannes Vermeer', 'Mauritshuis', 'Meisje met de parel', 'İnci Küpeli Kız', 1665, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Johannes Vermeer', 'Rijksmuseum', 'Het Melkmeisje', 'Sütçü Kız', 1658, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Johannes Vermeer', 'Mauritshuis', 'Gezicht op Delft', 'Delft Manzarası', 1661, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Johannes Vermeer', 'Louvre Müzesi', 'De Astronoom', 'Gökbilimci', 1668, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Johannes Vermeer', 'Hamburger Kunsthalle', 'De Geograaf', 'Coğrafyacı', 1669, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Johannes Vermeer', 'Gemäldegalerie', 'Brieflezend meisje bij het venster', 'Pencerede Mektup Okuyan Kız', 1657, 'Tuval üzerine yağlıboya'],

            ['Barok', 'Rembrandt van Rijn', 'Rijksmuseum', 'De Nachtwacht', 'Gece Devriyesi', 1642, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Rembrandt van Rijn', 'Mauritshuis', 'De anatomische les van Dr. Nicolaes Tulp', 'Dr. Nicolaes Tulp’un Anatomi Dersi', 1632, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Rembrandt van Rijn', 'Rijksmuseum', 'Het Joodse Bruidje', 'Yahudi Gelin', 1667, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Rembrandt van Rijn', 'Ermitaj Müzesi', 'De terugkeer van de verloren zoon', 'Savurgan Oğul’un Dönüşü', 1669, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Rembrandt van Rijn', 'Ermitaj Müzesi', 'Danaë', 'Danae', 1636, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Rembrandt van Rijn', 'National Gallery', 'Zelfportret met twee cirkels', 'İki Daireli Otoportre', 1665, 'Tuval üzerine yağlıboya'],

            ['Barok', 'Caravaggio', 'Vatikan Müzeleri', 'Vocazione di San Matteo', 'Aziz Matta’nın Çağrısı', 1600, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Caravaggio', 'Borghese Galerisi', 'Giuditta e Oloferne', 'Yudit ve Holofernes', 1599, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Caravaggio', 'Pinacoteca di Brera', 'Canestra di frutta', 'Meyve Sepeti', 1599, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Caravaggio', 'Uffizi Galerisi', 'Bacco', 'Baküs', 1596, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Caravaggio', 'National Gallery', 'La cattura di Cristo', 'İsa’nın Yakalanışı', 1602, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Caravaggio', 'Borghese Galerisi', 'Davide con la testa di Golia', 'Golyat’ın Başıyla Davut', 1610, 'Tuval üzerine yağlıboya'],

            ['Barok', 'Diego Velázquez', 'Prado Müzesi', 'Las Meninas', 'Nedimeler', 1656, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Diego Velázquez', 'Prado Müzesi', 'La rendición de Breda', 'Breda’nın Teslimi', 1635, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Diego Velázquez', 'National Gallery', 'Venus del espejo', 'Aynadaki Venüs', 1647, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Diego Velázquez', 'Prado Müzesi', 'El triunfo de Baco', 'Baküs’ün Zaferi', 1629, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Diego Velázquez', 'Borghese Galerisi', 'Retrato de Inocencio X', 'Papa X. Innocentius Portresi', 1650, 'Tuval üzerine yağlıboya'],

            ['Barok', 'Peter Paul Rubens', 'Özel Koleksiyon', 'De kruisafneming', 'Çarmıhtan İndiriliş', 1614, 'Panel üzerine yağlıboya'],
            ['Barok', 'Peter Paul Rubens', 'Alte Pinakothek', 'De roof van de dochters van Leukippos', 'Leukippos’un Kızlarının Kaçırılması', 1618, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Peter Paul Rubens', 'National Gallery', 'Het oordeel van Paris', 'Paris’in Yargısı', 1636, 'Meşe panel üzerine yağlıboya'],
            ['Barok', 'Peter Paul Rubens', 'Prado Müzesi', 'De tuin der liefde', 'Aşk Bahçesi', 1633, 'Tuval üzerine yağlıboya'],
            ['Barok', 'Peter Paul Rubens', 'Prado Müzesi', 'De drie Gratiën', 'Üç Güzeller', 1635, 'Panel üzerine yağlıboya'],

            // NEOKLASİSİZM
            ['Neoklasisizm', 'Jacques-Louis David', 'Louvre Müzesi', 'Le Serment des Horaces', 'Horatius Kardeşlerin Yemini', 1784, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jacques-Louis David', 'Magritte Müzesi', 'La Mort de Marat', 'Marat’nın Ölümü', 1793, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jacques-Louis David', 'Louvre Müzesi', 'Le Sacre de Napoléon', 'Napolyon’un Taç Giyme Töreni', 1807, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jacques-Louis David', 'Belvedere Sarayı', 'Bonaparte franchissant le Grand-Saint-Bernard', 'Napolyon Alpleri Geçerken', 1801, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jacques-Louis David', 'Metropolitan Sanat Müzesi (The Met)', 'La Mort de Socrate', 'Sokrates’in Ölümü', 1787, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jacques-Louis David', 'Louvre Müzesi', 'Les Sabines', 'Sabin Kadınları', 1799, 'Tuval üzerine yağlıboya'],

            ['Neoklasisizm', 'Jean-Auguste-Dominique Ingres', 'Louvre Müzesi', 'La Grande Odalisque', 'Büyük Odalık', 1814, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jean-Auguste-Dominique Ingres', 'Louvre Müzesi', 'Le Bain turc', 'Türk Hamamı', 1862, 'Ahşap üzerine tuval yağlıboya'],
            ['Neoklasisizm', 'Jean-Auguste-Dominique Ingres', 'Orsay Müzesi (Musée d\'Orsay)', 'La Source', 'Kaynak', 1856, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jean-Auguste-Dominique Ingres', 'Louvre Müzesi', 'Napoléon Ier sur le trône impérial', 'İmparatorluk Tahtında I. Napolyon', 1806, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Jean-Auguste-Dominique Ingres', 'Metropolitan Sanat Müzesi (The Met)', 'La Princesse de Broglie', 'Broglie Prensesi', 1853, 'Tuval üzerine yağlıboya'],

            ['Neoklasisizm', 'Antonio Canova', 'Louvre Müzesi', 'Amore e Psiche', 'Aşk Tanrısı ve Psykhe', 1793, 'Mermer heykel'],
            ['Neoklasisizm', 'Antonio Canova', 'Borghese Galerisi', 'Paolina Borghese come Venere Vincitrice', 'Muzaffer Venüs Olarak Paolina Borghese', 1808, 'Mermer heykel'],
            ['Neoklasisizm', 'Antonio Canova', 'Ermitaj Müzesi', 'Le Tre Grazie', 'Üç Güzeller', 1817, 'Mermer heykel'],
            ['Neoklasisizm', 'Antonio Canova', 'National Gallery', 'Teseo sul Minotauro', 'Minotauros Üzerindeki Theseus', 1783, 'Mermer heykel'],
            ['Neoklasisizm', 'Antonio Canova', 'Vatikan Müzeleri', 'Perseo con la testa di Medusa', 'Medusa’nın Başıyla Perseus', 1801, 'Mermer heykel'],

            ['Neoklasisizm', 'Angelica Kauffman', 'National Gallery', 'Cornelia, Mother of the Gracchi', 'Gracchus Kardeşlerin Annesi Cornelia', 1785, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Angelica Kauffman', 'Özel Koleksiyon', 'Self-Portrait Hesitating Between the Arts of Music and Painting', 'Müzik ve Resim Arasında Kararsız Otoportre', 1794, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Angelica Kauffman', 'Museum of Fine Arts', 'Ariadne Abandoned by Theseus', 'Theseus Tarafından Terk Edilen Ariadne', 1774, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Angelica Kauffman', 'Kunstmuseum Basel', 'Portrait of Johann Joachim Winckelmann', 'Johann Joachim Winckelmann Portresi', 1764, 'Tuval üzerine yağlıboya'],
            ['Neoklasisizm', 'Angelica Kauffman', 'Ermitaj Müzesi', 'Venus Inducing Helen to Fall in Love with Paris', 'Venüs’ün Helena’yı Paris’e Âşık Etmesi', 1790, 'Tuval üzerine yağlıboya'],

            // ROMANTİZM
            ['Romantizm', 'Caspar David Friedrich', 'Hamburger Kunsthalle', 'Der Wanderer über dem Nebelmeer', 'Bulutların Üzerinde Yolculuk', 1818, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Caspar David Friedrich', 'Hamburger Kunsthalle', 'Das Eismeer', 'Buz Denizi', 1824, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Caspar David Friedrich', 'Kunstmuseum Basel', 'Kreidefelsen auf Rügen', 'Rügen’de Tebeşir Kayalıkları', 1818, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Caspar David Friedrich', 'Gemäldegalerie', 'Der Mönch am Meer', 'Deniz Kıyısında Keşiş', 1810, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Caspar David Friedrich', 'Gemäldegalerie', 'Abtei im Eichwald', 'Meşe Ormanında Manastır', 1810, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Caspar David Friedrich', 'Gemäldegalerie', 'Zwei Männer in Betrachtung des Mondes', 'Ay’ı Seyreden İki Adam', 1819, 'Tuval üzerine yağlıboya'],

            ['Romantizm', 'Eugène Delacroix', 'Louvre Müzesi', 'La Liberté guidant le peuple', 'Halka Yol Gösteren Özgürlük', 1830, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Eugène Delacroix', 'Louvre Müzesi', 'La Mort de Sardanapale', 'Sardanapalus’un Ölümü', 1827, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Eugène Delacroix', 'Louvre Müzesi', 'Femmes d\'Alger dans leur appartement', 'Dairelerindeki Cezayirli Kadınlar', 1834, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Eugène Delacroix', 'Louvre Müzesi', 'La Barque de Dante', 'Dante’nin Kayığı', 1822, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Eugène Delacroix', 'Louvre Müzesi', 'Scène des massacres de Scio', 'Sakız Adası Katliamı', 1824, 'Tuval üzerine yağlıboya'],

            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'El tres de mayo de 1808 en Madrid', '3 Mayıs 1808', 1814, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'El dos de mayo de 1808 en Madrid', '2 Mayıs 1808', 1814, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'Saturno devorando a un hijo', 'Oğlunu Yiyen Satürn', 1823, 'Sıva üzerine yağlıboya'],
            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'La maja desnuda', 'Çıplak Maya', 1800, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'La maja vestida', 'Giyinik Maya', 1805, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Francisco Goya', 'Prado Müzesi', 'El sueño de la razón produce monstruos', 'Aklın Uykusu Canavarlar Yaratır', 1799, 'Akuatint gravür'],

            ['Romantizm', 'J.M.W. Turner', 'National Gallery', 'The Fighting Temeraire', 'Savaşan Temeraire', 1839, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'J.M.W. Turner', 'National Gallery', 'Rain, Steam and Speed – The Great Western Railway', 'Yağmur, Buhar ve Hız', 1844, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'J.M.W. Turner', 'Museum of Fine Arts', 'The Slave Ship', 'Köle Gemisi', 1840, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'J.M.W. Turner', 'Tate Britain', 'Snow Storm: Hannibal and his Army Crossing the Alps', 'Kar Fırtınası: Hannibal Alpleri Geçerken', 1812, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'J.M.W. Turner', 'Philadelphia Sanat Müzesi', 'The Burning of the Houses of Lords and Commons', 'Parlamento Binası Yangını', 1835, 'Tuval üzerine yağlıboya'],

            ['Romantizm', 'Théodore Géricault', 'Louvre Müzesi', 'Le Radeau de La Méduse', 'Medusa’nın Salı', 1819, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Théodore Géricault', 'Louvre Müzesi', 'Officier de chasseurs à cheval de la garde impériale chargeant', 'Hücum Eden Süvari Subayı', 1812, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Théodore Géricault', 'Louvre Müzesi', 'Le Derby d\'Epsom', 'Epsom At Yarışı', 1821, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Théodore Géricault', 'Louvre Müzesi', 'La Monomane de l\'envie', 'Kıskançlık Delisi Kadın', 1822, 'Tuval üzerine yağlıboya'],
            ['Romantizm', 'Théodore Géricault', 'Louvre Müzesi', 'Cuirassier blessé quittant le feu', 'Ateş Hattından Ayrılan Yaralı Süvari', 1814, 'Tuval üzerine yağlıboya'],

            // REALİZM
            ['Realizm', 'Gustave Courbet', 'Orsay Müzesi (Musée d\'Orsay)', 'Un enterrement à Ornans', 'Ornans’ta Cenaze', 1850, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Gustave Courbet', 'Orsay Müzesi (Musée d\'Orsay)', 'L\'Atelier du peintre', 'Ressamın Atölyesi', 1855, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Gustave Courbet', 'Gemäldegalerie', 'Les Casseurs de pierres', 'Taş Kırıcılar', 1849, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Gustave Courbet', 'Özel Koleksiyon', 'Le Désespéré', 'Umutsuz Adam', 1845, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Gustave Courbet', 'Özel Koleksiyon', 'Bonjour Monsieur Courbet', 'Günaydın Mösyö Courbet', 1854, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Gustave Courbet', 'Orsay Müzesi (Musée d\'Orsay)', 'L\'Origine du monde', 'Dünyanın Kökeni', 1866, 'Tuval üzerine yağlıboya'],

            ['Realizm', 'Jean-François Millet', 'Orsay Müzesi (Musée d\'Orsay)', 'Des glaneuses', 'Başak Toplayan Kadınlar', 1857, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Jean-François Millet', 'Orsay Müzesi (Musée d\'Orsay)', 'L\'Angélus', 'Akşam Duası', 1859, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Jean-François Millet', 'Museum of Fine Arts', 'Le Semeur', 'Tohum Eken Adam', 1850, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Jean-François Millet', 'Orsay Müzesi (Musée d\'Orsay)', 'Bergère avec son troupeau', 'Sürüsüyle Çoban Kız', 1863, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Jean-François Millet', 'Özel Koleksiyon', 'L\'Homme à la houe', 'Çapalı Adam', 1862, 'Tuval üzerine yağlıboya'],

            ['Realizm', 'İlya Repin', 'Ermitaj Müzesi', 'Burlaki na Volge', 'Volga’da Sal Çekenler', 1873, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'İlya Repin', 'Tretyakov Devlet Galerisi', 'İvan Groznıy i sın yego İvan', 'Korkunç İvan ve Oğlu İvan', 1885, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'İlya Repin', 'Ermitaj Müzesi', 'Zaporozhtsy pishut pismo turetskomu sultanu', 'Zaporojye Kazakları Türk Sultanına Mektup Yazarken', 1891, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'İlya Repin', 'Tretyakov Devlet Galerisi', 'Ne zhdali', 'Beklenmiyordu', 1888, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'İlya Repin', 'Tretyakov Devlet Galerisi', 'Krestny khod v Kurskoy gubernii', 'Kursk Eyaletinde Dini Alay', 1883, 'Tuval üzerine yağlıboya'],

            ['Realizm', 'Honoré Daumier', 'Metropolitan Sanat Müzesi (The Met)', 'Le Wagon de troisième classe', 'Üçüncü Mevki Vagon', 1864, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Honoré Daumier', 'Orsay Müzesi (Musée d\'Orsay)', 'La Blanchisseuse', 'Çamaşırcı Kadın', 1863, 'Panel üzerine yağlıboya'],
            ['Realizm', 'Honoré Daumier', 'Orsay Müzesi (Musée d\'Orsay)', 'Crispin et Scapin', 'Crispin ve Scapin', 1864, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Honoré Daumier', 'National Gallery', 'Don Quichotte et Sancho Pança', 'Don Kişot ve Sanço Panza', 1868, 'Tuval üzerine yağlıboya'],
            ['Realizm', 'Honoré Daumier', 'Louvre Müzesi', 'Gargantua', 'Gargantua', 1831, 'Litografi'],

            // EMPRESYONİZM
            ['Empresyonizm', 'Claude Monet', 'Marmottan Monet Müzesi', 'Impression, soleil levant', 'İzlenim: Gün Doğumu', 1872, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'Orangerie Müzesi (Musée de l\'Orangerie)', 'Nymphéas', 'Nilüferler', 1906, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'National Gallery of Art', 'La Femme à l\'ombrelle', 'Şemsiyeli Kadın', 1875, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'Orsay Müzesi (Musée d\'Orsay)', 'La Gare Saint-Lazare', 'Saint-Lazare Garı', 1877, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'Art Institute of Chicago', 'Meules', 'Saman Yığınları', 1890, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'Orsay Müzesi (Musée d\'Orsay)', 'La Cathédrale de Rouen', 'Rouen Katedrali', 1894, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Claude Monet', 'National Gallery', 'Le Bassin aux nymphéas', 'Nilüfer Havuzu', 1899, 'Tuval üzerine yağlıboya'],

            ['Empresyonizm', 'Pierre-Auguste Renoir', 'Orsay Müzesi (Musée d\'Orsay)', 'Bal du moulin de la Galette', 'Moulin de la Galette Balosu', 1876, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Pierre-Auguste Renoir', 'National Gallery of Art', 'Le Déjeuner des canotiers', 'Kayıkçıların Kahvaltısı', 1881, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Pierre-Auguste Renoir', 'Courtauld Galerisi', 'La Loge', 'Tiyatro Locası', 1874, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Pierre-Auguste Renoir', 'National Gallery', 'Les Parapluies', 'Şemsiyeler', 1886, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Pierre-Auguste Renoir', 'Orsay Müzesi (Musée d\'Orsay)', 'Jeunes filles au piano', 'Piyano Başındaki Genç Kızlar', 1892, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Pierre-Auguste Renoir', 'Özel Koleksiyon', 'La Grenouillère', 'Kurbağalı Göl', 1869, 'Tuval üzerine yağlıboya'],

            ['Empresyonizm', 'Edgar Degas', 'Orsay Müzesi (Musée d\'Orsay)', 'La Classe de danse', 'Dans Dersi', 1874, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Edgar Degas', 'Orsay Müzesi (Musée d\'Orsay)', 'L\'Absinthe', 'Absint', 1876, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Edgar Degas', 'Orsay Müzesi (Musée d\'Orsay)', 'L\'Étoile', 'Yıldız Balerin', 1878, 'Kâğıt üzerine pastel'],
            ['Empresyonizm', 'Edgar Degas', 'National Gallery of Art', 'Petite Danseuse de quatorze ans', 'On Dört Yaşındaki Küçük Dansçı', 1881, 'Bronz ve tül'],
            ['Empresyonizm', 'Edgar Degas', 'Orsay Müzesi (Musée d\'Orsay)', 'Les Repasseuses', 'Ütücü Kadınlar', 1884, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Edgar Degas', 'Orsay Müzesi (Musée d\'Orsay)', 'Le Foyer de la danse à l\'Opéra', 'Opera’da Dans Fuayesi', 1872, 'Tuval üzerine yağlıboya'],

            ['Empresyonizm', 'Camille Pissarro', 'National Gallery', 'Boulevard Montmartre, effet de nuit', 'Montmartre Bulvarı, Gece Etkisi', 1897, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Camille Pissarro', 'Orsay Müzesi (Musée d\'Orsay)', 'Les Toits rouges', 'Kırmızı Çatılar', 1877, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Camille Pissarro', 'Orsay Müzesi (Musée d\'Orsay)', 'Gelée blanche', 'Kırağı', 1873, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Camille Pissarro', 'Metropolitan Sanat Müzesi (The Met)', 'Le Jardin des Tuileries', 'Tuileries Bahçesi', 1899, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Camille Pissarro', 'National Gallery of Art', 'La Récolte des foins à Éragny', 'Éragny’de Saman Hasadı', 1901, 'Tuval üzerine yağlıboya'],

            ['Empresyonizm', 'Berthe Morisot', 'Orsay Müzesi (Musée d\'Orsay)', 'Le Berceau', 'Beşik', 1872, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Berthe Morisot', 'National Gallery', 'Jour d\'été', 'Yaz Günü', 1879, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Berthe Morisot', 'Art Institute of Chicago', 'La Toilette', 'Tuvalet Masasında', 1875, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Berthe Morisot', 'Art Institute of Chicago', 'Femme à sa toilette', 'Aynadaki Kadın', 1875, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Berthe Morisot', 'Özel Koleksiyon', 'Dans le jardin à Maurecourt', 'Maurecourt Bahçesinde', 1884, 'Tuval üzerine yağlıboya'],

            ['Empresyonizm', 'Édouard Manet', 'Orsay Müzesi (Musée d\'Orsay)', 'Le Déjeuner sur l\'herbe', 'Kırda Öğle Yemeği', 1863, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Édouard Manet', 'Orsay Müzesi (Musée d\'Orsay)', 'Olympia', 'Olympia', 1863, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Édouard Manet', 'Courtauld Galerisi', 'Un bar aux Folies Bergère', 'Folies Bergère’de Bir Bar', 1882, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Édouard Manet', 'Orsay Müzesi (Musée d\'Orsay)', 'Le Fifre', 'Flütçü Çocuk', 1866, 'Tuval üzerine yağlıboya'],
            ['Empresyonizm', 'Édouard Manet', 'National Gallery', 'La Musique aux Tuileries', 'Tuileries Bahçesinde Müzik', 1862, 'Tuval üzerine yağlıboya'],

            // POST-EMPRESYONİZM
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Modern Sanat Müzesi (MoMA)', 'De sterrennacht', 'Yıldızlı Gece', 1889, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'National Gallery', 'Sunflowers', 'Ayçiçekleri', 1888, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Kröller-Müller Müzesi', 'Caféterras bij nacht', 'Gece Kafe Terası', 1888, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Van Gogh Müzesi', 'Slaapkamer te Arles', 'Arles’daki Yatak Odası', 1888, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Van Gogh Müzesi', 'De Aardappeleters', 'Patates Yiyenler', 1885, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Van Gogh Müzesi', 'Korenveld met kraaien', 'Buğday Tarlası ve Kargalar', 1890, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Vincent van Gogh', 'Courtauld Galerisi', 'Zelfportret met verbonden oor', 'Sargılı Kulaklı Otoportre', 1889, 'Tuval üzerine yağlıboya'],

            ['Post-Empresyonizm', 'Paul Cézanne', 'Orsay Müzesi (Musée d\'Orsay)', 'Les Joueurs de cartes', 'İskambil Oynayanlar', 1895, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Cézanne', 'Philadelphia Sanat Müzesi', 'La Montagne Sainte-Victoire', 'Sainte-Victoire Dağı', 1904, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Cézanne', 'Philadelphia Sanat Müzesi', 'Les Grandes Baigneuses', 'Büyük Yıkananlar', 1906, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Cézanne', 'Orsay Müzesi (Musée d\'Orsay)', 'Nature morte aux pommes et aux oranges', 'Elmalı ve Portakallı Natürmort', 1899, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Cézanne', 'Özel Koleksiyon', 'Le Garçon au gilet rouge', 'Kırmızı Yelekli Çocuk', 1889, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Cézanne', 'Orsay Müzesi (Musée d\'Orsay)', 'La Maison du pendu', 'Asılmış Adamın Evi', 1873, 'Tuval üzerine yağlıboya'],

            ['Post-Empresyonizm', 'Paul Gauguin', 'Museum of Fine Arts', 'D\'où venons-nous ? Que sommes-nous ? Où allons-nous ?', 'Nereden Geliyoruz? Neyiz? Nereye Gidiyoruz?', 1897, 'Çuval bezi üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Gauguin', 'National Gallery', 'La Vision après le sermon', 'Vaazdan Sonraki Görüm', 1888, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Gauguin', 'Orsay Müzesi (Musée d\'Orsay)', 'Femmes de Tahiti', 'Tahitili Kadınlar', 1891, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Gauguin', 'Özel Koleksiyon', 'Le Christ jaune', 'Sarı İsa', 1889, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Paul Gauguin', 'Orsay Müzesi (Musée d\'Orsay)', 'Arearea', 'Neşe', 1892, 'Tuval üzerine yağlıboya'],

            ['Post-Empresyonizm', 'Georges Seurat', 'Art Institute of Chicago', 'Un dimanche après-midi à l\'Île de la Grande Jatte', 'Grande Jatte Adası’nda Bir Pazar Öğleden Sonrası', 1884, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Georges Seurat', 'National Gallery', 'Une baignade à Asnières', 'Asnières’de Yıkananlar', 1884, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Georges Seurat', 'Orsay Müzesi (Musée d\'Orsay)', 'Le Cirque', 'Sirk', 1891, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Georges Seurat', 'Metropolitan Sanat Müzesi (The Met)', 'La Parade de cirque', 'Sirk Geçidi', 1888, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Georges Seurat', 'Kröller-Müller Müzesi', 'Le Chahut', 'Şahut Dansı', 1890, 'Tuval üzerine yağlıboya'],

            ['Post-Empresyonizm', 'Henri de Toulouse-Lautrec', 'Art Institute of Chicago', 'Au Moulin Rouge', 'Moulin Rouge’da', 1895, 'Tuval üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Henri de Toulouse-Lautrec', 'Metropolitan Sanat Müzesi (The Met)', 'Moulin Rouge: La Goulue', 'Moulin Rouge: La Goulue', 1891, 'Renkli litografi'],
            ['Post-Empresyonizm', 'Henri de Toulouse-Lautrec', 'Orsay Müzesi (Musée d\'Orsay)', 'La Toilette', 'Tuvalet', 1889, 'Karton üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Henri de Toulouse-Lautrec', 'Orsay Müzesi (Musée d\'Orsay)', 'Jane Avril dansant', 'Dans Eden Jane Avril', 1892, 'Karton üzerine yağlıboya'],
            ['Post-Empresyonizm', 'Henri de Toulouse-Lautrec', 'Özel Koleksiyon', 'Au Salon de la rue des Moulins', 'Rue des Moulins Salonu’nda', 1894, 'Tuval üzerine yağlıboya'],

            // EKSPRESYONİZM
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Skrik', 'Çığlık', 1893, 'Karton üzerine yağlıboya, tempera ve pastel'],
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Madonna', 'Madonna', 1894, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Kyss', 'Öpücük', 1897, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Vampyr', 'Vampir', 1895, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Pubertet', 'Ergenlik', 1894, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Edvard Munch', 'Munch Müzesi', 'Livets dans', 'Hayatın Dansı', 1900, 'Tuval üzerine yağlıboya'],

            ['Ekspresyonizm', 'Wassily Kandinsky', 'Özel Koleksiyon', 'Der Blaue Reiter', 'Mavi Süvari', 1903, 'Karton üzerine yağlıboya'],
            ['Ekspresyonizm', 'Wassily Kandinsky', 'Tretyakov Devlet Galerisi', 'Komposition VII', 'Kompozisyon VII', 1913, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Wassily Kandinsky', 'Guggenheim Müzesi', 'Komposition VIII', 'Kompozisyon VIII', 1923, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Wassily Kandinsky', 'Centre Pompidou', 'Gelb-Rot-Blau', 'Sarı-Kırmızı-Mavi', 1925, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Wassily Kandinsky', 'Guggenheim Müzesi', 'Improvisation 28', 'Doğaçlama 28', 1912, 'Tuval üzerine yağlıboya'],

            ['Ekspresyonizm', 'Ernst Ludwig Kirchner', 'Gemäldegalerie', 'Potsdamer Platz', 'Potsdamer Meydanı', 1914, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Ernst Ludwig Kirchner', 'Gemäldegalerie', 'Berliner Straßenszene', 'Berlin Sokak Sahnesi', 1913, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Ernst Ludwig Kirchner', 'Özel Koleksiyon', 'Selbstbildnis als Soldat', 'Asker Olarak Otoportre', 1915, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Ernst Ludwig Kirchner', 'Özel Koleksiyon', 'Marzella', 'Marzella', 1910, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Ernst Ludwig Kirchner', 'Thyssen-Bornemisza Müzesi', 'Fränzi vor geschnitztem Stuhl', 'Oymalı Sandalye Önünde Fränzi', 1910, 'Tuval üzerine yağlıboya'],

            ['Ekspresyonizm', 'Egon Schiele', 'Belvedere Sarayı', 'Selbstbildnis mit Lampionfrüchten', 'Fener Meyveli Otoportre', 1912, 'Ahşap üzerine yağlıboya'],
            ['Ekspresyonizm', 'Egon Schiele', 'Belvedere Sarayı', 'Die Umarmung', 'Kucaklaşma', 1917, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Egon Schiele', 'Belvedere Sarayı', 'Tod und Mädchen', 'Ölüm ve Genç Kız', 1915, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Egon Schiele', 'Belvedere Sarayı', 'Die Familie', 'Aile', 1918, 'Tuval üzerine yağlıboya'],
            ['Ekspresyonizm', 'Egon Schiele', 'Belvedere Sarayı', 'Sitzende Frau mit angezogenem Knie', 'Dizini Çekmiş Oturan Kadın', 1917, 'Kâğıt üzerine guaj ve kara kalem'],

            // KÜBİZM
            ['Kübizm', 'Pablo Picasso', 'Modern Sanat Müzesi (MoMA)', 'Les Demoiselles d\'Avignon', 'Avignonlu Kızlar', 1907, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Pablo Picasso', 'Reina Sofía Müzesi', 'Guernica', 'Guernica', 1937, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Pablo Picasso', 'Tate Modern', 'La Femme qui pleure', 'Ağlayan Kadın', 1937, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Pablo Picasso', 'Puşkin Güzel Sanatlar Müzesi', 'Portrait d\'Ambroise Vollard', 'Ambroise Vollard Portresi', 1910, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Pablo Picasso', 'Modern Sanat Müzesi (MoMA)', 'Trois Musiciens', 'Üç Müzisyen', 1921, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Pablo Picasso', 'Modern Sanat Müzesi (MoMA)', 'Guitare', 'Gitar', 1913, 'Kolaj ve kara kalem'],
            ['Kübizm', 'Pablo Picasso', 'Modern Sanat Müzesi (MoMA)', 'Ma Jolie', 'Güzelim', 1912, 'Tuval üzerine yağlıboya'],

            ['Kübizm', 'Georges Braque', 'Kunstmuseum Basel', 'Maisons à l\'Estaque', 'L\'Estaque\'da Evler', 1908, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Georges Braque', 'Özel Koleksiyon', 'Violon et chandelier', 'Keman ve Şamdan', 1910, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Georges Braque', 'Kunstmuseum Basel', 'Le Portugais', 'Portekizli', 1911, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Georges Braque', 'Kunstmuseum Basel', 'Broc et violon', 'Sürahi ve Keman', 1910, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Georges Braque', 'Centre Pompidou', 'L\'Homme à la guitare', 'Gitarlı Adam', 1914, 'Tuval üzerine yağlıboya'],

            ['Kübizm', 'Juan Gris', 'Art Institute of Chicago', 'Portrait de Pablo Picasso', 'Pablo Picasso Portresi', 1912, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Juan Gris', 'Kunstmuseum Basel', 'Guitare et clarinette', 'Gitar ve Klarnet', 1920, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Juan Gris', 'Modern Sanat Müzesi (MoMA)', 'Le Petit Déjeuner', 'Kahvaltı', 1914, 'Kolaj ve yağlıboya'],
            ['Kübizm', 'Juan Gris', 'National Gallery of Art', 'Fantômas', 'Fantoma', 1915, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Juan Gris', 'Özel Koleksiyon', 'La Table du musicien', 'Müzisyenin Masası', 1914, 'Kolaj ve guaj'],

            ['Kübizm', 'Fernand Léger', 'Philadelphia Sanat Müzesi', 'La Ville', 'Şehir', 1919, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Fernand Léger', 'Modern Sanat Müzesi (MoMA)', 'Trois Femmes', 'Üç Kadın', 1921, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Fernand Léger', 'Özel Koleksiyon', 'Le Mécanicien', 'Makinist', 1920, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Fernand Léger', 'Guggenheim Müzesi', 'Contrastes de formes', 'Biçim Karşıtlıkları', 1913, 'Tuval üzerine yağlıboya'],
            ['Kübizm', 'Fernand Léger', 'Centre Pompidou', 'Les Disques', 'Diskler', 1918, 'Tuval üzerine yağlıboya'],

            // SÜRREALİZM
            ['Sürrealizm', 'Salvador Dalí', 'Modern Sanat Müzesi (MoMA)', 'La persistencia de la memoria', 'Belleğin Azmi', 1931, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Salvador Dalí', 'Thyssen-Bornemisza Müzesi', 'Sueño causado por el vuelo de una abeja', 'Bir Arının Uçuşunun Neden Olduğu Rüya', 1944, 'Ahşap üzerine yağlıboya'],
            ['Sürrealizm', 'Salvador Dalí', 'Magritte Müzesi', 'La tentación de San Antonio', 'Aziz Antonius’un Baştan Çıkarılması', 1946, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Salvador Dalí', 'Özel Koleksiyon', 'Cisnes que se reflejan como elefantes', 'Fil Olarak Yansıyan Kuğular', 1937, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Salvador Dalí', 'Dalí Tiyatro ve Müzesi', 'Galatea de las esferas', 'Kürelerin Galateası', 1952, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Salvador Dalí', 'Reina Sofía Müzesi', 'El gran masturbador', 'Büyük Mastürbatör', 1929, 'Tuval üzerine yağlıboya'],

            ['Sürrealizm', 'René Magritte', 'Özel Koleksiyon', 'Le Fils de l\'homme', 'İnsanoğlu', 1964, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'René Magritte', 'Özel Koleksiyon', 'La Trahison des images', 'İmgelerin İhaneti', 1929, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'René Magritte', 'Modern Sanat Müzesi (MoMA)', 'Les Amants', 'Âşıklar', 1928, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'René Magritte', 'Özel Koleksiyon', 'Golconde', 'Golkonda', 1953, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'René Magritte', 'Magritte Müzesi', 'L\'Empire des lumières', 'Işıklar İmparatorluğu', 1954, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'René Magritte', 'Özel Koleksiyon', 'La Reproduction interdite', 'Çoğaltılması Yasaktır', 1937, 'Tuval üzerine yağlıboya'],

            ['Sürrealizm', 'Frida Kahlo', 'Özel Koleksiyon', 'Las dos Fridas', 'İki Frida', 1939, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Frida Kahlo', 'Özel Koleksiyon', 'Autorretrato con collar de espinas y colibrí', 'Dikenli Kolye ve Sinek Kuşlu Otoportre', 1940, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Frida Kahlo', 'Özel Koleksiyon', 'La columna rota', 'Kırık Sütun', 1944, 'Masonit üzerine yağlıboya'],
            ['Sürrealizm', 'Frida Kahlo', 'Frida Kahlo Müzesi (Casa Azul)', 'Viva la Vida, Sandías', 'Yaşasın Hayat, Karpuzlar', 1954, 'Masonit üzerine yağlıboya'],
            ['Sürrealizm', 'Frida Kahlo', 'Özel Koleksiyon', 'El venado herido', 'Yaralı Geyik', 1946, 'Masonit üzerine yağlıboya'],
            ['Sürrealizm', 'Frida Kahlo', 'Özel Koleksiyon', 'Diego y yo', 'Diego ve Ben', 1949, 'Masonit üzerine yağlıboya'],

            ['Sürrealizm', 'Joan Miró', 'Özel Koleksiyon', 'El carnaval de Arlequín', 'Soytarının Karnavalı', 1925, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Joan Miró', 'National Gallery of Art', 'La masía', 'Çiftlik', 1922, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Joan Miró', 'Centre Pompidou', 'Azul II', 'Mavi II', 1961, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Joan Miró', 'Philadelphia Sanat Müzesi', 'Perro ladrando a la luna', 'Ay’a Havlayan Köpek', 1926, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Joan Miró', 'Tate Modern', 'Mujer y pájaro a la luz de la luna', 'Ay Işığında Kadın ve Kuş', 1949, 'Tuval üzerine yağlıboya'],

            ['Sürrealizm', 'Max Ernst', 'Tate Modern', 'L\'Éléphant Célèbes', 'Celebes Fili', 1921, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Max Ernst', 'Guggenheim Müzesi', 'La Toilette de la mariée', 'Gelinin Tuvaleti', 1940, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Max Ernst', 'Özel Koleksiyon', 'L\'Ange du foyer', 'Ocak Meleği', 1937, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Max Ernst', 'Özel Koleksiyon', 'L\'Europe après la pluie II', 'Yağmurdan Sonra Avrupa II', 1942, 'Tuval üzerine yağlıboya'],
            ['Sürrealizm', 'Max Ernst', 'Centre Pompidou', 'Ubu Imperator', 'İmparator Ubu', 1923, 'Tuval üzerine yağlıboya'],
        ];

        $eserStmt = $db->prepare("INSERT INTO eserler (akim_id, sanatci_id, muze_id, orijinal_ad, turkce_ad, yil, teknik)
            VALUES (?, ?, ?, ?, ?, ?, ?)");

        foreach ($eserVerileri as $e) {
            $eserStmt->execute([
                $akimIdMap[$e[0]],
                $sanatciIdMap[$e[1]],
                $muzeIdMap[$e[2]],
                $e[3],
                $e[4],
                $e[5],
                $e[6],
            ]);
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
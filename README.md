# Sanat Arşivi ve Etkinlik Takvimi

PHP ve SQLite kullanılarak geliştirilmiş; sanat eserleri, sanat akımları, sanatçılar, müzeler ve güncel sanat etkinliklerinin yönetilebildiği bir web uygulamasıdır.

## Projenin Amacı ve Kapsamı

Uygulama, kullanıcıların farklı sanat akımlarına ait eserleri düzenli bir arayüz üzerinden inceleyebilmesi, temel veritabanı işlemlerini (**CRUD** — Ekleme, Listeleme, Güncelleme, Silme) gerçekleştirebilmesi ve yaklaşan sanat, kültür ve tarih etkinliklerini görüntüleyebilmesi amacıyla hazırlanmıştır.

Öne Çıkan Özellikler

Eser Kataloğu (index.php): Sanat eserlerini listeleme, arama ve filtreleme; açılır formlar üzerinden yeni eser ekleme, düzenleme ve silme (CRUD) işlemleri.

Sanat Akımları (akimlar.php): Akım detaylarını görüntüleme ve yeni akım ekleme/yönetme ekranı.

Sanatçılar Dizini (sanatcilar.php): Sanatçıları alfabetik sırayla inceleme ve biyografi/eser detaylarına erişim.

Sanat Takvimi (takvim.php): Sergi, konser, tiyatro ve sempozyum etkinliklerini arama, şehir/tür/tarih filtreleme, sayfalama (sayfa başına 18 kart), yeni etkinlik ekleme ve silme özellikleri.

Etkileşimli Modüller (test.php, secmen_firca.php): Sanat bilgi testi ve kullanıcı tercihine göre akım öneren seçmen fırça ekranı.

Proje Yapısı

php-sqlite projesi/
├── assets/
│   └── style.css             # Ortak arayüz stilleri
├── config/
│   └── baglanti.php          # SQLite (PDO) veritabanı bağlantısı
├── database/
│   ├── kurulum.php           # Tablo oluşturma ve başlangıç verileri betiği
│   └── sanat_akimlari.db     # SQLite veritabanı dosyası
├── includes/
│   ├── header.php            # Üst gezinme menüsü ve sayfa başı yapısı
│   └── footer.php            # Alt bilgi alanı
├── index.php                 # Eserler kataloğu ve yönetim sayfası
├── akimlar.php               # Sanat akımları sayfası
├── sanatcilar.php            # Sanatçılar dizini
├── takvim.php                # Sanat takvimi ve etkinlik yönetimi
├── test.php                  # Bilgi testi sayfası
└── secmen_firca.php          # Seçmen fırça sayfası

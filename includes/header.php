<?php
$aktifSayfa = $aktifSayfa ?? 'eserler';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($sayfaBasligi ?? 'Sanat Akımları Kataloğu') ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="top-navbar">
        <div class="nav-inner">
            <a href="index.php" class="brand">
                <span class="brand-dot"></span>
                <span>Sanat Arşivi</span>
            </a>
            <div class="nav-links">
                <a href="index.php" class="nav-link <?= $aktifSayfa === 'eserler' ? 'active' : '' ?>">Eserler</a>
                <a href="akimlar.php" class="nav-link <?= $aktifSayfa === 'akimlar' ? 'active' : '' ?>">Sanat Akımları</a>
                <a href="sanatcilar.php" class="nav-link <?= $aktifSayfa === 'sanatcilar' ? 'active' : '' ?>">Sanatçılar</a>
                <a href="takvim.php" class="nav-link <?= $aktifSayfa === 'takvim' ? 'active' : '' ?>">Sanat Takvimi</a>
                <a href="test.php" class="nav-link <?= $aktifSayfa === 'test' ? 'active' : '' ?>">Bilgi Testi</a>
                <a href="secmen_firca.php" class="nav-link <?= $aktifSayfa === 'secmen_firca' ? 'active' : '' ?>">Seçmen Fırça</a>
            </div>
        </div>
    </nav>

    <div class="container">
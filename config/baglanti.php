<?php

require_once __DIR__ . '/../database/kurulum.php';

function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbKlasoru = __DIR__ . '/../database';
    if (!is_dir($dbKlasoru)) {
        mkdir($dbKlasoru, 0777, true);
    }

    $dbYolu = $dbKlasoru . '/sanat_akimlari.db';
    $pdo = new PDO('sqlite:' . $dbYolu);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    veritabanini_hazirla($pdo);

    return $pdo;
}
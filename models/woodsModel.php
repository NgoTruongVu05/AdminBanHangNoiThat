<?php
require_once __DIR__ . '/../config/config.php';

function getAllWoods() {
    global $pdo;

    $sql = "
        SELECT
            lg.ID_maGo,
            lg.tenGo,
            lg.trangThai,
            lg.isDeleted,
            COUNT(sp.ID_sanPham) AS soLuongSanPham
        FROM loaigo AS lg
        LEFT JOIN sanpham AS sp
            ON sp.ID_maGo = lg.ID_maGo
        GROUP BY lg.ID_maGo, lg.tenGo, lg.trangThai, lg.isDeleted
        ORDER BY lg.ID_maGo DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

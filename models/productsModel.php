<?php
require_once __DIR__ . '/../config.php';

function getAllProducts() {
    global $pdo;

    $sql = "
        SELECT
            sp.*,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            lsp.tenLoai,
            lg.tenGo
        FROM sanpham AS sp
        LEFT JOIN kieudang AS kd
            ON kd.ID_kieuDang = sp.ID_kieuDang
        LEFT JOIN loaisp AS lsp
            ON lsp.ID_loaiSP = kd.ID_loaiSP
        LEFT JOIN loaigo AS lg
            ON lg.ID_maGo = sp.ID_maGo
        ORDER BY sp.ID_sanPham DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

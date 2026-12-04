<?php
require_once __DIR__ . '/../config/config.php';

function getAllStyles() {
    global $pdo;

    $sql = "
        SELECT
            kd.ID_kieuDang,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            kd.trangThai,
            kd.isDeleted,
            lsp.tenLoai,
            COUNT(sp.ID_sanPham) AS soLuongSanPham
        FROM kieudang AS kd
        INNER JOIN loaisp AS lsp
            ON lsp.ID_loaiSP = kd.ID_loaiSP
        LEFT JOIN sanpham AS sp
            ON sp.ID_kieuDang = kd.ID_kieuDang
        GROUP BY
            kd.ID_kieuDang,
            kd.ID_loaiSP,
            kd.tenKieuDang,
            kd.trangThai,
            kd.isDeleted,
            lsp.tenLoai
        ORDER BY kd.ID_kieuDang DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

<?php
require_once __DIR__ . '/../config/config.php';

function getAllCategories() {
    global $pdo;

    $sql = "
        SELECT
            lsp.ID_loaiSP,
            lsp.tenLoai,
            lsp.trangThai,
            lsp.isDeleted,
            COUNT(DISTINCT kd.ID_kieuDang) AS soLuongKieuDang,
            COUNT(DISTINCT sp.ID_sanPham) AS soLuongSanPham
        FROM loaisp AS lsp
        LEFT JOIN kieudang AS kd
            ON kd.ID_loaiSP = lsp.ID_loaiSP
        LEFT JOIN sanpham AS sp
            ON sp.ID_kieuDang = kd.ID_kieuDang
        GROUP BY lsp.ID_loaiSP, lsp.tenLoai, lsp.trangThai, lsp.isDeleted
        ORDER BY lsp.ID_loaiSP DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

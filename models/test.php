<?php
public function getStaffList($search = '', $status = '', $searchBy = 'identity', $role = '') {
    $sql = "
        SELECT nv.CCCD, nv.hoTen, nv.sdt, nv.email, nv.vaiTro,
                accounts.trangThai, COALESCE(accounts.soTaiKhoan, 0) AS soTaiKhoan
        FROM NHANVIEN nv
        LEFT JOIN (
            SELECT CCCD_nhanVien, MAX(trangThai) AS trangThai, COUNT(*) AS soTaiKhoan
            FROM DANGNHAP
            WHERE loaiTaiKhoan = 'NHANVIEN'
            GROUP BY CCCD_nhanVien
        ) accounts ON accounts.CCCD_nhanVien = nv.CCCD";
    $conditions = [];
    $parameters = [];

    if($search !== '') {
        $needle = '%' . $search . '%';
        if($searchBy === 'contact') {
            $conditions[] = '(nv.sdt LIKE :phone_search OR nv.email LIKE :email_search)';
            $parameters['phone_search'] = $needle;
            $parameters['email_search'] = $needle;
        } else if ($searchBy === 'all') {
            $conditions[] = '(nv.sdt LIKE :phone_search OR nv.email LIKE :email_search
                                OR nv.cccd LIKE :cccd_search OR nv.hoTen LIKE :name_search)';
            $parameters['cccd_search'] = $needle;
            $parameters['name_search'] = $needle;
            $parameters['phone_search'] = $needle;
            $parameters['email_search'] = $needle;
        } else {
            $conditions[] = 'nv.cccd LIKE :cccd_search OR nv.hoTen LIKE :name_search';
            $parameters['cccd_search'] = $needle;
            $parameters['name_search'] = $needle;
        }
    }

    if($role !== '') {
        $conditions[] = 'nv.vaiTro = :role';
        $parameters['role'] = $role;
    }

    if($status === 'active') {
        $conditions[] = 'accounts.soTaiKhoan > 0 AND accounts.trangThai = 1';
    } elseif($status === 'locked') {
        $conditions[] = 'accounts.soTaiKhoan > 0 AND (accounts.trangThai IS NULL OR accounts.trangThai <> 1)';
    } elseif($status === 'none') {
        $conditions[] = 'accounts.soTaiKhoan IS NULL';
    }

    
}
?>
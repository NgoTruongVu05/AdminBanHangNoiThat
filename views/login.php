<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Admin WoodCraft</title>
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0&display=swap" rel="stylesheet">
</head>
<body>
    <main class="login-page">
        <section class="login-card" aria-labelledby="login-title">
            <div class="login-heading">
                <h1 id="login-title">Đăng nhập</h1>
                <p>Quản trị hệ thống</p>
            </div>
            <form class="login-form" id="loginForm" novalidate>
                <label>
                    <span>TÊN ĐĂNG NHẬP</span>
                    <div class="login-input">
                        <span class="material-symbols-outlined" aria-hidden="true">person</span>
                        <input name="username" type="text" autocomplete="username" placeholder="Nhập tên đăng nhập" required>
                    </div>
                </label>
                <label>
                    <span>MẬT KHẨU</span>
                    <div class="login-input">
                        <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                        <input name="password" type="password" autocomplete="current-password" placeholder="Nhập mật khẩu" required>
                    </div>
                </label>
                <p class="login-error" role="alert" hidden></p>
                <button class="login-btn" type="submit">Đăng nhập</button>
            </form>
        </section>
    </main>
    <script src="assets/js/login.js?v=<?= filemtime(__DIR__ . '/../assets/js/login.js') ?>" defer></script>
</body>
</html>
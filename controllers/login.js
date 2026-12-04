document.getElementById('loginForm').addEventListener('submit', function (event) {
    event.preventDefault();

    fetch('login.php', {
        method: 'POST',
        body: new FormData(this),
    })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                window.location.href = 'index.php';
                return;
            }

            var errorElement = document.querySelector('.login-error');
            errorElement.textContent = data.message || 'Đăng nhập thất bại';
            errorElement.hidden = false;
        });
});

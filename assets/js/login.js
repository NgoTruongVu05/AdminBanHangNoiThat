document.getElementById('loginForm').addEventListener('submit', function (event) {
    event.preventDefault();

    fetch('index.php?login=1', {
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
        })
        .catch(function () {
            var errorElement = document.querySelector('.login-error');
            errorElement.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
            errorElement.hidden = false;
        });
});

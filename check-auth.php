<?php
require 'auth.php';

header('Content-Type: application/json');

if (isLoggedIn()) {
    echo json_encode(['loggedIn' => true, 'account' => getCurrentAccount()]);
} else {
    echo json_encode(['loggedIn' => false]);
}
?>
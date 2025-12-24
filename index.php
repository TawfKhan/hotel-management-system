<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') header('Location: admin/dashboard.php');
    else if ($_SESSION['role'] === 'manager') header('Location: manager/dashboard.php');
    else if ($_SESSION['role'] === 'customer') header('Location: user/dashboard.php');
    exit();
}
header('Location: home.php');
exit();
?>
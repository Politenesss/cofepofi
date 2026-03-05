<?php
session_start();
require_once 'incl/connect/connect.php';

if (isset($_GET['id']) && isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
    try {
        $phone_id = $_GET['id'];
        $stmt = $con->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(["id" => $phone_id]);
        header('Location: /?p=catalog');
    } catch (PDOException $e) {
        echo "Error occured", $e;
    }
} else {
    header('Location: /');
}
exit();
?>
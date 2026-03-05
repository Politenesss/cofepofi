<?
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html>

<head>
    <link rel="icon" type="image/png" href="./assets/img/logo.svg">
    <?
    require_once('./incl/connect/connect.php');
    require_once('./incl/compon/header.php');
    ?>

    <?
    if (!isset($_GET['p']) && $_SERVER['REQUEST_URI'] != '/' && $_SERVER['REQUEST_URI'] != '/index.php') {
        require_once('./incl/pages/404.php');
    } else {
        $page = isset($_GET['p']) ? $_GET['p'] : 'home';

        switch ($page) {
            case 'home':
                require_once('./incl/pages/home.php');
                break;
            case 'catalog':
                require_once('./incl/pages/catalog.php');
                break;
            case 'cart':
                require_once('./incl/pages/cart.php');
                break;
            case 'auth':
                require_once('./incl/pages/auth.php');
                break;
            case 'reg':
                require_once('./incl/pages/reg.php');
                break;
            case 'profile':
                require_once('./incl/pages/profile.php');
                break;
            case 'orders':
                require_once('./incl/pages/orders.php');
                break;
            case 'order':
                require_once('./incl/pages/order.php');
                break;
            case 'checkout':
                require_once('./incl/pages/checkout.php');
                break;
            case 'checkout_page':
                require_once('./incl/pages/checkout_page.php');
                break;
            case 'categories':
                require_once('./incl/pages/categories.php');
                break;
            case 'edit_category':
                require_once('./incl/pages/edit_category.php');
                break;
            case 'add':
                require_once('./incl/pages/add.php');
                break;
            case 'edit':
                require_once('./incl/pages/edit.php');
                break;
            case 'delete':
                require_once('./incl/pages/delete.php');
                break;
            case 'single':
                require_once('./incl/pages/single.php');
                break;
            case 'add_to_cart':
                require_once('./incl/pages/add_to_cart.php');
                break;
            case 'logout':
                require_once('./incl/pages/logout.php');
                break;
            default:
                header("HTTP/1.0 404 Not Found");
                require_once('./incl/pages/404.php');
                break;
        }
    }
    ?>
    <?
    require_once('./incl/compon/footer.php');
    ?>

</html>
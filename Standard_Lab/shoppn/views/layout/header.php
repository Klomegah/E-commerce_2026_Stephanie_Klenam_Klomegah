<?php

/* views/layout/header.php - shared header with flash messages and cart summary. */

require_once __DIR__ . '/../../controllers/CartController.php';

$flash_success = $_SESSION['success'] ?? null;
$flash_notice  = $_SESSION['notice'] ?? null;
$flash_error   = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['notice'], $_SESSION['error']);

$cartController = new CartController();
$cart_items     = $cartController->getCartCount(get_ip());
$cart_price     = $cartController->getCartTotal(get_ip());
?>

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Shoppn') ?></title>

    <!-- Cache-bust asset URLs with each file's modification time. -->
    <?php
    $asset_v = function ($relative) {
        $path = __DIR__ . '/../../' . $relative;

        return file_exists($path) ? filemtime($path) : '1';
    };
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap">
    <link rel="stylesheet"
          href="<?= BASE_URL ?>css/style.css?v=<?= $asset_v('css/style.css') ?>">
    <!-- validate.js runs after the HTML is parsed. -->
    <script src="<?= BASE_URL ?>js/validate.js?v=<?= $asset_v('js/validate.js') ?>" defer></script>
    <!-- admin.js only does anything on the admin product form. -->
    <script src="<?= BASE_URL ?>js/admin.js?v=<?= $asset_v('js/admin.js') ?>" defer></script>
    <!-- Styled confirm dialog for destructive forms (data-confirm). -->
    <script src="<?= BASE_URL ?>js/confirm.js?v=<?= $asset_v('js/confirm.js') ?>" defer></script>
</head>
<body>

<header class="site-header">
    <div class="header-inner">

        <a href="<?= is_admin() ? BASE_URL . 'views/admin/dashboard.php' : BASE_URL ?>" class="logo">Shoppn</a>

        <?php if (!is_admin()): ?>
        <form action="<?= BASE_URL ?>views/search_results.php" method="GET" class="search-box">
            <input type="text" name="user_query" placeholder="Search products..." aria-label="Search products">
            <button type="submit">Search</button>
        </form>
        <?php endif; ?>

        <nav class="site-nav" aria-label="Account">
            <?php if (is_logged_in()): ?>
                <span class="welcome">
                    <?= htmlspecialchars($_SESSION['customer_name'] ?? 'User') ?>
                </span>
            <?php endif; ?>

            <?php if (!is_admin()): ?>
            <a href="<?= BASE_URL ?>views/cart.php" class="nav-icon"
               aria-label="Cart, <?= (int) $cart_items ?> items, GH¢ <?= number_format($cart_price, 2) ?>">
                <span class="nav-glyph">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/>
                    </svg>
                    <span class="nav-badge"><?= (int) $cart_items ?></span>
                </span>
                <span>Cart</span>
            </a>
            <?php endif; ?>

            <?php if (is_logged_in()): ?>
                <a class="nav-icon" href="<?= BASE_URL ?>views/account/my_account.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.2"/><path d="M5 19.5c1.4-3 3.8-4.5 7-4.5s5.6 1.5 7 4.5"/>
                    </svg>
                    <span>Account</span>
                </a>

                <?php if (!is_admin()): ?>
                    <a class="nav-icon" href="<?= BASE_URL ?>views/account/my_orders.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 3.5h7l5 5V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z"/><path d="M14 3.5V9h5M8 13h8M8 17h5"/>
                        </svg>
                        <span>Orders</span>
                    </a>
                <?php endif; ?>

                <?php if (is_admin()): ?>
                    <a class="nav-icon" href="<?= BASE_URL ?>views/admin/orders.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 3.5h7l5 5V20a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1z"/><path d="M14 3.5V9h5M8 13h8M8 17h5"/>
                        </svg>
                        <span>Orders</span>
                    </a>
                    <a class="nav-icon" href="<?= BASE_URL ?>views/admin/product.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>
                        </svg>
                        <span>Products</span>
                    </a>
                    <a class="nav-icon" href="<?= BASE_URL ?>views/admin/category.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M3.5 7.5h6l2 2h9v9.5a1.5 1.5 0 0 1-1.5 1.5h-14A1.5 1.5 0 0 1 3.5 19z"/><path d="M3.5 7.5V5.8A1.3 1.3 0 0 1 4.8 4.5H9l2 3"/>
                        </svg>
                        <span>Categories</span>
                    </a>
                    <a class="nav-icon" href="<?= BASE_URL ?>views/admin/brand.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M4 12.5 12.2 4.3a2 2 0 0 1 1.4-.6H20v6.4a2 2 0 0 1-.6 1.4L11.5 20a1.8 1.8 0 0 1-2.5 0L4 15a1.8 1.8 0 0 1 0-2.5z"/><circle cx="16.5" cy="7.5" r="1"/>
                        </svg>
                        <span>Brands</span>
                    </a>
                <?php endif; ?>

                <a class="nav-icon" href="<?= BASE_URL ?>logout.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M10 7V5.5A1.5 1.5 0 0 1 11.5 4h7A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-7A1.5 1.5 0 0 1 10 18.5V17"/><path d="M4 12h10M11.5 8.5 15 12l-3.5 3.5"/>
                    </svg>
                    <span>Logout</span>
                </a>
            <?php else: ?>
                <a class="nav-icon" href="<?= BASE_URL ?>views/login.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M14 7V5.5A1.5 1.5 0 0 0 12.5 4h-7A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20h7a1.5 1.5 0 0 0 1.5-1.5V17"/><path d="M10 12h10M16.5 8.5 20 12l-3.5 3.5"/>
                    </svg>
                    <span>Login</span>
                </a>
                <a class="nav-icon" href="<?= BASE_URL ?>views/register.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10" cy="8" r="3"/><path d="M4.5 19c1.2-2.6 3.2-4 5.5-4s4.3 1.4 5.5 4"/><path d="M18 8v6M15 11h6"/>
                    </svg>
                    <span>Register</span>
                </a>
            <?php endif; ?>
        </nav>

    </div>
</header>

<?php if ($flash_success !== null || $flash_notice !== null || $flash_error !== null): ?>
    <!-- role="status" makes screen readers announce the message without
         stealing focus; the error variant adds role="alert" for urgency. -->
    <div class="flash-wrap" role="status" aria-live="polite">
        <?php if ($flash_success !== null): ?>
            <div class="notice"><?= htmlspecialchars($flash_success) ?></div>
        <?php endif; ?>

        <?php if ($flash_notice !== null): ?>
            <div class="notice"><?= htmlspecialchars($flash_notice) ?></div>
        <?php endif; ?>

        <?php if ($flash_error !== null): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($flash_error) ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

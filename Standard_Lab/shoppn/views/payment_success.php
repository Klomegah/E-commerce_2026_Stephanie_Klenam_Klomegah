<?php

/**
 * views/payment_success.php - payment invoice page.
 */

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to view your invoice.';
    redirect('views/login.php');
}

$orderId = CartController::asPositiveInt($_GET['order_id'] ?? null);

if ($orderId === null) {
    $_SESSION['error'] = 'Invalid order.';
    redirect('views/cart.php');
}

$cartController = new CartController();
$order          = $cartController->getOrderById($orderId);

if ($order === null) {
    $_SESSION['error'] = 'Order not found.';
    redirect('views/cart.php');
}

if (!is_admin() && (int) $order['customer_id'] !== (int) ($_SESSION['customer_id'] ?? 0)) {
    $_SESSION['error'] = 'That invoice does not belong to your account.';
    redirect('views/cart.php');
}

/* The receipt banner states the outcome. Drop the flash so the header
   does not print the same sentence again. */
unset($_SESSION['success']);

$justPaid  = isset($_SESSION['payment_order_id'])
    && (int) $_SESSION['payment_order_id'] === $orderId;
$emailSent = $justPaid && !empty($_SESSION['order_email_sent']);
$emailTo   = $justPaid ? trim((string) ($_SESSION['order_email_to'] ?? '')) : '';

$isOwner   = !is_admin()
    && (int) $order['customer_id'] === (int) ($_SESSION['customer_id'] ?? 0);
$fullName  = $isOwner ? trim((string) ($_SESSION['customer_name'] ?? '')) : '';
$firstName = $fullName === '' ? '' : strtok($fullName, ' ');
$firstName = is_string($firstName) && $firstName !== '' ? $firstName : '';

$timestamp   = strtotime((string) $order['order_date']);
$dateLabel   = $timestamp !== false ? date('j M Y', $timestamp) : (string) $order['order_date'];
$status      = (string) $order['order_status'];
$statusLabel = ucfirst(str_replace('_', ' ', $status));
$statusClass = preg_replace('/[^a-z0-9_-]/', '', strtolower($status));

$page_title = $justPaid ? 'Payment Received' : 'Invoice';

require_once __DIR__ . '/layout/header.php';
?>

<div class="container">

    <?php require __DIR__ . '/layout/sidebar.php'; ?>

    <main class="main-content receipt">
        <header class="receipt-head">
            <span class="receipt-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6 9 17l-5-5"/>
                </svg>
            </span>
            <div>
                <p class="receipt-kicker"><?= $justPaid ? 'Order confirmed' : 'Invoice' ?></p>
                <h1><?= $justPaid ? 'Payment received' : 'Order #' . (int) $order['order_id'] ?></h1>
                <p class="receipt-lead">
                    <?php if ($firstName !== ''): ?>
                        Thank you, <?= htmlspecialchars($firstName) ?>.
                    <?php else: ?>
                        Thank you.
                    <?php endif; ?>
                    <?php if ($emailSent && $emailTo !== ''): ?>
                        A confirmation email is on its way to <?= htmlspecialchars($emailTo) ?>.
                    <?php elseif ($justPaid): ?>
                        Your order is saved. The confirmation email could not be sent.
                    <?php else: ?>
                        This is the invoice for your order.
                    <?php endif; ?>
                </p>
            </div>
        </header>

        <dl class="receipt-facts">
            <div>
                <dt>Order</dt>
                <dd><?= htmlspecialchars((string) $order['order_id']) ?></dd>
            </div>
            <div>
                <dt>Invoice</dt>
                <dd><?= htmlspecialchars((string) $order['invoice_no']) ?></dd>
            </div>
            <div>
                <dt>Date</dt>
                <dd><?= htmlspecialchars($dateLabel) ?></dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd>
                    <span class="order-status order-status-<?= htmlspecialchars($statusClass) ?>">
                        <?= htmlspecialchars($statusLabel) ?>
                    </span>
                </dd>
            </div>
        </dl>

        <section class="receipt-lines" aria-labelledby="receipt-items-title">
            <h2 id="receipt-items-title">Items</h2>
            <ul class="receipt-list">
                <?php
                $total = 0.0;

                foreach ($order['order_details'] as $detail):
                    $qty      = (int) $detail['qty'];
                    $price    = (float) $detail['product_price'];
                    $subtotal = $qty * $price;
                    $total   += $subtotal;
                ?>
                    <li>
                        <span class="receipt-item-name"><?= htmlspecialchars((string) $detail['product_title']) ?></span>
                        <span class="receipt-item-meta"><?= $qty ?> &times; GH&cent; <?= number_format($price, 2) ?></span>
                        <span class="receipt-item-sum">GH&cent; <?= number_format($subtotal, 2) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="receipt-total">
                <span>Total paid</span>
                <strong>GH&cent; <?= number_format($total, 2) ?></strong>
            </div>
        </section>

        <p class="cart-actions">
            <a class="btn" href="<?= BASE_URL ?>index.php">Continue Shopping</a>
            <?php if (!is_admin()): ?>
                <a class="btn btn-cancel" href="<?= BASE_URL ?>views/account/my_orders.php">
                    My Orders
                </a>
            <?php endif; ?>
        </p>
    </main>

</div>

<?php
require_once __DIR__ . '/layout/footer.php';

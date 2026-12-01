<?php

/**
 * views/admin/orders.php - every paid order, with a status the admin can change.
 */

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CartController.php';

require_admin();

$page_title = 'Orders';

$success = $_SESSION['success'] ?? null;
$notice  = $_SESSION['notice'] ?? null;
$error   = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['notice'], $_SESSION['error']);

$orders  = (new CartController())->getAllOrders();
$choices = [
    'paid'       => 'Paid',
    'processing' => 'Processing',
    'shipped'    => 'Shipped',
    'delivered'  => 'Delivered',
];

$filter = (string) ($_GET['status'] ?? '');

if (!isset($choices[$filter])) {
    $filter = '';
}

$counts = ['all' => count($orders)];

foreach ($choices as $value => $choiceLabel) {
    $counts[$value] = 0;
}

foreach ($orders as $order) {
    $orderStatus = (string) $order['order_status'];

    if (isset($counts[$orderStatus])) {
        $counts[$orderStatus]++;
    }
}

$visible = $filter === ''
    ? $orders
    : array_values(array_filter(
        $orders,
        function ($order) use ($filter) {
            return (string) $order['order_status'] === $filter;
        }
    ));

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <main class="main-content">
        <h1>Orders</h1>

        <p class="muted">
            Changing a status emails the customer at the address on their account.
        </p>

        <nav class="order-filters" aria-label="Filter orders by status">
            <a class="<?= $filter === '' ? 'is-on' : '' ?>"
               href="<?= BASE_URL ?>views/admin/orders.php">
                All <span><?= (int) $counts['all'] ?></span>
            </a>
            <?php foreach ($choices as $value => $choiceLabel): ?>
                <a class="<?= $filter === $value ? 'is-on' : '' ?>"
                   href="<?= BASE_URL ?>views/admin/orders.php?status=<?= $value ?>">
                    <?= htmlspecialchars($choiceLabel) ?> <span><?= (int) $counts[$value] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($success !== null): ?>
            <div class="notice notice-ok"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($notice !== null): ?>
            <div class="notice"><?= htmlspecialchars($notice) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($visible === []): ?>
            <div class="notice">
                <?= $orders === [] ? 'No orders yet.' : 'No orders with that status.' ?>
            </div>
        <?php else: ?>
            <table class="cart-table order-history">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Date</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="cart-col-price">Total</th>
                        <th scope="col"><span class="sr-only">Invoice</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visible as $order):
                        $orderId   = (int) $order['order_id'];
                        $status    = (string) $order['order_status'];
                        $timestamp = strtotime((string) $order['order_date']);
                        $dateLabel = $timestamp !== false ? date('j M Y', $timestamp) : (string) $order['order_date'];
                        $name      = trim((string) ($order['customer_name'] ?? ''));
                        $email     = trim((string) ($order['customer_email'] ?? ''));
                    ?>
                        <tr>
                            <td>
                                <strong>#<?= $orderId ?></strong><br>
                                <span class="muted">Inv. <?= htmlspecialchars((string) $order['invoice_no']) ?></span>
                            </td>
                            <td>
                                <?= htmlspecialchars($name !== '' ? $name : 'Unknown') ?><br>
                                <?php if ($email !== ''): ?>
                                    <span class="muted"><?= htmlspecialchars($email) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($dateLabel) ?></td>
                            <td>
                                <form class="status-form" method="POST"
                                      action="<?= BASE_URL ?>actions/update_order_status_action.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                    <?php if ($filter !== ''): ?>
                                        <input type="hidden" name="list_status" value="<?= htmlspecialchars($filter) ?>">
                                    <?php endif; ?>
                                    <label class="sr-only" for="status-<?= $orderId ?>">Status for order <?= $orderId ?></label>
                                    <select id="status-<?= $orderId ?>" name="order_status">
                                        <?php foreach ($choices as $value => $choiceLabel): ?>
                                            <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($choiceLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm">Update</button>
                                </form>
                            </td>
                            <td class="cart-col-price">
                                GH&cent; <?= number_format((float) $order['order_total'], 2) ?>
                            </td>
                            <td>
                                <a class="btn btn-small"
                                   href="<?= BASE_URL ?>views/payment_success.php?order_id=<?= $orderId ?>">
                                    Invoice
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

</div>

<?php
require_once __DIR__ . '/../layout/footer.php';

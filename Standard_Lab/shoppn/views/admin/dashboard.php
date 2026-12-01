<?php

/**
 * views/admin/dashboard.php - the page an admin lands on.
 */

require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CartController.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

require_admin();

$page_title = 'Dashboard';

$orders   = (new CartController())->getAllOrders();
$products = (new ProductController())->getAllProducts();

$orderCount = count($orders);
$revenue    = 0.0;
$waiting    = 0;

foreach ($orders as $order) {
    $revenue += (float) $order['order_total'];

    if (in_array((string) $order['order_status'], ['paid', 'processing'], true)) {
        $waiting++;
    }
}

$recent = array_slice($orders, 0, 5);
$name   = trim((string) ($_SESSION['customer_name'] ?? 'Admin'));

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container admin-shell">

    <main class="main-content dashboard">
        <p class="receipt-kicker">Admin</p>
        <h1>Hello, <?= htmlspecialchars($name) ?></h1>
        <p class="muted">Orders, catalogue, and what still needs to go out.</p>

        <dl class="dash-stats">
            <div>
                <dt>Orders</dt>
                <dd><?= (int) $orderCount ?></dd>
            </div>
            <div>
                <dt>Paid</dt>
                <dd>GH&cent; <?= number_format($revenue, 2) ?></dd>
            </div>
            <div>
                <dt>Products</dt>
                <dd><?= count($products) ?></dd>
            </div>
            <div>
                <dt>To send</dt>
                <dd><?= (int) $waiting ?></dd>
            </div>
        </dl>

        <section class="dash-panel" aria-labelledby="recent-orders-title">
            <div class="dash-panel-head">
                <h2 id="recent-orders-title">Recent orders</h2>
                <a href="<?= BASE_URL ?>views/admin/orders.php">All orders</a>
            </div>

            <?php if ($recent === []): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <table class="cart-table order-history">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="cart-col-price">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $order):
                            $status      = (string) $order['order_status'];
                            $statusLabel = ucfirst(str_replace('_', ' ', $status));
                            $statusClass = preg_replace('/[^a-z0-9_-]/', '', strtolower($status));
                            $who         = trim((string) ($order['customer_name'] ?? ''));
                        ?>
                            <tr>
                                <td><strong>#<?= (int) $order['order_id'] ?></strong></td>
                                <td><?= htmlspecialchars($who !== '' ? $who : 'Unknown') ?></td>
                                <td>
                                    <span class="order-status order-status-<?= htmlspecialchars($statusClass) ?>">
                                        <?= htmlspecialchars($statusLabel) ?>
                                    </span>
                                </td>
                                <td class="cart-col-price">
                                    GH&cent; <?= number_format((float) $order['order_total'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <nav class="dash-links" aria-label="Admin sections">
            <a href="<?= BASE_URL ?>views/admin/orders.php">
                <strong>Orders</strong>
                <span>Update a status and email the customer</span>
            </a>
            <a href="<?= BASE_URL ?>views/admin/product.php">
                <strong>Products</strong>
                <span>Add, edit, and remove what you sell</span>
            </a>
            <a href="<?= BASE_URL ?>views/admin/category.php">
                <strong>Categories</strong>
                <span>Group products for the shop menu</span>
            </a>
            <a href="<?= BASE_URL ?>views/admin/brand.php">
                <strong>Brands</strong>
                <span>The names shown on each product</span>
            </a>
        </nav>
    </main>

</div>

<?php
require_once __DIR__ . '/../layout/footer.php';

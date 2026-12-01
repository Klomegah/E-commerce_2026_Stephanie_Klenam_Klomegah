<?php

/**
 * actions/update_order_status_action.php - admin changes an order status
 * and emails the customer.
 */

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../classes/OrderEmail.php';

require_admin();

$ordersBack = 'views/admin/orders.php';
$listStatus = (string) ($_POST['list_status'] ?? '');

if (in_array($listStatus, ['paid', 'processing', 'shipped', 'delivered'], true)) {
    $ordersBack .= '?status=' . $listStatus;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($ordersBack);
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = 'Your session expired. Please try again.';
    redirect($ordersBack);
}

$orderId = CartController::asPositiveInt($_POST['order_id'] ?? null);
$status  = trim((string) ($_POST['order_status'] ?? ''));

if ($orderId === null) {
    $_SESSION['error'] = 'Invalid order.';
    redirect($ordersBack);
}

$controller = new CartController();
$result     = $controller->updateOrderStatus($orderId, $status);

if (empty($result['success'])) {
    $_SESSION['error'] = $result['error'] ?? 'Could not update the order.';
    redirect($ordersBack);
}

$label = ucfirst(str_replace('_', ' ', $status));

if (empty($result['changed'])) {
    $_SESSION['notice'] = 'Order #' . $orderId . ' is already ' . strtolower($label) . '.';
    redirect($ordersBack);
}

$emailSent = false;
$customer  = $result['customer'] ?? null;
$order     = $controller->getOrderById($orderId);

if (is_array($customer) && is_array($order)) {
    try {
        $emailSent = OrderEmail::sendStatusUpdate(
            $order,
            (string) ($customer['customer_email'] ?? ''),
            (string) ($customer['customer_name'] ?? 'Customer')
        );
    } catch (Throwable $e) {
        error_log('Order status email failed for order ' . $orderId . ': ' . $e->getMessage());
    }
}

$_SESSION['success'] = $emailSent
    ? 'Order #' . $orderId . ' is now ' . strtolower($label) . '. The customer has been emailed.'
    : 'Order #' . $orderId . ' is now ' . strtolower($label) . '. The customer could not be emailed.';

redirect($ordersBack);

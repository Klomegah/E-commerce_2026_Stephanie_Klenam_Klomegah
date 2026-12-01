<?php
/**
 * views/account/my_account.php - the customer's account page.
 */


require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

require_login();   // <-- before any output

$page_title = 'My Account';

$customerController = new CustomerController();
$customer = $customerController->getCustomerById(core_get_user_id());

$success = $_SESSION['success'] ?? null;
$error   = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

require_once __DIR__ . '/../layout/header.php';
?>

<div class="container">

    <?php require __DIR__ . '/../layout/sidebar.php'; ?>

    <main class="main-content account">
        <?php if ($success !== null): ?>
            <div class="notice"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($customer):
            $accountName = trim((string) $customer['customer_name']);
            $initial = $accountName === '' ? '?' : strtoupper(substr($accountName, 0, 1));
        ?>
            <header class="account-hero">
                <span class="account-avatar" aria-hidden="true"><?= htmlspecialchars($initial) ?></span>
                <div>
                    <h1><?= htmlspecialchars($accountName !== '' ? $accountName : 'My Account') ?></h1>
                    <p class="muted">
                        <?= htmlspecialchars((string) $customer['customer_email']) ?>
                        · <?= is_admin() ? 'Administrator' : 'Customer' ?>
                    </p>
                </div>
            </header>

            <dl class="account-details">
                <div>
                    <dt>Customer ID</dt>
                    <dd><?= (int) $customer['customer_id'] ?></dd>
                </div>
                <div>
                    <dt>Contact</dt>
                    <dd><?= htmlspecialchars((string) $customer['customer_contact']) ?></dd>
                </div>
                <div>
                    <dt>City</dt>
                    <dd><?= htmlspecialchars((string) $customer['customer_city']) ?></dd>
                </div>
                <div>
                    <dt>Country</dt>
                    <dd><?= htmlspecialchars((string) $customer['customer_country']) ?></dd>
                </div>
            </dl>

            <nav class="account-menu" aria-label="Account actions">
                <?php if (!is_admin()): ?>
                    <a href="<?= BASE_URL ?>views/account/my_orders.php">
                        <strong>My orders</strong>
                        <span>Invoices and what you have paid</span>
                    </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>views/account/edit_account.php">
                    <strong>Edit details</strong>
                    <span>Name, email, city, and contact</span>
                </a>
                <a href="<?= BASE_URL ?>views/account/change_pass.php">
                    <strong>Change password</strong>
                    <span>Choose a new password for this account</span>
                </a>
                <a href="<?= BASE_URL ?>logout.php">
                    <strong>Log out</strong>
                    <span>Leave this account on this device</span>
                </a>
                <?php if (!is_admin()): ?>
                    <a class="account-menu-danger" href="<?= BASE_URL ?>views/account/delete_account.php">
                        <strong>Delete account</strong>
                        <span>Remove this account permanently</span>
                    </a>
                <?php endif; ?>
            </nav>
        <?php else: ?>
            <h1>My Account</h1>
            <div class="alert alert-error">Could not load your account details.</div>
        <?php endif; ?>
    </main>


</div>

<?php
require_once __DIR__ . '/../layout/footer.php';

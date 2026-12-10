<?php
// The logged-in customer's orders.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/functions.php';
blockAdminBuying();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM v_order_summary WHERE user_id = ? ORDER BY order_date DESC, order_id DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
$activeNav = 'orders';
$pageCss   = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-band"><div class="cart-wrap"><h1>My orders</h1></div></div>

<div class="cart-wrap">
<?php if (!$orders): ?>
    <div class="empty-state">
        <h2>No orders yet</h2>
        <p>When you place an order, it will show up here.</p>
        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/shop.php">Start shopping</a>
    </div>
<?php else: ?>
    <div class="orders-list">
    <?php foreach ($orders as $o): ?>
        <div class="order-card">
            <div class="order-head">
                <strong>Order #<?php echo (int) $o['order_id']; ?></strong>
                <span class="status-badge status-<?php echo h($o['status']); ?>"><?php echo h(statusLabel($o['status'])); ?></span>
            </div>
            <div class="order-meta">
                <span><?php echo h(date('M j, Y g:i A', strtotime($o['order_date']))); ?></span>
                <span><?php echo h(paymentLabel($o['payment_method'])); ?></span>
                <?php if (isset($o['item_count'])): ?><span><?php echo (int) $o['item_count']; ?> item(s)</span><?php endif; ?>
                <span class="order-total"><?php echo h(formatPrice($o['total_amount'])); ?></span>
            </div>
            <div class="order-actions">
                <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/order-details.php?id=<?php echo (int) $o['order_id']; ?>">View details</a>
                <?php if ($o['status'] === 'pending'): ?>
                    <form method="post" action="<?php echo BASE_URL; ?>/checkout-action.php"
                          onsubmit="return confirm('Cancel this order?');">
                        <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn btn-cancel">Cancel order</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

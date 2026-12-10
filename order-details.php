<?php
// One order with its items. Only the owner can open it.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/functions.php';
blockAdminBuying();

$userId  = (int) $_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$order = false;
if ($orderId) {
    // user_id is part of the WHERE: another customer's order id returns nothing.
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();
}
if (!$order) {
    $_SESSION['error_msg'] = 'Order not found.';
    header('Location: ' . BASE_URL . '/my-orders.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT oi.quantity, oi.unit_price, b.book_id, b.title, b.author, b.isbn, b.cover_image
       FROM order_items oi
       JOIN books b ON b.book_id = oi.book_id
      WHERE oi.order_id = ?
      ORDER BY oi.order_item_id'
);
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$steps = ['pending', 'processing', 'ready', 'completed'];
$currentStep = array_search($order['status'], $steps, true);

$pageTitle = 'Order #' . (int) $order['order_id'];
$activeNav = 'orders';
$pageCss   = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-band"><div class="cart-wrap"><h1>Order #<?php echo (int) $order['order_id']; ?></h1></div></div>

<div class="cart-wrap">
    <?php if ($order['status'] === 'cancelled'): ?>
        <div class="alert-error">This order was cancelled.</div>
    <?php else: ?>
        <ol class="tracker">
        <?php foreach ($steps as $i => $s): ?>
            <li class="<?php echo $i < $currentStep ? 'done' : ($i === $currentStep ? 'current' : ''); ?>">
                <span class="dot"><?php echo $i < $currentStep ? '&#10003;' : $i + 1; ?></span>
                <span><?php echo h(statusLabel($s)); ?></span>
            </li>
        <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <div class="cart-layout">
        <div class="cart-list">
        <?php foreach ($items as $it): ?>
            <div class="cart-row">
                <a class="cart-thumb" href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $it['book_id']; ?>">
                    <?php echo coverHtml($it, 'cart-thumb-img'); ?>
                </a>
                <div class="cart-info">
                    <a class="cart-title" href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $it['book_id']; ?>"><?php echo h($it['title']); ?></a>
                    <div class="cart-author"><?php echo h($it['author']); ?></div>
                    <div class="cart-price"><?php echo h(formatPrice($it['unit_price'])); ?> &times; <?php echo (int) $it['quantity']; ?></div>
                </div>
                <div class="cart-controls">
                    <div class="cart-line-total"><?php echo h(formatPrice((float) $it['unit_price'] * (int) $it['quantity'])); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <aside class="cart-summary">
            <h2>Order info</h2>
            <div class="sum-line"><span>Status</span><span class="status-badge status-<?php echo h($order['status']); ?>"><?php echo h(statusLabel($order['status'])); ?></span></div>
            <div class="sum-line"><span>Placed</span><span><?php echo h(date('M j, Y g:i A', strtotime($order['order_date']))); ?></span></div>
            <div class="sum-line"><span>Payment</span><span><?php echo h(paymentLabel($order['payment_method'])); ?></span></div>
            <div class="sum-line"><span>Contact</span><span><?php echo h($order['contact_number']); ?></span></div>
            <div class="sum-block"><span>Address</span><p><?php echo nl2br(h($order['shipping_address'])); ?></p></div>
            <div class="sum-line sum-total"><span>Total</span><span><?php echo h(formatPrice($order['total_amount'])); ?></span></div>

            <?php if ($order['status'] === 'pending'): ?>
                <form method="post" action="<?php echo BASE_URL; ?>/checkout-action.php" onsubmit="return confirm('Cancel this order?');">
                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-cancel">Cancel order</button>
                </form>
            <?php endif; ?>
            <a class="cart-continue" href="<?php echo BASE_URL; ?>/my-orders.php">&larr; Back to my orders</a>
        </aside>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

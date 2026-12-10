<?php
// Checkout page (form only). The order is placed by checkout-action.php (Kenneth).
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/functions.php';
blockAdminBuying();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT ci.quantity AS cart_qty, b.book_id, b.title, b.author, b.isbn, b.cover_image, b.price, b.quantity AS stock
       FROM cart_items ci
       JOIN v_book_catalog b ON b.book_id = ci.book_id
      WHERE ci.user_id = ?
      ORDER BY ci.added_at DESC'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

if (!$items) {
    $_SESSION['error_msg'] = 'Your cart is empty.';
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$total = 0.0;
foreach ($items as $it) {
    if ((int) $it['cart_qty'] > (int) $it['stock']) {
        $_SESSION['error_msg'] = 'Please fix the quantity of "' . $it['title'] . '" first.';
        header('Location: ' . BASE_URL . '/cart.php');
        exit;
    }
    $total += (float) $it['price'] * (int) $it['cart_qty'];
}

// Prefill from the customer's account.
$stmt = $pdo->prepare('SELECT phone, address FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$account = $stmt->fetch() ?: ['phone' => '', 'address' => ''];

$pageTitle = 'Checkout';
$activeNav = 'cart';
$pageCss   = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-band"><div class="cart-wrap"><h1>Checkout</h1></div></div>

<div class="cart-wrap">
    <div class="cart-layout">
        <form method="post" action="<?php echo BASE_URL; ?>/checkout-action.php" class="checkout-form">
            <input type="hidden" name="action" value="place">

            <label for="shipping_address">Shipping address</label>
            <textarea id="shipping_address" name="shipping_address" rows="3" required maxlength="500"><?php echo h($account['address']); ?></textarea>

            <label for="contact_number">Contact number</label>
            <input type="text" id="contact_number" name="contact_number" required maxlength="20"
                   pattern="[0-9+\-\s]{7,20}" title="Numbers only, for example 09123456789"
                   value="<?php echo h($account['phone']); ?>">

            <fieldset>
                <legend>Payment method</legend>
                <label class="radio-line"><input type="radio" name="payment_method" value="cod" checked> Cash on delivery</label>
                <label class="radio-line"><input type="radio" name="payment_method" value="pickup"> Pay on store pickup</label>
            </fieldset>

            <button type="submit" class="btn btn-primary">Place order</button>
            <a class="cart-continue" href="<?php echo BASE_URL; ?>/cart.php">Back to cart</a>
        </form>

        <aside class="cart-summary">
            <h2>Order summary</h2>
            <?php foreach ($items as $it): ?>
                <div class="sum-item">
                    <span class="cart-thumb small"><?php echo coverHtml($it, 'cart-thumb-img'); ?></span>
                    <span class="sum-item-text">
                        <?php echo h($it['title']); ?>
                        <small>&times; <?php echo (int) $it['cart_qty']; ?></small>
                    </span>
                    <span><?php echo h(formatPrice((float) $it['price'] * (int) $it['cart_qty'])); ?></span>
                </div>
            <?php endforeach; ?>
            <div class="sum-line sum-total"><span>Total</span><span><?php echo h(formatPrice($total)); ?></span></div>
        </aside>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

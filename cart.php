<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/functions.php';
blockAdminBuying();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT ci.cart_item_id, ci.quantity AS cart_qty,
            b.book_id, b.title, b.author, b.isbn, b.cover_image, b.price, b.quantity AS stock
       FROM cart_items ci
       JOIN v_book_catalog b ON b.book_id = ci.book_id
      WHERE ci.user_id = ?
      ORDER BY ci.added_at DESC'
);
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

$subtotal = 0.0;
$hasProblem = false;
foreach ($items as $it) {
    $subtotal += (float) $it['price'] * (int) $it['cart_qty'];
    if ((int) $it['cart_qty'] > (int) $it['stock']) {
        $hasProblem = true;
    }
}

$pageTitle = 'My Cart';
$activeNav = 'cart';
$pageCss   = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-band"><div class="cart-wrap"><h1>Your cart</h1></div></div>

<div class="cart-wrap">
<?php if (!$items): ?>
    <div class="empty-state">
        <h2>Your cart is empty</h2>
        <p>Find something good to read.</p>
        <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/shop.php">Browse books</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-list">
        <?php foreach ($items as $it):
            $lineTotal = (float) $it['price'] * (int) $it['cart_qty'];
            $over = (int) $it['cart_qty'] > (int) $it['stock'];
        ?>
            <div class="cart-row">
                <a class="cart-thumb" href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $it['book_id']; ?>">
                    <?php echo coverHtml($it, 'cart-thumb-img'); ?>
                </a>
                <div class="cart-info">
                    <a class="cart-title" href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $it['book_id']; ?>"><?php echo h($it['title']); ?></a>
                    <div class="cart-author"><?php echo h($it['author']); ?></div>
                    <div class="cart-price"><?php echo h(formatPrice($it['price'])); ?> each</div>
                    <?php if ((int) $it['stock'] < 1): ?>
                        <div class="cart-warn">Out of stock. Please remove this item.</div>
                    <?php elseif ($over): ?>
                        <div class="cart-warn">Only <?php echo (int) $it['stock']; ?> left. Lower the quantity.</div>
                    <?php endif; ?>
                </div>
                <div class="cart-controls">
                    <form method="post" action="<?php echo BASE_URL; ?>/cart-action.php" class="qty-form">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="cart_item_id" value="<?php echo (int) $it['cart_item_id']; ?>">
                        <button type="submit" name="quantity" value="<?php echo max(1, (int) $it['cart_qty'] - 1); ?>"
                                <?php echo (int) $it['cart_qty'] <= 1 ? 'disabled' : ''; ?> aria-label="Decrease quantity">&minus;</button>
                        <span class="qty-num"><?php echo (int) $it['cart_qty']; ?></span>
                        <button type="submit" name="quantity" value="<?php echo (int) $it['cart_qty'] + 1; ?>"
                                <?php echo (int) $it['cart_qty'] >= (int) $it['stock'] ? 'disabled' : ''; ?> aria-label="Increase quantity">+</button>
                    </form>
                    <div class="cart-line-total"><?php echo h(formatPrice($lineTotal)); ?></div>
                    <form method="post" action="<?php echo BASE_URL; ?>/cart-action.php">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="cart_item_id" value="<?php echo (int) $it['cart_item_id']; ?>">
                        <button type="submit" class="link-remove">Remove</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <aside class="cart-summary">
            <h2>Order summary</h2>
            <div class="sum-line"><span>Items</span><span><?php echo array_sum(array_column($items, 'cart_qty')); ?></span></div>
            <div class="sum-line sum-total"><span>Subtotal</span><span><?php echo h(formatPrice($subtotal)); ?></span></div>
            <p class="sum-note">Pay by cash on delivery or at store pickup. No online payment.</p>
            <?php if ($hasProblem): ?>
                <span class="btn btn-primary btn-disabled">Fix quantities to checkout</span>
            <?php else: ?>
                <a class="btn btn-primary" href="<?php echo BASE_URL; ?>/checkout.php">Checkout</a>
            <?php endif; ?>
            <a class="cart-continue" href="<?php echo BASE_URL; ?>/shop.php">Continue shopping</a>
        </aside>
    </div>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

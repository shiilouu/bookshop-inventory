<?php
// Cart actions. POST only: add, update, remove.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

blockAdminBuying();

$userId   = (int) $_SESSION['user_id'];          // never a user id from the form
$action   = $_POST['action'] ?? '';
$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
$cartUrl  = BASE_URL . '/cart.php';
$backUrl  = $cartUrl;

function cartDone(string $type, string $message, string $url): void
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    header('Location: ' . $url);
    exit;
}

try {
    if ($action === 'add') {
        $backUrl = safeBackUrl($cartUrl);
        $bookId  = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$bookId || $bookId < 1) {
            cartDone('err', 'Invalid book.', $backUrl);
        }
        if ($quantity === false || $quantity === null || $quantity < 1) {
            cartDone('err', 'Quantity must be at least 1.', $backUrl);
        }

        $stmt = $pdo->prepare('SELECT book_id, title, quantity FROM books WHERE book_id = ? AND is_active = TRUE');
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();
        if (!$book) {
            cartDone('err', 'That book is not available.', $backUrl);
        }
        $stock = (int) $book['quantity'];
        if ($stock < 1) {
            cartDone('err', '"' . $book['title'] . '" is out of stock.', $backUrl);
        }

        $stmt = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE user_id = ? AND book_id = ?');
        $stmt->execute([$userId, $bookId]);
        $existing = $stmt->fetch();
        $inCart   = $existing ? (int) $existing['quantity'] : 0;
        $newQty   = $inCart + $quantity;

        if ($newQty > $stock) {
            cartDone('err', 'Only ' . $stock . ' copies of "' . $book['title'] . '" available'
                . ($inCart > 0 ? ' (you already have ' . $inCart . ' in your cart).' : '.'), $backUrl);
        }

        if ($existing) {
            $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ? AND user_id = ?');
            $stmt->execute([$newQty, $existing['cart_item_id'], $userId]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO cart_items (user_id, book_id, quantity) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $bookId, $quantity]);
        }
        cartDone('ok', '"' . $book['title'] . '" was added to your cart.', $backUrl);
    }

    if ($action === 'update') {
        $cartItemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$cartItemId || $quantity === false || $quantity === null || $quantity < 1) {
            cartDone('err', 'Quantity must be at least 1.', $cartUrl);
        }

        $stmt = $pdo->prepare(
            'SELECT ci.cart_item_id, b.title, b.quantity AS stock
               FROM cart_items ci JOIN books b ON b.book_id = ci.book_id
              WHERE ci.cart_item_id = ? AND ci.user_id = ?'
        );
        $stmt->execute([$cartItemId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            cartDone('err', 'Cart item not found.', $cartUrl);
        }
        if ($quantity > (int) $row['stock']) {
            cartDone('err', 'Only ' . (int) $row['stock'] . ' copies of "' . $row['title'] . '" available.', $cartUrl);
        }

        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ? AND user_id = ?');
        $stmt->execute([$quantity, $cartItemId, $userId]);
        cartDone('ok', 'Cart updated.', $cartUrl);
    }

    if ($action === 'remove') {
        $cartItemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$cartItemId) {
            cartDone('err', 'Cart item not found.', $cartUrl);
        }
        $stmt = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?');
        $stmt->execute([$cartItemId, $userId]);
        cartDone('ok', 'Item removed from your cart.', $cartUrl);
    }

    cartDone('err', 'Unknown action.', $cartUrl);
} catch (PDOException $e) {
    cartDone('err', dbErrorMessage($e), $backUrl);
}

<?php
// Shared helper functions.Others may add below, never rename these.

if (!function_exists('getCartCount')) {
    // Total number of books in this customer's cart (used by the header cart icon).
    function getCartCount(PDO $pdo, int $userId): int
    {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }
}

if (!function_exists('formatPrice')) {
    function formatPrice($amount): string
    {
        return '₱' . number_format((float) $amount, 2);
    }
}

if (!function_exists('paymentLabel')) {
    function paymentLabel(string $method): string
    {
        return $method === 'pickup' ? 'Store pickup' : 'Cash on delivery';
    }
}

if (!function_exists('statusLabel')) {
    function statusLabel(string $status): string
    {
        return ucfirst($status);
    }
}

if (!function_exists('blockAdminBuying')) {
    // Admins can't buy: send them back with a message.
    function blockAdminBuying(): void
    {
        if (($_SESSION['role'] ?? '') === 'admin') {
            $_SESSION['error_msg'] = 'Admin accounts cannot shop. Please use a customer account.';
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}

if (!function_exists('safeBackUrl')) {
    // Go back to the page the form came from, only if it is on our own site.
    function safeBackUrl(string $fallback): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $parts   = parse_url($referer);
        $refHost = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if ($refHost !== '' && $refHost === ($_SERVER['HTTP_HOST'] ?? '')) {
            return $referer;
        }
        return $fallback;
    }
}

if (!function_exists('coverHtml')) {
    // Returns the cover markup from bookCover() (works whether bookCover echoes or returns).
    function coverHtml(array $book, string $class = ''): string
    {
        ob_start();
        $returned = bookCover($book, $class);
        $printed  = ob_get_clean();
        return $printed . (is_string($returned) ? $returned : '');
    }
}

<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

$user = require_login('Please sign in or create an account to check out.');

[$lines, $notices] = cart_lines();
if (!$lines) {
    flash('info', 'Your cart is empty.');
    redirect('user/cart.php');
}
$totals = cart_totals($lines);

if (is_post()) {
    verify_csrf();

    if ($notices) {
        // Stock or availability changed since the customer last looked.
        foreach ($notices as $notice) {
            flash('warning', $notice);
        }
        redirect('user/cart.php');
    }

    $data = [
        'ship_name'    => input('ship_name'),
        'ship_phone'   => input('ship_phone'),
        'ship_address' => input('ship_address'),
        'ship_city'    => input('ship_city'),
        'notes'        => input('notes'),
    ];

    $error = null;
    if (mb_strlen($data['ship_name']) < 2 || mb_strlen($data['ship_name']) > 120) {
        $error = 'Please enter the recipient\'s full name.';
    } elseif (!preg_match('/^[0-9+\-\s()]{6,30}$/', $data['ship_phone'])) {
        $error = 'Please enter a valid phone number.';
    } elseif (mb_strlen($data['ship_address']) < 5 || mb_strlen($data['ship_address']) > 255) {
        $error = 'Please enter your delivery address.';
    } elseif (mb_strlen($data['ship_city']) < 2 || mb_strlen($data['ship_city']) > 80) {
        $error = 'Please enter your city.';
    } elseif (mb_strlen($data['notes']) > 500) {
        $error = 'Delivery notes can be at most 500 characters.';
    }
    if ($error) {
        flash('error', $error);
        remember_input();
        redirect('user/checkout.php');
    }

    try {
        $orderId = db_transaction(function () use ($user, $lines, $totals, $data) {
            foreach ($lines as $line) {
                $updated = db_exec(
                    'UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ? AND stock >= ? AND is_active = 1',
                    [$line['quantity'], now(), $line['product']['id'], $line['quantity']]
                );
                if ($updated !== 1) {
                    throw new RuntimeException('stock:' . $line['product']['name']);
                }
            }

            $orderId = db_insert('orders', $data + [
                'order_number'   => 'PS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                'user_id'        => $user['id'],
                'status'         => 'pending',
                'subtotal'       => $totals['subtotal'],
                'delivery_fee'   => $totals['delivery'],
                'total'          => $totals['total'],
                'payment_method' => 'cod',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            foreach ($lines as $line) {
                db_insert('order_items', [
                    'order_id'     => $orderId,
                    'product_id'   => $line['product']['id'],
                    'product_name' => $line['product']['name'],
                    'unit_price'   => $line['product']['price'],
                    'quantity'     => $line['quantity'],
                    'line_total'   => $line['line_total'],
                ]);
            }
            return $orderId;
        });
    } catch (RuntimeException $e) {
        if (strpos($e->getMessage(), 'stock:') !== 0) {
            throw $e;
        }
        flash('error', 'Sorry, "' . substr($e->getMessage(), 6) . '" just sold out. Please review your cart.');
        redirect('user/cart.php');
    }

    if (isset($_POST['save_address'])) {
        db_update('users', (int) $user['id'], [
            'phone'      => $data['ship_phone'],
            'address'    => $data['ship_address'],
            'city'       => $data['ship_city'],
            'updated_at' => now(),
        ]);
    }

    cart_clear();

    $order = db_one('SELECT * FROM orders WHERE id = ?', [$orderId]);
    $itemsText = '';
    foreach ($lines as $line) {
        $itemsText .= sprintf("- %s x%d  %s\n", $line['product']['name'], $line['quantity'], money($line['line_total']));
    }
    send_mail(
        $user['email'],
        "Your PetSmart order {$order['order_number']}",
        "Hi {$user['name']},\n\nThanks for your order! Here's a summary:\n\n{$itemsText}\n"
        . 'Delivery: ' . money($order['delivery_fee']) . "\nTotal (cash on delivery): " . money($order['total']) . "\n\n"
        . "We'll let you know when it ships.\n\n- The PetSmart team"
    );

    flash('success', 'Your order has been placed! We\'ll call you to confirm delivery.');
    redirect('user/order.php', ['id' => $orderId]);
}

$pageTitle = 'Checkout';
$activeNav = 'cart';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
    <div class="page-title">
        <div class="breadcrumbs"><a href="<?= e(url('user/cart.php')) ?>">Cart</a> / Checkout</div>
        <h1>Checkout</h1>
    </div>

    <?php foreach ($notices as $notice): ?>
        <div class="alert alert-warning" style="margin-bottom:1rem"><?= e($notice) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('user/checkout.php')) ?>" class="layout-2col">
        <?= csrf_field() ?>
        <div class="card">
            <h2>Delivery details</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="ship_name">Full name</label>
                    <input id="ship_name" name="ship_name" autocomplete="name" value="<?= e(old('ship_name', $user['name'])) ?>" required maxlength="120">
                </div>
                <div class="field">
                    <label for="ship_phone">Phone</label>
                    <input id="ship_phone" name="ship_phone" type="tel" autocomplete="tel" value="<?= e(old('ship_phone', $user['phone'] ?? '')) ?>" required>
                </div>
                <div class="field full">
                    <label for="ship_address">Address</label>
                    <input id="ship_address" name="ship_address" autocomplete="street-address" value="<?= e(old('ship_address', $user['address'] ?? '')) ?>" required maxlength="255">
                </div>
                <div class="field">
                    <label for="ship_city">City</label>
                    <input id="ship_city" name="ship_city" autocomplete="address-level2" value="<?= e(old('ship_city', $user['city'] ?? '')) ?>" required maxlength="80">
                </div>
                <div class="field">
                    <label>Payment</label>
                    <input value="Cash on delivery" disabled>
                </div>
                <div class="field full">
                    <label for="notes">Delivery notes (optional)</label>
                    <textarea id="notes" name="notes" maxlength="500" placeholder="Landmarks, preferred delivery time…"><?= e(old('notes')) ?></textarea>
                </div>
                <label class="checkbox full"><input type="checkbox" name="save_address" value="1" checked> Save these details to my profile</label>
            </div>
        </div>

        <aside class="card summary">
            <h2>Your order</h2>
            <?php foreach ($lines as $line): ?>
                <div class="line-item" style="margin-bottom:.8rem">
                    <img src="<?= e(image_url($line['product']['image'])) ?>" alt="">
                    <div style="flex:1">
                        <div><?= e($line['product']['name']) ?></div>
                        <div class="muted">× <?= $line['quantity'] ?></div>
                    </div>
                    <strong><?= e(money($line['line_total'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <dl style="margin-top:1rem">
                <dt>Subtotal</dt><dd><?= e(money($totals['subtotal'])) ?></dd>
                <dt>Delivery</dt><dd><?= $totals['delivery'] > 0 ? e(money($totals['delivery'])) : 'Free' ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= e(money($totals['total'])) ?></dd>
            </dl>
            <button class="btn btn-block" type="submit"><i class="fas fa-check" aria-hidden="true"></i> Place order</button>
            <p class="muted" style="margin-top:.75rem;text-align:center">Pay in cash when your order arrives.</p>
        </aside>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

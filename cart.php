<?php
session_start();

/* =========================
   CART PAGE LOGIC (FINAL)
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

  if ($_POST['action'] === 'update' && isset($_POST['qty'])) {
    foreach ($_POST['qty'] as $i => $q) {
      $q = max(0, (int) $q);
      if ($q === 0) {
        unset($_SESSION['cart'][$i]);
      } else {
        $_SESSION['cart'][$i]['qty'] = $q;
      }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart'] ?? []);
  }

  if ($_POST['action'] === 'clear') {
    unset($_SESSION['cart']);
  }

  if (isset($_POST['goCheckout'])) {
    header("Location: checkout.php");
    exit;
  }

  header("Location: cart.php");
  exit;
}

$total = 0;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>Shopping Cart</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://fonts.googleapis.com/css2?family=Titillium+Web:wght@400;600;700&display=swap" rel="stylesheet">

  <style>
    .bg-gif {
      position: fixed;
      inset: 0;
      z-index: -2;
    }

    .bg-gif img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .bg-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .55);
      z-index: -1;
    }

    body {
      margin: 0;
      font-family: 'Titillium Web', sans-serif;
    }

    .cart-wrapper {
      max-width: 720px;
      margin: 40px auto;
      background: #fff;
      border-radius: 15px;
      padding: 20px 25px;
      box-shadow: 0 8px 25px rgba(0, 0, 0, .25);
    }

    .cart-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .cart-header h4 {
      margin: 0;
      font-weight: 700;
      font-size: 22px;
    }

    .remove-all {
      background: none;
      border: none;
      color: #ff5c5c;
      font-weight: 600;
      cursor: pointer;
      font-size: 14px;
    }

    .cart-item {
      display: grid;
      grid-template-columns: 1fr 120px;
      gap: 15px;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid #eee;
    }

    .item-info h5 {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
    }

    .qty-controls {
      display: flex;
      justify-content: flex-start;
      align-items: center;
      gap: 6px;
      margin-top: 6px;
    }

    .qty-controls button {
      width: 26px;
      height: 26px;
      border-radius: 50%;
      border: none;
      background: #e6eeff;
      font-weight: 700;
      cursor: pointer;
      font-size: 16px;
    }

    .qty-controls input {
      width: 40px;
      text-align: center;
      border-radius: 12px;
      border: 1px solid #ddd;
      font-size: 14px;
      padding: 2px 0;
    }

    .price {
      text-align: right;
      font-weight: 700;
      font-size: 14px;
    }

    .subtotal {
      font-size: 12px;
      color: #666;
    }

    .cart-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 20px;
    }

    .checkout-btn {
      background: #6fa8ff;
      color: #fff;
      border: none;
      padding: 8px 22px;
      border-radius: 25px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
    }

    .empty {
      text-align: center;
      padding: 30px 0;
    }

    .back-menu {
      display: inline-block;
      margin-top: 10px;
      padding: 8px 22px;
      background: #6fa8ff;
      color: #fff;
      border-radius: 25px;
      text-decoration: none;
      font-weight: 700;
      font-size: 14px;
    }
  </style>

</head>

<body>

  <div class="bg-gif">
    <img src="image/top.gif" alt="">
  </div>
  <div class="bg-overlay"></div>

  <div class="cart-wrapper">

    <div class="cart-header">
      <h2>My Cart</h2>
      <?php if (!empty($_SESSION['cart'])): ?>
        <form method="post">
          <button class="remove-all" name="action" value="clear">Remove all</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (empty($_SESSION['cart'])): ?>
      <div class="empty">
        <p>Your cart is empty</p>
        <a href="index.php" class="back-menu">Back to Menu</a>
      </div>
    <?php else: ?>

      <form method="post" id="cartForm">
        <input type="hidden" name="action" value="update">

        <?php foreach ($_SESSION['cart'] as $i => $it):

          $price = $it['price'];
          $qty = $it['qty'];
          $subtotal = $price * $qty;
          $total += $subtotal;
          ?>

          <div class="cart-item" data-price="<?= $price ?>">

            <div class="item-info">
              <h5><?= htmlspecialchars($it['name']) ?></h5>

              <div class="qty-controls">
                <button type="button" onclick="changeQty(this,-1)">−</button>
                <input type="number" name="qty[<?= $i ?>]" value="<?= $qty ?>" min="0" oninput="updateTotals()">
                <button type="button" onclick="changeQty(this,1)">+</button>
              </div>
            </div>

            <div class="price">
              ₱<?= number_format($price, 2) ?><br>
              <span class="subtotal">
                Subtotal: ₱<span class="item-subtotal"><?= number_format($subtotal, 2) ?></span>
              </span>
            </div>

          </div>

        <?php endforeach; ?>

        <div class="cart-footer">
          <strong>Total</strong>
          <div>
            ₱<span id="grandTotal"><?= number_format($total, 2) ?></span>
            <button type="button" class="checkout-btn ms-3" onclick="saveAndCheckout()">
              Checkout
            </button>
          </div>
        </div>

      </form>
    <?php endif; ?>

  </div>

  <script>
    function changeQty(btn, delta) {
      const input = btn.parentElement.querySelector('input');
      let val = parseInt(input.value) || 0;
      val = Math.max(0, val + delta);
      input.value = val;
      updateTotals();
    }

    function updateTotals() {
      let grand = 0;
      document.querySelectorAll('.cart-item').forEach(item => {
        const price = parseFloat(item.dataset.price);
        const qty = parseInt(item.querySelector('input').value) || 0;
        const subtotal = price * qty;
        item.querySelector('.item-subtotal').innerText = subtotal.toFixed(2);
        grand += subtotal;
      });
      document.getElementById('grandTotal').innerText = grand.toFixed(2);
    }

    function saveAndCheckout() {
      const form = document.getElementById('cartForm');
      const go = document.createElement('input');
      go.type = 'hidden';
      go.name = 'goCheckout';
      go.value = '1';
      form.appendChild(go);
      form.submit();
    }
  </script>

</body>

</html>
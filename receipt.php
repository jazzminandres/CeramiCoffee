<?php
$serverName = "JAZZMIN";
$connectionOptions = [
  "Database" => "COFFEE",
  "Uid" => "",
  "PWD" => ""
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
  die(print_r(sqlsrv_errors(), true));
}

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
  die('Invalid transaction ID');
}

$transactionId = (int) $_GET['id'];

$sql = "
    SELECT 
        PRODUCTNAME,
        PRICE,
        QUANTITY,
        DISCOUNT
    FROM REPORT
    WHERE TRANSACTIONID = ?
";

$stmt = sqlsrv_query($conn, $sql, [$transactionId]);
if ($stmt === false) {
  die(print_r(sqlsrv_errors(), true));
}

$total = 0;
$hasRows = false;
$items = [];
$discount = 0;

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
  $hasRows = true;
  $subtotal = $row['PRICE'] * $row['QUANTITY'];
  $total += $subtotal;
  $discount = $row['DISCOUNT'] ?? 0; 

  $items[] = [
    'name' => $row['PRODUCTNAME'],
    'price' => $row['PRICE'],
    'quantity' => $row['QUANTITY'],
    'subtotal' => $subtotal
  ];
}

$finalTotal = $total - $discount;
if ($finalTotal < 0)
  $finalTotal = 0;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>CeramiCoffee Receipt</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: white;
      color: #333;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .receipt-wrapper {
      background: url('image/resibo.png') no-repeat center center;
      background-size: contain;
      background-attachment: fixed;
      min-height: 100vh;
      padding: 15px;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .receipt-content {
      background-color: rgba(255, 255, 255, 0.97);
      border-radius: 6px;
      padding: 20px;
      max-width: 500px;
      width: 100%;
      margin-left: 20px;
      margin-top: -50px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
      max-height: 70vh;
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: #0b1e3f #f0f0f0;
    }

    .receipt-content::-webkit-scrollbar {
      width: 4px;
    }

    .receipt-content::-webkit-scrollbar-track {
      background: #f0f0f0;
      border-radius: 2px;
    }

    .receipt-content::-webkit-scrollbar-thumb {
      background: #0b1e3f;
      border-radius: 2px;
    }

    .receipt-header {
      text-align: center;
      margin-bottom: 15px;
      padding-bottom: 12px;
      border-bottom: 1px solid #0b1e3f;
    }

    .receipt-title {
      color: #0b1e3f;
      font-weight: 700;
      margin-bottom: 6px;
      font-size: 1.4rem;
    }

    .transaction-id {
      color: #666;
      font-size: 0.95rem;
      margin-bottom: 4px;
    }

    .receipt-date {
      color: #888;
      font-size: 0.85rem;
    }

    .items-list {
      margin-bottom: 15px;
    }

    .item-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid #eee;
    }

    .item-info {
      flex: 2;
    }

    .item-name {
      font-weight: 600;
      color: #0b1e3f;
      margin-bottom: 2px;
      font-size: 0.92rem;
    }

    .item-quantity-price {
      display: flex;
      gap: 10px;
      color: #666;
      font-size: 0.82rem;
    }

    .item-subtotal {
      flex: 1;
      text-align: right;
      font-weight: 600;
      color: #0b1e3f;
      font-size: 0.95rem;
    }

    .total-section {
      background: #f8f9fa;
      border-radius: 5px;
      padding: 12px;
      margin-top: 12px;
    }

    .totals-breakdown {
      margin-bottom: 12px;
    }

    .total-line {
      display: flex;
      justify-content: space-between;
      padding: 5px 0;
      border-bottom: 1px solid #eee;
      font-size: 0.92rem;
    }

    .total-line:last-child {
      border-bottom: none;
      font-weight: 700;
      font-size: 1.05rem;
      color: #0b1e3f;
    }

    .discount-line {
      color: #dc3545;
    }

    .no-items {
      text-align: center;
      padding: 15px;
      color: #dc3545;
      font-style: italic;
      font-size: 0.92rem;
    }

    .button-group {
      display: flex;
      gap: 8px;
      justify-content: center;
    }

    .btn-back {
      background-color: #0b1e3f;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      font-weight: 600;
      font-size: 0.85rem;
      text-decoration: none;
      display: inline-block;
      transition: background-color 0.3s;
    }

    .btn-back:hover {
      background-color: #1a335f;
      color: white;
      text-decoration: none;
    }

    .btn-print {
      background-color: #28a745;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      font-weight: 600;
      font-size: 0.85rem;
      text-decoration: none;
      display: inline-block;
      transition: background-color 0.3s;
      cursor: pointer;
    }

    .btn-print:hover {
      background-color: #218838;
      color: white;
      text-decoration: none;
    }

    .currency {
      color: #0b1e3f;
      font-weight: 600;
    }

    @media print {
      body * {
        visibility: hidden;
      }

      .receipt-content,
      .receipt-content * {
        visibility: visible;
      }

      .receipt-content {
        position: absolute;
        left: 50%;
        top: 0;
        transform: translateX(-50%);
        width: auto;
        max-width: 490px;
        max-height: none;
        overflow: visible;
        box-shadow: none;
        background: white;
        padding: 12px;
      }

      .receipt-wrapper {
        background: none;
        padding: 0;
      }

      .button-group,
      .btn-back,
      .btn-print {
        display: none !important;
      }

      .receipt-header {
        border-bottom: 1px solid #000;
      }

      .receipt-title {
        color: #000;
      }

      .item-row {
        border-bottom: 1px solid #ccc;
      }

      .total-section {
        border: 1px solid #000;
      }
    }
  </style>
</head>

<body>
  <div class="receipt-wrapper">
    <div class="receipt-content">
      <div class="receipt-header">
        <h1 class="receipt-title"></h1><br>
        <h1 class="receipt-title">CeramiCoffee</h1>

        <p class="transaction-id">ORDER #: <?= htmlspecialchars($transactionId) ?></p>
        <p class="receipt-date"><?= date('M j, Y g:i A') ?></p>
      </div>

      <div class="items-list">
        <?php if ($hasRows): ?>
          <?php foreach ($items as $item): ?>
            <div class="item-row">
              <div class="item-info">
                <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                <div class="item-quantity-price">
                  <span>Qty: <?= (int) $item['quantity'] ?></span>
                  <span>Price: <span class="currency">₱<?= number_format($item['price'], 2) ?></span></span>
                </div>
              </div>
              <div class="item-subtotal">
                ₱<?= number_format($item['subtotal'], 2) ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="no-items">
            No items found for this transaction
          </div>
        <?php endif; ?>
      </div>

      <div class="total-section">
        <div class="totals-breakdown">


          <?php if ($discount > 0): ?>
            <div class="total-line discount-line">
              <span>Discount:</span>
              <span>-₱<?= number_format($discount, 2) ?></span>
            </div>
          <?php endif; ?>

          <div class="total-line">
            <span>Total Amount:</span>
            <span class="currency">₱<?= number_format($finalTotal, 2) ?></span>
          </div>
        </div>

        <div class="button-group">
          <a href="index.php" class="btn-back">Back to Menu</a>
          <button onclick="window.print()" class="btn-print">Print Receipt</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.querySelector('.btn-print').addEventListener('click', function () {
      window.print();
    });
  </script>
</body>

</html>
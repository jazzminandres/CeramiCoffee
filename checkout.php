<?php
session_start();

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

if (empty($_SESSION['cart'])) {
    header("Location: index.php");
    exit;
}

$grandTotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $grandTotal += $item['price'] * $item['qty'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $discountRate = 0;
    if (!empty($_POST['discount'])) {
        if ($_POST['discount'] === 'pwd' || $_POST['discount'] === 'senior') {
            $discountRate = 0.20;
        }
    }
    $finalTotal = $grandTotal * (1 - $discountRate);

    $paymentMethod = $_POST['payment'];
    $cashGiven = floatval($_POST['cash'] ?? 0); // Convert to float for comparison

    if ($paymentMethod === 'Cash' && $cashGiven < $finalTotal) {
        $_SESSION['error_message'] = 'Cash amount is less than the final total!';
        header("Location: checkout.php");
        exit;
    }

    if ($paymentMethod === 'GCash' && abs($cashGiven - $finalTotal) > 0.001) { // Check for exact amount
        $_SESSION['error_message'] = 'GCash requires the exact final amount.';
        header("Location: checkout.php");
        exit;
    }

    $name = $_POST['name'];
    $contact = $_POST['contact'] ?? '';
    $notes = $_POST['notes'] ?? '';

    $orderType = $_POST['type'];    
    $payment = $_POST['payment']; 

    $discountType = 'NONE';
    if (!empty($_POST['discount'])) {
        if ($_POST['discount'] === 'pwd') {
            $discountType = 'PWD';
        } elseif ($_POST['discount'] === 'senior') {
            $discountType = 'SENIOR';
        }
    }

    $sql = "
        INSERT INTO CARTY
        (CUSTOMERNAME, CONTACT, TOTALAMOUNT, DISCOUNT, ORDERTYPE, PAYMENTMETHOD, NOTES, CREATEDAT)
        OUTPUT INSERTED.TRANSACTIONID
        VALUES (?, ?, ?, ?, ?, ?, ?, GETDATE())
    ";

    $params = [
        $name,
        $contact,
        $finalTotal,
        $discountType,
        $orderType,
        $payment,
        $notes
    ];

    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $transactionId = $row['TRANSACTIONID'];

    foreach ($_SESSION['cart'] as $item) {
        $itemSql = "
            INSERT INTO REPORT
            (TRANSACTIONID, PRODUCTID, PRODUCTNAME, PRICE, QUANTITY)
            VALUES (?, ?, ?, ?, ?)
        ";

        $itemParams = [
            $transactionId,
            $item['id'],
            $item['name'],
            $item['price'],
            $item['qty']
        ];

        sqlsrv_query($conn, $itemSql, $itemParams);
    }

    unset($_SESSION['cart']);
    $_SESSION['last_cart'] = $transactionId;

    header("Location: receipt.php?id=$transactionId");
    exit;
}

$errorMessage = '';
if (isset($_SESSION['error_message'])) {
    $errorMessage = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>CeramiCoffee Checkout</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap"
        rel="stylesheet">

    <style>
        body {
            background:
                url('image/top.gif') no-repeat center center fixed;
            background-size: cover;
            color: #fff3e0;
            font-family: 'Roboto', sans-serif;
        }

        .checkout-wrapper {
            max-width: 1200px;
            margin: 40px auto;
        }

        .card {
            background: transparent;
            border-radius: 15px;
            border: 1px solid #A1887F;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .4);
            height: 100%;
        }

        .card-header {
            background: #ffffffff;
            border-bottom: 1px solid rgba(0, 0, 0, .2);
            font-size: 24px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: #000000;
            padding: 15px 20px;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
        }

        .card-body {
            padding: 25px;
        }

        .form-control,
        .form-select {
            background: rgba(255, 196, 93, 0.92);
            color: #ffebcd;
            border: 1px solid #A1887F;
            transition: all 0.3s;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(62, 42, 36, 0.9);
            color: #fff3e0;
            border-color: #ffd54f;
            box-shadow: 0 0 0 0.25rem rgba(255, 213, 79, 0.3);
        }

        label {
            font-weight: 500;
            color: #ffebcd;
        }

        .form-check-input {
            accent-color: #ffd54f;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed rgba(255, 235, 205, .15);
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .total-section {
            padding-top: 20px;
            border-top: 2px solid #ffd54f;
            margin-top: 15px;
        }

        .summary-row .text-dark-label {
            color: #000000 !important;
        }

        #finalTotalDisplay {
            font-size: 30px;
            color: #ffd54f !important;
        }

        .change strong {
            font-size: 28px;
            color: #8bc34a;
        }

        .btn-checkout {
            background: #3e2723;
            color: #ffffffff;
            font-weight: bold;
            border: none;
            border-radius: 50px;
            padding: 14px;
            transition: background-color 0.3s, transform 0.2s;
        }

        .btn-checkout:hover {
            background: #ffd54f;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, .3);
        }

        .alert-error {
            background-color: #c62828;
            color: #ffebcd;
            border: 1px solid #ffebcd;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 15px;
            font-weight: bold;
        }
    </style>

    <script>
        function updateChange() {
            let grandTotal = <?= $grandTotal ?>;
            let discountRate = 0;

            const discountElement = document.querySelector('input[name="discount"]:checked');
            const discountType = discountElement ? discountElement.value : 'none';

            if (discountType === 'pwd' || discountType === 'senior') {
                discountRate = 0.20;
            }

            let finalTotal = grandTotal * (1 - discountRate);

            const cashElement = document.getElementById('cash');
            const changeElement = document.getElementById('change');
            const cashLabel = document.getElementById('cashLabel');
            const paymentMethod = document.querySelector('input[name="payment"]:checked').value;

            let cashGiven = parseFloat(cashElement.value) || 0;

            if (paymentMethod === 'GCash') {
                cashElement.closest('.mb-4').style.display = 'block';
                cashElement.value = finalTotal.toFixed(2);
                cashElement.setAttribute('readonly', 'readonly');
                cashLabel.innerText = 'Cash Given (Exact Amount)';

                changeElement.innerHTML = '<strong>₱0.00</strong>';
                cashLabel.classList.remove('text-danger', 'fw-bold');

            } else { 
                cashElement.closest('.mb-4').style.display = 'block';
                cashElement.removeAttribute('readonly');
                cashLabel.innerText = 'Cash Given';

                if (cashGiven < finalTotal) {
                    changeElement.innerHTML = '<strong style="color: #ffcdd2; font-size: 20px;">INSUFFICIENT CASH!</strong>';
                    cashLabel.classList.add('text-danger', 'fw-bold');
                } else {
                    let change = cashGiven - finalTotal;
                    changeElement.innerHTML = '<strong>₱' + change.toFixed(2) + '</strong>';
                    cashLabel.classList.remove('text-danger', 'fw-bold');
                }
            }

            document.getElementById('finalTotalDisplay').innerText = '₱' + finalTotal.toFixed(2);
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[name="payment"], input[name="discount"]').forEach(input => {
                input.addEventListener('change', updateChange);
            });
            document.getElementById('cash').addEventListener('input', updateChange);
            updateChange();

            document.getElementById('cash').setAttribute('step', 'any');
        });
    </script>
</head>

<body>
    <div class="checkout-wrapper">
        <form method="POST">
            <div class="row g-4 d-flex align-items-stretch">

                <div class="col-md-6 d-flex">
                    <div class="card w-100">
                        <div class="card-header">👤 Customer Information</div>
                        <div class="card-body">
                            <?php if ($errorMessage): ?>
                                <div class="alert-error"><?= htmlspecialchars($errorMessage) ?></div>
                            <?php endif; ?>

                            <div class="mb-3">
                                <label>Customer Name</label>
                                <input type="text" name="name" class="form-control" required
                                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label>Contact Number (Optional)</label>
                                <input type="text" name="contact" class="form-control"
                                    value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
                            </div>

                            <div class="mb-3 h-50">
                                <label>Order Notes (Optional)</label>
                                <textarea name="notes" rows="5"
                                    class="form-control"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 d-flex">
                    <div class="card w-100">
                        <div class="card-header">💳 Payment & Order Options</div>
                        <div class="card-body">

                            <div class="mb-4">
                                <label class="d-block mb-2">Order Type</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="type" id="dineIn" value="Dine-In"
                                        checked>
                                    <label class="form-check-label" for="dineIn">Dine-In</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="type" id="takeOut"
                                        value="Take-Out">
                                    <label class="form-check-label" for="takeOut">Take-Out</label>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="d-block mb-2">Payment Method</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="payment" id="cashPayment"
                                        value="Cash" checked>
                                    <label class="form-check-label" for="cashPayment">Cash</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="payment" id="gcashPayment"
                                        value="GCash">
                                    <label class="form-check-label" for="gcashPayment">GCash</label>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="d-block mb-2">Discount</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="discount" id="none" value="none"
                                        onchange="updateChange()" checked>
                                    <label class="form-check-label" for="none">None</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="discount" id="pwd" value="pwd"
                                        onchange="updateChange()">
                                    <label class="form-check-label" for="pwd">PWD 20%</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="discount" id="senior"
                                        value="senior" onchange="updateChange()">
                                    <label class="form-check-label" for="senior">Senior 20%</label>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label id="cashLabel">Cash Given</label>
                                <input type="number" name="cash" id="cash" class="form-control" oninput="updateChange()"
                                    step="any">
                            </div>

                            <button type="submit" class="btn btn-checkout w-100">Place Order</button>
                        </div>
                    </div>
                </div>

                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">🛒 Order Summary</div>
                        <div class="card-body">
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                <div class="summary-row">
                                    <span><?= htmlspecialchars($item['name']) ?> × <?= $item['qty'] ?></span>
                                    <span>₱<?= number_format($item['price'] * $item['qty'], 2) ?></span>
                                </div>
                            <?php endforeach; ?>

                            <div class="total-section">
                                <div class="summary-row">
                                    <strong class="text-dark-label">Subtotal</strong>
                                    <strong class="total text-dark-label">₱<?= number_format($grandTotal, 2) ?></strong>
                                </div>
                                <div class="summary-row">
                                    <strong class="text-white">Final Total</strong>
                                    <strong class="total"
                                        id="finalTotalDisplay">₱<?= number_format($grandTotal, 2) ?></strong>
                                </div>
                                <div class="summary-row">
                                    <strong class="text-white">Change Due</strong>
                                    <strong class="change" id="change">₱0.00</strong>
                                </div>
                            </div>

                            <a href="cart.php" class="btn btn-outline-light w-100 mt-4">← Return to Cart</a>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </div>
</body>

</html>
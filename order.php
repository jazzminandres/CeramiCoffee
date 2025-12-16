
<?php
$serverName = "JAZZMIN";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""  
];

$cons = sqlsrv_connect($serverName, $connectionOptions);


$grandTotal = $_POST['grand_total'];
$subtotal = $_POST['subtotal'];
$discountType = $_POST['discount_type'];
$discountApplied = $_POST['discount_applied'] ;
$paymentMethod = $_POST['payment_method'];
$orderType = $_POST['order_type'];
$cashTendered = $_POST['cash_tendered'];
$changeDue = $_POST['change_due'];


$sql = "INSERT INTO CAFES (
            DATE, 
            DISCOUNT_TYPE, 
            PAYMENT_METHOD, 
            TOTAL_AMOUNT,
            SUBTOTAL,
            DISCOUNT_AMOUNT,
            CASH_TENDERED,
            CHANGE_DUE,
            ORDER_TYPE
        ) 
        VALUES (
            GETDATE(), 
            '$discountType', 
            '$paymentMethod', 
            $grandTotal,       
            $subtotal,         
            $discountApplied,  
            $cashTendered,     
            $changeDue,        
            '$orderType'
        )";


$result = sqlsrv_query($cons, $sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">

    <style>
        :root {
            --cafe-dark: #222222;     
            --cafe-brown: #5D4037;   
            --cafe-accent: #CC9966;  
            --cafe-light: #F5F5DC;    
            --receipt-width: 290px;
        }
        body {
            font-family: 'Georgia', serif;
                background-color: black;
                min-height: 100vh; 
                background-image: url('bg&icons/bgformenu.jpg');
                background-repeat: no-repeat;
                background-size: cover; 
                background-position: center center; 
                background-attachment: fixed;
                color: #f3f4f6;
                display: flex;
                flex-direction: column;           
                align-items: center;     
                justify-content: center; 
        }
        

        #receiptModal .modal-content {
            background-color: var(--cafe-light);
            color: var(--cafe-dark);
            border: 2px solid var(--cafe-brown);
            border-radius: 0; 
            width: var(--receipt-width);
            margin: auto;
        }
        #receiptModal .modal-dialog {
            max-width: var(--receipt-width);
            margin-top: 10vh;
        }
        
        #receiptModal .modal-header {
            background-color: var(--cafe-brown) !important;
            color: var(--cafe-light) !important;
            border-bottom: none;
            padding: 1rem;
        }
        
        #receiptModal .modal-body {
            font-family: 'Courier New', monospace; /* Classic receipt font */
            padding: 1.5rem 1rem;
            color: var(--cafe-dark);
        }
        
        .modal-body strong {
            color: var(--cafe-brown);
        }
        .text-success {
            color: #4CAF50 !important;
        }
        .text-primary {
            color: #007bff !important; 
        }
        
        #receiptModal .modal-footer {
            border-top: 1px dashed var(--cafe-accent);
            padding-top: 1rem;
        }
        #receiptModal .btn-outline-secondary {
            border-color: var(--cafe-brown);
            color: var(--cafe-brown);
        }
        #receiptModal .btn-outline-secondary:hover {
            background-color: var(--cafe-brown);
            color: var(--cafe-light);
        }
    </style>
</head>
<body class="bg-light">

<div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-success text-white text-center d-block">
        <h5 class="modal-title" id="receiptModalLabel">Transaction Complete</h5>
        <h6 class="mb-0">JOW'S BEANS</h6>
      </div>
      <div class="modal-body">
        
        <p class="text-center small mb-3">Order ID:#8888</p>
        
        <h6 class="text-uppercase border-bottom pb-1">Summary</h6>
        
        <div class="d-flex justify-content-between">
            <span>Order Type:</span>
            <strong><?php echo $orderType; ?></strong>
        </div>
        <div class="d-flex justify-content-between">
            <span>Payment:</span>
            <strong><?php echo $paymentMethod; ?></strong>
        </div>
        
        <hr class="my-2">
        
        <div class="d-flex justify-content-between">
            <span>Subtotal:</span>
            <span>₱<?php echo number_format($subtotal, 2); ?></span>
        </div>
        <div class="d-flex justify-content-between text-danger">
            <span>Discount (<?php echo $discountType; ?>):</span>
            <span>-₱<?php echo number_format($discountApplied, 2); ?></span>
        </div>
        
        <h4 class="mt-2 d-flex justify-content-between">
            <span>TOTAL:</span>
            <strong class="text-success">₱<?php echo number_format($grandTotal, 2); ?></strong>
        </h4>

        <?php if ($paymentMethod === 'Cash'): ?>
        <hr class="my-2">
        <div class="d-flex justify-content-between">
            <span>Cash Tendered:</span>
            <span>₱<?php echo number_format($cashTendered, 2); ?></span>
        </div>
        <h5 class="d-flex justify-content-between text-primary">
            <span>Change Due:</span>
            <span>₱<?php echo number_format($changeDue, 2); ?></span>
        </h5>
        <?php endif; ?>

      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='addproducts.php'">
            Close / New Order
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
        modal.show();
        
        const receiptModalElement = document.getElementById('receiptModal');
        receiptModalElement.addEventListener('hidden.bs.modal', function () {
            window.location.href = 'addproducts.php';
        });
    });
</script>

</body>
</html>

<?php
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
  $_SESSION['admin_logged_in'] = true;
  $_SESSION['admin_name'] = 'Admin';
}


$serverName = "JAZZMIN";
$connectionOptions = [
  "Database" => "COFFEE",
  "Uid" => "",
  "PWD" => ""
];
$conn = sqlsrv_connect($serverName, $connectionOptions);
if (!$conn) {
  die(print_r(sqlsrv_errors(), true));
}


$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
  $id = (int) $_POST['product_id'];
  $sql = "DELETE FROM MENU WHERE PRODUCTID = ?";
  $stmt = sqlsrv_query($conn, $sql, [$id]);
  if ($stmt) {
    $message = "Product deleted successfully!";
  } else {
    $message = "Delete failed: " . print_r(sqlsrv_errors(), true);
  }
}

$editId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
$product = null;
if ($editId > 0) {
  $sql = "SELECT * FROM MENU WHERE PRODUCTID = ?";
  $stmt = sqlsrv_query($conn, $sql, [$editId]);
  $product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
  $id = (int) $_POST['product_id'];
  $name = $_POST['name'];
  $category = $_POST['category'];
  $price = $_POST['price'];
  $description = $_POST['description'];

  $sql = "SELECT * FROM MENU WHERE PRODUCTID = ?";
  $stmt = sqlsrv_query($conn, $sql, [$id]);
  $currentProduct = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

  $newImage = $currentProduct['IMAGEPATH'];

  if (!empty($_FILES['product_image']['name'])) {
    $destination = "Uploads/";
    $filename = basename($_FILES['product_image']['name']);
    $targetfilepath = $destination . time() . "_" . $filename;

    $allowtypes = ['jpg', 'jpeg', 'png', 'gif'];
    $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

    if (in_array($filetype, $allowtypes)) {
      if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetfilepath)) {
        $newImage = $targetfilepath;
      } else {
        $message = "Image upload failed.";
      }
    } else {
      $message = "Invalid image type.";
    }
  }

  $sql2 = "
        UPDATE MENU
        SET PRODUCTNAME = ?,
            CATEGORY    = ?,
            PRICE       = ?,
            DESCRIPTION = ?,
            IMAGEPATH   = ?
        WHERE PRODUCTID = ?
    ";

  $params = [$name, $category, $price, $description, $newImage, $id];
  $stmt2 = sqlsrv_query($conn, $sql2, $params);

  if ($stmt2) {
    $message = "Product updated successfully!";
    $stmt = sqlsrv_query($conn, $sql, [$id]);
    $product = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
  } else {
    $message = "Database update error:<br>" . print_r(sqlsrv_errors(), true);
  }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
  $name = $_POST['name'];
  $category = $_POST['category'];
  $price = $_POST['price'];
  $description = $_POST['description'];

  $destination = "Uploads/";
  $filename = basename($_FILES["product_image"]["name"]);
  $targetfilepath = $destination . time() . "_" . $filename;

  $allowtypes = ['jpg', 'jpeg', 'png', 'gif'];
  $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

  if (!empty($filename) && in_array($filetype, $allowtypes)) {
    if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $targetfilepath)) {
      $sql = "INSERT INTO MENU (PRODUCTNAME, CATEGORY, PRICE, DESCRIPTION, IMAGEPATH) VALUES (?, ?, ?, ?, ?)";
      $params = [$name, $category, $price, $description, $targetfilepath];
      $stmt = sqlsrv_query($conn, $sql, $params);

      if ($stmt) {
        $message = "Product added successfully!";
      } else {
        $message = "Error adding product:<br>" . print_r(sqlsrv_errors(), true);
      }
    } else {
      $message = "Image upload failed.";
    }
  } else {
    $message = "Invalid file type.";
  }
}

$startDate = $_POST['start_date'] ?? date('Y-m-d');
$endDate = $_POST['end_date'] ?? date('Y-m-d');
$period = $_POST['period'] ?? 'Today';


switch ($period) {
  case 'Today':
    $where = "CAST(TRANSACTION_DATE AS DATE) = CAST(GETDATE() AS DATE)";
    break;
  case 'Weekly':
    $where = "DATEPART(week, TRANSACTION_DATE) = DATEPART(week, GETDATE())";
    break;
  case 'Monthly':
    $where = "DATEPART(month, TRANSACTION_DATE) = DATEPART(month, GETDATE())";
    break;
  default:
    $where = "CAST(TRANSACTION_DATE AS DATE) BETWEEN '$startDate' AND '$endDate'";
}

$sqlTotal = "SELECT SUM(PRICE*QUANTITY) AS total FROM [REPORT] WHERE $where";
$resultTotal = sqlsrv_query($conn, $sqlTotal);
$rowTotal = sqlsrv_fetch_array($resultTotal, SQLSRV_FETCH_ASSOC);
$totalSales = $rowTotal['total'] ?? 0;

$sqlBest = "SELECT TOP 1 PRODUCTNAME, SUM(QUANTITY) AS sold
            FROM [REPORT] WHERE $where
            GROUP BY PRODUCTNAME ORDER BY sold DESC";
$resultBest = sqlsrv_query($conn, $sqlBest);
$rowBest = sqlsrv_fetch_array($resultBest, SQLSRV_FETCH_ASSOC);
$bestSelling = $rowBest['PRODUCTNAME'] ?? '-';

$sqlLeast = "SELECT TOP 1 PRODUCTNAME, SUM(QUANTITY) AS sold
             FROM [REPORT] WHERE $where
             GROUP BY PRODUCTNAME ORDER BY sold ASC";
$resultLeast = sqlsrv_query($conn, $sqlLeast);
$rowLeast = sqlsrv_fetch_array($resultLeast, SQLSRV_FETCH_ASSOC);
$leastSelling = $rowLeast['PRODUCTNAME'] ?? '-';

$salesData = $salesLabels = [];
$sqlSales = "SELECT CAST(TRANSACTION_DATE AS DATE) AS order_day, SUM(PRICE*QUANTITY) AS total
             FROM [REPORT] WHERE $where
             GROUP BY CAST(TRANSACTION_DATE AS DATE) ORDER BY order_day ASC";
$resultSales = sqlsrv_query($conn, $sqlSales);
while ($row = sqlsrv_fetch_array($resultSales, SQLSRV_FETCH_ASSOC)) {
  $salesLabels[] = $row['order_day']->format('M d');
  $salesData[] = (float) $row['total'];
}

$productLabels = $productData = [];
$sqlProducts = "SELECT PRODUCTNAME, SUM(QUANTITY) AS sold
                FROM [REPORT] WHERE $where
                GROUP BY PRODUCTNAME ORDER BY sold DESC";
$resultProducts = sqlsrv_query($conn, $sqlProducts);
while ($row = sqlsrv_fetch_array($resultProducts, SQLSRV_FETCH_ASSOC)) {
  $productLabels[] = $row['PRODUCTNAME'];
  $productData[] = (int) $row['sold'];
}

$sqlAllProducts = "SELECT * FROM MENU ORDER BY PRODUCTID ASC";
$resultAllProducts = sqlsrv_query($conn, $sqlAllProducts);
$products = [];
while ($row = sqlsrv_fetch_array($resultAllProducts, SQLSRV_FETCH_ASSOC)) {
  $products[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard | CeramiCoffee</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      background: #f4f5fb;
      font-family: 'Segoe UI', sans-serif;
    }

    .sidebar {
      width: 260px;
      position: fixed;
      height: 100vh;
      background: #5b3a29;
      padding: 25px;
      color: #fff;
    }

    .sidebar h4 {
      font-weight: 700;
    }

    .sidebar a {
      display: block;
      color: #fff;
      text-decoration: none;
      padding: 12px 15px;
      border-radius: 10px;
      margin-bottom: 10px;
      cursor: pointer;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background: #7b4a32;
    }

    .main {
      margin-left: 260px;
      padding: 30px;
    }

    .card {
      border-radius: 16px;
      border: none;
      box-shadow: 0 8px 25px rgba(0, 0, 0, .08);
    }

    .filter-bar {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap;
    }

    .btn-coffee {
      background: #5b3a29;
      color: #fff;
      border: none;
    }

    .btn-coffee:hover {
      background: #7b4a32;
      color: #fff;
    }

    .table a button {
      cursor: pointer;
    }

    .section {
      display: none;
    }

    .edit-form {
      background: #c98950ff;
      color: #f2e4b7;
      padding: 20px;
      border-radius: 10px;
    }

    .btn-cart {
      background: #8D6E63;
      color: #FFF8E1;
      border: none;
    }

    .btn-cart:hover {
      background: #A1887F;
      color: #FFF8E1;
    }
  </style>
</head>

<body>

  <div class="sidebar">
    <h4>☕ CeramiCoffee</h4>
    <hr>
    <a onclick="showSection('salesReports')" class="nav-link">📊 Sales Reports</a>
    <a onclick="showSection('editProducts')" class="nav-link">✏️ Edit Products</a>
    <a onclick="showSection('addProducts')" class="nav-link">➕ Add Products</a>
    <a href="index.php">🛒 Take Order</a>
  </div>

  <div class="main">

    <div id="salesReports" class="section">
      <div class="card p-3 mb-4">
        <form method="post">
          <div class="filter-bar">
            <input type="date" name="start_date" class="form-control" style="max-width:180px;"
              value="<?= $startDate ?>">
            <input type="date" name="end_date" class="form-control" style="max-width:180px;" value="<?= $endDate ?>">
            <select name="period" class="form-select" style="max-width:160px;">
              <option <?= $period == 'Today' ? 'selected' : '' ?>>Today</option>
              <option <?= $period == 'Weekly' ? 'selected' : '' ?>>Weekly</option>
              <option <?= $period == 'Monthly' ? 'selected' : '' ?>>Monthly</option>
            </select>
            <button class="btn btn-coffee" type="submit">Filter</button>
          </div>
        </form>
      </div>

      <div class="row g-4 mb-4">
        <div class="col-md-4">
          <div class="card p-4">
            <h6>Total Sales</h6>
            <h3>₱<?= number_format($totalSales, 2) ?></h3>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4">
            <h6>Best Selling Product</h6>
            <h4><?= $bestSelling ?></h4>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4">
            <h6>Least Selling Product</h6>
            <h4><?= $leastSelling ?></h4>
          </div>
        </div>
      </div>

      <div class="row g-4 mb-4">
        <div class="col-lg-8">
          <div class="card p-4">
            <h6>Sales Overview</h6>
            <canvas id="salesChart"></canvas>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="card p-4">
            <h6>Product Comparison</h6>
            <canvas id="productChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div id="editProducts" class="section">
      <div class="card p-4">
        <h6>Edit Products</h6>

        <?php if ($message): ?>
          <div class="alert alert-info mt-3"><?= $message ?></div>
        <?php endif; ?>

        <div id="productList">
          <table class="table table-bordered table-striped mt-3">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($products as $prod): ?>
                <tr>
                  <td><?= $prod['PRODUCTID'] ?></td>
                  <td><?= htmlspecialchars($prod['PRODUCTNAME']) ?></td>
                  <td><?= htmlspecialchars($prod['CATEGORY']) ?></td>
                  <td>₱<?= number_format($prod['PRICE'], 2) ?></td>
                  <td>
                    <form method="POST" style="display:inline;"
                      onsubmit="return confirm('Are you sure you want to delete this product?')">
                      <input type="hidden" name="delete_product" value="1">
                      <input type="hidden" name="product_id" value="<?= $prod['PRODUCTID'] ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                    <button type="button" class="btn btn-sm btn-warning"
                      onclick="editProduct(<?= $prod['PRODUCTID'] ?>)">Edit</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div id="editForm" style="display:none;">
          <div class="edit-form">
            <h2>Edit Product</h2>
            <?php if ($message): ?>
              <div class="alert alert-warning"><?= $message ?></div>
            <?php endif; ?>
            <?php if ($product): ?>
              <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_product" value="1">
                <input type="hidden" name="product_id" value="<?= $product['PRODUCTID'] ?>">

                <label>Product Name</label>
                <input class="form-control" type="text" name="name"
                  value="<?= htmlspecialchars($product['PRODUCTNAME']) ?>" required>

                <label>Category</label>
                <input class="form-control" type="text" name="category"
                  value="<?= htmlspecialchars($product['CATEGORY']) ?>" required>

                <label>Price</label>
                <input class="form-control" type="number" step="0.01" name="price" value="<?= $product['PRICE'] ?>"
                  required>

                <label>Description</label>
                <textarea class="form-control"
                  name="description"><?= htmlspecialchars($product['DESCRIPTION']) ?></textarea>

                <label class="mt-3">Current Image</label><br>
                <img src="<?= $product['IMAGEPATH'] ?>" width="200" class="mb-3 rounded">

                <label>Replace Image</label>
                <input class="form-control" type="file" name="product_image" accept="image/*">

                <button class="btn btn-cart mt-3" type="submit">Save Changes</button>
                <button type="button" class="btn btn-outline-light mt-3" onclick="backToList()">Back to List</button>
              </form>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
    <div id="addProducts" class="section">
      <div class="card p-4">

        <?php if ($message): ?>
          <div class="alert alert-info mt-3"><?= $message ?></div>
        <?php endif; ?>

        <div class="edit-form">
          <h2>Add Product</h2>

          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="add_product" value="1">

            <label>Product Name</label>
            <input class="form-control" type="text" name="name" required>

            <label>Category</label>
            <input class="form-control" type="text" name="category" required>

            <label>Price</label>
            <input class="form-control" type="number" name="price" step="0.01" required>

            <label>Description</label>
            <textarea class="form-control" name="description"></textarea>

            <label>Product Image</label>
            <input class="form-control" type="file" name="product_image" accept="image/*" required>

            <button class="btn btn-cart mt-3">Add Product</button>
          </form>
        </div>

      </div>
    </div>


    <script>
      function showSection(sectionId) {
        document.querySelectorAll('.section').forEach(sec => sec.style.display = 'none');
        document.getElementById(sectionId).style.display = 'block';
        document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
        event.target.classList.add('active');
      }

      function editProduct(id) {
        window.location.href = '?edit_id=' + id + '#editProducts';
      }

      function backToList() {
        window.location.href = 'admin_dashboard.php#editProducts';
      }

      window.onload = function () {
        const hash = window.location.hash.substring(1);
        if (hash) {
          showSection(hash);
        } else {
          showSection('salesReports');
        }
        if (window.location.search.includes('edit_id')) {
          document.getElementById('productList').style.display = 'none';
          document.getElementById('editForm').style.display = 'block';
        }
      };

      new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: {
          labels: <?= json_encode($salesLabels) ?>,
          datasets: [{
            label: 'Sales',
            data: <?= json_encode($salesData) ?>,
            borderWidth: 2,
            tension: 0.4,
            borderColor: '#5b3a29',
            backgroundColor: 'rgba(91,58,41,0.1)'
          }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
      });

      new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: {
          labels: <?= json_encode($productLabels) ?>,
          datasets: [{
            label: 'Sold',
            data: <?= json_encode($productData) ?>,
            backgroundColor: '#5b3a29'
          }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
      });
    </script>

</body>

</html>
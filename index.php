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

$currentCategory = isset($_GET['category']) ? $_GET['category'] : 'All';
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>CeramiCoffee Menu</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inria+Serif:wght@400;700&display=swap" rel="stylesheet">
  <style>
    html,
    body {
      height: 100%;
      margin: 0;
      background-color: #fcfcfc;

    }

    body {
      overflow-x: hidden;
      overflow-y: auto;
      padding-bottom: 120px;
      background-repeat: no-repeat;
      background-size: cover;
      background-position: center;
      background-attachment: fixed;
    }


    .custom-navbar {
      background: linear-gradient(90deg, #1b0f0a, #6b3f25);
      height: 120px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
      position: relative;
      z-index: 9999;
    }

    .navbar-brand {
      color: white !important;
      font-weight: bold;
      font-size: 2rem;
    }

    .btn-cart {
      background: rgba(97, 58, 21, 1);
      color: #fff;
      font-weight: 900;
      border-radius: 8px;
      margin-left: -20px;
      transition: transform 0.2s;
    }

    .btn-carty {
      background: rgba(97, 58, 21, 1);
      color: #fff;
      font-weight: 900;
      border-radius: 8px;
      margin-left: -20px;
      transition: transform 0.2s;
      transform: translateX(700px);
    }

    .btn-cart:hover {
      background: #000000ff;
      transform: scale(1.05);
    }



    .shelf-container {
      width: 100%;
      overflow: hidden;
    }

    .wide-image {
      width: 195%;
      display: block;
      position: relative;
      top: -400px;
      z-index: 1;
      margin-left: -565px;
    }

    .content-lift {
      position: relative;
      z-index: 10;
      margin-top: -2990px;
      padding-bottom: -50px;
      grid-row: -100px;
    }

    .category-tabs {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-bottom: 40px;
      flex-wrap: wrap;
      padding: 0 10px;
      position: relative;
      z-index: 11;
      background: transparent;
    }

    .category-tab {
      padding: 10px 25px;
      border-radius: 25px;
      background: rgba(255, 255, 255, 0.9);
      color: #000000ff;
      font-weight: 700;
      text-decoration: none;
      transition: all 0.3s ease;
      cursor: pointer;
      margin-top: -10px;
    }

    .category-tab:hover,
    .category-tab.active {
      background: #6b3f25;
      color: white;
      transform: translateY(-2px);
    }

    .search-container {
      background: rgba(255, 255, 255, 0.8);
      padding: 15px;
      border-radius: 15px;
      max-width: 600px;
      margin: 0 auto 30px auto;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .coffee-card {
      background: transparent;
      border-radius: 15px;
      padding: 15px;
      text-align: center;
      transition: transform 0.3s ease;
      max-width: 200px;
      width: 100%;
      margin-top: -30px;
      margin-bottom: 15px;
    }

    .coffee-card img {
      width: 100%;
      height: auto;
      border-radius: 10px;
      margin-bottom: 10px;
    }

    .coffee-card:hover {
      transform: translateY(-10px);
      background: #fff;
      z-index: 12;
    }

    .coffee-card h5 {
      font-family: 'Inria Serif', italic;
      color: #1b0f0a;
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: -40px;
    }

    .coffee-card .small {
      color: #555;
      font-size: 0.9rem;
      margin-bottom: 20px;
      min-height: 40px;
      line-height: 1.2;
    }

    .coffee-card strong {
      color: #000000ff;
      font-weight: 700;
      font-size: 1.2rem;
    }

    .category-title {
      font-family: 'Playfair Display', serif;
      color: #fff;
      text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.6);
      background: #6b3f25;
      display: inline-block;
      padding: 5px 20px;
      border-radius: 5px;
      margin-top: 15px;
      margin-bottom: 50px;
      margin-left: 10px;
      /* if gusto mo igitna, 450px || if sa gilid, 10px lang*/

    }

    
    .btn-addcart {
      background: transparent;
      color: #fff;
      font-weight: 1000;
      border-radius: 25px;
      padding: 8px 20px;
      transition: all 0.2s;
      border: none;
      font-size: 1.5rem;
      margin-top: -100px;
      margin-left: 900px;
    }

    .btn-addcart:hover {
      background: #000000ff;
      transform: scale(1.05);
      color: #ffffffff;

    }


    .btn-logout {
      background: #d9534f;
      color: #fff;
      font-weight: 700;
      border-radius: 25px;
      padding: 6px 18px;
      transition: all 0.2s;
      border: none;
      font-size: 0.85rem;
      margin-left: -170px;
    }

    .btn-logout:hover {
      background: #c9302c;
      transform: scale(1.05);
    }
  </style>
</head>

<body>

  <nav class="navbar navbar-expand-lg custom-navbar px-4">
    <div class="container-fluid">
      <div class="d-flex align-items-center gap-3">
        <img src="image/person.png" style="width:100px;height:100px; object-fit: contain;">
        <div class="d-flex flex-column">
          <span class="navbar-brand mb-1">WELCOME!</span>
          <div class="d-flex justify-content-center" style="width: calc(100% - 100px);">
            <div class="d-flex justify-content-start" style="margin-left: -520px;">
              <button class="btn btn-logout" onclick="location.href='intro.html'">LOG OUT</button>
            </div>
          </div>
      
          <div>
            <a href="cart.php" class="btn btn-addcart">🛒 Cart</a>
          </div>
        </div>
  </nav>

  <div class="shelf-container">
    <img src="image/shelf.png" class="wide-image">
  </div>

  <div class="container content-lift">

    <div class="hero">
      <form class="search d-flex search-container" method="GET" action="index.php">
        <input name="q" class="form-control me-2" placeholder="Search coffee or dessert..."
          value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
        <input type="hidden" name="category" value="<?= $currentCategory ?>">
        <button class="btn btn-cart">Search</button>
      </form>
    </div>



    <div class="category-tabs">
      <?php
      $catSql = "SELECT DISTINCT CATEGORY FROM MENU ORDER BY CATEGORY";
      $catStmt = sqlsrv_query($conn, $catSql);

      echo '<a href="?category=All" class="category-tab ' . ($currentCategory == 'All' ? 'active' : '') . '">All</a>';

      if ($catStmt) {
        while ($catRow = sqlsrv_fetch_array($catStmt, SQLSRV_FETCH_ASSOC)) {
          $cat = $catRow['CATEGORY'];
          $active = ($currentCategory == $cat) ? 'active' : '';
          echo '<a href="?category=' . urlencode($cat) . '" class="category-tab ' . $active . '">' . htmlspecialchars($cat) . '</a>';
        }
      }
      ?>
    </div>


    <?php
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';

    $params = [];
    $whereClauses = [];

    
    if ($currentCategory !== 'All') {
      $whereClauses[] = "CATEGORY = ?";
      $params[] = $currentCategory;
    }

    if ($q !== '') {
      $whereClauses[] = "(PRODUCTNAME LIKE ? OR DESCRIPTION LIKE ?)";
      $params[] = "%$q%";
      $params[] = "%$q%";
    }

    $where = "";
    if (!empty($whereClauses)) {
      $where = "WHERE " . implode(" AND ", $whereClauses);
    }

    $sql = "SELECT * FROM MENU $where ORDER BY CATEGORY";
    $stmt = sqlsrv_query($conn, $sql, $params);

    $currentCat = null;
    if ($stmt && sqlsrv_has_rows($stmt)) {
      while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $cat = $row['CATEGORY'];

      
        if ($currentCat !== $cat) {
          if ($currentCat !== null)
            echo "</div>"; 
          echo "<h2 class='category-title'>" . htmlspecialchars(ucfirst($cat)) . "</h2>";
          echo "<div class='row'>";
          $currentCat = $cat;
        }

        $id = $row['PRODUCTID'];
        $name = htmlspecialchars($row['PRODUCTNAME']);
        $price = number_format($row['PRICE'], 2);
        $img = htmlspecialchars($row['IMAGEPATH'] ?: 'image/shelf.png');
        $desc = htmlspecialchars($row['DESCRIPTION'] ?: '');

        echo "<div class='col-md-2'>
            <div class='coffee-card'>
              <img src='" . $img . "' alt='" . $name . "'>
              <h5>{$name}</h5>
              <p class='small'>{$desc}</p>
              <div class='d-flex align-items-center justify-content-between px-2'>
                <strong>₱{$price}</strong>
                <form method='POST' action='add_to_cart.php'>
                  <input type='hidden' name='id' value='{$id}'>
                  <input type='hidden' name='return' value='index.php'>
                  <button class='btn btn-sm btn-cart'>🛒</button>
                </form>
              </div>
            </div>
          </div>";
      }

      if ($currentCat !== null)
        echo "</div>"; 
    } else {
      echo "<p class='text-center text-muted mt-5'>No items found.</p>";
    }
    ?>


  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
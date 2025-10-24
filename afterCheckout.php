<?php
session_start();
require_once 'config.php';
$isLoggedIn = isset($_SESSION["email"]);

// Fetch 5 random recommended products with ratings
$recommended_query = "
    SELECT 
        product_id,
        product_name,
        product_price,
        image_path,
        category,
        average_rating,
        total_ratings
    FROM product_tbl 
    ORDER BY RAND() 
    LIMIT 5
";
$recommended_result = $conn->query($recommended_query);
$recommended_products = [];
if ($recommended_result && $recommended_result->num_rows > 0) {
    while ($row = $recommended_result->fetch_assoc()) {
        $recommended_products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <link rel="icon" href="images/loginLogo.png" type="image/x-icon">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="afterCheck.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <title>Thank You - Lalal & Co. Official Store</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Arial', sans-serif;
      background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
      min-height: 100vh;
      padding-top: 100px;
    }

    .container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 20px;
    }

    /* Hero Section */
    .hero {
      background: linear-gradient(135deg, #dbddd3ff 0%, #c2bf2dff 100%);
      border-radius: 20px;
      padding: 60px 40px;
      text-align: center;
      box-shadow: 0 10px 40px rgba(0,0,0,0.1);
      margin-bottom: 60px;
      animation: fadeInDown 0.8s ease;
    }

    @keyframes fadeInDown {
      from {
        opacity: 0;
        transform: translateY(-30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .hero h1 {
      font-size: 2.8rem;
      color: #2d3748;
      margin-bottom: 15px;
      font-weight: 700;
      letter-spacing: -0.5px;
    }

    .hero p {
      font-size: 1.2rem;
      color: #4a5568;
      margin-bottom: 30px;
      font-weight: 500;
    }

    .btn {
      display: inline-block;
      background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
      color: white;
      padding: 15px 40px;
      border-radius: 30px;
      text-decoration: none;
      font-weight: 600;
      font-size: 1rem;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(45, 55, 72, 0.3);
    }

    .btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 25px rgba(45, 55, 72, 0.4);
    }

    /* Section Title */
    .section-title {
      font-size: 2rem;
      color: #2d3748;
      text-align: center;
      margin-bottom: 15px;
      font-weight: 700;
    }

    .divider {
      width: 80px;
      height: 4px;
      background: linear-gradient(90deg, #c2bf2dff 0%, #dbddd3ff 100%);
      margin: 0 auto 50px;
      border-radius: 2px;
    }

    /* Products Grid - Single Row */
    .products {
      display: flex;
      gap: 25px;
      overflow-x: auto;
      padding: 10px 0 30px;
      animation: fadeInUp 0.8s ease 0.3s both;
      scrollbar-width: thin;
      scrollbar-color: #cbd5e0 #f7fafc;
    }

    .products::-webkit-scrollbar {
      height: 8px;
    }

    .products::-webkit-scrollbar-track {
      background: #f7fafc;
      border-radius: 10px;
    }

    .products::-webkit-scrollbar-thumb {
      background: #cbd5e0;
      border-radius: 10px;
    }

    .products::-webkit-scrollbar-thumb:hover {
      background: #a0aec0;
    }

    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Product Card */
    .card {
      background: transparent;
      border-radius: 16px;
      overflow: hidden;
      transition: all 0.4s ease;
      cursor: pointer;
      text-decoration: none;
      color: inherit;
      display: block;
      min-width: 260px;
      flex-shrink: 0;
    }

    .card:hover {
      transform: translateY(-10px);
    }

    .card-image {
      position: relative;
      height: 280px;
      background: white;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .card:hover .card-image {
      box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .card-image img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      transition: transform 0.4s ease;
    }

    .card:hover .card-image img {
      transform: scale(1.08);
    }

    .card-price {
      position: absolute;
      top: 15px;
      right: 15px;
      background: white;
      color: #2d3748;
      padding: 8px 16px;
      border-radius: 20px;
      font-weight: 700;
      font-size: 0.95rem;
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
      border: 2px solid #e2e8f0;
    }

    .card-body {
      padding: 20px;
    }

    .card-title {
      font-size: 1.15rem;
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 12px;
      line-height: 1.4;
      min-height: 50px;
    }

    /* Product Rating */
    .product-rating {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-top: 10px;
      font-size: 14px;
    }

    .product-rating .stars {
      display: flex;
      gap: 2px;
    }

    .product-rating .star-icon {
      color: #e0e0e0;
      font-size: 16px;
    }

    .product-rating .star-icon.filled {
      color: #ffc107;
    }

    .product-rating .rating-text {
      color: #666;
      font-size: 13px;
      font-weight: 600;
    }

    .product-rating .rating-count {
      color: #999;
      font-size: 12px;
    }

    /* Success Icon Animation */
    .success-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      background: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      animation: scaleIn 0.5s ease;
    }

    .success-icon i {
      font-size: 40px;
      color: #48bb78;
    }

    @keyframes scaleIn {
      from {
        transform: scale(0);
      }
      to {
        transform: scale(1);
      }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .hero {
        padding: 40px 20px;
      }

      .hero h1 {
        font-size: 2rem;
      }

      .hero p {
        font-size: 1rem;
      }

      .section-title {
        font-size: 1.5rem;
      }

      .products {
        gap: 15px;
      }

      .card {
        min-width: 220px;
      }
    }
  </style>
</head>
<body>  
  <?php include 'header.php'; ?>

  <!-- MAIN -->
  <main>
    <div class="container">
      <div class="hero">
        <div class="success-icon">
          <i class='bx bx-check-circle'></i>
        </div>
        <h1>THANK YOU FOR PURCHASING<br>AT LALAL &amp; CO.</h1>
        <p>Your order will be delivered soon. We appreciate your business!</p>
        <a href="index.php" class="btn">Continue Shopping</a>
      </div>
      
      <h2 class="section-title">You Might Also Like</h2>
      <div class="divider"></div>

      <!-- Recommended Products -->
      <section class="products" aria-label="Recommended products">
        <?php if (!empty($recommended_products)): ?>
          <?php foreach ($recommended_products as $product): ?>
            <a href="buyProduct.php?id=<?php echo $product['product_id']; ?>" class="card">
              <div class="card-image">
                <img src="<?php echo htmlspecialchars($product['image_path']); ?>" 
                     alt="<?php echo htmlspecialchars($product['product_name']); ?>">
              </div>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="text-align: center; width: 100%; padding: 40px; color: #666;">No products available at the moment.</p>
        <?php endif; ?>
      </section>
    </div>
  </main>

</body>
</html>
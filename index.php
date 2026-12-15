<?php
require_once 'layouts/head.php';
require_once 'config/Database.php';
require_once 'config/Middleware.php';
require_once 'class/Cart.php';
require_once 'class/Item.php';
require_once 'class/User.php';

$database = new Database();
$pdo = $database->getConnection();

$middleware = new Middleware();
$middleware->customerOnly();

$user = new User($pdo);
$cart = new Cart($pdo, $_COOKIE['user_id'] ?? null);
$item = new Item($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!$user->isLoggedIn()) {
        header("Location: login.php");
        exit;
    }

    $item_id = $_POST['item_id'];
    $user_id = $user->getUserId();

    try {
        $cart->addItem($item_id);
        $_SESSION['success'] = "Item added to cart successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error adding item to cart: " . $e->getMessage();
    }

    header("Location: cart.php");
    exit;
}

// Fetch items with filters
$filters = [
    'name' => $_GET['name'] ?? '',
    'min_price' => $_GET['min_price'] ?? '',
    'max_price' => $_GET['max_price'] ?? '',
    'category' => $_GET['category'] ?? ''
];
$items = $item->getItems($filters);
?>

<?php require_once "layouts/header.php" ?>

<main role="main">
    <!-- Alerts Section -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $_SESSION['success'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Fullscreen Hero Banner -->
    <section class="vh-100 d-flex align-items-center justify-content-center position-relative"
        style="background: url('assets/img/banner.png') center/cover no-repeat;">

        <!-- Overlay oranye gelap -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="background-color: rgba(251, 158, 58, 0.4); z-index: 1;"></div>

        <!-- Content -->
        <div class="container position-relative text-center px-4" style="z-index: 2;">
            <h1 class="display-2 fw-bold mb-4 text-white text-uppercase text-shadow">
                Healthy Starts Here
            </h1>
            <p class="lead fs-5 mb-4 text-white text-shadow">
                Discover curated health essentials that fit your modern lifestyle with confidence.
            </p>
            <a href="#products" class="btn btn-light btn-lg px-5 py-2 rounded-pill fw-semibold text-warning shadow">
                <i class="bi bi-bag-heart me-2"></i> Shop Now
            </a>
        </div>
    </section>


    <!-- Search & Category Filter Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <form method="GET" class="p-5 rounded-4 shadow" style="background-color: #FB9E3A;">
                <h3 class="mb-4 fw-bold text-white text-uppercase">
                    <i class="bi bi-funnel-fill me-2"></i> Find Your Product
                </h3>

                <div class="row g-4 mb-4">
                    <!-- Search -->
                    <div class="col-lg-6">
                        <label class="form-label fw-semibold text-white">Search</label>
                        <div class="input-group">
                            <input type="text" name="name" class="form-control rounded-start" placeholder="e.g. Paracetamol, Masker" value="<?= htmlspecialchars($_GET['name'] ?? '') ?>">
                            <button class="btn text-white" style="background-color: #e08012;" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Min Price -->
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold text-white">Min Price</label>
                        <input type="number" name="min_price" class="form-control" placeholder="e.g. 10000" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                    </div>

                    <!-- Max Price -->
                    <div class="col-lg-3">
                        <label class="form-label fw-semibold text-white">Max Price</label>
                        <input type="number" name="max_price" class="form-control" placeholder="e.g. 50000" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="text-center mt-4">
                    <h5 class="fw-bold mb-3 text-white text-uppercase"><i class="bi bi-tags-fill me-1"></i>Categories</h5>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <!-- All Categories -->
                        <a href="?category=" class="btn text-white fw-semibold rounded-pill px-4 py-2 <?= empty($_GET['category']) ? 'border border-2 border-white' : '' ?>" style="background-color: #e08012;">
                            All
                        </a>

                        <!-- Dynamic Categories -->
                        <?php
                        $catStmt = $pdo->query("SELECT id, name FROM categories");
                        while ($cat = $catStmt->fetch(PDO::FETCH_ASSOC)) {
                            $isActive = ($_GET['category'] ?? '') == $cat['id'] ? 'border border-2 border-white' : '';
                            echo "<a href='?category={$cat['id']}' class='btn text-white fw-semibold rounded-pill px-4 py-2 $isActive' style='background-color: #e08012;'>" . htmlspecialchars($cat['name']) . "</a>";
                        }
                        ?>
                    </div>
                </div>
            </form>
        </div>
    </section>


    <!-- Produk -->
    <section class="py-5 bg-warning-subtle" id="products">
        <div class="container">
            <h2 class="text-center fw-bold mb-5 text-warning text-uppercase">Our Featured Products</h2>

            <?php if (empty($items)): ?>
                <div class="alert alert-warning text-center">No products found.</div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                    <?php foreach ($items as $item): ?>
                        <div class="col">
                            <div class="card h-100 border-0 shadow rounded-4 bg-white">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?= htmlspecialchars($item['image']) ?>" class="card-img-top rounded-top-4" style="height: 220px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="card-img-top bg-secondary text-white d-flex justify-content-center align-items-center rounded-top-4" style="height: 220px;">No Image</div>
                                <?php endif; ?>

                                <div class="card-body d-flex flex-column p-4">
                                    <h5 class="card-title fw-semibold text-dark"><?= htmlspecialchars($item['name']) ?></h5>
                                    <span class="badge border border-warning text-warning bg-transparent mb-2"><?= htmlspecialchars($item['category_name']) ?></span>
                                    <p class="text-muted small mb-3"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 100)) ?>...</p>

                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <small class="text-muted"><i class="bi bi-shop me-1"></i><?= htmlspecialchars($item['store_name']) ?></small>
                                            <span class="fw-bold text-warning">Rp <?= number_format($item['price'], 0, ',', '.') ?></span>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                            <button type="submit" name="add_to_cart" class="btn btn-warning w-100 rounded-pill">
                                                <i class="bi bi-cart-plus me-2"></i> Add to Cart
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>


    <!-- Footer -->
    <footer class="bg-dark text-white pt-5 pb-4 mt-5 border-top border-warning">
        <div class="container">
            <div class="row">
                <!-- Tentang -->
                <div class="col-md-4 mb-4">
                    <h5 class="text-warning">Tentang AlfanCare</h5>
                    <p>Kami adalah apotek terpercaya sejak 2005, menyediakan obat-obatan dan layanan kesehatan terbaik.</p>
                    <div class="d-flex gap-3 fs-4">
                        <a href="#" class="text-warning"><i class='bx bxl-facebook'></i></a>
                        <a href="#" class="text-warning"><i class='bx bxl-instagram'></i></a>
                        <a href="#" class="text-warning"><i class='bx bxl-twitter'></i></a>
                    </div>
                </div>

                <!-- Navigasi -->
                <div class="col-md-2 mb-4">
                    <h5 class="text-warning">Navigasi</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none">Beranda</a></li>
                        <li><a href="#products" class="text-white text-decoration-none">Produk</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Tentang Kami</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Kontak</a></li>
                    </ul>
                </div>

                <!-- Layanan -->
                <div class="col-md-3 mb-4">
                    <h5 class="text-warning">Layanan</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-white text-decoration-none">FAQ</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Pengiriman</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Pengembalian</a></li>
                        <li><a href="#" class="text-white text-decoration-none">Privasi</a></li>
                    </ul>
                </div>

                <!-- Kontak -->
                <div class="col-md-3 mb-4">
                    <h5 class="text-warning">Kontak Kami</h5>
                    <ul class="list-unstyled">
                        <li><i class='bx bx-map me-2'></i> Jl. Sehat No.123</li>
                        <li><i class='bx bx-phone me-2'></i> (021) 1234-5678</li>
                        <li><i class='bx bx-envelope me-2'></i> support@alfancare.com</li>
                    </ul>
                </div>
            </div>

            <hr class="border-warning">

            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0">&copy; 2025 AlfanCare. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p class="mb-0">Metode Pembayaran:
                        <i class='bx bxl-visa text-warning fs-5 mx-1'></i>
                        <i class='bx bxl-mastercard text-warning fs-5 mx-1'></i>
                        <i class='bx bxl-paypal text-warning fs-5 mx-1'></i>
                    </p>
                </div>
            </div>
        </div>
    </footer>


    <?php require_once('layouts/tail.php') ?>
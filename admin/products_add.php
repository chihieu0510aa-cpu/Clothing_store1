<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// Giá trị giữ lại form
$old_name        = $_POST['name']        ?? '';
$old_description = $_POST['description'] ?? '';
$old_category_id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
$old_price       = $_POST['price']       ?? '0';
$old_discount    = $_POST['discount_percent'] ?? '0';
$old_colors      = $_POST['colors']      ?? '';
$old_stock       = $_POST['stock']       ?? '0';
$old_is_featured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;

try {
    // Lấy danh mục
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi khi lấy dữ liệu: " . htmlspecialchars($e->getMessage()));
}

/* ==========================
   XỬ LÝ SUBMIT
========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name            = trim($old_name);
    $description     = trim($old_description);
    $category_id     = $old_category_id;
    $price           = (float)$old_price;
    $discount_percent= (float)$old_discount;
    $colors          = trim($old_colors);
    $stock           = (int)$old_stock;
    $is_featured     = $old_is_featured;

    try {
        // Validate
        if ($name === '' || $description === '' || $category_id <= 0) {
            throw new Exception("Vui lòng điền đầy đủ tên, mô tả và chọn danh mục.");
        }

        if (!is_numeric($price) || $price < 0) {
            throw new Exception("Giá sản phẩm không hợp lệ.");
        }

        if ($discount_percent < 0 || $discount_percent > 100) {
            throw new Exception("Phần trăm giảm giá phải từ 0 đến 100.");
        }

        if ($stock < 0) {
            throw new Exception("Tồn kho không hợp lệ.");
        }

        // Xử lý upload ảnh (bắt buộc khi thêm mới)
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Vui lòng chọn ảnh sản phẩm.");
        }

        $file    = $_FILES['image'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (!in_array($file['type'], $allowed, true)) {
            throw new Exception("Định dạng ảnh không hợp lệ. Chỉ chấp nhận JPG, PNG, WEBP, GIF.");
        }

        $ext       = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newName   = 'product_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $uploadDir = __DIR__ . '/../uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
            throw new Exception("Không thể lưu file ảnh lên server.");
        }

        // Thêm sản phẩm vào DB
        $sql = "
            INSERT INTO products 
                (name, description, category_id, price, colors, stock, is_featured, discount_percent, image, image_type)
            VALUES
                (:name, :description, :category_id, :price, :colors, :stock, :is_featured, :discount_percent, :image, :image_type)
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name'             => $name,
            ':description'      => $description,
            ':category_id'      => $category_id,
            ':price'            => $price,
            ':colors'           => $colors,
            ':stock'            => $stock,
            ':is_featured'      => $is_featured,
            ':discount_percent' => $discount_percent,
            ':image'            => $newName,
            ':image_type'       => $file['type'],
        ]);

        $newId  = $pdo->lastInsertId();
        $success = "Đã thêm sản phẩm mới (ID: {$newId}).";

        // Reset form sau khi thêm thành công
        $old_name        = '';
        $old_description = '';
        $old_category_id = 0;
        $old_price       = '0';
        $old_discount    = '0';
        $old_colors      = '';
        $old_stock       = '0';
        $old_is_featured = 0;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8" />
<title>Thêm sản phẩm - YaMy Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Montserrat',sans-serif;}
body{display:flex;background:#f5f6fa;color:#111;}
.sidebar{width:260px;height:100vh;background:#fff;padding:30px 20px;position:fixed;border-right:1px solid #ddd;}
.sidebar h3{color:#111;margin-bottom:25px;font-weight:700;font-size:20px;text-transform:uppercase;letter-spacing:2px;}
.sidebar a{display:flex;align-items:center;gap:10px;color:#111;padding:12px 14px;text-decoration:none;border-radius:8px;font-weight:500;transition:.25s;font-size:15px;}
.sidebar a:hover{background:#f0f0f0;transform:translateX(5px);}
.sidebar a.logout{color:#ff4d4d;margin-top:40px;}

.content{margin-left:280px;padding:40px;width:calc(100% - 280px);min-height:100vh;}
h2{text-align:center;color:#8E5DF5;margin-bottom:25px;font-size:26px;font-weight:700;}
.form-card{background:#fff;border-radius:16px;padding:40px;max-width:800px;margin:auto;box-shadow:0 2px 12px rgba(0,0,0,.08);}
label{display:block;margin-top:18px;font-weight:600;color:#444;}
input[type="text"],input[type="number"],textarea,select,input[type="file"]{
  width:100%;margin-top:6px;padding:12px 14px;border:1px solid #ddd;border-radius:10px;
  background:#fff;font-size:15px;transition:.3s;
}
input:focus,textarea:focus,select:focus{border-color:#8E5DF5;outline:none;}
textarea{resize:vertical;min-height:90px;}

button{padding:10px 20px;border:none;border-radius:10px;font-weight:700;font-size:15px;
  cursor:pointer;transition:.25s;}

.btn-main{background:#E91E63;color:#fff;}
.btn-main:hover{background:#ff4081;}

.btn-random{background:#03A9F4;color:#fff;font-size:13px;padding:8px 12px;}
.btn-random:hover{background:#0288D1;}

.btn-block{width:100%;margin-top:20px;}

.error{color:#ff4d4d;text-align:center;margin-bottom:10px;font-weight:600;}
.success{color:#16a34a;text-align:center;margin-bottom:10px;font-weight:600;}

.stock-row{
    display:flex;
    gap:10px;
    align-items:center;
}
.stock-row input{
    flex:1;
}
.stock-row small{
    color:#777;
}
</style>
</head>
<body>
<div class="sidebar">
  <h3>YAMY ADMIN</h3>
  <a href="/clothing_store/admin/dashboard.php"><i class="fa fa-gauge"></i> Trang Quản Trị</a>
  <a href="/clothing_store/admin/orders.php"><i class="fa fa-shopping-cart"></i> Quản lý đơn hàng</a>
  <a href="/clothing_store/admin/users.php"><i class="fa fa-user"></i> Quản lý người dùng</a>
  <a href="/clothing_store/admin/products.php"><i class="fa fa-box"></i> Quản lý sản phẩm</a>
  <a href="/clothing_store/view/logout.php" class="logout"><i class="fa fa-sign-out"></i> Đăng xuất</a>
</div>

<div class="content">
  <div class="form-card">
    <h2>Thêm sản phẩm mới</h2>

    <?php if (!empty($error)): ?>
      <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <p class="success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <!-- Ảnh -->
      <label>Ảnh sản phẩm *</label>
      <input type="file" name="image" accept="image/*" required>

      <!-- Tên -->
      <label>Tên sản phẩm *</label>
      <input type="text" name="name" placeholder="Ví dụ: Áo thun YaMy" 
             value="<?= htmlspecialchars($old_name, ENT_QUOTES, 'UTF-8') ?>" required>

      <!-- Danh mục -->
      <label>Danh mục *</label>
      <select name="category_id" required>
        <option value="">-- Chọn danh mục --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $cat['id']==$old_category_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Giá -->
      <label>Giá gốc (VND) *</label>
      <input type="number" step="0.01" min="0" name="price"
             value="<?= htmlspecialchars($old_price, ENT_QUOTES, 'UTF-8') ?>" required>

      <!-- Giảm giá -->
      <label>Giảm giá (%)</label>
      <input type="number" step="0.1" min="0" max="100" name="discount_percent"
             value="<?= htmlspecialchars($old_discount, ENT_QUOTES, 'UTF-8') ?>">

      <!-- Màu sắc -->
      <label>Màu sắc (vd: Đỏ, Xanh, Đen...)</label>
      <input type="text" name="colors"
             value="<?= htmlspecialchars($old_colors, ENT_QUOTES, 'UTF-8') ?>">

      <!-- Tồn kho + Random -->
      <label>Tồn kho</label>
      <div class="stock-row">
        <input type="number" min="0" max="9999" name="stock" id="stockInput"
               value="<?= htmlspecialchars($old_stock, ENT_QUOTES, 'UTF-8') ?>">
        <button type="button" class="btn-random" id="randomStockBtn">Random 0–20</button>
      </div>
      <small>Số lượng tồn kho hiện tại. Nhấn nút Random để gợi ý nhanh.</small>

      <!-- Loại sản phẩm -->
      <label>Loại sản phẩm</label>
      <select name="is_featured">
        <option value="0" <?= $old_is_featured==0?'selected':'' ?>>Sản phẩm thường</option>
        <option value="1" <?= $old_is_featured==1?'selected':'' ?>>Sản phẩm nổi bật</option>
      </select>

      <!-- Mô tả -->
      <label>Mô tả sản phẩm *</label>
      <textarea name="description" rows="4" placeholder="Nhập mô tả chi tiết" required><?= htmlspecialchars($old_description, ENT_QUOTES, 'UTF-8') ?></textarea>

      <button type="submit" class="btn-main btn-block">
        Thêm sản phẩm
      </button>
    </form>

    <div style="text-align:center;margin-top:20px;">
      <a href="products.php" style="color:#8E5DF5;font-weight:600;text-decoration:none;">← Quay lại danh sách sản phẩm</a>
    </div>
  </div>
</div>

<script>
// Nút random tồn kho 0–20
document.getElementById('randomStockBtn').addEventListener('click', function () {
    const random = Math.floor(Math.random() * 21); // 0..20
    document.getElementById('stockInput').value = random;
});
</script>

</body>
</html>

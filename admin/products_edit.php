<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Lấy id sản phẩm
if (!isset($_GET['id']) || !intval($_GET['id'])) {
    header("Location: products.php");
    exit;
}
$productId = (int)$_GET['id'];

$errors = [];
$success = "";

/* =============================
   LẤY DANH MỤC
============================= */
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")
                  ->fetchAll(PDO::FETCH_ASSOC);

/* =============================
   LẤY THÔNG TIN SẢN PHẨM
============================= */
$stmt = $pdo->prepare("
    SELECT *
    FROM products
    WHERE id = :id
");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Không tìm thấy sản phẩm!");
}

/* =============================
   XỬ LÝ UPDATE
============================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name            = trim($_POST['name'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    $price           = trim($_POST['price'] ?? '0');
    $colors          = trim($_POST['colors'] ?? '');
    $category_id     = isset($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $stock           = trim($_POST['stock'] ?? '0');
    $is_featured     = isset($_POST['is_featured']) ? 1 : 0;
    $discount_percent = trim($_POST['discount_percent'] ?? '0');
    $more_data       = trim($_POST['more_data'] ?? '');

    // Validate đơn giản
    if ($name === '') {
        $errors[] = "Tên sản phẩm không được để trống.";
    }
    if (!is_numeric($price) || $price < 0) {
        $errors[] = "Giá sản phẩm không hợp lệ.";
    }
    if (!is_numeric($stock) || $stock < 0) {
        $errors[] = "Tồn kho không hợp lệ.";
    }
    if ($discount_percent === '') {
        $discount_percent = 0;
    }
    if (!is_numeric($discount_percent) || $discount_percent < 0 || $discount_percent > 100) {
        $errors[] = "Phần trăm giảm giá phải từ 0 đến 100.";
    }

    // Xử lý upload ảnh (nếu có)
    $image      = $product['image'];       // giữ ảnh cũ mặc định
    $image_type = $product['image_type'];  // giữ loại ảnh cũ

    if (!empty($_FILES['image']['name'])) {
        $file      = $_FILES['image'];
        $allowed   = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            if (in_array($file['type'], $allowed, true)) {
                $ext       = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newName   = 'product_' . $productId . '_' . time() . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                    $image      = $newName;
                    $image_type = $file['type'];
                } else {
                    $errors[] = "Không thể lưu file ảnh lên server.";
                }
            } else {
                $errors[] = "Định dạng ảnh không hợp lệ. Chỉ chấp nhận JPG, PNG, WEBP, GIF.";
            }
        } else {
            $errors[] = "Lỗi upload ảnh (mã lỗi: {$file['error']}).";
        }
    }

    // Nếu không có lỗi → cập nhật
    if (empty($errors)) {
        $sql = "
            UPDATE products
            SET
                name            = :name,
                description     = :description,
                price           = :price,
                colors          = :colors,
                category_id     = :category_id,
                stock           = :stock,
                is_featured     = :is_featured,
                discount_percent = :discount_percent,
                image           = :image,
                image_type      = :image_type,
                more_data       = :more_data
            WHERE id = :id
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name'            => $name,
            ':description'     => $description,
            ':price'           => (float)$price,
            ':colors'          => $colors,
            ':category_id'     => $category_id ?: null,
            ':stock'           => (int)$stock,
            ':is_featured'     => $is_featured,
            ':discount_percent'=> (float)$discount_percent,
            ':image'           => $image,
            ':image_type'      => $image_type,
            ':more_data'       => $more_data,
            ':id'              => $productId
        ]);

        // Lấy lại dữ liệu mới
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $success = "Cập nhật sản phẩm thành công!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Sửa sản phẩm</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Montserrat',sans-serif;}
body{display:flex;background:#f5f6fa;color:#111;}
.sidebar{
    width:260px;height:100vh;background:#fff;padding:30px 20px;
    position:fixed;border-right:1px solid #ddd;
}
.sidebar h3{color:#111;margin-bottom:25px;font-weight:700;font-size:20px;text-transform:uppercase;letter-spacing:2px;}
.sidebar a{display:block;color:#111;padding:10px 12px;border-radius:8px;margin-bottom:5px;text-decoration:none;transition:.25s;}
.sidebar a:hover{color:#8E5DF5;background:#f0e8ff;transform:translateX(4px);}
.sidebar a.logout{color:#ff4d4d;margin-top:40px;}

.content{margin-left:280px;padding:30px;width:100%;}
h1{font-size:24px;margin-bottom:15px;}
.form-card{
    background:#fff;padding:20px;border-radius:12px;border:1px solid #ddd;
    max-width:800px;
}
.form-group{margin-bottom:15px;}
.form-group label{display:block;margin-bottom:6px;font-weight:600;}
.form-group input[type="text"],
.form-group input[type="number"],
.form-group textarea,
.form-group select{
    width:100%;padding:8px 10px;border-radius:6px;border:1px solid #ccc;
}
.form-group textarea{min-height:80px;resize:vertical;}
.btn-submit{
    padding:10px 18px;border:none;border-radius:8px;
    background:#8E5DF5;color:#fff;font-weight:600;cursor:pointer;
}
.btn-submit:hover{background:#6c3fe0;}
.msg-error{color:#c62828;margin-bottom:10px;}
.msg-success{color:#2e7d32;margin-bottom:10px;}

img.preview{
    width:100px;height:100px;object-fit:cover;border-radius:8px;
    display:block;margin-bottom:8px;border:1px solid #ccc;
}
</style>
</head>
<body>
<div class="sidebar">
    <h3>YAMY ADMIN</h3>
    <a href="dashboard.php">Trang quản trị</a>
    <a href="products.php">Quản lý sản phẩm</a>
    <a href="orders.php">Quản lý đơn hàng</a>
    <a href="users.php">Quản lý người dùng</a>
    <a href="../view/logout.php" class="logout">Đăng xuất</a>
</div>

<div class="content">
    <h1>Sửa sản phẩm #<?= htmlspecialchars($product['id']) ?></h1>

    <div class="form-card">
        <?php if (!empty($errors)): ?>
            <div class="msg-error">
                <?php foreach($errors as $e): ?>
                    <div>- <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="msg-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form action="" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Tên sản phẩm *</label>
                <input type="text" name="name"
                       value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Mô tả</label>
                <textarea name="description"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Giá gốc *</label>
                <input type="number" step="0.01" name="price"
                       value="<?= htmlspecialchars($product['price'] ?? 0) ?>" required>
            </div>

            <div class="form-group">
                <label>Giảm giá (%)</label>
                <input type="number" step="0.01" name="discount_percent"
                       value="<?= htmlspecialchars($product['discount_percent'] ?? 0) ?>">
            </div>

            <div class="form-group">
                <label>Màu sắc (chuỗi, VD: Đỏ, Xanh...)</label>
                <input type="text" name="colors"
                       value="<?= htmlspecialchars($product['colors'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Danh mục</label>
                <select name="category_id">
                    <option value="">-- Chưa chọn --</option>
                    <?php foreach($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($product['category_id'] ?? null) == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tồn kho</label>
                <input type="number" name="stock"
                       value="<?= htmlspecialchars($product['stock'] ?? 0) ?>">
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_featured" value="1"
                        <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
                    Sản phẩm nổi bật
                </label>
            </div>

            <div class="form-group">
                <label>Ảnh sản phẩm</label>
                <?php
                $currentImg = $product['image'] ?? '';
                if ($currentImg) {
                    $src = '/clothing_store/uploads/' . ltrim($currentImg, '/');
                    echo '<img src="'.htmlspecialchars($src).'" class="preview" alt="image">';
                } else {
                    echo '<div style="margin-bottom:8px;color:#777;">Chưa có ảnh</div>';
                }
                ?>
                <input type="file" name="image" accept="image/*">
                <small>Nếu không chọn ảnh mới, ảnh cũ sẽ được giữ lại.</small>
            </div>

            <div class="form-group">
                <label>More data (JSON / text thêm, nếu dùng)</label>
                <textarea name="more_data"><?= htmlspecialchars($product['more_data'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn-submit">Lưu thay đổi</button>
            <a href="products.php" style="margin-left:10px;">Quay lại danh sách</a>
        </form>
    </div>
</div>
</body>
</html>

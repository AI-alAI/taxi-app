<?php

session_start();
require_once '../confing.php';// تصحيح اسم الملف

if (!isset($_SESSION['user_id']) || !isset($_GET['ride_id'])) {
    header("Location: login.php");
    exit;
}

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$ride_id = (int) $_GET['ride_id'];
$user_id = $_SESSION['user_id'];

// جلب معلومات الرحلة مع التحقق من ملكيتها وحالتها
$stmt = $conn->prepare("
    SELECT r.id, r.driver_id, r.status, 
           d.fullname AS driver_name,
           u.fullname AS user_name
    FROM rides r
    JOIN drivers d ON r.driver_id = d.id
    JOIN users u ON r.user_id = u.id
    WHERE r.id = ? AND r.user_id = ? AND r.status = 'completed'
");
$stmt->execute([$ride_id, $user_id]);
$ride = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ride) {
    die("<div class='alert alert-danger text-center py-5'>
        <h2><i class='bi bi-exclamation-circle'></i> خطأ</h2>
        <p class='lead'>الرحلة غير موجودة أو لم تكتمل بعد</p>
        <a href='rides.php' class='btn btn-primary mt-3'>العودة إلى الرحلات</a>
    </div>");
}

// معالجة التقييم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("<div class='alert alert-danger'>طلب غير صالح</div>");
    }

    $rating = (int) $_POST['rating'];
    $review = trim($_POST['review'] ?? '');

    // التحقق من صحة التقييم
    if ($rating < 1 || $rating > 5) {
        $error = "التقييم يجب أن يكون بين 1 و 5 نجوم";
    } else {
        // حفظ التقييم في قاعدة البيانات
        $stmt = $conn->prepare("
            INSERT INTO ratings (ride_id, driver_id, user_id, rating, review, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE rating = ?, review = ?
        ");
        $stmt->execute([
            $ride_id,
            $ride['driver_id'],
            $user_id,
            $rating,
            $review,
            $rating,
            $review
        ]);

        // إعادة التوجيه بعد النجاح
        header("Location: rating_thanks.php?driver=" . urlencode($ride['driver_name']));
        exit;
    }
}

// جلب التقييم الحالي إن وجد
$stmt = $conn->prepare("SELECT rating, review FROM ratings WHERE ride_id = ? AND user_id = ?");
$stmt->execute([$ride_id, $user_id]);
$existing_rating = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقييم الرحلة #<?= $ride_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #3B82F6;
            --secondary: #1D4ED8;
            --accent: #10B981;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        
        .rating-card {
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: none;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 1.5rem;
            border-bottom: none;
        }
        
        .driver-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stars-container {
            direction: ltr; /* النجوم من اليسار لليمين */
            text-align: center;
            margin: 1.5rem 0;
        }
        
        .star {
            font-size: 2.5rem;
            color: #ddd;
            cursor: pointer;
            transition: all 0.2s;
            margin: 0 3px;
        }
        
        .star:hover,
        .star.active {
            color: gold;
            transform: scale(1.1);
        }
        
        .star.selected {
            color: gold;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, var(--accent), #0da271);
            border: none;
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }
        
        .rating-message {
            min-height: 1.5rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="rating-card card">
                    <div class="card-header text-center">
                        <h1 class="h3 mb-4"><i class="bi bi-star-fill me-2"></i>تقييم الرحلة</h1>
                        <div class="d-flex justify-content-center">
                            <div class="driver-avatar" 
                                 style="background-image: url('https://api.dicebear.com/6.x/lorelei/svg?seed=<?= md5($ride['driver_name']) ?>&backgroundColor=3B82F6&hairColor=1D4ED8')">
                            </div>
                        </div>
                        <h2 class="h5 mt-3"><?= htmlspecialchars($ride['driver_name']) ?></h2>
                        <p class="mb-0 opacity-75">الرحلة #<?= $ride_id ?></p>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger text-center"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="text-center mb-4">
                                <h3 class="h5 text-muted">كيف كانت تجربتك مع السائق؟</h3>
                            </div>
                            
                            <!-- نظام النجوم التفاعلي -->
                            <div class="stars-container">
                                <?php
                                $current_rating = $existing_rating['rating'] ?? 0;
                                for ($i = 5; $i >= 1; $i--): 
                                    $is_selected = ($i <= $current_rating) ? 'selected' : '';
                                ?>
                                    <i class="bi bi-star-fill star <?= $is_selected ?>" 
                                       data-value="<?= $i ?>"
                                       onmouseover="highlightStars(<?= $i ?>)"
                                       onmouseout="resetStars()"
                                       onclick="selectRating(<?= $i ?>)"></i>
                                <?php endfor; ?>
                                <input type="hidden" name="rating" id="ratingInput" value="<?= $current_rating ?>">
                            </div>
                            
                            <div class="text-center rating-message mb-3" id="ratingMessage">
                                <?php
                                $messages = [
                                    1 => "تجربة سيئة جداً",
                                    2 => "بحاجة للتحسين",
                                    3 => "جيد",
                                    4 => "رائع",
                                    5 => "ممتاز!"
                                ];
                                echo $current_rating ? $messages[$current_rating] : "اختر عدد النجوم";
                                ?>
                            </div>
                            
                            <div class="mb-4">
                                <label for="review" class="form-label text-muted">
                                    <i class="bi bi-chat-left-text me-2"></i>ملاحظات إضافية (اختياري)
                                </label>
                                <textarea name="review" id="review" rows="3" class="form-control" 
                                          placeholder="ما الذي أعجبك في تجربة الرحلة؟"><?= htmlspecialchars($existing_rating['review'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-submit">
                                    <i class="bi bi-send-check me-2"></i>إرسال التقييم
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="card-footer text-center text-muted py-3">
                        <small>سيتم نشر هذا التقييم للمساعدة في تحسين جودة الخدمة</small>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <a href="rides.php" class="text-decoration-none">
                        <i class="bi bi-arrow-right me-2"></i>العودة إلى قائمة الرحلات
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // تفعيل النجوم التفاعلية
        function highlightStars(count) {
            const stars = document.querySelectorAll('.star');
            stars.forEach(star => {
                const value = parseInt(star.dataset.value);
                star.classList.toggle('active', value <= count);
            });
            
            // تحديث الرسالة
            const messages = {
                1: "تجربة سيئة جداً",
                2: "بحاجة للتحسين",
                3: "جيد",
                4: "رائع",
                5: "ممتاز!"
            };
            document.getElementById('ratingMessage').textContent = messages[count] || "اختر عدد النجوم";
        }
        
        function resetStars() {
            const selected = document.getElementById('ratingInput').value;
            highlightStars(selected);
        }
        
        function selectRating(value) {
            document.getElementById('ratingInput').value = value;
            
            // إزالة التحديد من جميع النجوم
            document.querySelectorAll('.star').forEach(star => {
                star.classList.remove('selected');
            });
            
            // تحديد النجوم المختارة
            document.querySelectorAll('.star').forEach(star => {
                const starValue = parseInt(star.dataset.value);
                if (starValue <= value) {
                    star.classList.add('selected');
                }
            });
            
            // تحديث الرسالة
            const messages = {
                1: "تجربة سيئة جداً",
                2: "بحاجة للتحسين",
                3: "جيد",
                4: "رائع",
                5: "ممتاز!"
            };
            document.getElementById('ratingMessage').textContent = messages[value];
        }
        
        // تهيئة التقييم الحالي عند التحميل
        document.addEventListener('DOMContentLoaded', () => {
            const currentRating = <?= $current_rating ?>;
            if (currentRating > 0) {
                selectRating(currentRating);
            }
        });
    </script>
</body>
</html>
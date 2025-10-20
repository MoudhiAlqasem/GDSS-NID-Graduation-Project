<?php
session_start();
include '../DB_connect.php';
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: HomePage.php");
    exit();
}
$is_logged_in = isset($_SESSION['resident_id']);
if ($is_logged_in) {
    $resident_id = $_SESSION['resident_id'];
    $query_user = "SELECT first_name, neighborhood_id FROM residents WHERE id = ?";
    $stmt = $conn->prepare($query_user);
    $stmt->bind_param("i", $resident_id);
    $stmt->execute();
    $result_user = $stmt->get_result();
    $user = $result_user->fetch_assoc();
    if ($user) {
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['neighborhood_name'] = getNeighborhoodName($user['neighborhood_id'], $conn);
    } else {
        session_unset();
        session_destroy();
        header("Location: LogIn.php");
        exit();
    }
}
// استرداد أفضل حي بناءً على التقييمات الإيجابية
$query_best_neighborhood = "
    SELECT neighborhood_id, COUNT(*) AS positive_count 
    FROM ratings 
    WHERE RatingValue >= 3 
    GROUP BY neighborhood_id 
    ORDER BY positive_count DESC 
    LIMIT 1";
$result_best = $conn->query($query_best_neighborhood);
$best_neighborhood = $result_best->fetch_assoc();
// استرداد أسوأ حي بناءً على التقييمات السلبية
$query_worst_neighborhood = "
    SELECT neighborhood_id, COUNT(*) AS negative_count 
    FROM ratings 
    WHERE RatingValue < 3 
    GROUP BY neighborhood_id 
    ORDER BY negative_count DESC 
    LIMIT 1";
$result_worst = $conn->query($query_worst_neighborhood);
$worst_neighborhood = $result_worst->fetch_assoc();
// حساب عدد الأشخاص الذين قيموا
$query_count_unique_ratings = "
    SELECT COUNT(DISTINCT resident_id) AS unique_residents 
    FROM ratings";
$result_count_unique = $conn->query($query_count_unique_ratings);
$total_unique_residents = $result_count_unique->fetch_assoc();
// استرداد أسماء الأحياء
function getNeighborhoodName($id, $conn) {
    $query = "SELECT name FROM neighborhood WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['name'] ?? "غير معروف";
}

$best_neighborhood_name = getNeighborhoodName($best_neighborhood['neighborhood_id'], $conn);
$worst_neighborhood_name = getNeighborhoodName($worst_neighborhood['neighborhood_id'], $conn);

?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <title>GDSS-NID Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif; 
        }
        body {
            direction: rtl;
            background-color: #fff;
            line-height: 1.8;
        }
        .main-header {
            background: #fff;
            padding: 20px 0;
            position: fixed;
            width: 100%;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease-in-out;
        }
        .container {
            width: 90%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #031716;
        }
        .navbar ul {
            list-style: none;
            display: flex;
            gap: 30px;
        }

        .navbar ul li a {
            color: #031716;
            text-decoration: none;
            font-size: 18px;
            position: relative;
            transition: color 0.3s;
        }

        .navbar ul li a:hover {
            color: #0C969C;
        }

        .navbar ul li a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -5px;
            width: 0;
            height: 3px;
            background: #0C969C;
            transition: width 0.3s ease-in-out;
        }

        .navbar ul li a:hover::after {
            width: 100%;
        }

.actions { display: flex; gap: 15px; justify-content: center; align-items: center; }
.button-profile, .button-logout, .button-login { background: linear-gradient(135deg, #0A7075, #032F30); color: #fff; padding: 10px 17px; border: none; border-radius: 50px; font-size: 16px; text-align: center; display: flex; align-items: center; gap: 10px; cursor: pointer; text-decoration: none; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); transition: all 0.3s ease-in-out; }
.button-profile i, .button-logout i, .button-login i { font-size: 18px; }
.button-profile:hover, .button-logout:hover, .button-login:hover { background: linear-gradient(135deg, #032F30, #0A7075); transform: scale(1.05); box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15); }

        .dropdown-container {
            position: relative;
            width: 220px;
            margin: 0 auto;
        }

        .dropdown-button {
            width: 100%;
            padding: 12px 20px;
            font-size: 16px;
            color: #032F30;
            background-color: #fff;
            border: 1px solid #0C969C;
            border-radius: 25px;
            cursor: pointer;
            text-align: right;
            position: relative;
        }

        .dropdown-button:focus {
            outline: none;
        }

        .dropdown-arrow {
            position: absolute;
            top: 50%;
            left: 15px;
            transform: translateY(-50%);
            font-size: 16px;
            color: #0C969C;
        }

        .dropdown-content {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 15px;
            margin-top: 5px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .dropdown-content.show {
            display: block;
        }

        .dropdown-search {
            width: 100%;
            padding: 10px 15px;
            font-size: 14px;
            border: none;
            border-bottom: 1px solid #ddd;
            outline: none;
        }

        .dropdown-item {
            padding: 10px 15px;
            text-align: right;
        }
        .dropdown-item a {
            color: #032F30;
            text-decoration: none;
            font-size: 14px;
            position: relative;
            transition: color 0.3s;
        }

        .dropdown-item:hover {
            background-color: #f0f8f8;
        }
        .hero {
    height: 100vh;
    background: url('Homepage.png') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #fff;
    padding: 20px;
}

.hero .hero-content {
    background: rgba(255, 255, 255, 0.9);
    border-radius: 25px;
    padding: 50px 30px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    max-width: 600px;
    text-align: center;
}

.hero .hero-content h1 {
    font-size: 36px;
    margin-bottom: 20px;
    color: #031716;
    font-weight: bold;
    transition: color 0.3s ease;
}

.hero .hero-content h1:hover {
    color: #0C969C;
}

.hero .hero-content p {
    font-size: 18px;
    color: #032F30;
    margin-bottom: 30px;
}

.hero .button {
    background: linear-gradient(45deg, #0C969C, #032F30);
    color: #fff;
    margin: 10px 5px;
    padding: 10px 25px;
    border: none;
    border-radius: 25px;
    font-size: 16px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    transition: all 0.3s ease;
}

.hero .button:hover {
    background: linear-gradient(45deg, #032F30, #0A7075);
    transform: translateY(-3px);
}

/* نافذة تسجيل الدخول */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(3, 23, 22, 0.7);
    display: flex;
    justify-content: center;
    align-items: center;
}

.modal-content {
    background-color: #fff;
    margin: auto;
    padding: 30px 20px;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    text-align: center;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
}

.modal-content h3 {
    font-size: 24px;
    color: #032F30;
    margin-bottom: 20px;
}

.modal-content button {
    margin-top: 20px;
}

        .features {
            padding: 80px 10%;
            text-align: center;
            background-color: #F9F9F9;
        }

        .features h2 {
            color: #032F30;
            margin-bottom: 50px;
            font-size: 32px;
        }

        .features-grid {
            display: flex;
            gap: 40px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .feature-item {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            width: 350px;
            text-align: center;
        }

        .feature-item:hover {
            transform: scale(1.05);
        }

        .feature-item h3 {
            margin-bottom: 15px;
            color: #032F30;
        }
        
        .footer {
            background: #032F30;
            padding: 40px;
            text-align: center;
            color: #fff;
            position: relative;
            overflow: hidden; 
        }

        .footer-logo {
            font-size: 28px;
            font-weight: bold;
            color: #6BA3BE;
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
        }

        .footer-links ul li a {
            text-decoration: none;
            color: #fff;
            font-size: 16px;
            transition: color 0.3s ease-in-out;
        }

        .footer-links ul li a:hover {
            color: #6BA3BE;
        }
        .footer::before {
            content: "";
            position: absolute;
            bottom: -44px; 
            left: 0px;
            width: 200px;
            height: 150px;
            background: url('../image/Footer1.png') no-repeat;
            background-size: contain;
        }

        .footer::after {
            content: "";
            position: absolute;
            top: 0px;
            right: -50px;
            width: 200px; 
            height: 150px;
            background: url('../image/Footer2.png') no-repeat;
            background-size: contain;
        }
        .modal-content video {
            width: 100%;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .evaluation {
            text-align: center;
            margin: 0; 
            padding: 50px 0; 
            background-color:rgb(241, 241, 241);
        }

        .evaluation h2 {
            font-size: 2.5em;
            color: #032F30;
            margin-bottom: 20px;
        }

        .dashboard {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        .dahsboard-model{
            display: none; 
            position: fixed; 
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
            background-color: rgba(0, 0, 0, 0.5); 
            width: 100%; 
            height: 100%; 
            justify-content: center;
            align-items: center; 
        }
        .dashboard-item {
            background: #fff;
            color: #032F30;
            padding: 20px;
            margin: 20px 0px 20px 0px;
            border-radius: 15px;
            width: 300px;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .dashboard-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }

        .dashboard-item i {
            font-size: 40px;
            margin-bottom: 10px;
        }

        .dashboard-item h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
        }

        .dashboard-item p {
            font-size: 1.2em;
            margin: 0;
        }
        .dahsboard-content {
            background: white;
            border-radius: 10px;
            padding: 20px;
            position: relative;
            width: 90%;
            max-width: 600px;
        }

        .dahsboard-content h3 {
            text-align: center;
            font-size: 24px;
            color: #032F30;
            margin-bottom: 20px;
        }

        /* زر الإغلاق */
        .close-button {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 24px;
            font-weight: bold;
            color: #333;
            cursor: pointer;
        }

        .close-button:hover {
            color: red;}

        .dahsboard-content iframe {
            width: 100%;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .investor-section {
            margin: 0; 
            background-color: rgb(220, 220, 220);
            text-align: center;
            border-radius: 15px;
            padding: 80px 10%;
        }

        .investor-title {
            font-size: 2.5em;
            color: #032F30; 
            margin-bottom: 20px;
            font-weight: bold;
        }

        .investor-description {
            font-size: 1.2em;
            color: #555;
            margin-bottom: 40px;
        }

        .investor-iframe {
            width: 99%;
}
.button { background: linear-gradient(45deg, #0C969C, #032F30); color: #fff; margin: 10px 5px; padding: 10px 25px; border: none; border-radius: 25px; font-size: 16px; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; transition: all 0.3s ease; }
.button:hover { background: linear-gradient(45deg, #032F30, #0A7075); transform: translateY(-3px); }

    </style>
</head>
<body>
<header class="main-header">
    <div class="container">
        <div class="logo">GDSS-NID</div>
        <nav class="navbar">
            <ul>
                <li><a href="#home">الرئيسية</a></li>
                <li><a href="#features">المميزات</a></li>
                <li><a href="#evaluation">التقييمات</a></li>
                <li><a href="#investor-dashboard">هل أنت مستثمر ؟</a></li>
            </ul>
        </nav>
        <div class="actions">
            <div class="dropdown-container">
                <button class="dropdown-button" id="dropdownButton">
                استعرض تفاصيل الأحياء
                    <span class="dropdown-arrow">&#9662;</span>
                </button>
                <div class="dropdown-content" id="dropdownContent">
                    <input type="text" class="dropdown-search" id="searchBox" placeholder="ابحث عن الحي">
                    <div class="dropdown-item"><a href="../Neighbourhoods/hittin.php">حي حطين</a></div>
                    <div class="dropdown-item"><a href="../Neighbourhoods/Al-Arid.php">حي العارض</a></div>
                    <div class="dropdown-item"><a href="../Neighbourhoods/Al-Naseem.php">حي النسيم</a></div>
                </div>
            </div>

<div class="actions">
    <?php if ($is_logged_in): ?>
        <a href="Profile.php" class="button-profile">
            <i class="fa fa-user"></i> الملف الشخصي
        </a>
        <form method="POST" action="" style="display: inline;">
            <button type="submit" name="logout" class="button-logout">
                <i class="fa fa-sign-out-alt"></i> تسجيل الخروج </button>
        </form>
    <?php else: ?>
        <a href="../LogIn/LogIn.php" class="button-login">
            <i class="fa fa-sign-in-alt"></i> تسجيل الدخول </a>
    <?php endif; ?>
</div>

        </div>
    </div>
</header>

    <!-- قسم البطل -->
    <section id="home" class="hero">
    <div class="container">
        <div class="hero-content">
            <?php if ($is_logged_in): ?>
                <h1>مرحباً <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h1>
                <p>نحن سعداء بمشاركتك. ساهم معنا في تحسين الأحياء وشارك برأيك لبناء مجتمع أفضل.</p>
                <button class="button" onclick="openMotivationModal()">
                قيّم حي <?php echo htmlspecialchars($_SESSION['neighborhood_name'] ?? 'حيك'); ?> الان! 
                </button>
            <?php else: ?>
                <h1>مرحباً بك في نظام GDSS-NID</h1>
                <p>ساهم في تحسين حيّك عبر تقييم المرافق والخدمات المتوفرة فيه. تسجيل الدخول مطلوب للبدء.</p>
                <button class="button" onclick="redirectToLogin()">ابدأ التقييم الآن</button>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- نافذة منبثقة للنص التحفيزي -->
<div id="motivationModal" class="modal" style="display: none;">
    <div class="modal-content">
        <h3>ابدأ تقييم حيّك!</h3>
        <video id="motivationalVideo" width="100%" controls loop >
            <source src="../image/motivational-video.mp4" type="video/mp4">
            فيديو غير مدعوم. يرجى تحديث المتصفح.
        </video>
        <button class="button" onclick="redirectToEvaluation()">ابدأ الآن</button>
       
    </div>
</div>
    <section id="features" class="features">
        <h2>مميزات النظام</h2>
        <div class="features-grid">
            <div class="feature-item">
                <h3>تحليل شامل</h3>
                <p>تحليل بيانات تقييم الأحياء لتحسين القرارات الحكومية.</p>
            </div>
            <div class="feature-item">
                <h3>لوحات تفاعلية</h3>
                <p>عرض سهل للتقييمات باستخدام لوحات معلومات تفاعلية.</p>
            </div>
            <div class="feature-item">
                <h3>تقارير دقيقة</h3>
                <p>تقارير مفصلة لتحسين البنية التحتية والخدمات.</p>
                
            </div>
        </div>
    </section>
<section id="evaluation" class="evaluation">
    <h2>تقييمات الأحياء</h2>
    <div class="dashboard">
        <div class="dashboard-item" onclick="openNeighborhoodModal()">
            <i class="fa fa-trophy"style="color: #FFD700; "></i>
            <h3>الحي الأعلى تقييماً</h3>
            <p><?php echo htmlspecialchars($best_neighborhood_name); ?></p>
        </div>
        <div class="dashboard-item">
            <i class="fa fa-users"></i>
            <h3>عدد الأشخاص المشاركين بالتقييم</h3>
            <p><?php echo $total_unique_residents['unique_residents']; ?></p>
            </div>
        <div class="dashboard-item" onclick="openNeighborhoodModal()">
            <i class="fa fa-thumbs-down"style=" color: #D9534F; "></i>
            <h3>الحي الأقل تقييماً</h3>
            <p><?php echo htmlspecialchars($worst_neighborhood_name); ?></p>
        </div>
    </div>
</section>
<div id="neighborhoodModal" class="dahsboard-model" style="display: none;">
    <div class="dahsboard-content">
    <span class="close-button" onclick="closeNeighborhoodModal()">×</span>
        <h3>اداء الأحياء</h3>
        <p style="text-align: center; color: #032F30 ">عدد النجوم التي حصل عليها الحي</p>
        <iframe title="GDSS-NID" width="1140" height="400.25" src="https://app.powerbi.com/reportEmbed?reportId=3f349d02-4ca5-464e-8e58-537a651438fd&autoAuth=true&ctid=9b0983eb-8f64-4ffe-a499-ddc57353b6a2&filterPaneEnabled=false&navContentPaneEnabled=false" frameborder="0" allowFullScreen="true" refresh="true"></iframe>
    </div>
</div>
<section id="investor-dashboard" class="investor-section">
    <h2 class="investor-title">لوحة تحكم المستثمر</h2>
    <p class="investor-description">
اكتشف فرص الاستثمار في الأحياء ذات الكثافة السكانية العالية ونسب عدم الرضا المرتفعة لتحقيق عائد استثماري أفضل.
</p>
        <iframe title="Investor Dashboard" width="100%" height="563px" 
            src="https://app.powerbi.com/reportEmbed?reportId=a2501ee7-82e0-4860-857d-fd72d83c793d&autoAuth=true&ctid=9b0983eb-8f64-4ffe-a499-ddc57353b6a2&filterPaneEnabled=false&navContentPaneEnabled=false" 
            frameborder="0" allowFullScreen="true" class="investor-iframe"></iframe>
</section>

    <footer class="footer">
        <div class="footer-logo">GDSS-NID</div>
        <p>  جميع الحقوق محفوظة لأمانة الرياض © 2025</p>
        <div class="footer-links">
            <ul>
                <li><a href="../additionalPage/privacy.html">سياسة الخصوصية</a></li>
                <li><a href="../additionalPage/Terms.html">شروط الاستخدام</a></li>
            </ul>
        </div>
    </footer>
    <script>
        function openMotivationModal() {
    const modal = document.getElementById('motivationModal');
    const video = document.getElementById('motivationalVideo');
    modal.style.display = 'flex';
    if (video) {
        video.play().catch(error => {
            console.error('تعذر تشغيل الفيديو:', error);
        });
    }
}

function closeMotivationModal() {
    const modal = document.getElementById('motivationModal');
    const video = document.getElementById('motivationalVideo');
    modal.style.display = 'none';
    if (video) {
        video.pause();
        video.currentTime = 0; 
    }
}
        function checkLogin() {
    <?php if ($is_logged_in): ?>
        openMotivationModal();
    <?php else: ?>
        document.getElementById('loginReminderModal').style.display = 'flex';
    <?php endif; ?>
}

        function redirectToLogin() {
            window.location.href = "../LogIn/LoginAsResident.php"; 
        }
        function redirectToEvaluation() {
            window.location.href = "../Evaluation/CriteriaPage.php";
        }
        const dropdownButton = document.getElementById("dropdownButton");
        const dropdownContent = document.getElementById("dropdownContent");
        const searchBox = document.getElementById("searchBox");

        dropdownButton.addEventListener("click", () => {
            dropdownContent.classList.toggle("show");
        });

        searchBox.addEventListener("input", () => {
            const filter = searchBox.value.toLowerCase();
            const items = dropdownContent.querySelectorAll(".dropdown-item");
            items.forEach(item => {
                if (item.textContent.toLowerCase().includes(filter)) {
                    item.style.display = "block";
                } else {
                    item.style.display = "none";
                }
            });
        });

        window.addEventListener("click", (e) => {
            if (!e.target.closest(".dropdown-container")) {
                dropdownContent.classList.remove("show");
            }
        });
        function openNeighborhoodModal() {
    document.getElementById('neighborhoodModal').style.display = 'flex';
}
function closeNeighborhoodModal() {
    document.getElementById('neighborhoodModal').style.display = 'none';
}
    </script>
</body>
</html>

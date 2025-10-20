<?php
include '../DB_connect.php';
session_start();

if (isset($_SESSION['gov_user'])) {
    $username = $_SESSION['gov_user'];
    $query = "SELECT * FROM GovernmentEntity WHERE username = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $is_government_user = true; 
    }
}

// تأكد من عدم التعديل على resident_id إذا كان gov_user موجود
if (!$is_government_user && isset($_SESSION['resident_id']) && !empty($_SESSION['resident_id'])) {
    $resident_id = $_SESSION['resident_id'];
} else {
    $resident_id = null;
}

$neighborhood_id = 2; 
// عدد التعليقات المعروضة في البداية
$initial_limit = 3;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : $initial_limit;

// جلب التعليقات للحي الحالي
$query = "SELECT c.id, c.comment_text, c.num_like, c.num_dislike, c.image_path, r.first_name, r.last_name 
          FROM comments c 
          JOIN residents r ON c.resident_id = r.id 
          WHERE c.neighborhood_id = ? LIMIT ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $neighborhood_id, $limit);
$stmt->execute();
$result = $stmt->get_result();
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
    echo json_encode($comments);
    exit();
}
// إضافة لايك أو ديسلايك
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $comment_id = $_POST['comment_id'];
    $action = $_POST['action'];

    // جلب الإعجابات والديسلايكات للتعليق الحالي
    $query_check = "SELECT num_like, num_dislike FROM comments WHERE id = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->bind_param("i", $comment_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $comment = $result_check->fetch_assoc();

    if ($action === 'like') {
        // التحقق من إذا كان المستخدم قد أعطى ديسلايك مسبقًا
        if (isset($_SESSION["disliked_$comment_id"])) {
            unset($_SESSION["disliked_$comment_id"]); // إزالة الديسلايك
            $comment['num_dislike']--;
        }

        // إذا لم يعطِ لايك مسبقًا
        if (!isset($_SESSION["liked_$comment_id"])) {
            $_SESSION["liked_$comment_id"] = true; // تسجيل اللايك
            $comment['num_like']++;
        }

    } elseif ($action === 'dislike') {
        // التحقق من إذا كان المستخدم قد أعطى لايك مسبقًا
        if (isset($_SESSION["liked_$comment_id"])) {
            unset($_SESSION["liked_$comment_id"]); // إزالة اللايك
            $comment['num_like']--;
        }

        // إذا لم يعطِ ديسلايك مسبقًا
        if (!isset($_SESSION["disliked_$comment_id"])) {
            $_SESSION["disliked_$comment_id"] = true; // تسجيل الديسلايك
            $comment['num_dislike']++;
        }
    }

    // تحديث التعليق في قاعدة البيانات
    $update_query = "UPDATE comments SET num_like = ?, num_dislike = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("iii", $comment['num_like'], $comment['num_dislike'], $comment_id);
    $update_stmt->execute();
    header("Location: {$_SERVER['PHP_SELF']}?neighborhood_id=$neighborhood_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <title>حي العارض</title>
    <style>
          * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            direction: rtl;
            background-color: #f7f7f7;
            line-height: 1.8;
        }
        .main-header {
            background: linear-gradient(45deg, #032F30, #0A7075);
            padding: 20px 0;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            color: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .container {
            width: 90%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px; 
            font-weight: bold; 
            color: white; 
            text-decoration: none; 
            margin: 0; 
            padding: 0; 
            transition: color 0.3s ease; 
        }

        .logo:hover {
            color: #6BA3BE; 
        }

        .navbar ul {
            list-style: none;
            display: flex;
            gap: 20px;
        }

        .navbar ul li a {
            color: white;
            text-decoration: none;
            font-size: 16px;
            transition: color 0.3s;
        }

        .navbar ul li a:hover {
            color: #bce0dc;
        }
        .actions .home-btn {
            background: #6BA3BE;
            color: #fff;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 16px;
            transition: transform 0.3s, background 0.3s;
        }

        .actions .home-btn:hover {
            background: #032F30;
            transform: scale(1.1);
        }
        section {
            padding: 80px 20px;
            text-align: center;
            scroll-margin-top: 100px; 
        }

        section:nth-child(odd) {
            background: linear-gradient(to right, #f9f9f9, #ffffff);
        }

        h2 {
            font-size: 28px;
            margin-bottom: 20px;
            color: #032F30;
        }

        .about-section {
            background: #ffffff;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            max-width: 800px;
            margin: 110px auto 40px auto;
        }

        .dashboard-section {
            width: 100%;
            max-width: 1100px;
            margin: 20px auto; 
            background: #fff; 
            border-radius: 15px; 
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2); 
            overflow: hidden; 
            text-align: center; 
            padding: 20px;
        }
        .comments-section {
            background: #ffffff;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border-radius: 15px;
            max-width: 800px;
            margin: 20px auto;
            text-align: center;
            font-family: 'Tajawal', sans-serif;
        }
        .comment-item {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px; 
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: right;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease-in-out;
            position: relative; 
            min-height: 180px;
        }

        .comment-item:hover {
            background: #f1f1f1;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .comment-item img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            flex-shrink: 0;
            order: -1; 
        }

        .comment-item h4 {
            color: #032F30;
            margin-bottom: 10px;
            font-size: 18px;
            font-weight: bold;
        }

        .comment-item p {
            color: #555;
            font-size: 16px;
            line-height: 1.6;
        }

        .comment-actions {
            display: flex;
            justify-content: left;
            gap: 10px;
            position: absolute; 
            bottom: 10px; 
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
        }

        .comment-actions button {
            background: none;
            border: none;
            font-size: 16px;
            color: #555;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease-in-out;
        }

        .comment-actions button:hover {
            color: #032F30;
            transform: scale(1.1);
        }

        .comment-actions .like-btn::after {
            content: "👍";
            margin-left: 5px;
        }

        .comment-actions .dislike-btn::after {
            content: "👎";
            margin-left: 5px;
        }
        .comment-actions button[disabled] {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .toggle-text {
            color: #0A7075; 
            font-size: 16px; 
            font-weight: bold; 
            cursor: pointer; 
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s ease-in-out; 
        }

        .toggle-text:hover {
            color: #032F30; 
        }

        .toggle-text .fa-chevron-up, 
        .toggle-text .fa-chevron-down {
            transition: transform 0.3s ease; 
        }



.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.8); }
.modal-content { margin: 80px auto; display: block; max-width: 80%; max-height: 80%; border-radius: 10px; }
.close { position: absolute; top: 15px; right: 35px; color: white; font-size: 30px; font-weight: bold; cursor: pointer; }
.close:hover { color: #bbb; }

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
    </style>
</head>

<body>
    <!-- الهيدر -->
    <header class="main-header">
        <div class="container">
       <div> <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a></div>
            <nav class="navbar">
                <ul>
                    <li><a href="#about">عن الحي</a></li>
                    <li><a href="#evaluation">تقييم الحي</a></li>
                    <li><a href="#comments">التعليقات</a></li>
                </ul>
            </nav>

            <div class="actions">
            <?php if (isset($_SESSION['gov_user']) && !empty($_SESSION['gov_user'])): ?>
                <a href="../GovermantPage/manageComments.php" class="home-btn">العودة إلى إدارة التعليقات</a>
            <?php endif; ?>
            </div>

        </div>
    </header>
    <section id="about" class="about-section">
        <h2>لمحة عامة عن حي العارض</h2>
        <p>
            حي العارض يُعتبر من أحدث الأحياء في شمال مدينة الرياض. يتميز بمزيج رائع بين الطبيعة والمساحات الحضرية، مما يجعله ملاذًا مميزًا للسكان.
        </p>

        <h3>موقع حي العارض</h3>
        <p>
            يقع حي العارض شمال مدينة الرياض، ويحده طريق الملك سلمان من الجنوب وطريق الأمير محمد بن سعد بن عبدالعزيز من الشرق.
        </p>
        <img src="Alarid.png" alt="موقع حي حطين" style="width: 100%; max-width: 600px; margin-top: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);">
    </section>

    <section id="evaluation" class="dashboard-section">
    <h2>تقييم حي العارض</h2>
    <iframe title="GDSS-NID" width="1050" height="541.25" src="https://app.powerbi.com/reportEmbed?reportId=a6a7301c-cbdc-462b-9f04-31d3bc5d4396&autoAuth=true&ctid=9b0983eb-8f64-4ffe-a499-ddc57353b6a2&filterPaneEnabled=false&navContentPaneEnabled=false" frameborder="0" allowFullScreen="true" refresh="true"></iframe>
</section>

    <section id="comments" class="comments-section">
    <h2>التعليقات</h2>
    <div id="comments-container">
        <div style="margin-top: 20px; text-align: center;">
            <?php if ($resident_id): ?>
                <p>
                    يمكنك <a href="../Evaluation/Criteriapage.php" style="color: #0A7075; font-weight: bold;">الضغط هنا</a> لإضافة تعليقك والمساهمة في تقييم الحي.
                </p>
            <?php else: ?>
                <p>
                    للتمكن من كتابة تعليق، يرجى <a href="../Login/LoginAsResident.php" style="color: #0A7075; font-weight: bold;">تسجيل الدخول</a> باستخدام حسابك الخاص.
                </p>
            <?php endif; ?>
    </div>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="comment-item" style="display: flex; align-items: flex-start; gap: 20px;">
                <!-- عرض التعليق والنصوص -->
                <div style="flex-grow: 1; text-align: right;">
                    <h4><?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?> :</h4>
                    <p><?php echo htmlspecialchars($row['comment_text']); ?></p>
                </div>
                <!-- عرض الصورة إذا كانت موجودة -->
                <?php if (!empty($row['image_path'])): ?>
                    <div style="flex-shrink: 0;">
                        <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="صورة التعليق">
                    </div>
                <?php endif; ?>
                <!-- أزرار اللايك والديسلايك -->
                <div class="comment-actions">
                <button class="like-btn" data-comment-id="<?php echo $row['id']; ?>"><?php echo $row['num_like']; ?> </button>
                <button class="dislike-btn" data-comment-id="<?php echo $row['id']; ?>"><?php echo $row['num_dislike']; ?> </button>

                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <div id="load-more" data-limit="3" class="toggle-text">
    <i id="icon" class="fas fa-chevron-down"></i> عرض المزيد</div>

    <!-- نافذة الصورة المنبثقة -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeImageModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>
</section>
  <!-- التذييل -->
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
   document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".like-btn, .dislike-btn").forEach(button => {
        button.addEventListener("click", function () {
            const commentId = this.getAttribute("data-comment-id");
            const action = this.classList.contains("like-btn") ? "like" : "dislike";

            fetch(window.location.href, {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: `comment_id=${commentId}&action=${action}`
            })
            .then(response => response.text())
            .then(data => {
                location.reload(); // تحديث الصفحة لعرض العدد الجديد
            })
            .catch(error => console.error("Error:", error));
        });
    });
    
    const loadMore = document.getElementById("load-more");
    const commentsContainer = document.getElementById("comments-container");
    let limit = parseInt(loadMore.getAttribute("data-limit"));
    let expanded = false;

    loadMore.addEventListener("click", function () {
        if (!expanded) {
            // جلب التعليقات الإضافية
            limit += 3;
            fetch(`?limit=${limit}&ajax=1`)
                .then(response => response.json())
                .then(data => {
                    commentsContainer.innerHTML = ""; 
                    data.forEach(comment => {
                        const commentDiv = document.createElement("div");
                        commentDiv.className = "comment-item";
                        commentDiv.style = "display: flex; align-items: flex-start; gap: 20px;";
                        commentDiv.innerHTML = `
                            <div style="flex-grow: 1; text-align: right;">
                                <h4>${comment.first_name} ${comment.last_name} :</h4>
                                <p>${comment.comment_text}</p>
                            </div>
                            ${comment.image_path ? `<div style="flex-shrink: 0;">
                                <img src="${comment.image_path}" alt="صورة التعليق">
                            </div>` : ""}
                            <div class="comment-actions">
                                <button class="like-btn">${comment.num_like}</button>
                                <button class="dislike-btn">${comment.num_dislike}</button>
                            </div>
                        `;
                        commentsContainer.appendChild(commentDiv);
                    });
                });
            loadMore.innerHTML = '<i id="icon" class="fas fa-chevron-up"></i> إخفاء التعليقات الإضافية';
        } else {
            // إعادة إخفاء التعليقات الإضافية
            limit = 3;
            fetch(`?limit=${limit}&ajax=1`)
                .then(response => response.json())
                .then(data => {
                    commentsContainer.innerHTML = ""; 
                    data.forEach(comment => {
                        const commentDiv = document.createElement("div");
                        commentDiv.className = "comment-item";
                        commentDiv.style = "display: flex; align-items: flex-start; gap: 20px;";
                        commentDiv.innerHTML = `
                            <div style="flex-grow: 1; text-align: right;">
                                <h4>${comment.first_name} ${comment.last_name} :</h4>
                                <p>${comment.comment_text}</p>
                            </div>
                            ${comment.image_path ? `<div style="flex-shrink: 0;">
                                <img src="${comment.image_path}" alt="صورة التعليق">
                            </div>` : ""}
                            <div class="comment-actions">
                                <button class="like-btn">${comment.num_like}</button>
                                <button class="dislike-btn">${comment.num_dislike}</button>
                            </div>
                        `;
                        commentsContainer.appendChild(commentDiv);
                    });
                });
            loadMore.innerHTML = '<i id="icon" class="fas fa-chevron-down"></i> عرض المزيد';
        }

        expanded = !expanded;
    });
});
    function openImageModal(imagePath) {
        var modal = document.getElementById("imageModal");
        var modalImage = document.getElementById("modalImage");
        modal.style.display = "block";
        modalImage.src = imagePath;
    }

    function closeImageModal() {
        var modal = document.getElementById("imageModal");
        modal.style.display = "none";
    }
</script>
</body>
</html>

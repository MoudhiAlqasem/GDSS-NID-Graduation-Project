<?php 
session_start();
include '../DB_connect.php'; 
$resident_id = $_SESSION['resident_id']; 
if (!isset($_SESSION['first_name'])) {
    $query = "SELECT first_name FROM Residents WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $resident_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['first_name'] = $row['first_name'];
    } else {
        $_SESSION['first_name'] = "مستخدم";
    }
    $stmt->close();
}
$userFirstName = $_SESSION['first_name']; 
$query = "SELECT neighborhood_id FROM nationaladdresses WHERE national_address = (
            SELECT national_address FROM Residents WHERE id = '$resident_id'
          )";
$result = $conn->query($query);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $neighborhood_id = $row['neighborhood_id']; 
} 
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submitComment'])) {
    $comment_text = $conn->real_escape_string($_POST['comment_text']); 
    if (empty($comment_text)) {
        $_SESSION['notification_message'] = "يجب كتابة تعليق قبل الإرسال.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    $image_path_in_db = null; 
    if (isset($_FILES['comment_image']) && $_FILES['comment_image']['error'] == UPLOAD_ERR_OK) {
        $image_name = uniqid("comment_", true) . "." . pathinfo($_FILES['comment_image']['name'], PATHINFO_EXTENSION);
        $upload_directory = "../Comment_image/";
        $image_path_in_db = $upload_directory . $image_name;
        if (!move_uploaded_file($_FILES['comment_image']['tmp_name'], $image_path_in_db)) {
            $_SESSION['notification_message'] = "حدث خطأ أثناء رفع الصورة.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
    // ** تحليل التعليق باستخدام خدمة Flask (camel_service.py) **
    $sentiment = null;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "http://127.0.0.1:5000/classify");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['comment' => $comment_text]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);
    if ($response !== false) {
        $result = json_decode($response, true);
        if (isset($result['sentiment'])) {
            $sentiment = ($result['sentiment'] === "Positive") ? 1 : (($result['sentiment'] === "Neutral") ? 0 : -1);
        }
    }
    $sql = "INSERT INTO comments (resident_id, neighborhood_id, comment_text, image_path, sentiment) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissi", $resident_id, $neighborhood_id, $comment_text, $image_path_in_db, $sentiment);
    if ($stmt->execute()) {
        $_SESSION['notification_message'] = "تم إرسال تعليقك بنجاح!";
    } else {
        $_SESSION['notification_message'] = "حدث خطأ أثناء إرسال التعليق: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submitEvaluation'])) {
    if (!isset($_POST['ratings']) || empty($_POST['ratings'])) {
        echo "<script>alert('لم يتم إرسال أي تقييمات. يرجى المحاولة مرة أخرى.');</script>";
        exit();
    }
    $ratings = $_POST['ratings']; 

    foreach ($ratings as $question_id => $rating_value) {
        $question_id = intval($question_id);
        $rating_value = intval($rating_value);
        $insertQuery = "INSERT INTO ratings (QuestionID, RatingValue, resident_id, neighborhood_id) 
                        VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("iiii", $question_id, $rating_value, $resident_id, $neighborhood_id);
        if (!$insertStmt->execute()) {
            echo "<script>alert('حدث خطأ أثناء إدخال التقييم.');</script>";
        }
    }
    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        showThankYouModal();
    });
    </script>";
}
$notification_message = isset($_SESSION['notification_message']) ? $_SESSION['notification_message'] : null;
unset($_SESSION['notification_message']); 
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <title>تقييم الحي</title>
    <link rel="stylesheet" href="CriteriaPage.css">
</head>
<body>
    <header class="header">
    <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a></header>
    <div class="evaluation-container">
        <h2>تقييم الحي</h2>
        <p>يرجى تقييم العناصر التالية أو مشاركة تعليقك حول الحي:</p>

        <div class="evaluation-grid">
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('نظافة الحي')">
                <img src="../image/neighborhoodCleanliness.png" alt="النظافة">
                <p>نظافة الحي</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('توفر المرافق العامة والخدمات')">
                <img src="../image/publicFacilities.png" alt="المرافق العامة">
                <p>توفر المرافق العامة والخدمات</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('جودة الطرق')">
                <img src="../image/roads.png" alt="الطرق">
                <p>جودة الطرق</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('الكهرباء والماء')">
                <img src="../image/electricity_water.png" alt="الكهرباء والماء">
                <p>الكهرباء والماء</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('الخدمات التعليمية')">
                <img src="../image/education.png" alt="الخدمات التعليمية">
                <p>الخدمات التعليمية</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('الخدمات الطبية')">
                <img src="../image/medical.png" alt="الخدمات الطبية">
                <p>الخدمات الطبية</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('المساجد')">
                <img src="../image/mosques.png" alt="المساجد">
                <p>المساجد</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('توفر الإنترنت')">
                <img src="../image/internet.png" alt="توفر الإنترنت">
                <p>توفر الإنترنت</p>
            </a>
            <a href="#" class="evaluation-item" onclick="openEvaluationModal('المرافق التجارية')">
                <img src="../image/commercial_facilities.png" alt="المرافق التجارية">
                <p>المرافق التجارية</p>
            </a>
        </div>
        <button class="comment-button" onclick="openCommentModal()">كتابة تعليق</button>
    </div>
    <div id="evaluationModal" class="modal">
    <div class="modal-content">
        <h3 id="evaluationTitle">تقييم المعيار</h3>
        <form method="post" id="evaluationForm">
            <div id="evaluationQuestions"></div>

            <button class="action-button" type="submit" name="submitEvaluation">إرسال التقييم</button>
            <button type="button" class="close-button" onclick="closeEvaluationModal()">إغلاق</button>
        </form>
    </div>
</div><div id="thankYouModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-smile-beam modal-icon-smile"></i>
            </div>
            <h3>شكراً <span class="highlight-text"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span> لتقييمك!</h3>
            <p>نقدّر وقتك ومساهمتك في تحسين الحي. معاً نبني مجتمعاً أفضل.</p>
            <div class="modal-buttons">
                <button class="action-button" onclick="window.location.href='CriteriaPage.php'">تقييم معيار اخر</button>
                <button class="close-button" onclick="window.location.href='../Homepage/HomePage.php'">الرجوع إلى الصفحة الرئيسية</button>
            </div>
        </div>
    </div>
<div id="commentModal" class="modal">
    <div class="modal-content" style="max-width: 600px; width: 90%; padding: 30px; border-radius: 15px;">
        <h3>شارك برأيك حول الحي</h3>
        <form method="post" enctype="multipart/form-data"> 
            <input type="hidden" name="neighborhood_id" value="1"> 
            <textarea id="commentTextarea" name="comment_text" placeholder="اكتب تعليقك هنا..." required ></textarea>         
        <div style="text-align: right; margin-top: 20px;">
            <p style="font-size: 14px; color: #032F30; margin-bottom: 5px;">إضافة صورة (اختياري):</p>
            <label for="commentImage" class="custom-file-upload"><i class="fa fa-cloud-upload-alt"></i> اختر الصورة </label>
            <input type="file" name="comment_image" id="commentImage" accept="image/*" style="display: none;">
          </div>
          <!-- عرض معاينة الصورة -->
          <img id="imagePreview" style="display: none; width: 120px; height: 120px; margin-top: 10px; object-fit: cover; border-radius: 10px; border: 1px solid #ddd;">
          <div>
              <button class="action-button" type="submit" name="submitComment" >إرسال</button>
              <button type="button" class="close-button" onclick="closeCommentModal()" >إغلاق</button>
          </div>
        </form>
    </div>
</div>
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <h3 id="notificationMessage"></h3>
            <button class="action-button" onclick="closeNotificationModal()">إغلاق</button>
        </div>
    </div>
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
const questions = {
    "نظافة الحي": [
        { id: 1, text: "ما مدى رضاك عن نظافة الشوارع الفرعية والمناطق السكنية في الحي؟" },
        { id: 2, text: "ما مدى رضاك عن وجود حاويات النفايات في الأماكن المناسبة؟" },
        { id: 3, text: "ما مدى رضاك عن نظافة الحدائق العامة والمناطق الترفيهية في الحي؟" }
    ],
    "توفر المرافق العامة والخدمات": [
        { id: 4, text: "ما مدى رضاك عن عدد المرافق العامة المتوفرة في الحي؟" },
        { id: 5, text: "ما مدى رضاك عن جودة الحدائق والمناطق الترفيهية في الحي؟" },
        { id: 6, text: "ما مدى رضاك عن توفر ممرات مشاة ودراجات هوائية في الحي؟" }
    ],
    "جودة الطرق": [
        { id: 7, text: "ما مدى رضاك عن صيانة الطرق والأرصفة في الحي؟" },
        { id: 8, text: "ما مدى رضاك عن مستوى إنارة الشوارع في الحي؟" }
    ],
    "الكهرباء والماء": [
        { id: 9, text: "ما مدى رضاك عن استقرار التيار الكهربائي في الحي؟" },
        { id: 10, text: "ما مدى رضاك عن توفر المياه دون انقطاع في الحي؟" },
        { id: 11, text: "ما مدى رضاك عن جودة المياه المقدمة في الحي؟" }
    ],
    "الخدمات التعليمية": [
        { id: 12, text: "ما مدى رضاك عن عدد المدارس المتوفرة في الحي؟" },
        { id: 13, text: "ما مدى رضاك عن توزيع الطلاب في الفصول الدراسية؟" },
        { id: 14, text: "ما مدى رضاك عن تنوع المدارس الحكومية والخاصة في الحي؟" }
    ],
    "الخدمات الطبية": [
        { id: 15, text: "ما مدى رضاك عن توفر عدد كافٍ من المراكز الصحية في الحي؟" },
        { id: 16, text: "ما مدى رضاك عن سرعة الحصول على مواعيد طبية؟" },
        { id: 17, text: "ما مدى رضاك عن توفر الكوادر الطبية في المراكز الصحية بالحي؟" }
    ],
    "المساجد": [
        { id: 18, text: "ما مدى رضاك عن عدد المساجد المتوفرة في الحي؟" },
        { id: 19, text: "ما مدى رضاك عن صيانة مرافق المساجد مثل التكييف ودورات المياه؟" },
        { id: 20, text: "ما مدى رضاك عن سعة الجوامع لاستيعاب أعداد المصلين؟" }
    ],
    "توفر الإنترنت": [
        { id: 21, text: "ما مدى رضاك عن تغطية الإنترنت في الحي؟" },
        { id: 22, text: "ما مدى رضاك عن سرعة الإنترنت خلال أوقات الذروة؟" },
        { id: 23, text: "ما مدى رضاك عن توفر خيارات متعددة لخدمات الإنترنت في الحي؟" }
    ],
    "المرافق التجارية": [
        { id: 24, text: "ما مدى رضاك عن توفر البقالات ومحلات التموينات بالقرب من منزلك؟" },
        { id: 25, text: "ما مدى رضاك عن توفر الصيدليات في الحي؟"}
    ]
};
function openEvaluationModal(criteria) {
    const modal = document.getElementById("evaluationModal");
    const title = document.getElementById("evaluationTitle");
    const questionsContainer = document.getElementById("evaluationQuestions");
    title.textContent = `تقييم ${criteria}`;
    questionsContainer.innerHTML = "";
    const selectedQuestions = questions[criteria]; 
    selectedQuestions.forEach((question) => {
        const questionDiv = document.createElement("div");
        questionDiv.className = "question";
        const label = document.createElement("label");
        label.textContent = question.text;
        const starContainer = document.createElement("div");
        starContainer.className = "star-rating";
        starContainer.dataset.questionId = question.id;
        for (let i = 1; i <= 5; i++) {
            const star = document.createElement("span");
            star.className = "star";
            star.dataset.value = i;
            star.textContent = "★";
            star.addEventListener("click", () => handleStarClick(starContainer, i));
            starContainer.appendChild(star);
        }
        questionDiv.appendChild(label);
        questionDiv.appendChild(starContainer);
        questionsContainer.appendChild(questionDiv);
    });
    modal.style.display = "flex";
}
function handleStarClick(starContainer, value) {
    const stars = starContainer.querySelectorAll(".star");
    const questionId = starContainer.dataset.questionId;

    stars.forEach((star, index) => {
        star.classList.toggle("highlighted", index < value);
    });

    let input = starContainer.querySelector("input[type='hidden']");
    if (!input) {
        input = document.createElement("input");
        input.type = "hidden";
        input.name = `ratings[${questionId}]`;
        starContainer.appendChild(input);
    }
    input.value = value; 
}
document.getElementById("evaluationForm").addEventListener("submit", function (event) {
    const starContainers = document.querySelectorAll(".star-rating");
    let atLeastOneRated = false;
    starContainers.forEach((container) => {
        const input = container.querySelector("input[type='hidden']");
        if (input && input.value !== "") {
            atLeastOneRated = true;
        }
    });
    if (!atLeastOneRated) {
        event.preventDefault();
        showNotification("يرجى تقييم سؤال واحد على الأقل قبل الإرسال!");
    }
});
function closeEvaluationModal() {
    document.getElementById("evaluationModal").style.display = "none";
}
function showThankYouModal() {
    const modal = document.getElementById("thankYouModal");
    modal.style.display = "flex";
}
document.addEventListener("DOMContentLoaded", function() {
    const userName = "<?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?>"; 
    if (userName) {
        document.getElementById("userName").textContent = userName;
    }
});
function closeThankYouModal() {
    const modal = document.getElementById("thankYouModal");
    modal.style.display = "none";
}
 function openCommentModal() {
            document.getElementById("commentModal").style.display = "flex";
        }
        document.getElementById("commentImage").addEventListener("change", function (event) {
    const preview = document.getElementById("imagePreview");
    const file = event.target.files[0];
    if (file) {
        preview.src = URL.createObjectURL(file); 
        preview.style.display = "block"; 
    } else {
        preview.style.display = "none"; 
    }
});
        function closeCommentModal() {
            document.getElementById("commentModal").style.display = "none";
        }
        function showNotification(message) {
            document.getElementById("notificationMessage").textContent = message;
            document.getElementById("notificationModal").style.display = "flex";
        }
        function closeNotificationModal() {
            document.getElementById("notificationModal").style.display = "none";
        }
        <?php if (isset($notification_message)): ?>
        showNotification("<?php echo $notification_message; ?>");
        <?php endif; ?>
    </script>
</body>
</html>

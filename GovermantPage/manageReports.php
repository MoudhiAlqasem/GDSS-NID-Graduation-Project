<?php
session_start();
include '../DB_connect.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['rewriteReport'])) {
    $issueID = intval($_POST['issueID']);
    $issueText = $conn->real_escape_string($_POST['issueText']);
    $solutionText = $conn->real_escape_string($_POST['solutionText']);
    $implementingEntity = $conn->real_escape_string($_POST['executingEntity']);

    if ($issueID > 0) {
        $updateQuery = "
            UPDATE issue 
            SET status = 1, last_reported_at = NOW(), issueText = '$issueText', SolutionText = '$solutionText', ImplementingEntity = '$implementingEntity'
            WHERE id = $issueID AND status = 2
        ";

        if ($conn->query($updateQuery) === TRUE) {
            echo "<script>alert('✅ تم تحديث المشكلة المحذوفة وإعادتها إلى التقرير بنجاح!');</script>";
        } else {
            echo "<script>alert('❌ حدث خطأ أثناء تحديث المشكلة: {$conn->error}');</script>";
        }
    } else {
        echo "<script>alert('⚠️ خطأ: لم يتم تحديد المشكلة بشكل صحيح.');</script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['saveReport'])) {
    $issueText = $conn->real_escape_string($_POST['issueText']);
    $solutionText = $conn->real_escape_string($_POST['solutionText']);
    $implementingEntity = $conn->real_escape_string($_POST['executingEntity']);
    $questionID = intval($_POST['questionID']); 

    // الأحياء المتضررة - فصلها إلى مصفوفة
    if (isset($_POST['neighborhoodIDs']) && !empty($_POST['neighborhoodIDs'])) {
        $neighborhoodIDs = explode(',', $_POST['neighborhoodIDs']); 
    } else {
        echo "<script>alert('خطأ: لا توجد أحياء محددة.');</script>";
        exit; 
    }

    foreach ($neighborhoodIDs as $neighborhood_id) {
        $neighborhood_id = intval($neighborhood_id);

        // التحقق من وجود الحي في جدول neighborhood
        $checkQuery = "SELECT COUNT(*) FROM neighborhood WHERE ID = $neighborhood_id";
        $result = $conn->query($checkQuery);
        if ($result->fetch_row()[0] == 0) {
            echo "<script>alert('الحي $neighborhood_id غير موجود في قاعدة البيانات');</script>";
            continue; 
        }

        // التحقق مما إذا كان هناك تقرير لهذا السؤال وهذا الحي
        $checkIssueQuery = "
            SELECT id, status 
            FROM issue 
            WHERE QuestionID = $questionID AND neighborhoodID = $neighborhood_id
        ";
        $checkIssueResult = $conn->query($checkIssueQuery);

        if ($checkIssueResult->num_rows > 0) {
            $issueRow = $checkIssueResult->fetch_assoc();

            // إذا كان التقرير موجودًا لكنه غير مكتمل، نقوم بتحديثه
            if ($issueRow['status'] != 1) {
                $updateQuery = "
                    UPDATE issue 
                    SET status = 1, last_reported_at = NOW(), issueText = '$issueText', SolutionText = '$solutionText', ImplementingEntity = '$implementingEntity'
                    WHERE id = {$issueRow['id']}
                ";
                if ($conn->query($updateQuery) !== TRUE) {
                    echo "<script>alert('حدث خطأ أثناء تحديث التقرير للحي $neighborhood_id: {$conn->error}');</script>";
                } else {
                    echo "<script>alert('تم تحديث التقرير للحي $neighborhood_id.');</script>";
                }
            } else {
                echo "<script>alert('تمت صياغة التقرير مسبقًا للحي $neighborhood_id.');</script>";
            }
        } else {
            // إدخال تقرير جديد لهذا الحي
            $insertQuery = "
                INSERT INTO issue 
                (issueText, SolutionText, ImplementingEntity, QuestionID, neighborhoodID, status, last_reported_at)
                VALUES ('$issueText', '$solutionText', '$implementingEntity', $questionID, $neighborhood_id, 1, NOW())
            ";
            if ($conn->query($insertQuery) !== TRUE) {
                echo "<script>alert('حدث خطأ أثناء إدخال التقرير للحي $neighborhood_id: {$conn->error}');</script>";
            } else {
                echo "<script>alert('تمت إضافة التقرير بنجاح للحي $neighborhood_id.');</script>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التقارير</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;600;700&display=swap">
    <style>
          * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ffffff, #eaf4f4);
            color: #333;
            text-align: center;
            direction: rtl;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(45deg, #0C969C, #032F30);
            color: white;
            padding: 15px 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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
        .main {
            flex: 1;
            padding: 40px 20px;
        }

        .main .title {
            font-size: 28px;
            color: #032F30;
            margin-bottom: 10px;
        }

        .main .description {
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
        }
        .reports-table {
            width: 80%;
            margin: 20px auto; 
            border-collapse: collapse;
            background: #fff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
            direction: rtl; 
            text-align: right; 
        }
       
        .reports-table thead {
            background: #032F30;
            color: white;
            font-weight: bold;
        }

        .reports-table th,
        .reports-table td {
            padding: 15px;
            text-align: right; 
            border-bottom: 1px solid #ddd;
        }

        .reports-table tr:last-child td {
            border-bottom: none;
        }

        .reports-table tbody tr:hover {
            background: #f9f9f9;
        }

        .action-button {
            padding: 10px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            background-color: #0C969C;
            color: white;
        }

        .action-button:hover {
            background-color: #032F30;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #fff;
            padding: 20px 30px;
            border-radius: 10px;
            width: 500px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .modal-content h3 {
            font-size: 20px;
            color: #032F30;
            margin-bottom: 20px;
        }

        .modal-content textarea {
            width: 100%;
            height: 100px;
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .save-button {
            background: #0C969C;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
        }

        .dropdown {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .close-button {
            float: right;
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #333;
        }

        .hidden {
            display: none;
        }
        .back-button {
    background: #6BA3BE;
    color: white;
    padding: 10px 20px;
    border-radius: 30px;
    text-decoration: none;
    font-size: 16px;
    transition: transform 0.3s, background 0.3s;
    display: inline-block;
    margin-top: 20px;
}

.back-button:hover {
    background: #0A7075;
    transform: scale(1.1);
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
.circle-container {
    position: fixed;
    top: 20%; 
    left: 10px; 
    z-index: 1000;
    display: flex;
    flex-direction: column;
    gap: 10px; 
}
.circle-button {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    width: 80px;
    height: 80px;
    font-size: 12px;
    margin-bottom: 15px;
    border: none;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(3, 47, 48, 0.8), rgba(12, 150, 156, 0.8));
    color: white;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s, box-shadow 0.3s, background-color 0.3s;
    text-align: center;
}

.circle-button i {
    font-size: 24px; 
    margin-bottom: 5px;
}

.circle-button span {
    font-size: 14px;
}

.circle-button:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3);
    background: linear-gradient(135deg, rgba(3, 47, 48, 0.9), rgba(12, 150, 156, 0.9));
}

    </style>
</head>
<body>
    <header class="header">
        <a href="../GovermantPage/HomePageG.php" class="logo">GDSS-NID</a>
    </header>
    <main class="main">
    <h1 class="title">إدارة تقارير الجهات الداخلية</h1>
    <p class="description">هنا يمكنك مراجعة الأسئلة التي حصلت على تقييم سلبي وصياغة المشكلات والحلول المناسبة واسنادها للجهات المعنية</p>

    <div class="content-container">
    
        <div class="circle-container">
                <button class="circle-button" onclick="window.location.href='../GovermantPage/manageComments.php'">
                    <i class="fas fa-comments"></i>
                    <span>إدارة التعليقات</span>
                </button>

            <button class="circle-button " onclick="window.location.href='../GovermantPage/Report.php?type=ministry'">
                <i class="fas fa-building"></i>
                <span>إدارة تقارير الوزارة</span>
            </button>
            <button class="circle-button" onclick="window.location.href='../GovermantPage/manageReports.php'">
                <i class="fas fa-file-alt"></i>
                <span>إدارة التقارير الداخلية</span>
            </button>
            <button class="circle-button" onclick="window.location.href='../GovermantPage/Report.php?type=external'">
                <i class="fas fa-globe"></i>
                <span>إدارة التقارير الخارجية</span>
            </button>
        </div>
        <div class="table-container">
            <table class="reports-table">
                <thead>
                    <tr>
                        <th>الأحياء المتضررة</th>
                        <th>المعيار</th>
                         <th>السؤال / المشكلة</th>
                        <th>عدد التقييمات السلبية</th>
                        <th>الحالة</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>


        <?php
$query = "
SELECT 
    fd.question_id,
    fd.question_text,
    ec.category AS criterion,
    GROUP_CONCAT(DISTINCT n.name SEPARATOR ', ') AS affected_neighborhoods,
    GROUP_CONCAT(DISTINCT n.ID SEPARATOR ',') AS affected_neighborhoodIDs,
    SUM(fd.negative_count) AS total_negative_ratings,
    COALESCE(issue.status, 0) AS status,
    issue.last_reported_at
FROM (
    SELECT 
        r.neighborhood_id,
        q.id AS question_id,
        q.question_text,
        q.criterion_id,
        COUNT(r.id) AS negative_count,
        MAX(r.created_at) AS last_rating_date
    FROM 
        ratings r
    JOIN 
        question q ON r.QuestionID = q.id
    WHERE 
        r.RatingValue < 3
    GROUP BY 
        r.neighborhood_id, q.id
    HAVING 
        COUNT(r.id) > 5
) AS fd
LEFT JOIN 
    issue ON issue.QuestionID = fd.question_id AND issue.neighborhoodID = fd.neighborhood_id
JOIN 
    neighborhood n ON fd.neighborhood_id = n.ID
JOIN 
    evaluationcriterion ec ON fd.criterion_id = ec.id
WHERE 
    ec.entity_type = 'جهة داخلية'
GROUP BY 
    fd.question_id, fd.neighborhood_id;

";

$result = $conn->query($query);
if ($result->num_rows > 0) {
    $questions = [];

    while ($row = $result->fetch_assoc()) {
        $question_id = $row['question_id'];
        $question_text = $row['question_text'];
        $criterion = isset($row['criterion']) ? $row['criterion'] : 'غير محدد'; 
        $neighborhoods = $row['affected_neighborhoods'];
        $neighborhoodIDs = isset($row['affected_neighborhoodIDs']) ? $row['affected_neighborhoodIDs'] : '';
        $negative_count = $row['total_negative_ratings'];
        $status = $row['status'];
        $last_reported_at = isset($row['last_reported_at']) ? $row['last_reported_at'] : 'غير متوفر';

        if (!isset($questions[$question_id])) {
            $questions[$question_id] = [
                'question_text' => $question_text,
                'criterion' => $criterion,
                'neighborhoods' => $neighborhoods,
                'neighborhoodIDs' => $neighborhoodIDs,
                'negative_count' => $negative_count,
                'status' => $status,
                'last_reported_at' => $last_reported_at,
            ];
        } else {
            // دمج الأحياء المتضررة إذا تكررت الأسئلة
            $questions[$question_id]['neighborhoods'] .= ', ' . $neighborhoods;
            $questions[$question_id]['neighborhoodIDs'] .= ',' . $neighborhoodIDs;
            $questions[$question_id]['negative_count'] += $negative_count;
        }
    }

    foreach ($questions as $question_id => $question) {
        // عرض فقط الحالات التي تحتاج إلى الصياغة (status = 0) أو التي تمت صياغتها (status = 1)
        if ($question['status'] == 0 || $question['status'] == 1) {
            $status_text = "";
            if ($question['status'] == 0) {
                $status_text = "لم تتم صياغة التقرير";
            } elseif ($question['status'] == 1) {
                $formatted_date = date("d-m-Y", strtotime($question['last_reported_at']));
                $status_text = "<span style='color: green;'>تمت صياغة التقرير</span><br><span style='display: block; margin-top: 5px;color: green;'>$formatted_date</span>";
            }

            echo "
            <tr>
                <td>{$question['neighborhoods']}</td>
                <td>{$question['criterion']}</td>
                <td>{$question['question_text']}</td>
                <td>{$question['negative_count']}</td>
                <td>{$status_text}</td>
                <td>";
            
            if ($question['status'] == 0) {
                echo "<button class='action-button' onclick=\"openModal(this, '{$question['neighborhoods']}', '{$question['question_text']}', '{$question['negative_count']}', '{$question['neighborhoodIDs']}', '{$question_id}')\">صياغة تقرير</button>";
            }
            
            echo "</td></tr>";
        }
    }
} else {
    echo "<tr><td colspan='6'>لا توجد تقييمات سلبية لعرضها.</td></tr>";
}
$deletedQuery = "
SELECT 
    issue.ID AS id,
    issue.QuestionID,
    neighborhood.name AS neighborhood,
    evaluationcriterion.category AS criterion,
    issue.issueText AS issue,
    issue.SolutionText AS solution,
    issue.ImplementingEntity AS implementing_entity,
    (
        SELECT COUNT(*)
        FROM ratings
        WHERE ratings.QuestionID = issue.QuestionID
        AND ratings.neighborhood_id = issue.neighborhoodID
        AND ratings.RatingValue < 3
    ) AS negative_count
FROM issue
LEFT JOIN neighborhood ON neighborhood.id = issue.neighborhoodID
LEFT JOIN question ON question.id = issue.QuestionID
LEFT JOIN evaluationcriterion ON question.criterion_id = evaluationcriterion.id 
WHERE issue.status = 2
";    

$deletedResult = $conn->query($deletedQuery);
if ($deletedResult->num_rows > 0) {
    echo "
    <thead>
        <tr>
            <th colspan='6' style='background: #b30000; color: white; text-align: center; font-size: 16px;'>المشاكل المحذوفة</th>
        </tr>
    </thead>
    ";

    while ($row = $deletedResult->fetch_assoc()) {
        echo "
        <tr style='background: #ffebeb;'>
            <td>{$row['neighborhood']}</td>
            <td>{$row['criterion']}</td>
            <td>{$row['issue']}</td>
            <td>{$row['negative_count']}</td>
            <td style='color: red;'>تم حذف المشكلة من التقرير</td>
            <td>
                <button class='action-button' onclick=\"openModalForRewrite(
                    '{$row['id']}', 
                    '{$row['QuestionID']}', 
                    '{$row['neighborhood']}', 
                    '{$row['criterion']}', 
                    '{$row['issue']}',
                    '{$row['solution']}',
                    '{$row['implementing_entity']}'
                )\">إعادة الصياغة</button>
            </td>
        </tr>";
    }
}
?>

</tbody>
        </table>
        <a href="Report.php?type=internal" class="back-button" style="margin-top: 20px;"> استعراض النتائج </a>
    </main>
    <div class="modal" id="reportModal">
        <div class="modal-content">
            <button onclick="closeModal()" class="close-button">&times;</button>
            <h3>صياغة تقرير</h3>
            <div>
                <p><strong>الأحياء:</strong> <span id="neighborhoodText">...</span></p>
                <p><strong>السؤال:</strong> <span id="questionText">...</span></p>
                <p><strong>عدد التقييمات السلبية:</strong> <span id="negativeCountText">...</span></p>
                </div>
            <form method="POST" action="">
                <textarea id="problemInput" name="issueText" placeholder="اكتب المشكلة هنا..." required></textarea>
                <textarea id="solutionInput" name="solutionText" placeholder="اكتب الحل المقترح هنا..." required></textarea>
                <select id="executingEntity" name="executingEntity" class="dropdown" required>
                <option value="" disabled selected>اختر الجهة المنفذة...</option>
                <option value="الاصحاح البيئي">الاصحاح البيئي</option>
                <option value="إدارة المشروعات الخدمية"> إدارة المشروعات الخدمية</option>
                <option value="إدارة التشغيل والصيانة">إدارة التشغيل والصيانة</option>
                <option value="البلديات">البلديات</option> 
                </select>
                <input type="hidden" id="questionID" name="questionID" value="">
                <input type="hidden" id="neighborhoodIDs" name="neighborhoodIDs" value="">
                <button type="submit" class="save-button" name="saveReport">حفظ</button>
            </form>
        </div>
    </div>
    <div class="modal" id="rewriteModal">
    <div class="modal-content">
        <button onclick="closeRewriteModal()" class="close-button">&times;</button>
        <h3>إعادة صياغة المشكلة</h3>
        <div>
            <p><strong>الحي:</strong> <span id="rewriteNeighborhoodText">...</span></p>
            <p><strong>المعيار:</strong> <span id="rewriteCriterionText">...</span></p>
        </div>
        <form method="POST" action="">
            <textarea id="rewriteProblemInput" name="issueText" placeholder="اكتب المشكلة الجديدة هنا..." required></textarea>
            <textarea id="rewriteSolutionInput" name="solutionText" placeholder="اكتب الحل الجديد هنا..." required></textarea>
            <select id="rewriteExecutingEntity" name="executingEntity" class="dropdown" required>
                <option value="" disabled selected>اختر الجهة المنفذة...</option>
                <option value="الاصحاح البيئي">الاصحاح البيئي</option>
                <option value="إدارة المشروعات الخدمية">إدارة المشروعات الخدمية</option>
                <option value="إدارة التشغيل والصيانة">إدارة التشغيل والصيانة</option>
                <option value="البلديات">البلديات</option> 
            </select>
            <input type="hidden" id="rewriteIssueID" name="issueID" value="">
            <button type="submit" class="save-button" name="rewriteReport">حفظ</button>
        </form>

    </div>
</div>

     <footer class="footer">
        <div class="footer-logo">GDSS-NID</div>
        <p>© 2024 جميع الحقوق محفوظة - GDSS-NID</p>
        <div class="footer-links">
            <ul>
                <li><a href="../additionalPage/privacy.html">سياسة الخصوصية</a></li>
                <li><a href="../additionalPage/Terms.html">شروط الاستخدام</a></li>
            </ul>
        </div>
    </footer>

    <script>
    function openModal(button, neighborhoods, question, negativeCount, neighborhoodIDs, questionID) {
    console.log("Question ID: ", questionID); 
    document.getElementById("neighborhoodText").textContent = neighborhoods;
    document.getElementById("questionText").textContent = question;
    document.getElementById("negativeCountText").textContent = negativeCount;
    document.getElementById("neighborhoodIDs").value = neighborhoodIDs;
    document.getElementById("questionID").value = questionID;
    document.getElementById("reportModal").style.display = "flex";
}
        function closeModal() {
            document.getElementById("reportModal").style.display = "none";
        }
        function openModalForRewrite(issueID, questionID, neighborhood, criterion, oldIssue, oldSolution, implementingEntity) {
    document.getElementById("rewriteNeighborhoodText").textContent = neighborhood;
    document.getElementById("rewriteCriterionText").textContent = criterion;
    document.getElementById("rewriteProblemInput").value = oldIssue;
    document.getElementById("rewriteSolutionInput").value = oldSolution;
    document.getElementById("rewriteExecutingEntity").value = implementingEntity;
    document.getElementById("rewriteIssueID").value = issueID;
    document.getElementById("rewriteModal").style.display = "flex";
}
    function closeRewriteModal() {
        document.getElementById("rewriteModal").style.display = "none";
    }
    </script>
</body>
</html>

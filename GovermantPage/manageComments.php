<?php
session_start();
include '../DB_connect.php'; 
$camel_service_url = "http://127.0.0.1:5000/classify";

// استعلام لجلب التعليقات القديمة التي لم يتم تحليلها
$sql_fetch_old_comments = "SELECT id, comment_text FROM comments WHERE sentiment = 0";

$result_old_comments = $conn->query($sql_fetch_old_comments);

if ($result_old_comments->num_rows > 0) {
    while ($row = $result_old_comments->fetch_assoc()) {
        $comment_id = $row['id'];
        $comment_text = $row['comment_text'];

        // تحليل التعليق باستخدام خدمة Camel
        $data = json_encode(['comment' => $comment_text]);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $camel_service_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

        $response = curl_exec($ch);
        curl_close($ch);

        if ($response !== false) {
            $result = json_decode($response, true);
            if (isset($result['sentiment'])) {
                // تحويل التصنيف النصي إلى رقمي
                $sentiment = ($result['sentiment'] === "Positive") ? 1 : (($result['sentiment'] === "Neutral") ? 0 : -1);

                // تحديث قاعدة البيانات بالحقل الجديد
                $sql_update_sentiment = "UPDATE comments SET sentiment = ? WHERE id = ?";
                $stmt_update = $conn->prepare($sql_update_sentiment);
                $stmt_update->bind_param("ii", $sentiment, $comment_id);
                $stmt_update->execute();
            }
        }
    }
}
$sql = "SELECT c.id, c.comment_text, c.Num_dislike, c.sentiment, c.image_path, r.national_id, n.name AS neighborhood_name
        FROM comments c
        JOIN Residents r ON c.resident_id = r.id
        JOIN neighborhood n ON c.neighborhood_id = n.id
        WHERE (c.sentiment IN (-1) OR (c.Num_dislike > 10 AND c.image_path IS NOT NULL AND c.image_path != ''))
        AND c.ignored = FALSE
        ORDER BY c.sentiment ASC, c.Num_dislike DESC";
$result = $conn->query($sql);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment'])) {
    $comment_id = intval($_POST['comment_id']);
    $delete_sql = "DELETE FROM comments WHERE id = $comment_id";
    if ($conn->query($delete_sql) === TRUE) {
        $_SESSION['notification_message'] = "تم حذف التعليق بنجاح!";
    } else {
        $_SESSION['notification_message'] = "حدث خطأ أثناء حذف التعليق: " . $conn->error;
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// تجاهل تعليق
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ignore_comment'])) {
    $comment_id = intval($_POST['comment_id']);
    $ignore_sql = "UPDATE comments SET ignored = TRUE WHERE id = $comment_id";
    if ($conn->query($ignore_sql) === TRUE) {
        $_SESSION['notification_message'] = "تم تجاهل التعليق بنجاح!";
    } else {
        $_SESSION['notification_message'] = "حدث خطأ أثناء تجاهل التعليق: " . $conn->error;
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
// مصفوفة لربط أسماء الأحياء بصفحاتها
$neighborhood_pages = [
    "حطين" => "hittin.php",
    "العارض" => "al-arid.php",
    "النسيم" => "al-naseem.php"
];

$notification_message = isset($_SESSION['notification_message']) ? $_SESSION['notification_message'] : null;
unset($_SESSION['notification_message']);
?>

<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التعليقات</title>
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


        .back-button {
            background: #6BA3BE;
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 16px;
            transition: transform 0.3s, background 0.3s;
        }

        .back-button:hover {
            background: #0A7075;
            transform: scale(1.1);
        }

        /* Main Section */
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
.comments-table {
    width: 80%;
    margin: 20px auto; 
    border-collapse: collapse;
    background: #fff;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    overflow: hidden;
    text-align: center;
    font-size: 14px; 
}

.comments-table thead {
    background: linear-gradient(45deg, #0C969C, #032F30); 
    color: white;
    font-weight: bold;
}

.comments-table th,
.comments-table td {
    padding: 15px;
    border-bottom: 1px solid #ddd; 
}

.comments-table tbody tr:last-child td {
    border-bottom: none; 
}

.comments-table tbody tr:hover {
    background: #f9f9f9; 
}

.comments-table th {
    text-align: center;
    font-size: 16px;
}

.comments-table td img {
    border-radius: 8px;
    max-width: 80px;
    max-height: 80px;
}

.comments-table .actions {
    display: flex;
    justify-content: center;
    gap: 10px; 
}

.comments-table .action-button {
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    font-size: 14px;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.3s;
}

.comments-table .delete-button {
    background-color: #e74c3c;
    color: white;
}

.comments-table .delete-button:hover {
    background-color: #c0392b;
    transform: scale(1.05); 
}

.comments-table .ignore-button {
    background-color: #95a5a6;
    color: white;
}

.comments-table .ignore-button:hover {
    background-color: #7f8c8d;
    transform: scale(1.05);
}

.comments-table td img {
    border-radius: 8px;
    object-fit: cover; 
}

.comments-table .empty-row td {
    text-align: center;
    color: #999;
    font-style: italic;
    font-size: 14px;
    padding: 20px;
}


        .action-button {
            margin-bottom: 5px;
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
        }

        .delete-button {
            background-color: #e74c3c;
            color: white;
        }

        .delete-button:hover {
            background-color: #c0392b;
        }

        .ignore-button {
            background-color:rgb(171, 178, 179);
            color: white;
        }

        .ignore-button:hover {
            background-color: #95a5a6;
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
    <h1 class="title">إدارة التعليقات</h1>
    <p class="description">هنا يمكنك مراجعة التعليقات التي تم تحليلها على أنها سلبية لاتخاذ الإجراءات المناسبة.</p>


    <div class="circle-container">
    <button class="circle-button" onclick="window.location.href='../GovermantPage/manageComments.php'">
        <i class="fas fa-comments"></i>
        <span>إدارة التعليقات</span>
    </button>
    <button class="circle-button" onclick="window.location.href='../GovermantPage/Report.php?type=ministry'">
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
            <table class="comments-table">
                <thead>
                    <tr>
                        <th>اسم الحي</th>
                        <th>رقم الهوية الوطنية</th>
                        <th>التعليق</th>
                        <th>عدد التقييمات السلبية</th>
                        <th>نتيجة التحليل</th>
                        <th>الصورة</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php
                                    $neighborhood_name = $row['neighborhood_name'];
                                    $neighborhood_page = isset($neighborhood_pages[$neighborhood_name]) ? $neighborhood_pages[$neighborhood_name] : "default.php";
                                    ?>
                                    <a href="../Neighbourhoods/<?php echo $neighborhood_page; ?>" style="text-decoration: none; color: #032F30; font-weight: bold;">
                                        <?php echo htmlspecialchars($neighborhood_name); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($row['national_id']); ?></td>
                                <td><?php echo htmlspecialchars($row['comment_text']); ?></td>
                                <td><?php echo htmlspecialchars($row['Num_dislike']); ?></td>
                                <td>
                                    <?php
                                    if ($row['sentiment'] == -1) {
                                        echo "سلبي";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if (!empty($row['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="صورة التعليق" style="max-width: 100px; max-height: 100px;">
                                    <?php else: ?>
                                        لا توجد صورة
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="comment_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="ignore_comment" class="action-button ignore-button">تجاهل</button>
                                    </form>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="comment_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="delete_comment" class="action-button delete-button">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">لا توجد تعليقات تحتاج إلى المراجعة.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

</main>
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

    <?php if ($notification_message): ?>
    <script>
        alert("<?php echo $notification_message; ?>");
    </script>
    <?php endif; ?>
</body>

</html>

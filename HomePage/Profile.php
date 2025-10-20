<?php
session_start();
include '../DB_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['logout'])) {
    session_unset(); 
    session_destroy(); 
    header("Location: ../HomePage/HomePage.php"); 
    exit();
}
if (!isset($_SESSION['resident_id'])) {
    header("Location: LogIn.php");
    exit();
}
$resident_id = $_SESSION['resident_id'];
$sql = "SELECT first_name, last_name, email, national_id, national_address FROM Residents WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    echo "Error: User not found.";
    exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update'])) {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $national_address = mysqli_real_escape_string($conn, $_POST['national_address']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $update_sql = "UPDATE Residents SET first_name = ?, last_name = ?, email = ?, national_address = ?, password = ? WHERE id = ?";
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sssssi", $first_name, $last_name, $email, $national_address, $hashed_password, $resident_id);

    if ($update_stmt->execute()) {
        $user['first_name'] = $first_name;
        $user['last_name'] = $last_name;
        $user['email'] = $email;
        $user['national_address'] = $national_address;
        $success_message = "تم تحديث البيانات بنجاح!";
    } else {
        $error_message = "حدث خطأ أثناء تحديث البيانات.";
    }
}
$query = "
    SELECT 
        n.name AS neighborhood_name,
        ec.category AS criterion_name,
        q.question_text AS question_text,
        r.RatingValue AS rating_value,
        r.created_at
    FROM 
        ratings r
    JOIN 
        neighborhood n ON r.neighborhood_id = n.ID
    JOIN 
        question q ON r.QuestionID = q.id
    JOIN 
        evaluationcriterion ec ON q.criterion_id = ec.id
    WHERE 
        r.resident_id = ?
    ORDER BY 
        r.created_at DESC
    LIMIT 5
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>البروفايل</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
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

        /* الهيدر */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            padding: 20px 0px;
            margin: 0 auto;
            background: linear-gradient(45deg, #0C969C, #032F30);
            color: #fff;
            z-index: 1000;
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
            margin-right: 50px;
        }

        .logo:hover {
            color: #6BA3BE;
        }
        .container {
            width: 90%;
            max-width: 800px;
            margin: 20px auto;
        }
        .profile-container {
            width: 100%;
            max-width: 600px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 40px ;
            text-align: center;
            margin: 20px auto;
        }

        .profile-container h2 {
            color: #0C969C;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: right;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            color: #555;
            margin-bottom: 5px;
            position: relative;
        }

        .form-group .icon {
            margin-left: 5px;
            color: #0C969C;
            font-size: 18px;
        }

        .form-group input {
            width: 100%;
            padding: 8px 10px;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f9f9f9;
        }

        .form-group input[readonly] {
            background-color: #f0f0f0;
            color: #999;
        }
        .success-message {
            color: green;
            font-weight: bold;
            margin: 10px 0;
            animation: fadeOut 3s forwards; 
        }

        .error-message {
            color: red;
            font-weight: bold;
            margin: 10px 0;
        }
        @keyframes fadeOut {
            0% {
                opacity: 1;
            }
            100% {
                opacity: 0;
                visibility: hidden;
            }
        }
        .evaluations-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }

        .evaluations-container h2 {
            color: #0C969C;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
            font-size: 14px;
            color: #555;
        }

        table th {
            background: #0C969C;
            color: white;
            font-size: 16px;
        }

        table td {
            color: #333;
            font-weight: bold;
            background: #f8f9fa;
        }

        .date-cell {
            color: #032F30; 
            font-family: 'Arial', sans-serif;
            font-size: 13px;
            font-style: italic;
        }

        .button-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
     
        button {
            background: #6BA3BE;
            color: #fff;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 16px;
            transition: transform 0.3s, background 0.3s;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #032F30;
            transform: scale(1.1);
        }

        button i {
            margin-left: 5px;
        }

        /* التذييل */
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
    <header class="header">
        <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a>
    </header>

    <div class="container">
    <div class="profile-container">
        <h2>تعديل الملف الشخصي</h2>
        <?php if (isset($success_message)): ?>
        <p class="success-message"><?php echo $success_message; ?></p>
    <?php endif; ?>
    <?php if (isset($error_message)): ?>
        <p class="error-message"><?php echo $error_message; ?></p>
    <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label for="first_name"><i class="fas fa-user icon"></i> الاسم الأول:</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="last_name"><i class="fas fa-user icon"></i> الاسم الأخير:</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email"><i class="fas fa-envelope icon"></i> البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="national_address"><i class="fas fa-map-marker-alt icon"></i> العنوان الوطني:</label>
                <input type="text" id="national_address" name="national_address" value="<?php echo htmlspecialchars($user['national_address']); ?>" required>
            </div>
            <div class="form-group">
                <label for="national_id"><i class="fas fa-id-card icon"></i> الهوية الوطنية:</label>
                <input type="text" id="national_id" name="national_id" value="<?php echo htmlspecialchars($user['national_id']); ?>" readonly>
            </div>
            <div class="form-group">
                <label for="password"><i class="fas fa-lock icon"></i> كلمة المرور الجديدة:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="button-container">
                <button type="submit" name="update">تحديث</button>
            </div>
        </form>
        <form method="POST" action="" style="display: inline;">
            <div class="button-container">
                <button type="submit" name="logout">
            <i class="fa fa-sign-out-alt"></i> تسجيل الخروج </button>
                </form>
            </div>
    </div>
        <div class="evaluations-container">
            <h2>أحدث التقييمات</h2>
            <p>هذه هي أحدث التقييمات التي قمت بها.</p>
            <table>
                <thead>
                    <tr>
                        <th>فئة التقييم</th>
                        <th>السؤال</th>
                        <th>درجة التقييم (من 5)</th>
                        <th>تاريخ التقييم</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $formatted_date = date("d M Y", strtotime($row['created_at']));
                            echo "<tr>
                                <td>{$row['criterion_name']}</td>
                                <td>{$row['question_text']}</td>
                                <td>{$row['rating_value']} / 5</td>
                                <td class='date-cell'>{$formatted_date}</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>لا توجد تقييمات حديثة.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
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
    setTimeout(() => {
        const successMessage = document.querySelector('.success-message');
        if (successMessage) {
            successMessage.style.display = 'none';
        }
    }, 5000); 
</script>

</body>
</html>

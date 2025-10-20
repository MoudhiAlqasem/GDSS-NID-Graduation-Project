<?php
session_start();
include '../DB_connect.php'; 

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM GovernmentEntity  WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $_SESSION['gov_user'] = $username; 
        header("Location: ../GovermantPage/HomePageG.php"); 
        exit();
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
}
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دخول المختص</title>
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
        .home-button {
            background: #6BA3BE;
            color: #fff;
            padding: 10px 20px;
            margin-left: 60px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 16px;
            transition: transform 0.3s, background 0.3s;
        }

        .home-button:hover {
            background: #032F30;
            transform: scale(1.1);
        }
        .login-specialist-container {
            max-width: 600px;
            width: 100%;
            margin: auto;
            padding: 40px;
            background: linear-gradient(145deg, #ffffff, #f1f5f5);
            border-radius: 20px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            margin-top: 60px;
            margin-bottom: 80px;
            text-align: center;
    
        }

        .login-specialist-container h2 {
            font-size: 36px;
            color: #032F30;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .login-specialist-container p {
            font-size: 18px;
            color: #555;
            margin-bottom: 30px;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .login-form label {
            font-size: 16px;
            color: #032F30;
            text-align: right;
            font-weight: bold;
        }

        .login-form input {
            padding: 15px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 10px;
            background-color: #f8f9fa;
            transition: border-color 0.3s;
        }

        .login-form input:focus {
            border-color: #0C969C;
            outline: none;
        }

        .login-button {
            padding: 15px;
            font-size: 18px;
            background-color: #0C969C;
            color: #ffffff;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.3s;
        }

        .login-button:hover {
            background-color: #6BA3BE;
            transform: scale(1.05);
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            font-size: 16px;
            color: #032F30;
            text-decoration: none;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #6BA3BE;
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
    </style>
</head>
<body>
    <header class="header">
    <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a>
        <a href="../HomePage/HomePage.php" class="home-button">الصفحة الرئيسية</a>
    </header>
    <div class="login-specialist-container">
        <h2>دخول المختص</h2>
        <p>مرحباً بعودتك</p>

        <form action="" method="post" class="login-form">
            <?php if (isset($error)) echo "<p style='color: red;'>$error</p>"; ?>
            <label for="username">اسم المستخدم</label>
            <input type="text" id="username" name="username" placeholder="أدخل اسم المستخدم" required>
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required>
            <button type="submit" class="login-button">تسجيل الدخول</button>
       </form>
        <a href="LogIn.php" class="back-link">عودة</a>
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
</body>
</html>

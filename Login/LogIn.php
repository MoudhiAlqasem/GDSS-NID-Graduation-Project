<?php
session_start();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول</title>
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
        .login-container {
            max-width: 800px;
            margin: auto;
            padding: 40px ;
            background: linear-gradient(145deg, #ffffff, #f1f5f5);
            border-radius: 20px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            margin-top: 60px;
            margin-bottom: 80px;
            text-align: center;
        }

        .login-container h2 {
            font-size: 36px;
            color: #032F30;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .login-container p {
            font-size: 18px;
            color: #555;
            margin-bottom: 30px;
        }

        .login-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            margin-bottom: 30px;
        }

        .login-option {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            background: #fff;
            color: #032F30;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
        }

        .login-option:hover {
            transform: scale(1.03);
            box-shadow: 0 8px 12px rgba(0, 0, 0, 0.2);
        }

        .login-icon {
            width: 70px;
            height: 70px;
            margin-bottom: 15px;
        }

        .login-info h3 {
            font-size: 20px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .login-info p {
            font-size: 16px;
            color: #666;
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
    <!-- الهيدر -->
    <header class="header">
        <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a>
        <a href="../HomePage/HomePage.php" class="home-button">الصفحة الرئيسية</a>
    </header>
    <div class="login-container">
        <h2>تسجيل الدخول</h2>
        <p>حدد نوع تسجيل الدخول</p>

        <div class="login-grid">
            <a href="loginAsGoverment.php" class="login-option">
                <img src="government.png" alt="دخول المختص" class="login-icon">
                <div class="login-info">
                    <h3>دخول المختص</h3>
                    <p>تسجيل دخول جهة حكومية </p>
                </div>
            </a>
            
            <a href="LoginAsResident.php" class="login-option">
                <img src="Group.png" alt="دخول ساكن الحي" class="login-icon">
                <div class="login-info">
                    <h3>دخول المستفيد</h3>
                    <p>تسجيل دخول سكان الأحياء</p>
                </div>
            </a>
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
</body>
</html>

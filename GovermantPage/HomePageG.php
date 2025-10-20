<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['logout'])) {
    session_unset(); 
    session_destroy(); 
    header("Location: ../HomePage/HomePage.php"); 
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم للأحياء</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;600;700&display=swap">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        body {
            direction: rtl;
            background: linear-gradient(135deg, #ffffff, #eaf4f4);
            color: #2e6d3f;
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
            transition: color 0.3s ease;
        }

        .logo:hover {
            color: #6BA3BE;
        }

        .button-logout  {
            background: linear-gradient(135deg, #0A7075, #032F30); color: #fff; padding: 10px 17px; border: none; border-radius: 50px; font-size: 16px; text-align: center; display: flex; align-items: center; gap: 10px; cursor: pointer; text-decoration: none; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); transition: all 0.3s ease-in-out; 
        }
        .button-logout i{
            font-size: 18px;
        }

        .button-logout:hover {
            background: #0A7075;
            transform: scale(1.1);
        }

        .main {
            flex: 1;
            display: flex;
            flex-direction: row;
            padding: 20px;
            gap: 20px;
        }

        .dashboard-frame {
            flex: 4;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            text-align: center;
            padding: 30px;
            margin-right: 70px;
            position: relative;
            width: 90%;
        }

        .dashboard-frame .title {
            font-size: 28px;
            color: #032F30;
            margin-bottom: 20px;
        }

        .dashboard-frame .description {
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
        }

        @keyframes slideIn {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        iframe {
            width: 100%;
            height: 500px;
            border: none;
            border-radius: 10px;
        }

        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 20px;
            justify-content: flex-start;
            align-items: flex-end;
            margin-right: 20px;
            
        }

        .circle-button {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            width: 140px;
            height: 140px;
            margin-top: 20px;
            border: none;
            border-radius: 50%;
            background: linear-gradient(135deg, #032F30, #0C969C);
            color: white;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }

        .circle-button i {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .circle-button span {
            font-size: 16px;
        }

        .circle-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3);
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
    <form method="POST" action="" style="display: inline;">
            <button type="submit" name="logout" class="button-logout">
                <i class="fa fa-sign-out-alt"></i> تسجيل الخروج </button>
        </form>
</header>

    <main class="main">
        <div class="dashboard-frame">
            <h1 class="title">لوحة التحكم العامة</h1>
            <p class="description">هنا يمكنك استعراض وتحليل بيانات الأحياء السكنية لتحديد مستوى الرضا، نقاط القوة، ونقاط الضعف. تتيح لك الفلاتر تخصيص البيانات حسب الحي أو الفترة الزمنية.</p>
            <iframe title="HomePageG" src="https://app.powerbi.com/reportEmbed?reportId=da09cbe5-da94-43b5-928d-13ba72335629&autoAuth=true&ctid=9b0983eb-8f64-4ffe-a499-ddc57353b6a2&filterPaneEnabled=false&navContentPaneEnabled=false"></iframe>
        </div>

        <div class="container">
            <button class="circle-button" onclick="window.location.href='manageComments.php'">
                <i class="fas fa-comments"></i>
                <span>إدارة التعليقات</span>
            </button>
            <button class="circle-button" onclick="window.location.href='Report.php?type=ministry'">
                <i class="fas fa-building"></i>
                <span>إدارة تقارير الوزارة</span>
            </button>
            <button class="circle-button" onclick="window.location.href='manageReports.php'">
                <i class="fas fa-file-alt"></i>
                <span>إدارة التقارير الداخلية</span>
            </button>
            <button class="circle-button" onclick="window.location.href='Report.php?type=external'">
                <i class="fas fa-globe"></i>
                <span>إدارة التقارير الخارجية</span>
            </button>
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


</body>

</html>

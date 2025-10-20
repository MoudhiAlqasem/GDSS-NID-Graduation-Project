<?php
session_start(); 

include '../DB_connect.php';
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == "register") {
    header('Content-Type: application/json'); 

    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $national_id = mysqli_real_escape_string($conn, $_POST['national_id']);
    $national_address = mysqli_real_escape_string($conn, $_POST['national_address']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);

    $response = ["success" => false, "message" => ""]; 

    if (empty($first_name) || empty($last_name) || empty($email) || empty($national_id) || empty($national_address) || empty($password) || empty($confirm_password)) {
        $response['message'] = "جميع الحقول مطلوبة";
    } elseif (!preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $response['message'] = "يجب أن تحتوي كلمة المرور على 8 أحرف على الأقل، تشمل حرفاً كبيراً، رقماً، ورمزاً خاصاً.";
    } elseif ($password !== $confirm_password) {
        $response['message'] = "كلمة المرور غير متطابقة";
    } else {
        // التحقق من أن البريد الإلكتروني أو الهوية الوطنية غير موجودة مسبقًا
        $check_user_query = "SELECT * FROM Residents WHERE email = '$email' OR national_id = '$national_id'";
        $check_user_result = $conn->query($check_user_query);
    
        if ($check_user_result->num_rows > 0) {
            $response['message'] = "البريد الإلكتروني أو الهوية الوطنية مستخدمة بالفعل.";
        } else {
            // التحقق من الحي المرتبط بالعنوان الوطني
            $address_query = "SELECT neighborhood_id FROM nationaladdresses WHERE national_address = '$national_address'";
            $address_result = $conn->query($address_query);
    
            if ($address_result->num_rows > 0) {
                $address_row = $address_result->fetch_assoc();
                $neighborhood_id = $address_row['neighborhood_id']; 
    
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
                // إدخال بيانات المستخدم الجديد
                $insert_sql = "INSERT INTO Residents (first_name, last_name, email, national_id, national_address, password, neighborhood_id) 
                               VALUES ('$first_name', '$last_name', '$email', '$national_id', '$national_address', '$hashed_password', '$neighborhood_id')";
    
                if ($conn->query($insert_sql) === TRUE) {
                    $response['success'] = true;
                    $response['message'] = "تم إنشاء الحساب بنجاح!";
                } else {
                    $response['message'] = "خطأ أثناء إنشاء الحساب: " . $conn->error;
                }
            } else {
                $response['message'] = "العنوان الوطني غير موجود في النظام. يرجى التأكد من صحة البيانات.";
            }
        }
    }
    echo json_encode($response);
    exit();
}
    if (isset($_POST['login'])) {
        $email = mysqli_real_escape_string($conn, $_POST['email']);
        $password = mysqli_real_escape_string($conn, $_POST['password']);

        if (empty($email) || empty($password)) {
            $message = "يرجى إدخال البريد الإلكتروني وكلمة المرور.";
        } else {
            $sql = "SELECT * FROM Residents WHERE email = '$email'";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                if (password_verify($password, $row['password'])) {
                    $_SESSION['resident_id'] = $row['id'];
                    $_SESSION['first_name'] = $row['first_name'];
                    $_SESSION['last_name'] = $row['last_name'];
                    header("Location: ../HomePage/HomePage.php");
                    exit();
                } else {
                    $message = "كلمة المرور غير صحيحة";
                }
            } else {
                $message = "البريد الإلكتروني غير مسجل";
            }
        }
    }


?>
<!DOCTYPE html>
<html lang="ar">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول أو التسجيل</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;600;700&display=swap');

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
        .container {
            background: linear-gradient(145deg, #ffffff, #f1f5f5);
            border-radius: 20px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
            width: 768px;
            max-width: 100%;
            min-height: 520px;
          margin: 20px auto;
        }

        h1 {
            font-size: 24px;
            color: #032F30;
        
        }

        
        .container p {
            font-size: 14px;
            margin: 20px 0;
            color: #becfd8;
        }

        .container span {
            font-size: 12px;
            color: #777;
        }

        .container button {
            background-color: #0C969C;
            color: #fff;
            font-size: 14px;
            padding: 10px 40px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 5px;
            transition: background 0.3s;
        }

        .container button:hover {
            background-color: #6BA3BE;
            
        }

        .container form {
            background-color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 0 40px;
            height: 100%;
        }

        .container input {
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            margin: 8px 0;
            padding: 10px 15px;
            font-size: 14px;
            border-radius: 8px;
            width: 100%;
            outline: none;
        }

        .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.6s ease-in-out;
        }
        .name-fields {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            margin-bottom: 10px;
        }

        .name-fields input {
            flex: 1; 
            padding: 8px;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f0f0f0;
        }


        .sign-in {
            left: 0;
            width: 50%;
            z-index: 2;
        }

        .container.active .sign-in {
            transform: translateX(100%);
        }

        .sign-up {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }

        .container.active .sign-up {
            transform: translateX(100%);
            opacity: 1;
            z-index: 2;
        }

        .toggle-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: all 0.6s ease-in-out;
            background: linear-gradient(135deg, #032F30, #0A7075);
            color: #fff;
            display: flex;
            border-radius: 150px 0 0 100px;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .toggle-container h1{
            font-size: 24px;
            color: #ffffff;
            margin-bottom: 20px;
        }

        .container.active .toggle-container {
            transform: translateX(-100%);
            border-radius: 0 150px 100px 0;
        }

        .toggle-container button {
            background-color: transparent;
            border: 2px solid #fff;
            color: #fff;
            padding: 10px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 20px;
            transition: background 0.3s;
        }

        .toggle-container button:hover {
            background-color: #6BA3BE;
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
       .message {
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
        }

        .message.success {
            color: #fff;
            background-color: #4CAF50;
        }

        .message.error {
            color: #fff;
            background-color: #f44336;
        }
    </style>
</head>
<body>
        <header class="header">
        <a href="../HomePage/HomePage.php" class="logo">GDSS-NID</a>
            <a href="../HomePage/HomePage.php" class="home-button">الصفحة الرئيسية</a>
        </header>
    <div class="container" id="container">
        <!-- تسجيل الدخول -->
        <div class="form-container sign-in">
        <form method="POST" action="">
          <h1>تسجيل الدخول</h1>
          <?php if (!empty($message) && isset($_POST['login'])): ?>
            <div style="color: red; font-weight: bold; margin-bottom: 20px;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
         <span>استخدم بريدك الإلكتروني وكلمة المرور</span>
         <input type="email" name="email" placeholder="البريد الإلكتروني" required>
         <input type="password" name="password" placeholder="كلمة المرور" required>
         <button type="submit" name="login">تسجيل الدخول</button>
          </form>
        </div>

        <!-- التسجيل -->
        <div class="form-container sign-up">
            <form method="POST" action="">
                <h1>إنشاء حساب</h1>
                <div id="register-message" style="color: red; font-weight: bold; margin-bottom: 10px;"></div>
                <span>املأ الحقول التالية لإتمام التسجيل</span>
                <div class="name-fields">
                    <input type="text" name="first_name" placeholder="الاسم الأول" required>
                    <input type="text" name="last_name" placeholder="الاسم الأخير" required>
                </div>
                <input type="email" name="email" placeholder="البريد الإلكتروني" required>
                <input type="text" name="national_id" placeholder="الهوية الوطنية/الإقامة" required>
                <input type="text" name="national_address" placeholder="العنوان الوطني" required>
                <input type="password" name="password" placeholder="كلمة المرور" required>
                <input type="password" name="confirm_password" placeholder="تأكيد كلمة المرور" required>
                <button type="submit" name="register">إنشاء حساب</button>
            </form>
       </div>

        <div class="toggle-container">
            <div id="register-text">
            <h1>مرحباً بك!</h1>
            <p>أنشئ حساباً لاستخدام جميع الميزات</p>
            <button id="register">إنشاء حساب</button>
            </div>
          <div id="login-text">
            <h1 style="margin-top: 30px;">لديك حساب؟</h1>
            <p>قم بتسجيل الدخول إلى النظام</p>
            <button id="login">تسجيل الدخول</button>
            </div>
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
        const container = document.getElementById('container');
    const registerBtn = document.getElementById('register');
    const loginBtn = document.getElementById('login');
    const registerText = document.getElementById('register-text'); // النص "مرحباً بك! أنشئ حساباً"
    const loginText = document.getElementById('login-text'); // النص "لديك حساب؟ قم بتسجيل الدخول"

    registerBtn.addEventListener('click', () => {
        container.classList.add("active");
        loginText.style.display = "block"; // إظهار النص "لديك حساب؟"
        registerText.style.display = "none"; // إخفاء النص "مرحباً بك!"
    });

    loginBtn.addEventListener('click', () => {
        container.classList.remove("active");
        registerText.style.display = "block"; // إظهار النص "مرحباً بك!"
        loginText.style.display = "none"; // إخفاء النص "لديك حساب؟"
    });

    // عند تحميل الصفحة، تأكد من ضبط النصوص بشكل صحيح بناءً على الوضع الافتراضي
    document.addEventListener('DOMContentLoaded', () => {
        if (container.classList.contains("active")) {
            loginText.style.display = "block";
            registerText.style.display = "none";
        } else {
            registerText.style.display = "block";
            loginText.style.display = "none";
        }
    });
      document.querySelector(".sign-up form").addEventListener("submit", function (e) {
    e.preventDefault(); // منع تحديث الصفحة

    const formData = new FormData(this);
    formData.append("action", "register");

    fetch("", { // نفس الملف الحالي
        method: "POST",
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            const messageDiv = document.getElementById("register-message");

            if (data.success) {
                messageDiv.style.color = "green";
                messageDiv.textContent = data.message;
                this.reset(); // إعادة تعيين النموذج
                setTimeout(() => {
                    location.reload(); // تحديث الصفحة بعد النجاح
                }, 2000);
            } else {
                messageDiv.style.color = "red";
                messageDiv.textContent = data.message;
            }

            // إخفاء الرسالة بعد 5 ثوانٍ
            setTimeout(() => {
                messageDiv.textContent = "";
            }, 5000);
        })
        .catch((error) => {
            console.error("Error:", error);
        });
});



    </script>
</body>

</html>

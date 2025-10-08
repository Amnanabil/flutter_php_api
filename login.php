<?php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// ملف تسجيل الأحداث
$logFile = __DIR__ . "/log.txt";

// تسجيل أي وصول للصفحة
file_put_contents($logFile, date("Y-m-d H:i:s") . " - Accessed login.php\n", FILE_APPEND);

// قبول POST فقط
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    file_put_contents($logFile, date("Y-m-d H:i:s") . " - Error: Method not allowed\n", FILE_APPEND);
    echo json_encode(["error" => "استخدم طريقة POST فقط"]);
    exit;
}

// قراءة المحتوى (ندعم JSON و form-urlencoded)
$input = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        http_response_code(400);
        file_put_contents($logFile, date("Y-m-d H:i:s") . " - Error: Invalid JSON\n", FILE_APPEND);
        echo json_encode(["error" => "JSON غير صالح"]);
        exit;
    }
    $input = $decoded;
} else {
    $input = $_POST;
}

// استقبال البيانات
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

file_put_contents($logFile, date("Y-m-d H:i:s") . " - Received: username='$username', password='$password', CONTENT_TYPE='$contentType'\n", FILE_APPEND);

// التحقق من القيم
if ($username === '' || $password === '') {
    http_response_code(400);
    file_put_contents($logFile, date("Y-m-d H:i:s") . " - Error: Empty username or password\n", FILE_APPEND);
    echo json_encode(["error" => "الرجاء إدخال اسم المستخدم وكلمة المرور"]);
    exit;
}

// اتصال قاعدة البيانات
$conn = new mysqli("localhost", "root", "", "company_db");
if ($conn->connect_error) {
    http_response_code(500);
    file_put_contents($logFile, date("Y-m-d H:i:s") . " - DB Connection Error: " . $conn->connect_error . "\n", FILE_APPEND);
    echo json_encode(["error" => "فشل الاتصال بقاعدة البيانات"]);
    exit;
}
$conn->set_charset('utf8mb4');

// استعلام آمن
$sql = "SELECT id, username, password FROM users WHERE username = ? LIMIT 1";
if (!$stmt = $conn->prepare($sql)) {
    http_response_code(500);
    file_put_contents($logFile, date("Y-m-d H:i:s") . " - DB Error: Failed to prepare statement\n", FILE_APPEND);
    echo json_encode(["error" => "فشل تحضير الاستعلام"]);
    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();

file_put_contents($logFile, date("Y-m-d H:i:s") . " - DB result num_rows={$res->num_rows}\n", FILE_APPEND);

if ($res && $res->num_rows === 1) {
    $user = $res->fetch_assoc();
    if ($password === $user['password']) {  // إذا كانت كلمات المرور مشفرة استخدم password_verify
        file_put_contents($logFile, date("Y-m-d H:i:s") . " - Login success for username='$username'\n", FILE_APPEND);
        echo json_encode([
            "success" => true,
            "id" => (int)$user['id'],
            "username" => $user['username'],
            "message" => "تم تسجيل الدخول بنجاح"
        ]);
    } else {
        http_response_code(401);
        file_put_contents($logFile, date("Y-m-d H:i:s") . " - Login failed: Wrong password for username='$username'\n", FILE_APPEND);
        echo json_encode(["error" => "اسم المستخدم أو كلمة المرور غير صحيحة"]);
    }
} else {
    http_response_code(401);
    file_put_contents($logFile, date("Y-m-d H:i:s") . " - Login failed: Username not found '$username'\n", FILE_APPEND);
    echo json_encode(["error" => "اسم المستخدم أو كلمة المرور غير صحيحة"]);
}

$stmt->close();
$conn->close();
?>

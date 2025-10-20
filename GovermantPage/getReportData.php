<?php
session_start();

include '../DB_connect.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (isset($data['id'], $data['issue'], $data['solution'], $data['entity'])) {
        $id = $data['id'];
        $issue = $data['issue'];
        $solution = $data['solution'];
        $implementingEntity = $data['entity'];
        $query = "UPDATE issue SET issueText = ?, SolutionText = ?, ImplementingEntity = ? WHERE ID = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $issue, $solution, $implementingEntity, $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'تم تحديث البيانات بنجاح.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء التحديث.']);
        }
        $stmt->close();
        $conn->close();
        exit();
    }
    // إذا كان الطلب لحذف البيانات (Soft Delete)
    if (isset($data['action'], $data['id']) && $data['action'] === 'delete') {
        $id = $data['id'];
        $query = "UPDATE issue SET status = 2 WHERE ID = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'تم حذف الصف بنجاح.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء الحذف.']);
        }
        $stmt->close();
        $conn->close();
        exit();
     }
    echo json_encode(['success' => false, 'message' => 'البيانات غير مكتملة.']);
    exit();
}
$type = $_GET['type'] ?? '';
$neighborhood = $_GET['neighborhood'] ?? '';
$municipality = $_GET['municipality'] ?? '';
$entity = $_GET['entity'] ?? '';
$sort = $_GET['sort'] ?? '';
$timeFilter = $_GET['timeFilter'] ?? '';
$internalEntities = $_GET['internalEntities'] ?? '';
$criterion = $_GET['criterion'] ?? '';

$conditions = [];

if (!empty($timeFilter)) {
    if ($type === 'internal') {
        $conditions[] = "MONTH(issue.last_reported_at) = " . intval($timeFilter);
    } elseif ($type === 'external') {
        $conditions[] = "QUARTER(ratings.created_at) = " . intval($timeFilter);
    }
}
if (!empty($neighborhood)) {
    $conditions[] = "neighborhood.name = '" . $conn->real_escape_string($neighborhood) . "'";
}
if (!empty($municipality)) {
    $conditions[] = "neighborhood.municipalityName = '" . $conn->real_escape_string($municipality) . "'";
}
if (!empty($entity) && $type === 'external') {
    $conditions[] = "evaluationcriterion.implementing_entity = '" . $conn->real_escape_string($entity) . "'";
}
if (!empty($internalEntities) && $type === 'internal') {
    $conditions[] = "issue.ImplementingEntity =  '" . $conn->real_escape_string($internalEntities) . "'";
}
if (!empty($criterion)) {
    $conditions[] = "evaluationcriterion.category = '" . $conn->real_escape_string($criterion) . "'";
}

// تقرير الجهات الداخلية
if ($type === 'internal') {
    $conditions[] = "issue.status = 1"; // تأكد من جلب البيانات الفعالة فقط
    $query = "SELECT 
        issue.ID AS id,
        neighborhood.name AS neighborhood,
        neighborhood.municipalityName AS municipality,
        issue.issueText AS issue,
        evaluationcriterion.category AS criterion,
        issue.ImplementingEntity AS implementing_entity,
        issue.SolutionText AS solution,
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
    LEFT JOIN evaluationcriterion ON question.criterion_id = evaluationcriterion.id";

    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }
    $query .= " ORDER BY ImplementingEntity ASC";
}
 elseif ($type === 'external') {
    // تقرير الجهات الخارجية
    $query = "SELECT 
        neighborhood.name AS neighborhood,
        question.question_text AS issue,
        evaluationcriterion.implementing_entity AS implementingEntity,
        evaluationcriterion.category AS criterion, -- إضافة اسم المعيار
        evaluationcriterion.entity_type AS entity_type,
        (
            SELECT COUNT(DISTINCT ratings.resident_id) 
            FROM ratings 
            WHERE 
                ratings.QuestionID = question.id 
                AND ratings.neighborhood_id = neighborhood.ID 
                AND ratings.RatingValue < 3
        ) AS negative_count, 
        (
            SELECT COUNT(DISTINCT ratings.resident_id) 
            FROM ratings 
            WHERE 
                ratings.QuestionID = question.id 
                AND ratings.neighborhood_id = neighborhood.ID
        ) AS total_ratings, 
        ROUND((( 
            SELECT COUNT(DISTINCT ratings.resident_id) 
            FROM ratings 
            WHERE 
                ratings.QuestionID = question.id 
                AND ratings.neighborhood_id = neighborhood.ID 
                AND ratings.RatingValue < 3
        ) / 
        NULLIF((
            SELECT COUNT(DISTINCT ratings.resident_id) 
            FROM ratings 
            WHERE 
                ratings.QuestionID = question.id 
                AND ratings.neighborhood_id = neighborhood.ID
        ), 0)
        ) * 100, 2) AS dissatisfaction_rate 
    FROM ratings
    JOIN question ON ratings.QuestionID = question.id
    JOIN neighborhood ON ratings.neighborhood_id = neighborhood.ID
    JOIN evaluationcriterion ON question.criterion_id = evaluationcriterion.id
    WHERE evaluationcriterion.entity_type != 'جهة داخلية'";
    if (!empty($conditions)) {
        $query .= " AND " . implode(" AND ", $conditions);
    }
    $query .= " GROUP BY ratings.neighborhood_id, question.id HAVING negative_count >= 6"; 
} else {
    echo json_encode(["error" => "نوع التقرير غير صالح."]);
    exit();
}
if ($sort === 'asc') {
    $query .= ($type === 'external') ? " ORDER BY dissatisfaction_rate ASC" : " ORDER BY negative_count ASC";
} elseif ($sort === 'desc') {
    $query .= ($type === 'external') ? " ORDER BY dissatisfaction_rate DESC" : " ORDER BY negative_count DESC";
}
$result = $conn->query($query);
$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}
// جلب أسماء البلديات
$municipalityQuery = "SELECT DISTINCT municipalityName FROM neighborhood";
$municipalityResult = $conn->query($municipalityQuery);
$municipalities = [];
if ($municipalityResult && $municipalityResult->num_rows > 0) {
    while ($row = $municipalityResult->fetch_assoc()) {
        $municipalities[] = $row['municipalityName']; }}
// جلب أسماء الأحياء
$neighborhoodQuery = "SELECT DISTINCT name FROM neighborhood";
$neighborhoodResult = $conn->query($neighborhoodQuery);
$neighborhoods = [];
if ($neighborhoodResult && $neighborhoodResult->num_rows > 0) {
    while ($row = $neighborhoodResult->fetch_assoc()) {
        $neighborhoods[] = $row['name']; }}

// جلب أسماء الجهات المنفذة
$entityQuery = "SELECT DISTINCT implementing_entity FROM evaluationcriterion";
$entityResult = $conn->query($entityQuery);
$entities = [];
if ($entityResult && $entityResult->num_rows > 0) {
    while ($row = $entityResult->fetch_assoc()) {
        $entities[] = $row['implementing_entity'];}}
// جلب أسماء الجهات المنفذة الداخلية
$internalEntityQuery = "SELECT DISTINCT ImplementingEntity FROM issue WHERE status = 1";
$internalEntityResult = $conn->query($internalEntityQuery);
$internalEntities = [];
if ($internalEntityResult && $internalEntityResult->num_rows > 0) {
    while ($row = $internalEntityResult->fetch_assoc()) {
        $internalEntities[] = $row['ImplementingEntity'];}}
// جلب أسماء المعايير
$criterionQuery = "SELECT DISTINCT category FROM evaluationcriterion";
$criterionResult = $conn->query($criterionQuery);
$criterions = [];
if ($criterionResult && $criterionResult->num_rows > 0) {
    while ($row = $criterionResult->fetch_assoc()) {
        $criterions[] = $row['category'];}}

header('Content-Type: application/json');
echo json_encode([
    'data' => $data,
    'municipalities' => $municipalities,
    'neighborhoods' => $neighborhoods,
    'internalEntities' => $internalEntities,
    'entities' => $entities,
    'criterions' => $criterions ]);
    ?>

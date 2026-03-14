<?php
include '../includes/db_connection.php';

if (isset($_GET['admission_year']) && isset($_GET['year'])) {
    $admission_year = $_GET['admission_year'];
    $year = $_GET['year'];

    // Fetch distinct months with attendance records for the selected admission year
    $query = "SELECT DISTINCT MONTH(attendance_date) AS month FROM attendance 
              WHERE YEAR(attendance_date) = ? 
              AND admission_year = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $year, $admission_year);
    $stmt->execute();
    $result = $stmt->get_result();
    $months = $result->fetch_all(MYSQLI_ASSOC);

    $options = '';
    foreach ($months as $m) {
        $options .= '<option value="' . $m['month'] . '">' . date("F", mktime(0, 0, 0, $m['month'], 1)) . '</option>';
    }

    echo $options;
}
?>


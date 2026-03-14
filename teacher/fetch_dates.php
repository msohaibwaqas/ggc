<?php
include '../includes/db_connection.php';

if (isset($_GET['admission_year']) && isset($_GET['month']) && isset($_GET['year'])) {
    $admission_year = $_GET['admission_year'];
    $month = $_GET['month'];
    $year = $_GET['year'];

    // Fetch distinct attendance dates for the selected admission year and month
    $query = "SELECT DISTINCT attendance_date FROM attendance 
              WHERE YEAR(attendance_date) = ? 
              AND MONTH(attendance_date) = ? 
              AND admission_year = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("iis", $year, $month, $admission_year);
    $stmt->execute();
    $result = $stmt->get_result();
    $dates = $result->fetch_all(MYSQLI_ASSOC);

    $options = '';
    foreach ($dates as $date) {
        $options .= '<option value="' . $date['attendance_date'] . '">' . $date['attendance_date'] . '</option>';
    }

    echo $options;
}
?>


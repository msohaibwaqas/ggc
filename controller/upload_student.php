<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../includes/db_connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {

    $file = $_FILES['file']['tmp_name'];
    $handle = fopen($file, "r");

    if ($handle === false) {
        die("Error opening CSV file.");
    }

    $row = 0;
    $skipped = 0;
    $inserted = 0;

    // Skip header row
    fgetcsv($handle);

    while (($data = fgetcsv($handle, 1000, ",")) !== false) {
        $row++;
        $name = trim($data[0]);
        $father_name = trim($data[1]);
        $cnic = trim($data[2]);
        $bise_roll_no = trim($data[3]);
        $admission_year = trim($data[4]);

        if (empty($bise_roll_no)) {
            echo "Skipping row $row: Empty Roll No<br>";
            continue;
        }

        // Check if student already exists
        $check_query = "SELECT student_id FROM students WHERE bise_roll_no = '$bise_roll_no'";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            echo "Skipping existing student (Roll No: $bise_roll_no)<br>";
            $skipped++;
            continue;
        }

        // Insert into students table
        $insert_student = "
    INSERT INTO students (name, father_name, cnic, bise_roll_no, admission_year, enrollment_status)
    VALUES ('$name', '$father_name', '$cnic', '$bise_roll_no', '$admission_year', 'enrolled')
";


        if (!mysqli_query($conn, $insert_student)) {
            echo "Error inserting student (Roll No: $bise_roll_no): " . mysqli_error($conn) . "<br>";
            continue;
        }

        $student_id = mysqli_insert_id($conn);

        // Collect subjects (columns 5–12)
        $subjects = array_slice($data, 5);
        foreach ($subjects as $subject_id) {
            $subject_id = trim($subject_id);
            if (!empty($subject_id)) {
                $insert_subject = "
                    INSERT INTO student_subjects (student_id, subject_id)
                    VALUES ('$student_id', '$subject_id')
                ";
                if (!mysqli_query($conn, $insert_subject)) {
                    echo "Error inserting subject $subject_id for $bise_roll_no: " . mysqli_error($conn) . "<br>";
                }
            }
        }

        $inserted++;
    }

    fclose($handle);

    echo "<br><strong>Upload Summary:</strong><br>";
    echo "✅ Students inserted: $inserted<br>";
    echo "⚠️ Students skipped (already exist): $skipped<br>";
    echo "🎯 Total processed: $row<br>";
    echo "<br>All students processed successfully!";
} else {
    echo "No file uploaded.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Student File</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'menu.php'; 
$user_id = $_SESSION['user_id'];
$activity = "Visited page: " . basename($_SERVER['PHP_SELF']); // Get current page name

// Log the page visit
$sql = "INSERT INTO user_activity_log (user_id, activity) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $activity);
$stmt->execute();
?>
    <div class="container mt-5">
        <h2 class="text-center">Upload Excel File</h2>
        <!-- Table 1: Upload File Format Guide -->
<h4 class="mt-4 mb-3">📋 Example Upload File Format (CSV)</h4>
<table class="table table-bordered table-striped">
    <thead class="table-secondary">
        <tr>
            <th>Student Name</th>
            <th>Father Name</th>
            <th>CNIC</th>
            <th>College Roll No YYNNNN</th>
            <th>Admission Year</th>
            <th>Sub1 ID</th>
            <th>Sub2 ID</th>
            <th>Sub3 ID</th>
            <th>Sub4 ID</th>
            <th>Sub5 ID</th>
            <th>Sub6 ID</th>
            <th>Sub7 ID</th>
            <th>Sub8 ID</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Ali Raza</td>
            <td>Ahmed Raza</td>
            <td>3520212345678</td>
            <td>240001</td>
            <td>2024</td>
            <td>1</td>
            <td>2</td>
            <td>3</td>
            <td>4</td>
            <td>5</td>
            <td>6</td>
            <td>8</td>
            <td>13</td>
        </tr>
        <tr>
            <td>Sara Khan</td>
            <td>Imran Khan</td>
            <td>3520187654329</td>
            <td>250402</td>
            <td>2024</td>
            <td>1</td>
            <td>2</td>
            <td>3</td>
            <td>4</td>
            <td>5</td>
            <td>6</td>
            <td>7</td>
            <td>8</td>
        </tr>
        <tr>
            <td>Usman Tariq</td>
            <td>Tariq Mehmood</td>
            <td>3510312398764</td>
            <td>240102</td>
            <td>2024</td>
            <td>1</td>
            <td>2</td>
            <td>3</td>
            <td>4</td>
            <td>5</td>
            <td>9</td>
            <td>15</td>
            <td>16</td>
        </tr>
        <tr>
            <td>Fatima Noor</td>
            <td>Rashid Noor</td>
            <td>3530165432107</td>
            <td>241426</td>
            <td>2024</td>
            <td>1</td>
            <td>2</td>
            <td>3</td>
            <td>4</td>
            <td>5</td>
            <td>11</td>
            <td>13</td>
            <td>20</td>
        </tr>
        <tr>
            <td>Hamza Ali</td>
            <td>Shahid Ali</td>
            <td>3520011223345</td>
            <td>242829</td>
            <td>2024</td>
            <td>1</td>
            <td>2</td>
            <td>3</td>
            <td>4</td>
            <td>5</td>
            <td>11</td>
            <td>18</td>
            <td>19</td>
        </tr>
    </tbody>
</table>


<!-- Table 2: Subject ID Reference -->
<h4 class="mt-4 mb-3">📚 List of Subjects and Their IDs</h4>
<table class="table table-bordered table-sm">
    <thead class="table-secondary">
        <tr>
            <th>Subject ID</th>
            <th>Subject Name</th>
            <th>Type</th>
        </tr>
    </thead>
    <tbody>
        <tr><td>1</td><td>URDU</td><td>Compulsory</td></tr>
        <tr><td>2</td><td>ENGLISH</td><td>Compulsory</td></tr>
        <tr><td>3</td><td>TRANSLATION OF HOLY QURAN</td><td>Compulsory</td></tr>
        <tr><td>4</td><td>ISLAMIC EDUCATION</td><td>Compulsory</td></tr>
        <tr><td>5</td><td>PAKISTAN STUDIES</td><td>Compulsory</td></tr>
        <tr><td>6</td><td>BIOLOGY</td><td>Elective</td></tr>
        <tr><td>7</td><td>CIVICS</td><td>Elective</td></tr>
        <tr><td>8</td><td>HEALTH AND PHYSICAL EDUCATION</td><td>Elective</td></tr>
        <tr><td>9</td><td>HISTORY</td><td>Elective</td></tr>
        <tr><td>10</td><td>ISLAMIC STUDIES</td><td>Elective</td></tr>
        <tr><td>11</td><td>ECONOMICS</td><td>Elective</td></tr>
        <tr><td>12</td><td>LIBRARY SCIENCE</td><td>Elective</td></tr>
        <tr><td>13</td><td>PHYSICS</td><td>Elective</td></tr>
        <tr><td>14</td><td>SOCIOLOGY</td><td>Elective</td></tr>
        <tr><td>15</td><td>EDUCATION</td><td>Elective</td></tr>
        <tr><td>16</td><td>MATHEMATICS</td><td>Elective</td></tr>
        <tr><td>17</td><td>PSYCHOLOGY</td><td>Elective</td></tr>
        <tr><td>18</td><td>STATISTICS</td><td>Elective</td></tr>
        <tr><td>19</td><td>CHEMISTRY</td><td>Elective</td></tr>
        <tr><td>20</td><td>COMPUTER SCIENCE</td><td>Elective</td></tr>
        <tr><td>21</td><td>GEOGRAPHY</td><td>Elective</td></tr>
        <tr><td>22</td><td>PERSIAN LANGUAGE</td><td>Elective</td></tr>
        <tr><td>23</td><td>PUNJABI LANGUAGE</td><td>Elective</td></tr>
        <tr><td>24</td><td>URDU ELECTIVE</td><td>Elective</td></tr>
        <tr><td>25</td><td>ARABIC</td><td>Elective</td></tr>
    </tbody>
</table>

       <form action="upload_student.php" method="POST" enctype="multipart/form-data">
  <label>Select CSV file:</label><br>
  <input type="file" name="file" accept=".csv" required><br><br>
  <input type="submit" value="Upload CSV">
</form>

    </div>

    <!-- Bootstrap JS and dependencies -->
     <script src="../js/jquery.min.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

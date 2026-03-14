<?php
include '../includes/db_connection.php';

$teacher_id = $_GET['teacher_id'] ?? null;
$admission_year = $_GET['admission_year'] ?? null;
$subject_id = $_GET['subject_id'] ?? null;

if (!$teacher_id || !$admission_year || !$subject_id) {
    echo '<p class="text-danger">Invalid request.</p>';
    exit;
}

$base = ($admission_year % 100) * 10000;

// Fetch teacher and subject names
$teacher_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT teacher_name FROM teachers WHERE teacher_id = $teacher_id"))['teacher_name'] ?? '';
$subject_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT subject_name FROM subjects WHERE subject_id = $subject_id"))['subject_name'] ?? '';

// Fetch assigned students
$query = "
    SELECT s.bise_roll_no
    FROM student_teacher_assignments sta
    JOIN students s ON sta.student_id = s.student_id
    WHERE sta.teacher_id = $teacher_id
    AND sta.subject_id = $subject_id
    AND s.admission_year = '$admission_year'
    ORDER BY s.bise_roll_no ASC
";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    echo '<p class="text-danger">No students assigned to this teacher for the selected year and subject.</p>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Award List Print</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">

    <!-- ✅ Only jsPDF and AutoTable (no html2pdf.js!) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.1/jspdf.plugin.autotable.min.js"></script>

    <style>
        @media print {
            #printBtn, #downloadBtn { display: none; }
            body { margin: 1cm; }
        }
        h3, h5, p { text-align: center; margin: 0; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #000;
            text-align: center;
            padding: 6px;
            width: 16.6%;
        }
        .btn-group {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>

<div class="btn-group">
    <button id="printBtn" class="btn btn-secondary btn-sm" onclick="window.print()">🖨 Print</button>
    <button id="downloadBtn" class="btn btn-success btn-sm">⬇️ Download PDF</button>
</div>

<!-- 🧾 EVERYTHING inside this div will be in the PDF -->
<div id="awardList">
    <div class="text-center">
        <h3>Govt. Graduate College Chishtian</h3>
        <h5>Award List</h5>
        <p>
            <strong>Teacher:</strong> <?php echo htmlspecialchars($teacher_name); ?> |
            <strong>Subject:</strong> <?php echo htmlspecialchars($subject_name); ?> |
            <strong>Year:</strong> <?php echo htmlspecialchars($admission_year); ?>
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Marks</th>
                <th>Roll No</th>
                <th>Marks</th>
                <th>Roll No</th>
                <th>Marks</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $colCount = 0;
            echo "<tr>";
            while ($row = mysqli_fetch_assoc($result)) {
                $roll_no = (int)$row['bise_roll_no'];
                $final_roll = $roll_no - $base;

                echo "<td>$final_roll</td><td></td>";
                $colCount += 2;
                if ($colCount % 6 == 0) echo "</tr><tr>";
            }
            while ($colCount % 6 != 0) {
                echo "<td></td>";
                $colCount++;
            }
            echo "</tr>";
            ?>
        </tbody>
    </table>
</div>

<script>
document.getElementById('downloadBtn').addEventListener('click', async function () {
    const { jsPDF } = window.jspdf;

    const teacher = "<?php echo preg_replace('/[^A-Za-z0-9]/', '_', $teacher_name); ?>";
    const subject = "<?php echo preg_replace('/[^A-Za-z0-9]/', '_', $subject_name); ?>";
    const year = "<?php echo $admission_year; ?>";
    const filename = `${teacher}_${subject}_${year}.pdf`;

    // Create jsPDF instance
    const pdf = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4'
    });

    // Header
    pdf.setFontSize(14);
    pdf.text("Govt. Graduate College Chishtian", 105, 15, { align: "center" });
    pdf.setFontSize(12);
    pdf.text("Award List", 105, 22, { align: "center" });

    pdf.setFontSize(10);
    pdf.text(`Teacher: <?php echo $teacher_name; ?>`, 15, 30);
    pdf.text(`Subject: <?php echo $subject_name; ?>`, 80, 30);
    pdf.text(`Year: <?php echo $admission_year; ?>`, 150, 30);

    // Collect roll numbers from HTML table
    const rows = [];
    document.querySelectorAll("#awardList table tbody tr").forEach(tr => {
        const cols = Array.from(tr.querySelectorAll("td")).map(td => td.innerText.trim());
        rows.push(cols);
    });

    const headers = [["Roll No", "Marks", "Roll No", "Marks", "Roll No", "Marks"]];

    // Create table with repeated headers & page numbers
    pdf.autoTable({
        head: headers,
        body: rows,
        startY: 35,
        margin: { left: 10, right: 10 },
        styles: { halign: "center", valign: "middle", lineWidth: 0.2, fontSize: 10 },
        headStyles: { fillColor: [230, 230, 230], textColor: 0, fontStyle: 'bold' },
        theme: "grid",
        didDrawPage: function (data) {
            const pageCount = pdf.internal.getNumberOfPages();
            const pageSize = pdf.internal.pageSize;
            const pageHeight = pageSize.height ? pageSize.height : pageSize.getHeight();
            pdf.setFontSize(9);
            pdf.text(`Page ${data.pageNumber} of ${pageCount}`, pageSize.width / 2, pageHeight - 5, { align: "center" });
        },
    });

    // ✅ Finally, download
    pdf.save(filename);
});
</script>



</body>
</html>


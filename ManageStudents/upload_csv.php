<?php

// NOTE TO SELF: YOU STOP HERE, FIX THE BATCH UPLOAD SUCCESS AND FAIL ANIMATION, TEST THIS CODE AND CONFIGURE

include "studentManage.php";
include "../db.php";

// ✅ Always use UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Check if file is uploaded
if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
    $fileName = $_FILES['csv_file']['tmp_name'];

    if ($_FILES['csv_file']['size'] > 0) {
        $file = fopen($fileName, "r");

        // Read the first row (headers) and skip it
        fgetcsv($file);

        $imported = 0;
        $failed   = 0;

        // ✅ Use prepared statement
        $stmt = $conn->prepare("INSERT INTO rfidtable_attendance 
            (studentnumber, rfid, firstname, surname, course) 
            VALUES (?, ?, ?, ?, ?)");

        while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
            // Debug: show what was read
            echo "<pre>ROW: ";
            print_r($row);
            echo "</pre>";

            if (count($row) < 5) {
                $failed++;
                continue;
            }

            $studentnumber  = trim($row[0]);
            $rfid           = trim($row[1]);
            $firstname      = trim($row[2]);
            $surname        = trim($row[3]);
            $course         = trim($row[4]);

            // Skip empty or broken rows
            if ($studentnumber === "" || $rfid === "" || $firstname === "" || $surname === "" || $course === "") {
                $failed++;
                continue;
            }

            // Bind and execute
            $stmt->bind_param("sssss", $studentnumber, $rfid, $firstname, $surname, $course);

            if ($stmt->execute()) {
                $imported++;
            } else {
                echo "<p style='color:red;'>Error on row: " . $conn->error . "</p>";
                $failed++;
            }
        }

        fclose($file);
        $stmt->close();
    } else {
        echo "<p style='color:red;'>CSV file is empty!</p>";
    }
} else {
    echo "<p style='color:red;'>No file uploaded!</p>";
}

$conn->close();
?>

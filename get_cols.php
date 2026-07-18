<?php
$conn = new mysqli('localhost', 'root', '', 'job_portal');
$res = $conn->query("SHOW COLUMNS FROM applications");
while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . "\n";
}
$conn->close();

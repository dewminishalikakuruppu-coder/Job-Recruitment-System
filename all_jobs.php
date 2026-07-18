<?php
$conn = new mysqli("localhost","root","","job_portal");

$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$category = isset($_GET['category']) ? trim($_GET['category']) : "";

$sql = "SELECT * FROM jobs WHERE 1=1";

if($search != ""){
    $sql .= " AND (
        LOWER(job_title) LIKE LOWER('%$search%')
        OR LOWER(job_category) LIKE LOWER('%$search%')
        OR LOWER(job_type) LIKE LOWER('%$search%')
    )";
}

if($category != ""){
    $sql .= " AND job_category='$category'";
}

$sql .= " ORDER BY id DESC";

$result = $conn->query($sql);
?>
```php
<?php

session_start();
include "db.php";

if(isset($_POST['job_title'])){

$company_name = isset($_SESSION['company_name']) && $_SESSION['company_name'] !== ''
    ? mysqli_real_escape_string($conn, $_SESSION['company_name'])
    : mysqli_real_escape_string($conn, $_POST['company_name'] ?? '');

$job_title = mysqli_real_escape_string($conn,$_POST['job_title']);
$job_category = mysqli_real_escape_string($conn,$_POST['job_category']);
$location = mysqli_real_escape_string($conn,$_POST['location']);
$job_type = mysqli_real_escape_string($conn,$_POST['job_type']);
$salary = mysqli_real_escape_string($conn,$_POST['salary']);
$deadline = mysqli_real_escape_string($conn,$_POST['deadline']);
$experience = mysqli_real_escape_string($conn,$_POST['experience']);
$vacancies = mysqli_real_escape_string($conn,$_POST['vacancies']);
$description = mysqli_real_escape_string($conn,$_POST['description']);
$requirements = mysqli_real_escape_string($conn,$_POST['requirements']);

$sql = "INSERT INTO jobs(

compay_name,
job_title,
job_category,
location,
job_type,
salary,
deadline,
experience,
vacancies,
description,
requirements

)

VALUES(

'$company_name',
'$job_title',
'$job_category',
'$location',
'$job_type',
'$salary',
'$deadline',
'$experience',
'$vacancies',
'$description',
'$requirements'

)";

if($conn->query($sql)){

echo "
<script>
alert('Job Posted Successfully');
window.location='home.php';
</script>
";

}else{

echo 'Database Error : ' . $conn->error;

}

}else{

echo 'Invalid Request';

}

?>
```

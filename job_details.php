<!-- CREATE NEW FILE -->

<!-- job_details.php -->

<?php

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "job_portal"
);

$id = $_GET['id'];

$sql = "SELECT * FROM jobs
        WHERE id='$id'
        AND (deadline >= CURDATE() OR deadline IS NULL OR TRIM(deadline) = '')";

$result = $conn->query($sql);

if($result->num_rows == 0){
    die("<h2>This job has expired or does not exist.</h2>
         <br><a href='home.php'>← Back to Home</a>");
}

$row = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Job Details</title>

<style>

body{

    font-family:Arial;
    background:#0f172a;
    color:white;
    padding:40px;
}

.box{

    background:#1e293b;
    padding:30px;
    border-radius:20px;
}

h1{

    margin-bottom:20px;
}

p{

    margin:15px 0;
    color:#cbd5e1;
}

span{

    color:#ffb347;
    font-weight:bold;
}

button{

    margin-top:20px;

    padding:12px 20px;

    border:none;

    border-radius:10px;

    background:#ff6a00;

    color:white;

    cursor:pointer;
}

a{

    text-decoration:none;
}

</style>

</head>

<body>

<div class="box">

    <h1>
        <?php echo $row['job_title']; ?>
    </h1>
<p>
<span>Company :</span>

<?php echo $row['compay_name']; ?>

</p>
    <p>
        <span>Category :</span>

        <?php echo $row['job_category']; ?>
    </p>

    <p>
        <span>Location :</span>

        <?php echo $row['location']; ?>
    </p>

    <p>
        <span>Job Type :</span>

        <?php echo $row['job_type']; ?>
    </p>

    <p>
        <span>Salary :</span>

        <?php echo $row['salary']; ?>
    </p>

    <p>
        <span>Deadline :</span>

        <?php echo $row['deadline']; ?>
    </p>

    <p>
        <span>Experience :</span>

        <?php echo $row['experience']; ?>
    </p>

    <p>
        <span>Vacancies :</span>

        <?php echo $row['vacancies']; ?>
    </p>

    <p>
        <span>Description :</span>

        <?php echo $row['description']; ?>
    </p>

    <p>
        <span>Requirements :</span>

        <?php echo $row['requirements']; ?>
    </p>

    <a href="home.php">

        <button>
            Back To Home
        </button>

    </a>

</div>

</body>

</html>
<?php

session_start();
include 'db.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM companies WHERE email='$email'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){

        $row = mysqli_fetch_assoc($result);

        if(password_verify($password, $row['password'])){

            $_SESSION['company_id'] = $row['id'];
            $_SESSION['company_name'] = $row['company_name'];
            $redirectTo = isset($_POST['redirect']) && $_POST['redirect'] !== '' ? $_POST['redirect'] : 'home.php';

            echo "
            <script>
                alert('Login Successful!');
                window.location='$redirectTo';
		
            </script>
            ";
            exit();

        }else{

            echo "
            <script>
                alert('Incorrect Password!');
                window.location='company_login.php';
            </script>
            ";
            exit();

        }

    }else{

        echo "
        <script>
            alert('Account Not Found!');
            window.location='company_login.php';
        </script>
        ";
        exit();

    }

}else{

    header("Location: company_login.php");
    exit();

}

?>
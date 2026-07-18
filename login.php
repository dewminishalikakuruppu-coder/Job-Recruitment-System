<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Company Login - Job Portal</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial, sans-serif;
}

body{
    background:#f5f7fb;
}

.container{
    display:flex;
    min-height:100vh;
}

/* LEFT SIDE */

.left{
    width:40%;
    background:linear-gradient(135deg,#0b2a4a,#1e5aa8);
    color:white;
    padding:60px;
    position:relative;
    overflow:hidden;
}

.left::before{
    content:"";
    position:absolute;
    width:600px;
    height:600px;
    background:rgba(255,255,255,0.1);
    border-radius:50%;
    top:-150px;
    right:-150px;
}

.left::after{
    content:"";
    position:absolute;
    width:400px;
    height:400px;
    background:rgba(255,255,255,0.05);
    border-radius:50%;
    bottom:-100px;
    left:-100px;
}

.logo{
    font-size:24px;
    font-weight:bold;
    margin-bottom:40px;
    display:flex;
    align-items:center;
    gap:10px;
}

.logo-icon{
    color:#facc15;
}

.left h1{
    font-size:42px;
    margin-bottom:20px;
}

.left p{
    font-size:16px;
    line-height:1.8;
    margin-bottom:30px;
}

.feature{
    display:flex;
    align-items:center;
    margin-bottom:25px;
}

.feature i{
    font-size:20px;
    width:50px;
    height:50px;
    background:rgba(255,255,255,0.2);
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    margin-right:15px;
}

/* RIGHT SIDE */

.right{
    width:60%;
    display:flex;
    justify-content:center;
    align-items:center;
    background:#f5f7fb;
}

.form-box{
    width:420px;
    background:white;
    padding:35px;
    border-radius:15px;
    box-shadow:0 5px 20px rgba(0,0,0,0.1);
    text-align:center;
}

.top-icon{
    width:70px;
    height:70px;
    background:#e8f0ff;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    margin:auto;
    margin-bottom:15px;
    font-size:28px;
    color:#1e5aa8;
}

.form-box h2{
    margin-bottom:10px;
}

.form-box p{
    color:#666;
    margin-bottom:20px;
}

.input-group{
    position:relative;
    margin-bottom:15px;
}

.input-group i{
    position:absolute;
    left:12px;
    top:14px;
    color:#888;
}

.input-group input{
    width:100%;
    padding:12px 12px 12px 40px;
    border:1px solid #ccc;
    border-radius:6px;
    outline:none;
}

.input-group input:focus{
    border-color:#1e5aa8;
}

.options{
    display:flex;
    justify-content:space-between;
    align-items:center;
    font-size:14px;
    margin-bottom:15px;
}

.options a{
    text-decoration:none;
    color:#1e5aa8;
}

button{
    width:100%;
    padding:12px;
    border:none;
    border-radius:6px;
    background:#2c4a73;
    color:white;
    font-size:16px;
    cursor:pointer;
}

button:hover{
    background:#1f3555;
}

.signup{
    margin-top:15px;
    font-size:14px;
}

.signup a{
    text-decoration:none;
    color:#1e5aa8;
    font-weight:bold;
}

</style>
</head>

<body>

<div class="container">

    <!-- LEFT SIDE -->

    <div class="left">

        <div class="logo">
            <i class="fa fa-briefcase logo-icon"></i> <span>JobNest</span>
        </div>

        <h1>Welcome Back!</h1>

        <p>
            Login to your company account and manage
            jobs, applications and recruitment easily.
        </p>

        <div class="feature">
            <i class="fa fa-briefcase"></i>
            <div>
                <b>Manage Job Posts</b><br>
                Create and update vacancies
            </div>
        </div>

        <div class="feature">
            <i class="fa fa-users"></i>
            <div>
                <b>View Applicants</b><br>
                Track candidate applications
            </div>
        </div>

        <div class="feature">
            <i class="fa fa-chart-line"></i>
            <div>
                <b>Grow Your Business</b><br>
                Hire talented employees
            </div>
        </div>

    </div>

    <!-- RIGHT SIDE -->

    <div class="right">

        <div class="form-box">

            <div class="top-icon">
                <i class="fa fa-building"></i>
            </div>

            <h2>Login Company</h2>
            <p>Login to continue</p>

            <form action="company_login_process.php" method="POST">

                <div class="input-group">
                    <i class="fa fa-envelope"></i>
                    <input type="email"
                           name="email"
                           placeholder="Email Address"
                           required>
                </div>

                <div class="input-group">
                    <i class="fa fa-lock"></i>
                    <input type="password"
                           name="password"
                           placeholder="Password"
                           required>
                </div>

                <div class="options">

                    <label>
                        <input type="checkbox">
                        Remember Me
                    </label>

                    <a href="forgot_password.php?type=company">Forgot Password?</a>

                </div>

                <button type="submit">
                    Login
                </button>

                <p class="signup">
                    Don't have an account?
                    <a href="company_signup.php">Sign Up</a>
                </p>

            </form>

        </div>

    </div>

</div>

<script src='assets/toggle_password.js'></script>
</body>
</html>

<form action="company_login_process.php" method="POST">

    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_GET['redirect'] ?? 'home.php', ENT_QUOTES); ?>">

    <input type="password" name="password" placeholder="Password" required>

    <p style="margin-top:12px;text-align:right;">
        <a href="forgot_password.php?type=company">Forgot Password?</a>
    </p>

    <button type="submit">Login</button>

</form>

<p style="margin-top:12px;text-align:center;">
    Don't have an account? <a href="company_signup.php">Sign Up</a>
</p>

<script src="assets/validation.js"></script>

<?php
session_start();
require_once 'db.php';

// Check if company is logged in
if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$company_name = $_SESSION['company_name'];

// Check for cancel status from PayHere
if (isset($_GET['payment_status']) && $_GET['payment_status'] == 'cancelled') {
    $error = "Payment was cancelled. Please try again.";
}

// Get payment parameters
$plan = isset($_GET['plan']) ? $_GET['plan'] : 'Premium';
$method = isset($_POST['method']) ? $_POST['method'] : (isset($_GET['method']) ? $_GET['method'] : 'card');

// Payment plans
$plans = [
    'Premium' => ['price' => 1500, 'validity' => 30, 'jobs' => 5],
    'Gold' => ['price' => 3000, 'validity' => 90, 'jobs' => 20],
    'Platinum' => ['price' => 5000, 'validity' => 180, 'jobs' => 999]
];

$selected_plan = $plans[$plan] ?? $plans['Premium'];
$plan_price = $selected_plan['price'];
$plan_validity = $selected_plan['validity'];
$plan_jobs = $selected_plan['jobs'];

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $submitted_method = isset($_POST['method']) ? $_POST['method'] : 'card';
    $method = $submitted_method;

    if ($method == 'card') {
        // Fetch company email for pre-populating PayHere billing details
        $company_q = $conn->query("SELECT email FROM companies WHERE id='$company_id'");
        $company_email = 'company@example.com';
        if ($company_q && $company_q->num_rows > 0) {
            $company_email = $company_q->fetch_assoc()['email'];
        }

        $payment_date = date('Y-m-d H:i:s');
        $transaction_id = 'PAYINIT-' . strtoupper(uniqid());

        $sql = "INSERT INTO payments (company_id, plan_type, amount, method, status, payment_date, transaction_id) 
                VALUES ('$company_id', '$plan', '$plan_price', 'card', 'pending', '$payment_date', '$transaction_id')";

        if ($conn->query($sql)) {
            $order_id = $conn->insert_id;
            
            // Build absolute URLs for return, cancel, and notify
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];
            $uri = $_SERVER['REQUEST_URI'];
            $dir = dirname($uri);
            // Replace backslashes for Windows path handling if any
            $dir = str_replace('\\', '/', $dir);
            $base_url = $protocol . '://' . $host . $dir;
            
            $return_url = $base_url . "/payment_success.php?order_id=" . $order_id;
            $cancel_url = $base_url . "/payment.php?plan=" . urlencode($plan) . "&payment_status=cancelled";
            $notify_url = $base_url . "/payhere_ipn.php";
            
            // Generate PayHere MD5 Hash
            $merchant_id = PAYHERE_MERCHANT_ID;
            $merchant_secret = PAYHERE_MERCHANT_SECRET;
            $currency = "LKR";
            $hash = strtoupper(
                md5(
                    $merchant_id . 
                    $order_id . 
                    number_format($plan_price, 2, '.', '') . 
                    $currency . 
                    strtoupper(md5($merchant_secret))
                )
            );
            
            // Set variables to initiate HTML form auto-submission
            $initiating_payhere = true;
            $payhere_data = [
                'action_url' => PAYHERE_IS_SANDBOX ? 'https://sandbox.payhere.lk/pay/checkout' : 'https://www.payhere.lk/pay/checkout',
                'merchant_id' => $merchant_id,
                'return_url' => $return_url,
                'cancel_url' => $cancel_url,
                'notify_url' => $notify_url,
                'order_id' => $order_id,
                'items' => "$plan Membership Plan",
                'currency' => $currency,
                'amount' => number_format($plan_price, 2, '.', ''),
                'first_name' => $company_name,
                'last_name' => 'Company',
                'email' => $company_email,
                'phone' => '0771234567',
                'address' => 'Sri Lanka',
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'hash' => $hash
            ];
        } else {
            $error = "Failed to initialize payment. Please try again.";
        }
    } else if ($method == 'slip') {
        $slip_path = null;
        if (isset($_FILES['payment_slip']) && $_FILES['payment_slip']['error'] == 0) {
            $file = $_FILES['payment_slip'];
            $upload_dir = 'uploads/payment_slips/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];

            if (in_array(strtolower($file_ext), $allowed_ext)) {
                $file_name = 'slip_' . $company_id . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    $slip_path = $file_path;
                }
            }
        }

        $payment_date = date('Y-m-d H:i:s');
        $transaction_id = 'SLIP-' . strtoupper(uniqid());
        $sql = "INSERT INTO payments (company_id, plan_type, amount, method, status, payment_date, slip_path, transaction_id) 
                VALUES ('$company_id', '$plan', '$plan_price', 'slip', 'pending', '$payment_date', " . ($slip_path ? "'$slip_path'" : "NULL") . ", '$transaction_id')";

        if ($conn->query($sql)) {
            $company_name_safe = mysqli_real_escape_string($conn, $company_name);
            $conn->query("INSERT INTO admin_notifications (title, message) VALUES ('New payment slip', 'A new payment slip was uploaded for $company_name_safe for the $plan plan.')");
            $_SESSION['success_message'] = 'Payment slip uploaded successfully! Your payment will be verified within 24 hours.';
            header("Location: companys.php");
            exit();
        }
    }
}

// Check if we need to auto-submit PayHere payment
if (isset($initiating_payhere) && $initiating_payhere) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Redirecting to Secure Payment Gateway...</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <style>
            body {
                background: linear-gradient(135deg, #eef2ff, #dbeafe);
                color: #1e293b;
                min-height: 100vh;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                font-family: 'Arial', sans-serif;
                margin: 0;
            }
            .loader-container {
                text-align: center;
                background: white;
                border-radius: 16px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
                max-width: 400px;
                width: 90%;
            }
            .spinner {
                border: 4px solid #f3f3f3;
                border-top: 4px solid #2563eb;
                border-radius: 50%;
                width: 50px;
                height: 50px;
                animation: spin 1s linear infinite;
                margin: 0 auto 20px;
            }
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            h2 {
                color: #0f172a;
                font-size: 1.25rem;
                margin-bottom: 10px;
            }
            p {
                color: #64748b;
                font-size: 0.95rem;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <div class="loader-container">
            <div class="spinner"></div>
            <h2>Connecting to PayHere</h2>
            <p>Please wait while we redirect you to the secure payment page...</p>
            <form id="payhere-form" method="POST" action="<?php echo htmlspecialchars($payhere_data['action_url']); ?>">
                <?php foreach ($payhere_data as $key => $val): if ($key === 'action_url') continue; ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
                <?php endforeach; ?>
                <button type="submit" style="background:#2563eb;color:white;border:none;padding:10px 20px;border-radius:8px;font-weight:bold;cursor:pointer;">Click here if not redirected</button>
            </form>
        </div>
        <script>
            document.getElementById('payhere-form').submit();
        </script>
    </body>
    </html>
    <?php
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Payment - Job Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #eef2ff, #dbeafe);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .payment-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            max-width: 520px;
            width: 100%;
            overflow: hidden;
        }

        .payment-header {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            padding: 16px 18px;
            text-align: center;
        }

        .payment-header h1 {
            font-size: 1.3rem;
            margin-bottom: 6px;
        }

        .plan-summary {
            background: rgba(255,255,255,0.08);
            padding: 10px;
            border-radius: 8px;
            margin-top: 12px;
        }

        .plan-summary-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 0.9rem;
        }

        .plan-summary-row.total {
            border-top: 1px solid rgba(255,255,255,0.12);
            padding-top: 8px;
            margin-top: 8px;
            font-weight: 700;
            font-size: 1rem;
        }

        .payment-body {
            padding: 18px 18px;
        }

        .payment-method-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 18px;
        }

        .method-tab {
            padding: 8px;
            border: 1.5px solid #632c50;
            border-radius: 10px;
            cursor: pointer;
            text-align: center;
            transition: 0.2s;
            background: white;
            font-size: 0.95rem;
        }

        .method-tab:hover {
            border-color: #2563eb;
            background: #f8fafc;
        }

        .method-tab.active {
            border-color: #2563eb;
            background: #f0f9ff;
            color: #2563eb;
            font-weight: 600;
        }

        .method-tab i {
            font-size: 1.15rem;
            display: block;
            margin-bottom: 6px;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #0f172a;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        .file-upload {
            border: 2px dashed #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
            font-size: 0.95rem;
        }

        .file-upload:hover {
            border-color: #2563eb;
            background: #f8fafc;
        }

        .file-upload i {
            font-size: 1.4rem;
            color: #2563eb;
            display: block;
            margin-bottom: 8px;
        }

        .file-upload input[type="file"] {
            display: none;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .error-message.show {
            display: block;
        }

        .submit-btn {
            width: 100%;
            padding: 10px 12px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 0.98rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            margin-top: 14px;
        }

        .submit-btn:hover {
            background: #1d4ed8;
        }

        .back-link {
            text-align: center;
            margin-top: 12px;
        }

        .back-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .info-box {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            padding: 10px;
            border-radius: 8px;
            margin-top: 12px;
            font-size: 0.9rem;
            color: #1e40af;
        }

        @media (max-width: 600px) {
            .payment-header {
                padding: 20px;
            }

            .payment-body {
                padding: 20px;
            }

            .payment-method-selector {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <!-- HEADER -->
        <div class="payment-header">
            <h1>Complete Payment</h1>
            <p><?php echo htmlspecialchars($company_name); ?></p>
            
            <div class="plan-summary">
                <div class="plan-summary-row">
                    <span>Plan: <strong><?php echo $plan; ?> Member</strong></span>
                    <span><?php echo $plan_jobs == 999 ? 'Unlimited' : $plan_jobs; ?> Jobs</span>
                </div>
                <div class="plan-summary-row">
                    <span>Validity:</span>
                    <span><?php echo $plan_validity; ?> Days</span>
                </div>
                <div class="plan-summary-row total">
                    <span>Total Amount:</span>
                    <span>LKR <?php echo number_format($plan_price); ?></span>
                </div>
            </div>
        </div>

        <!-- BODY -->
        <div class="payment-body">
            <?php if (isset($error)): ?>
            <div class="error-message show">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- METHOD SELECTOR -->
            <div class="payment-method-selector">
                <div class="method-tab active" onclick="switchMethod('card', this)">
                    <i class="fas fa-credit-card"></i>
                    Card / Mobile Pay (PayHere)
                </div>
                <div class="method-tab" onclick="switchMethod('slip', this)">
                    <i class="fas fa-file-upload"></i>
                    Payment Slip
                </div>
            </div>

            <!-- CARD PAYMENT FORM -->
            <form method="POST" class="form-section active" id="card-form">
                <input type="hidden" name="method" value="card">

                <div style="text-align: center; padding: 15px 0;">
                    <p style="margin-bottom: 12px; font-weight: 600; color: #475569;">Pay securely using PayHere Payment Gateway</p>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 20px; display: flex; flex-direction: column; align-items: center; gap: 10px;">
                        <i class="fas fa-shield-alt" style="font-size: 2.2rem; color: #2563eb;"></i>
                        <span style="font-size: 1rem; font-weight: bold; color: #0f172a;">100% Secure Transaction</span>
                        <span style="font-size: 0.88rem; color: #64748b; text-align: center; line-height: 1.5;">You will be redirected to the secure PayHere payment gateway to complete your payment. Supports Visa, MasterCard, American Express, eZ Cash, mCash, Genie, and major Sri Lankan internet banking portals.</span>
                    </div>
                </div>

                <div class="info-box">
                    <i class="fas fa-lock"></i> <strong>PayHere Secure:</strong> Your card details are handled exclusively by PayHere and never touch our servers.
                </div>

                <button type="submit" class="submit-btn"><i class="fas fa-external-link-alt"></i> Proceed to Secure Payment</button>
            </form>

            <!-- SLIP UPLOAD FORM -->
            <form method="POST" enctype="multipart/form-data" class="form-section" id="slip-form">
                <input type="hidden" name="method" value="slip">

                <div class="form-group">
                    <label>Bank Transfer Details</label>
                    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <p><strong>Bank:</strong> Commercial Bank of Sri Lanka</p>
                        <p><strong>Account:</strong> Job Portal (Pvt) Ltd</p>
                        <p><strong>Account No:</strong> 1234567890</p>
                        <p><strong>Amount:</strong> LKR <?php echo number_format($plan_price); ?></p>
                    </div>
                </div>

                <div class="form-group">
                    <label>Upload Payment Slip</label>
                    <div class="file-upload" onclick="document.getElementById('slip-input').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p><strong>Click to upload</strong> or drag and drop</p>
                        <p style="font-size: 0.85rem; color: #64748b;">JPG, PNG or PDF (Max 5MB)</p>
                        <input type="file" id="slip-input" name="payment_slip" accept=".jpg,.jpeg,.png,.pdf" required onchange="updateFileName(this)">
                    </div>
                    <div id="file-name" style="margin-top: 10px; color: #64748b;"></div>
                </div>

                <div class="form-group">
                    <label>Reference Number</label>
                    <input type="text" name="reference" placeholder="Transaction reference number (optional)">
                </div>

                <div class="info-box">
                    <i class="fas fa-info-circle"></i> <strong>Note:</strong> Your payment will be verified within 24 hours. Once approved, you can immediately start posting jobs.
                </div>

                <button type="submit" class="submit-btn">Upload Payment Slip</button>
            </form>

            <div class="back-link">
                <a href="company_membership.php">← Back to Membership Plans</a>
            </div>
        </div>
    </div>

    <script>
        function switchMethod(method, element) {
            // Update tabs
            document.querySelectorAll('.method-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            element.classList.add('active');

            // Update forms
            document.querySelectorAll('.form-section').forEach(form => {
                form.classList.remove('active');
            });

            if (method === 'card') {
                document.getElementById('card-form').classList.add('active');
            } else {
                document.getElementById('slip-form').classList.add('active');
            }
        }

        function updateFileName(input) {
            const fileName = input.files[0]?.name || '';
            document.getElementById('file-name').textContent = fileName ? '✓ Selected: ' + fileName : '';
        }

        // Drag and drop for file upload
        const fileUpload = document.querySelector('.file-upload');
        if (fileUpload) {
            fileUpload.addEventListener('dragover', (e) => {
                e.preventDefault();
                fileUpload.style.background = '#e0e7ff';
            });

            fileUpload.addEventListener('dragleave', () => {
                fileUpload.style.background = '';
            });

            fileUpload.addEventListener('drop', (e) => {
                e.preventDefault();
                document.getElementById('slip-input').files = e.dataTransfer.files;
                updateFileName(document.getElementById('slip-input'));
                fileUpload.style.background = '';
            });
        }

        // Format card number
        const cardInput = document.querySelector('input[name="card_number"]');
        if (cardInput) {
            cardInput.addEventListener('input', function() {
                this.value = this.value.replace(/\s+/g, '').replace(/(\d{4})/g, '$1 ').trim();
            });
        }
    </script>
</body>
</html>

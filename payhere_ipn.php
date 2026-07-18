<?php
require_once 'db.php';

// Log the incoming request details for debugging
$log_data = "Date: " . date('Y-m-d H:i:s') . "\n";
$log_data .= "POST Data: " . print_r($_POST, true) . "\n";
file_put_contents('uploads/payhere_ipn_log.txt', $log_data, FILE_APPEND);

// Ensure the request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo "Bad Request";
    exit();
}

$merchant_id         = $_POST['merchant_id'] ?? '';
$order_id            = $_POST['order_id'] ?? '';
$payment_id          = $_POST['payment_id'] ?? '';
$payhere_amount      = $_POST['payhere_amount'] ?? '';
$payhere_currency    = $_POST['payhere_currency'] ?? '';
$status_code         = $_POST['status_code'] ?? '';
$md5sig              = $_POST['md5sig'] ?? '';

// Re-generate local MD5 signature for verification
$merchant_secret = PAYHERE_MERCHANT_SECRET;
$local_md5sig = strtoupper(
    md5(
        $merchant_id . 
        $order_id . 
        $payhere_amount . 
        $payhere_currency . 
        $status_code . 
        strtoupper(md5($merchant_secret))
    )
);

// Verify signature matching and merchant ID matching
if (($local_md5sig === $md5sig) && ($merchant_id === PAYHERE_MERCHANT_ID)) {
    
    // Status Code 2 means successful payment
    if ($status_code == 2) {
        
        $order_id_safe = intval($order_id);
        
        // Fetch payment details
        $payment_query = $conn->query("SELECT * FROM payments WHERE id = '$order_id_safe'");
        if ($payment_query && $payment_query->num_rows > 0) {
            $payment_data = $payment_query->fetch_assoc();
            
            // Proceed only if the status is not already completed
            if ($payment_data['status'] !== 'completed' && $payment_data['status'] !== 'verified') {
                $plan = $payment_data['plan_type'];
                
                // Expiry date calculation based on plan validity
                $plans = [
                    'Premium' => ['validity' => 30],
                    'Gold' => ['validity' => 90],
                    'Platinum' => ['validity' => 180]
                ];
                $selected_plan = $plans[$plan] ?? $plans['Premium'];
                $validity = $selected_plan['validity'];
                $expiry_date = date('Y-m-d', strtotime("+$validity days"));
                
                $payment_id_safe = $conn->real_escape_string($payment_id);
                
                // Update payment record in database
                $update_sql = "UPDATE payments 
                               SET status = 'completed', 
                                   expiry_date = '$expiry_date', 
                                   transaction_id = '$payment_id_safe', 
                                   verified_at = NOW() 
                               WHERE id = '$order_id_safe'";
                               
                if ($conn->query($update_sql)) {
                    // Log success
                    file_put_contents('uploads/payhere_ipn_log.txt', "Order ID {$order_id} successfully verified and activated.\n", FILE_APPEND);
                    
                    // Notify Admin
                    $company_id = $payment_data['company_id'];
                    $company_query = $conn->query("SELECT company_name FROM companies WHERE id = '$company_id'");
                    $company_name = ($company_query && $company_query->num_rows > 0) ? $company_query->fetch_assoc()['company_name'] : 'Company';
                    $company_name_safe = $conn->real_escape_string($company_name);
                    
                    $conn->query("INSERT INTO admin_notifications (title, message) 
                                  VALUES ('PayHere Payment Verified', 'Payment for $plan plan was successfully verified and activated for $company_name_safe via PayHere IPN.')");
                } else {
                    file_put_contents('uploads/payhere_ipn_log.txt', "Database update failed for Order ID {$order_id}: " . $conn->error . "\n", FILE_APPEND);
                }
            } else {
                file_put_contents('uploads/payhere_ipn_log.txt', "Order ID {$order_id} is already processed.\n", FILE_APPEND);
            }
        } else {
            file_put_contents('uploads/payhere_ipn_log.txt', "Order ID {$order_id} not found in database.\n", FILE_APPEND);
        }
    } else {
        // Payment was failed, cancelled or chargedback
        $order_id_safe = intval($order_id);
        $status_label = 'failed';
        if ($status_code == 0) $status_label = 'pending';
        elseif ($status_code == -1) $status_label = 'cancelled';
        elseif ($status_code == -2) $status_label = 'failed';
        elseif ($status_code == -3) $status_label = 'chargedback';
        
        $conn->query("UPDATE payments SET status = 'rejected', rejection_reason = 'PayHere status: $status_label' WHERE id = '$order_id_safe'");
        file_put_contents('uploads/payhere_ipn_log.txt', "Order ID {$order_id} marked as rejected. Status code: {$status_code} ({$status_label})\n", FILE_APPEND);
    }
    
    echo "OK";
} else {
    file_put_contents('uploads/payhere_ipn_log.txt', "Signature verification failed for Order ID {$order_id}. Signature received: {$md5sig}, calculated: {$local_md5sig}\n", FILE_APPEND);
    http_response_code(400);
    echo "Invalid Signature";
}
?>

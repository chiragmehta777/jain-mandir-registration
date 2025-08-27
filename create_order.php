<?php
// Start output buffering
ob_start();

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to send JSON response
function sendJsonResponse($success, $message = '', $data = []) {
    // Clear any previous output
    ob_clean();
    
    // Set headers
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    // Log the response for debugging
    error_log("Sending JSON response: " . json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]));
    
    // Send response
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    
    // End output buffering and flush
    ob_end_flush();
    exit;
}

try {
    // Get POST data
    $raw_data = file_get_contents('php://input');
    error_log("Received POST data: " . $raw_data);
    
    $data = json_decode($raw_data, true);
    
    if (!$data) {
        throw new Exception("Invalid JSON data received");
    }
    
    if (!isset($data['amount']) || !isset($data['currency'])) {
        throw new Exception("Missing required parameters");
    }

    // Razorpay configuration
    $api_key = "rzp_test_uDl2TbqbSXvrJh";
    $api_secret = "fulJ49PS5GRgGNJO18Eqj7nI";
    
    // Create order data
    $order_data = array(
        'receipt'         => 'receipt_' . time(),
        'amount'          => $data['amount'],
        'currency'        => $data['currency'],
        'payment_capture' => 1
    );
    
    // Initialize cURL
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
    curl_setopt($ch, CURLOPT_USERPWD, $api_key . ":" . $api_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    // Execute cURL request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        throw new Exception("Failed to create Razorpay order: " . $response);
    }
    
    $result = json_decode($response, true);
    if (!isset($result['id'])) {
        throw new Exception("Invalid response from Razorpay");
    }
    
    sendJsonResponse(true, 'Order created successfully', [
        'order_id' => $result['id']
    ]);

} catch (Exception $e) {
    error_log("Exception caught: " . $e->getMessage());
    sendJsonResponse(false, $e->getMessage());
} catch (Error $e) {
    error_log("PHP Error caught: " . $e->getMessage());
    sendJsonResponse(false, "PHP Error: " . $e->getMessage());
} finally {
    // End output buffering
    ob_end_flush();
}
?> 
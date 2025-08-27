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
    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "neemuch_mandir";

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    // Razorpay configuration
    $api_key = "rzp_test_uDl2TbqbSXvrJh";
    $api_secret = "fulJ49PS5GRgGNJO18Eqj7nI";

    // Function to verify payment signature
    function verifyPaymentSignature($order_id, $payment_id, $signature) {
        global $api_secret;
        $generated_signature = hash_hmac('sha256', $order_id . '|' . $payment_id, $api_secret);
        return hash_equals($generated_signature, $signature);
    }

    // Function to update payment status
    function updatePaymentStatus($conn, $order_id, $payment_id, $signature) {
        // Verify payment signature
        if (!verifyPaymentSignature($order_id, $payment_id, $signature)) {
            throw new Exception('Invalid payment signature');
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update payment status in database
            $sql = "UPDATE registrations SET 
                    payment_status = 'completed',
                    payment_id = ?,
                    payment_date = NOW()
                    WHERE order_id = ?";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Error preparing statement: " . $conn->error);
            }
            
            $stmt->bind_param("ss", $payment_id, $order_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating payment status: " . $stmt->error);
            }
            
            if ($stmt->affected_rows === 0) {
                throw new Exception("No registration found with the given order ID");
            }
            
            // Get registration number for response
            $sql = "SELECT registration_no FROM registrations WHERE order_id = ?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Error preparing statement: " . $conn->error);
            }
            
            $stmt->bind_param("s", $order_id);
            if (!$stmt->execute()) {
                throw new Exception("Error fetching registration number: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if (!$row) {
                throw new Exception("Registration not found");
            }
            
            // Commit transaction
            $conn->commit();
            
            return [
                'success' => true,
                'message' => 'Payment status updated successfully',
                'data' => [
                    'registration_no' => $row['registration_no']
                ]
            ];
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            throw $e;
        }
    }

    // Handle the POST request
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Get raw POST data
        $raw_data = file_get_contents('php://input');
        error_log("Received POST data: " . $raw_data);
        
        $data = json_decode($raw_data, true);
        
        if (!$data) {
            throw new Exception("Invalid JSON data received");
        }
        
        if (!isset($data['order_id']) || !isset($data['payment_id']) || !isset($data['signature'])) {
            throw new Exception("Missing required parameters");
        }
        
        $response = updatePaymentStatus(
            $conn,
            $data['order_id'],
            $data['payment_id'],
            $data['signature']
        );
        
        sendJsonResponse(true, $response['message'], $response['data']);
    } else {
        sendJsonResponse(false, 'Invalid request method');
    }

} catch (Exception $e) {
    error_log("Exception caught: " . $e->getMessage());
    sendJsonResponse(false, $e->getMessage());
} catch (Error $e) {
    error_log("PHP Error caught: " . $e->getMessage());
    sendJsonResponse(false, "PHP Error: " . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
    // End output buffering
    ob_end_flush();
}
?> 
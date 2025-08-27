<?php
// Start output buffering
ob_start();

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to handle errors
function handleError($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => "PHP Error: $errstr"
    ]);
    exit;
}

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

// Set error handler
set_error_handler('handleError');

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

    // Function to handle file upload
    function handleFileUpload($file) {
        if (!isset($file) || !is_array($file)) {
            return '';
        }

        $target_dir = __DIR__ . "/uploads/";
        if (!file_exists($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                throw new Exception("Failed to create upload directory");
            }
        }
        
        // Get file extension from mime type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file["tmp_name"]);
        finfo_close($finfo);
        
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif'
        ];
        
        $file_extension = $extensions[$mime_type] ?? 'jpg';
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            return "uploads/" . $new_filename;
        }
        
        error_log("Failed to move uploaded file. Error: " . error_get_last()['message']);
        return '';
    }

    // Function to generate registration number
    function generateRegistrationNumber($conn) {
        $sql = "SELECT MAX(CAST(SUBSTRING(registration_no, 4) AS UNSIGNED)) as max_num FROM registrations";
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("Error generating registration number: " . $conn->error);
        }
        $row = $result->fetch_assoc();
        $next_num = ($row['max_num'] ?? 0) + 1;
        return 'NMH' . str_pad($next_num, 5, '0', STR_PAD_LEFT);
    }

    // Function to verify payment signature
    function verifyPaymentSignature($order_id, $payment_id, $signature) {
        $api_secret = "fulJ49PS5GRgGNJO18Eqj7nI";
        $generated_signature = hash_hmac('sha256', $order_id . '|' . $payment_id, $api_secret);
        return hash_equals($generated_signature, $signature);
    }

    // Function to save registration data
    function saveRegistration($conn, $data) {
        // Validate required fields
        $required_fields = ['main_fullname', 'main_mobile', 'main_email', 'main_gender', 'main_dob', 'main_food', 'payment_id', 'order_id', 'signature'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                throw new Exception("Missing required field: " . $field);
            }
        }

        // Verify payment signature
        if (!verifyPaymentSignature($data['order_id'], $data['payment_id'], $data['signature'])) {
            throw new Exception("Invalid payment signature");
        }

        // Generate registration number
        $registration_no = generateRegistrationNumber($conn);
        
        // Handle file upload if photo is present
        $photo_path = '';
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            $photo_path = handleFileUpload($_FILES['main_image']);
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert main registration
            $sql = "INSERT INTO registrations (
                registration_type, registration_no, main_fullname, main_mobile, main_whatsapp,
                main_email, main_gender, main_dob, main_food, main_address, main_place,
                main_pincode, main_state, main_blood_group, main_image, main_vehicle,
                main_arrival_date, main_departure_date, total_payment, payment_status, payment_id, order_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, ?)";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Error preparing statement: " . $conn->error);
            }

            $stmt->bind_param(
                "ssssssssssssssssssdss",
                $data['registration_type'],
                $registration_no,
                $data['main_fullname'],
                $data['main_mobile'],
                $data['main_whatsapp'],
                $data['main_email'],
                $data['main_gender'],
                $data['main_dob'],
                $data['main_food'],
                $data['main_address'],
                $data['main_place'],
                $data['main_pincode'],
                $data['main_state'],
                $data['main_blood_group'],
                $photo_path,
                $data['main_vehicle'],
                $data['main_arrival_date'],
                $data['main_departure_date'],
                $data['total_payment'],
                $data['payment_id'],
                $data['order_id']
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error saving main registration: " . $stmt->error);
            }
            
            $main_id = $conn->insert_id;
            
            // Handle additional members if any
            if (isset($data['members'])) {
                $members = json_decode($data['members'], true);
                if (is_array($members)) {
                    foreach ($members as $index => $member) {
                        // Handle member photo if present
                        $member_photo_path = '';
                        if (isset($_FILES["member_photos"]) && isset($_FILES["member_photos"]["name"][$index])) {
                            $member_photo = [
                                "name" => $_FILES["member_photos"]["name"][$index],
                                "type" => $_FILES["member_photos"]["type"][$index],
                                "tmp_name" => $_FILES["member_photos"]["tmp_name"][$index],
                                "error" => $_FILES["member_photos"]["error"][$index],
                                "size" => $_FILES["member_photos"]["size"][$index]
                            ];
                            
                            if ($member_photo["error"] === UPLOAD_ERR_OK) {
                                $member_photo_path = handleFileUpload($member_photo);
                                error_log("Member photo uploaded successfully: " . $member_photo_path);
                            } else {
                                error_log("Error uploading member photo: " . $member_photo["error"]);
                            }
                        }

                        // Insert additional member
                        $member_reg_no = $registration_no . '-' . ($index + 1);
                        $sql = "INSERT INTO additional_members (
                            main_id, registration_no, member_registration_no, main_fullname,
                            member_fullname, member_mobile, member_gender, member_dob,
                            member_food, member_photo
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        
                        $stmt = $conn->prepare($sql);
                        if (!$stmt) {
                            throw new Exception("Error preparing statement for additional member: " . $conn->error);
                        }

                        $stmt->bind_param(
                            "isssssssss",
                            $main_id,
                            $registration_no,
                            $member_reg_no,
                            $data['main_fullname'],
                            $member['fullname'],
                            $member['mobile'],
                            $member['gender'],
                            $member['dob'],
                            $member['food'],
                            $member_photo_path
                        );
                        
                        if (!$stmt->execute()) {
                            throw new Exception("Error saving additional member: " . $stmt->error);
                        }
                    }
                }
            }
            
            // Commit transaction
            $conn->commit();
            return [
                'registration_no' => $registration_no
            ];
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            throw $e;
        }
    }

    // Handle the POST request
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Log the incoming request
        error_log("Received POST request: " . json_encode($_POST));
        
        // Clear any previous output
        ob_clean();
        
        $response = saveRegistration($conn, $_POST);
        sendJsonResponse(true, 'Registration saved successfully', $response);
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
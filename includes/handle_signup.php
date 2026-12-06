<?php
header('Content-Type: application/json');

// Get the JSON data from the request
$input = json_decode(file_get_contents('php://input'), true);

// Validate that all required fields are present
if (!$input || !isset($input['fname']) || !isset($input['lname']) || 
    !isset($input['department']) || !isset($input['jobTitle']) || 
    !isset($input['wNumber']) || !isset($input['cellNumber']) ||
    !isset($input['createPassword']) || !isset($input['verifyPassword'])) {
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'All fields are mandatory.',
        'isDuplicate' => false
    ]);
    exit;
}

// Sanitize input
$fname = trim($input['fname']);
$lname = trim($input['lname']);
$department = trim($input['department']);
$jobTitle = trim($input['jobTitle']);
$wNumber = trim($input['wNumber']);
$cellNumber = trim($input['cellNumber']);
$createPassword = $input['createPassword'];
$verifyPassword = $input['verifyPassword'];

if (!is_string($createPassword) || !is_string($verifyPassword) ||
    $createPassword === '' || $verifyPassword === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Password fields are mandatory.',
        'isDuplicate' => false
    ]);
    exit;
}

if ($createPassword !== $verifyPassword) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Passwords do not match.',
        'isDuplicate' => false
    ]);
    exit;
}

if (preg_match('/\A.{7,}\z/us', $createPassword) !== 1 ||
    preg_match('/\p{L}/u', $createPassword) !== 1 ||
    preg_match('/\p{N}/u', $createPassword) !== 1) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Password must be at least 7 characters long and contain letters and numbers.',
        'isDuplicate' => false
    ]);
    exit;
}

// Validate that no field is empty
if (empty($fname) || empty($lname) || empty($department) || empty($jobTitle) || empty($wNumber) || empty($cellNumber)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'All fields are mandatory. Please fill in all fields.',
        'isDuplicate' => false
    ]);
    exit;
}

// Path to signup.json file
$filePath = __DIR__ . '/../data/signup.json';

// Read existing data
if (file_exists($filePath)) {
    $jsonData = file_get_contents($filePath);
    $signups = json_decode($jsonData, true);
} else {
    $signups = [];
}

// Check if first and last name combination already exists
$isDuplicate = false;
if (is_array($signups)) {
    foreach ($signups as $signup) {
        if (strtolower($signup['fname']) === strtolower($fname) && 
            strtolower($signup['lname']) === strtolower($lname)) {
            $isDuplicate = true;
            break;
        }
    }
}

if ($isDuplicate) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => "A person named $fname $lname already exists in the system.",
        'isDuplicate' => true
    ]);
    exit;
}

// Create new signup entry
$newSignup = [
    'fname' => $fname,
    'lname' => $lname,
    'department' => $department,
    'jobTitle' => $jobTitle,
    'wNumber' => $wNumber,
    'cellNumber' => $cellNumber,
    'passwordHash' => password_hash($createPassword, PASSWORD_DEFAULT),
    'signupDate' => date('M j, Y'),
    'notes' => ''
];

// Add new entry to signups array
$signups[] = $newSignup;

// Write updated data back to JSON file
if (file_put_contents($filePath, json_encode($signups, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Successfully registered!',
        'isDuplicate' => false
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to save signup. Please try again.',
        'isDuplicate' => false
    ]);
}
?>

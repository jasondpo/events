<style>
    .main-nav-container {
    }
    .main-nav-section-title {
        font-weight: bold;
        margin: 10px 0;
        padding-left: 16px;
    }
    .main-nav-container {
        position: fixed;
        z-index: 1000;
        box-sizing: border-box;
        top: 120px;
        bottom: 0;
        left: 0;
        width: 200px;
    }
    .main-nav {
        margin: 0;
        padding: 0;
        list-style-type: none;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }
    .main-nav li {
        width: 100%;
        padding-left: 10px;
    }
    hr {
        border: 0;
        border-top: 1px solid #ccc;
        margin: 10px 0;
    }
    .main-nav li a {
        display: block;
        color: #333;
        text-align: left;
        padding: 14px 16px;
        text-decoration: none;
    }
    .main-nav li a:hover {
        background-color: #dddfe2;
    }
    .admin-volunteer-page .admin-volunteer-nav-btn,
    .admin-events-page .admin-events-nav-btn,
    .admin-file-uploader-page .admin-file-uploader-nav-btn,
    .admin-instructions-page .admin-instructions-nav-btn,
    .admin-signup-page .admin-signup-nav-btn,
    .admin-faq-page .admin-faq-nav-btn {
        background-color: #f90 !important;
    }
</style>

<?php
$volunteerCount = 0;
$eventCount = 0;
$dataFile = __DIR__ . '/../data/signup.json';
if (is_file($dataFile)) {
    $raw = file_get_contents($dataFile);
    if ($raw !== false) {
        $data = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
        if (is_array($data)) {
            $volunteerCount = count($data);
        }
    }
}

$eventsFile = __DIR__ . '/../data/upcomingEvents.json';
if (is_file($eventsFile)) {
    $raw = file_get_contents($eventsFile);
    if ($raw !== false) {
        $data = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
        if (is_array($data)) {
            $eventCount = count($data);
        }
    }
}
?>


<div class="main-nav-container">
    <div class="main-nav-section-title">Events</div>
    <ul class="main-nav">
        <li><a href="eventsAdmin.php" class="admin-events-nav-btn">Directory (<?= $eventCount ?>)</a></li>
        <li><a href="instructionsAdmin.php" class="admin-instructions-nav-btn">Instructions</a></li>
    </ul>
    <hr>
    <div class="main-nav-section-title">People</div>
    <ul class="main-nav">
        <li><a href="signupAdmin.php" class="admin-signup-nav-btn">Volunteers (<?= $volunteerCount ?>)</a></li>
        <li><a href="volunteerScheduleAdmin.php" class="admin-volunteer-nav-btn">Schedules</a></li>
    </ul>
    <hr>
    <div class="main-nav-section-title">Information</div>
    <ul class="main-nav">
        <li><a href="faqAdmin.php" class="admin-faq-nav-btn">FAQs</a></li>
        <li><a href="fileUploaderAdmin.php" class="admin-file-uploader-nav-btn">Documents</a></li>
    </ul>
  
</div>


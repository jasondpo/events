<style>
    .main-nav-container {
    }
    .main-nav-section-title {
        font-weight: bold;
        margin: 10px 0;
    }
    .main-nav-container {
        position: fixed;
        z-index: 1000;
        top: 120px;
        bottom: 0;
        left: 0;
        width: 260px;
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


<div class="main-nav-container">
    <div class="main-nav-section-title">Events</div>
    <ul class="main-nav">
        <li class="admin-events-nav-btn"><a href="eventsAdmin.php">Compilation</a></li>
        <li class="admin-instructions-nav-btn"><a href="instructionsAdmin.php">Instructions</a></li>
    </ul>
    <hr>
    <div class="main-nav-section-title">People</div>
    <ul class="main-nav">
        <li class="admin-signup-nav-btn"><a href="signupAdmin.php">Volunteers</a></li>
        <li class="admin-volunteer-nav-btn"><a href="volunteerScheduleAdmin.php">Schedules</a></li>
    </ul>
    <hr>
    <div class="main-nav-section-title">Information</div>
    <ul class="main-nav">
        <li class="admin-faq-nav-btn"><a href="faqAdmin.php">FAQs</a></li>
        <li class="admin-file-uploader-nav-btn"><a href="fileUploaderAdmin.php">Documents</a></li>
    </ul>
  
</div>


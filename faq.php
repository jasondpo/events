<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JCCO PWA</title>
    <link rel="stylesheet" href="assets/style/faq-client.css">
</head>
<body>
<?php include 'includes/main-nav-client.php'; ?>
<div class="header-container">
    <div class="contact-btn">Contact</div> 
    <div class="schedule-btn">Schedule</div>
    <div class="filter-btn">Filter</div>
</div>

<div class="container">
    <div class="drawer">
            <div class="close-btn">&#10005;</div>
            <ul class="drawer-list">
                <li>
                    <input type="radio" id="auto" name="jcco" value="auto" >
                    <label for="auto">Auto</label><br>
                </li>
                <li>
                    <input type="radio" id="legal" name="jcco" value="legal">
                    <label for="legal">Legal Records</label><br>
                </li>
                <li>
                    <input type="radio" id="elections" name="jcco" value="elections">
                    <label for="elections">Elections</label><br>
                </li>
                <li>
                    <input type="radio" id="other" name="jcco" value="other">
                    <label for="other">Other</label><br>
                </li>
                <li>
                    <input type="radio" id="all" name="jcco" value="all">
                    <label for="all">All</label><br>
                </li>

            </ul>
  

            <!-- Removed duplicate radio buttons outside the list -->
        
    </div>
   
    <div class="main-content">
        <div id="logo" style="margin-bottom: 16px;"></div>
        <div class="nameplate">JCCO FAQ Resource</div>
        <!-- Text field with autocomplete based on letters typed -->
        <div class="faq-input-container">
            <div id="jccofaqInputLabel">Filter:<span class="category-name"> None Selected</span></div><br>
            <input type="text" id="jccofaqInput" list="mvfaqList" placeholder="Enter Keyword(s)" onfocus="if(placeholder=='Enter Keyword(s)'){placeholder=''}" onblur="if(placeholder==''){placeholder='Enter Keyword(s)'}"  style="width: calc(100% - 16px);">
            <datalist id="mvfaqList"></datalist><br>
        </div>

        <div class="answer-container">
            <label for="ans-to-question">Answer</label><br>

            <div id="ans-to-question" name="ans-to-question" style="white-space: pre-wrap; border-top: 0px solid #ccc; padding: 8px; min-height: 100px; ">
            </div>
        </div>
    </div>
</div>

<div class="word-highlighter-bar-container">

    <input type="text" placeholder="Highlight word(s)" style="width: calc(100% - 16px); padding: 8px; border-radius: 20px; border: 0px solid #ccc;">
</div>


    <script src="assets/js/main.js"></script>
</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JCCO Signup</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 500px;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.1);
        }
        
        .required {
            color: #e74c3c;
            margin-left: 4px;
        }
        
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        button:active {
            transform: translateY(0);
        }
        
        .success-message {
            display: none;
            padding: 15px;
            background: #d4edda;
            color: #155724;
            border-radius: 4px;
            margin-top: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .error-message {
            display: none;
            padding: 15px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 4px;
            margin-top: 20px;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>JCCO Signup Form</h1>
        <form id="signupForm">
            <div class="form-group">
                <label for="fname">First Name <span class="required">*</span></label>
                <input type="text" id="fname" name="fname" placeholder="Enter first name" required>
            </div>
            
            <div class="form-group">
                <label for="lname">Last Name <span class="required">*</span></label>
                <input type="text" id="lname" name="lname" placeholder="Enter last name" required>
            </div>
            
            <div class="form-group">
                <label for="department">Department <span class="required">*</span></label>
                <select id="department" name="department" required>
                    <option value="">-- Select a Department --</option>
                    <option value="Deed Room">Deed Room</option>
                    <option value="Legal Records">Legal Records</option>
                    <option value="Finance">Finance</option>
                    <option value="Human Resources">Human Resources</option>
                    <option value="IT">IT</option>
                    <option value="Warehouse">Warehouse</option>
                    <option value="Logistics">Logistics</option>
                    <option value="Call Center">Call Center</option>
                    <option value="Duplications">Duplications</option>
                    <option value="Processing">Processing</option>
                    <option value="Public Relations">Public Relations</option>
                    <option value="West Branch">West Branch</option>
                    <option value="Dixie Branch">Dixie Branch</option>
                    <option value="East Branch">East Branch</option>
                    <option value="Westport Branch">Westport Branch</option>
                    <option value="Highview Branch">Highview Branch</option>
                    <option value="Jeffersontown Branch">Jeffersontown Branch</option>
                    <option value="Downtown Branch">Downtown Branch</option>
                    <option value="Fairdale Branch">Fairdale Branch</option>
                    <option value="Election Center">Election Center</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="jobTitle">Job Title <span class="required">*</span></label>
                <select id="jobTitle" name="jobTitle" required>
                    <option value="">-- Select a Job Title --</option>
                    <option value="CSA/ CSR">CSA/ CSR</option>
                    <option value="Administrator">Administrator</option>
                    <option value="Specialist">Specialist</option>
                    <option value="Support Analyst">Support Analyst</option>
                    <option value="Manager">Manager</option>
                    <option value="Assistant Manager">Assistant Manager</option>
                    <option value="Director">Director</option>
                    <option value="Admin">Admin</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="wNumber">Work Number <span class="required">*</span></label>
                <input type="tel" id="wNumber" name="wNumber" placeholder="Enter work number" required>
            </div>
            
            <div class="form-group">
                <label for="cellNumber">Cell Number <span class="required">*</span></label>
                <input type="tel" id="cellNumber" name="cellNumber" placeholder="Enter cell number" required>
            </div>
            
            <button type="submit">Submit Signup</button>
            
            <div id="successMessage" class="success-message">
                Successfully registered! Redirecting...
            </div>
            
            <div id="errorMessage" class="error-message">
                <span id="errorText"></span>
            </div>
        </form>
    </div>

    <script>
        const form = document.getElementById('signupForm');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const errorText = document.getElementById('errorText');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Get form data
            const formData = new FormData(form);
            const data = {
                fname: formData.get('fname').trim(),
                lname: formData.get('lname').trim(),
                department: formData.get('department').trim(),
                jobTitle: formData.get('jobTitle').trim(),
                wNumber: formData.get('wNumber').trim(),
                cellNumber: formData.get('cellNumber').trim()
            };

            // Validate all fields are filled
            if (!data.fname || !data.lname || !data.department || !data.jobTitle || !data.wNumber || !data.cellNumber) {
                showError('All fields are mandatory. Please fill in all fields.');
                return;
            }

            try {
                // Send data to server for validation and saving
                const response = await fetch('../includes/handle_signup.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccess(result.message);
                    form.reset();
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = './index.php';
                    }, 2000);
                } else {
                    if (result.isDuplicate) {
                        alert(`A person named ${data.fname} ${data.lname} already exists in the system.`);
                    }
                    showError(result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showError('An error occurred while processing your request. Please try again.');
            }
        });

        function showSuccess(message) {
            successMessage.textContent = message || 'Successfully registered! Redirecting...';
            successMessage.style.display = 'block';
            errorMessage.style.display = 'none';
        }

        function showError(message) {
            errorText.textContent = message;
            errorMessage.style.display = 'block';
            successMessage.style.display = 'none';
        }
    </script>
</body>
</html>
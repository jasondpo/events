<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JCCO Signup</title>
    <link rel="stylesheet" type="text/css" href="../assets/style/color.css">
    <link rel="stylesheet" type="text/css" href="../assets/style/signup_client.css">
</head>
<body>
    <div class="container">
        <h1>PEARL Signup Form</h1>
        <form  id="signupForm">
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
                    <option value="Call Center">Call Center</option>
                    <option value="Deed Room">Deed Room</option>
                    <option value="Dixie Branch">Dixie Branch</option>
                    <option value="Downtown Branch">Downtown Branch</option>
                    <option value="Duplications">Duplications</option>
                    <option value="East Branch">East Branch</option>
                    <option value="Election Center">Election Center</option>
                    <option value="Fairdale Branch">Fairdale Branch</option>
                    <option value="Finance">Finance</option>
                    <option value="Highview Branch">Highview Branch</option>
                    <option value="Human Resources">Human Resources</option>
                    <option value="Information Technology">Information Technology</option>
                    <option value="Jeffersontown Branch">Jeffersontown Branch</option>
                    <option value="Legal Records">Legal Records</option>
                    <option value="Logistics">Logistics</option>
                    <option value="Motor Vehicles">Motor Vehicles</option>
                    <option value="Processing">Processing</option>
                    <option value="Public Relations">Public Relations</option>
                    <option value="Warehouse">Warehouse</option>
                    <option value="West Branch">West Branch</option>
                    <option value="Westport Branch">Westport Branch</option>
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

            <div class="form-group">
                <label for="createPassword">Create Password <span class="required">*</span></label>
                <input type="password" id="createPassword" name="createPassword" autocomplete="new-password" minlength="7" required>
            </div>

            <div class="form-group">
                <label for="verifyPassword">Verify Password <span class="required">*</span></label>
                <input type="password" id="verifyPassword" name="verifyPassword" autocomplete="new-password" required>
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
                cellNumber: formData.get('cellNumber').trim(),
                createPassword: formData.get('createPassword'),
                verifyPassword: formData.get('verifyPassword')
            };

            // Validate all fields are filled
            if (!data.fname || !data.lname || !data.department || !data.jobTitle || !data.wNumber || !data.cellNumber || !data.createPassword || !data.verifyPassword) {
                showError('All fields are mandatory. Please fill in all fields.');
                return;
            }

            if (data.createPassword !== data.verifyPassword) {
                showError('Passwords do not match.');
                return;
            }

            if (Array.from(data.createPassword).length < 7 ||
                !/\p{L}/u.test(data.createPassword) ||
                !/\p{N}/u.test(data.createPassword)) {
                showError('Password must be at least 7 characters long and contain letters and numbers.');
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
                        window.location.href = './pendingApproval.php';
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
<?php
session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $level = $_POST['academic-level'] ?? '';
    $college = trim($_POST['college'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $interests = implode(', ', array_intersect(['recycling','renewable-energy','wildlife','water-conservation'], (array)($_POST['interest'] ?? [])));
    if (!$name || !$username || !$dob || !$gender || !$level || !$college || !$city || !$password) {
        $error = 'Please complete all required fields.';
    } elseif ($dob > date('Y-m-d')) {
        $error = 'Date of birth cannot be in the future.';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least 8 characters, one uppercase letter and one number.';
    } elseif ($password !== ($_POST['reEnterPassword'] ?? '')) {
        $error = 'Passwords do not match.';
    } elseif (empty($_SESSION['captcha']) || strtoupper(trim($_POST['CaptchaId'] ?? '')) !== $_SESSION['captcha']) {
        $error = 'The CAPTCHA is incorrect. Please try again.';
    } else {
        require 'db.php';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (name, username, password_hash, dob, gender, academic_level, college, city, interests) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssss', $name, $username, $hash, $dob, $gender, $level, $college, $city, $interests);
        try {
            $stmt->execute();
            unset($_SESSION['captcha']);
            header('Location: signin.php?registered=1');
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = $e->getCode() == 1062 ? 'Username already exists.' : 'Could not create account. Check your information.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign up | Saudi Green Life</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="logos">
            <a href="https://imamu.edu.sa/">
                <img class="university-logo" src="images/imam-university.png"
                    alt="Imam Mohammad Ibn Saud Islamic University">
            </a>
            <a href="https://www.greeninitiatives.gov.sa/">
                <img class="initiative-logo" src="images/saudi-green-initiative.png"
                    alt="Saudi Green Initiative">
            </a>
            <a href="https://ncvc.gov.sa/en/Pages/default.aspx">
                <img class="environment-logo" src="images/ncvc.png"
                    alt="National Center for Vegetation Development and Combating Desertification">
            </a>
        </div>
        <div class="banner">
            <h1>Saudi Green Life</h1>
        </div>
    </header>
    <nav aria-label="Main navigation">
        <a href="index.html">Home</a>
        <a href="sustainable.html">Sustainable Life</a>
        <a href="recommendation.php">Recommendations</a>
        <a href="about-us.html">About Us</a>
        <a class="account-link" href="signup.php">Sign up</a>
        <a class="account-link" href="signin.php">Sign in</a>
    </nav>
    <main>
        <h2>Sign up</h2>
        <form id="signupForm" method="post" novalidate>

<b> Full Name: </b>
<input type="text" id="name" name="name" required>

<b> Username: </b>
<input type="text" name="username" required>

<b> Password: </b>
<input type="password" id="password" name="password" required>
<p id="passwordMessage" aria-live="polite"></p>

<b> Re-enter Password: </b>
<input type="password" id="confirmPassword" name="reEnterPassword" required>
<p id="confirmMessage" aria-live="polite"></p>

<b> Date of Birth: </b>
<input type="date" id="dob" name="dob" max="<?= date('Y-m-d') ?>" required>

<p>Gender:
<input type="radio" name="gender" value="male" required> Male
<input type="radio" name="gender" value="female" required> Female
</p>

<b> Academic Level: </b>
<select id="academic-level" name="academic-level" required>
<option value="">Select your level</option>
<option value="foundation">Foundation</option>
<option value="first-year">First Year</option>
<option value="second-year">Second Year</option>
<option value="third-year">Third Year</option>
<option value="fourth-year">Fourth Year</option>
</select>

<b> College: </b>
<input type="text" id="college" name="college" required>

<b> Home City:</b> 
<input type="text" id="city" name="city" required>

 <b> Environmental Interests: </b>
<br> 

<input type="checkbox" name="interest[]" value="recycling">Recycling

<input type="checkbox" name="interest[]" value="renewable-energy">Renewable Energy

<input type="checkbox" name="interest[]" value="wildlife">Wildlife

<input type="checkbox" name="interest[]" value="water-conservation">Water Conservation

<br><br>

<b>CAPTCHA: </b>

<!-- A new random CAPTCHA is generated whenever this page loads. -->
<div class="captcha-area">
    <span id="captchaText" aria-live="polite" style="font-weight:bold; letter-spacing:3px;"></span>
    <button type="button" id="refreshCaptcha">Refresh CAPTCHA</button>
</div>
<input type="text" id="CaptchaId" name="CaptchaId" placeholder="Enter CAPTCHA" required>
<p id="captchaMessage" aria-live="polite"></p>
<p id="formMessage" aria-live="polite" style="color:red"><?= htmlspecialchars($error) ?></p>


<input type="submit" id="signupButton" value="Create Account">
<input type="reset" value="Clear">
<br><br>

</form>

    </main>
    <footer>
        <p><strong>Contact and useful links</strong></p>
        <p>University contact:
            <a href="mailto:info@imamu.edu.sa">info@imamu.edu.sa</a>
        </p>
        <p>
            <a href="https://x.com/IMSIU_edu_sa">University on X</a> |
            <a href="https://www.instagram.com/imamu_edu_sa/">University on Instagram</a> |
            <a href="https://www.instagram.com/ncvcksa/">NCVC on Instagram</a>
        </p>
        <p>&copy; 2026 Saudi Green Life. Student awareness project.</p>
        <p class="photo-credit">Background photo:
            <a href="https://unsplash.com/photos/K-NlaXICAbc">Jeremiah Del Mar / Unsplash</a>
        </p>
    </footer>

<script>
    // Elements used by the sign-up validation.
    var signupForm = document.getElementById("signupForm");
    var password = document.getElementById("password");
    var confirmPassword = document.getElementById("confirmPassword");
    var passwordMessage = document.getElementById("passwordMessage");
    var confirmMessage = document.getElementById("confirmMessage");
    var captchaText = document.getElementById("captchaText");
    var captchaInput = document.getElementById("CaptchaId");
    var captchaMessage = document.getElementById("captchaMessage");
    var formMessage = document.getElementById("formMessage");
    var signupButton = document.getElementById("signupButton");
    var generatedCaptcha = "";

    // Generate a random six-character CAPTCHA when the page loads.
    function generateCaptcha() {
        generatedCaptcha = "";
        signupButton.disabled = true;
        fetch("captcha.php", {cache: "no-store"}).then(function(response) {
            if (!response.ok) throw new Error("CAPTCHA unavailable");
            return response.text();
        }).then(function(code) {
            generatedCaptcha = code;
            captchaText.textContent = code;
            captchaInput.value = "";
            captchaMessage.textContent = "";
            signupButton.disabled = false;
        }).catch(function() {
            captchaMessage.textContent = "Could not load CAPTCHA. Please refresh.";
        });
    }

    // Password must be at least 8 characters and include a number and uppercase letter.
    function validatePassword() {
        var value = password.value;
        var errors = [];
        if (value.length < 8) errors.push("at least 8 characters");
        if (!/[A-Z]/.test(value)) errors.push("one uppercase letter");
        if (!/[0-9]/.test(value)) errors.push("one number");

        if (errors.length > 0) {
            passwordMessage.style.color = "red";
            passwordMessage.textContent = "Password must contain " + errors.join(", ") + ".";
            return false;
        }
        passwordMessage.style.color = "green";
        passwordMessage.textContent = "Password requirements are met.";
        return true;
    }

    // The two password fields must have the same value.
    function validatePasswordConfirmation() {
        if (confirmPassword.value === "") {
            confirmMessage.textContent = "";
            return false;
        }
        if (password.value !== confirmPassword.value) {
            confirmMessage.style.color = "red";
            confirmMessage.textContent = "Passwords do not match.";
            return false;
        }
        confirmMessage.style.color = "green";
        confirmMessage.textContent = "Passwords match.";
        return true;
    }

    // Check required fields, password rules, confirmation, and CAPTCHA.
    function validateSignup() {
        var requiredFields = signupForm.querySelectorAll("[required]");
        var fieldsValid = true;
        for (var i = 0; i < requiredFields.length; i++) {
            var field = requiredFields[i];
            if (field.type === "radio") {
                if (!signupForm.querySelector('input[name="gender"]:checked')) fieldsValid = false;
            } else if (field.value.trim() === "") {
                fieldsValid = false;
            }
        }

        var passwordValid = validatePassword();
        var confirmationValid = validatePasswordConfirmation();
        var captchaValid = captchaInput.value.trim().toUpperCase() === generatedCaptcha;

        if (!fieldsValid) {
            formMessage.style.color = "red";
            formMessage.textContent = "Please complete all required fields.";
            return false;
        }
        if (!passwordValid) {
            formMessage.style.color = "red";
            formMessage.textContent = "Please enter a valid password.";
            return false;
        }
        if (!confirmationValid) {
            formMessage.style.color = "red";
            formMessage.textContent = "Please make sure both passwords match.";
            return false;
        }
        if (!captchaValid) {
            formMessage.style.color = "red";
            captchaMessage.style.color = "red";
            captchaMessage.textContent = "The CAPTCHA is incorrect. Please try again.";
            return false;
        }
        captchaMessage.textContent = "";
        return true;
    }

    // Input events provide immediate feedback while typing.
    password.addEventListener("input", function () {
        validatePassword();
        if (confirmPassword.value !== "") validatePasswordConfirmation();
        formMessage.textContent = "";
    });
    confirmPassword.addEventListener("input", function () {
        validatePasswordConfirmation();
        formMessage.textContent = "";
    });

    // Click event for the Create Account button.
    signupButton.addEventListener("click", function () {
        validateSignup();
    });

    // Submit event prevents submission unless every validation succeeds.
    signupForm.addEventListener("submit", function (event) {
    if (!validateSignup()) event.preventDefault();
});

    // Let the user generate another CAPTCHA.
    document.getElementById("refreshCaptcha").addEventListener("click", generateCaptcha);

    // Clear messages and generate a new CAPTCHA after the reset button is used.
    signupForm.addEventListener("reset", function () {
        setTimeout(function () {
            passwordMessage.textContent = "";
            confirmMessage.textContent = "";
            formMessage.textContent = "";
            generateCaptcha();
        }, 0);
    });

    generateCaptcha();
</script>

</body>
</html>

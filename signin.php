<?php
session_start();
$error = '';
$showSignup = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || trim($password) === '') {
        $error = 'Please enter your username and password.';
    } else {
        require 'db.php';
        $stmt = $conn->prepare('SELECT id, name, username, password_hash FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($id, $name, $savedUsername, $hash);
        $userFound = $stmt->fetch();
        if ($userFound && password_verify($password, $hash)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $savedUsername;
            $_SESSION['name'] = $name;
            $_SESSION['welcome'] = true;
            header('Location: survey.php');
            exit;
        }
        if ($userFound) {
            $error = 'Incorrect password. Please try again.';
        } else {
            $error = 'This username is not registered. Please register first, then sign in.';
            $showSignup = true;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Saudi Green Life</title>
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
    <nav>
        <a href="index.html">Home</a>
        <a href="sustainable.html">Sustainable Life</a>
        <a class="account-link" href="signup.php">Sign up</a>
        <a class="account-link" href="signin.php">Sign in</a>
        <a href="about-us.html">About Us</a>
</nav>
    <main>
        <h2>Sign in</h2>
        <p>
Sign in to access our environmental awareness survey
</p>

<form id="signinForm" method="post" novalidate>

<b> Username: </b>
<input type="text" id="username" name="username" value="<?= htmlspecialchars($username ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

<b>Password: </b>
<input type="password" id="password" name="password" required>

<?php if ($error !== '') { ?>
<div id="signinError" role="alert" style="color:#b00020; background:#fff1f1; border:1px solid #b00020; padding:12px; margin-bottom:16px;">
    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    <?php if ($showSignup) { ?><a href="signup.php" style="color:#b00020; text-decoration:underline; font-weight:bold;">Register now</a><?php } ?>
</div>
<?php } ?>
<p id="message" aria-live="polite" style="color:red"></p>
<?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET["registered"])) { ?><p style="color:green">Account created successfully. Please sign in.</p><?php } ?>
<input type="submit" id="signinButton" value="Sign in">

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
    var form = document.getElementById("signinForm");
    var username = document.getElementById("username");
    var password = document.getElementById("password");
    var message = document.getElementById("message");

    function validateSignin() {
        message.style.color = "red";
        if (username.value.trim() == "" || password.value.trim() == "") {
            message.textContent = "Please enter your username and password.";
            return false;
        }
        message.textContent = "";
        return true;
    }


    
    form.addEventListener("input", function() {
        message.textContent = "";
    });
    form.addEventListener("submit", function(event) {
        if (!validateSignin()) event.preventDefault();
    });
</script>
</body>
</html>

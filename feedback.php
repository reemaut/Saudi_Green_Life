<?php
session_start();

$error = '';
$success = '';
$submittedComment = $_SESSION['feedback_alert'] ?? '';
unset($_SESSION['feedback_alert']);

if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}

$user_id = $_SESSION['user_id'];

require 'db.php';


$ratings = $conn->query("
    SELECT ratings.rating, ratings.comment, ratings.created_at, users.username
    FROM ratings
    JOIN users ON ratings.user_id = users.id
    ORDER BY ratings.created_at DESC
");

if(isset($_GET['submitted'])) {
    $success = 'Thank you! Your feedback has been submitted successfully.';
}

// Check the submitted form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['rating']) && isset($_POST['comment'])) {

        $rating = $_POST['rating'];
   $comment = trim($_POST['comment']);

        if ($rating == '' || $comment == '') {

            $error = 'Please select a rating and write your feedback.';

        } elseif ($rating < 1 || $rating > 5) {
            $error = 'Please select a valid rating.';

        } else {

            $stmt = $conn->prepare(
                'INSERT INTO ratings (user_id, rating, comment) VALUES (?, ?, ?)'
            );

         $stmt->bind_param('iis', $user_id, $rating, $comment);

         try {
                $stmt->execute();
                $stmt->close();
                $_SESSION['feedback_alert'] = $comment;

                header('Location: feedback.php?submitted=1');
                exit;

         } catch (mysqli_sql_exception $e) {
                $error = 'Could not submit feedback. Please try again.';
            }
        }

    } else {
        $error = 'Please select a rating and write your feedback.';
    }
}


?>

<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Feedback & Rating | Saudi Green Life</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
<?php if ($submittedComment !== ''): ?>
<script>alert(<?= json_encode('Your feedback: ' . $submittedComment, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>);</script>
<?php endif; ?>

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
                alt="National Center for Vegetation Development">
        </a>
    </div>

    <div class="banner">
        <h1>Saudi Green Life</h1>
    </div>
</header>

<nav aria-label="Main navigation">
    <a href="index.html">Home</a>
    <a href="sustainable.html">Sustainable Life</a>
    <a href="survey.php">Survey</a>
    <a href="feedback.php">Feedback &amp; Rating</a>
    <a href="dashboard.php">Dashboard</a>
    <a href="recommendation.php">Recommendations</a>
    <a href="about-us.html">About Us</a>
    <a class="account-link" href="logout.php">Sign out</a>
</nav>

<main>

    <h2>Feedback & Rating</h2>

    <p>We value your feedback! Share your experience with us.</p>

    <p style="color:green;">
        <?php print(htmlspecialchars($success)); ?>
    </p>

    <p style="color:red;">
        <?php print(htmlspecialchars($error)); ?>
    </p>

    <form method="post">

        <b>Rate Your Experience:</b>

        <br><br>

        <input type="radio" name="rating" value="1" required> &#9733;
        <input type="radio" name="rating" value="2"> &#9733; &#9733;
        <input type="radio" name="rating" value="3"> &#9733; &#9733; &#9733;
        <input type="radio" name="rating" value="4"> &#9733; &#9733; &#9733; &#9733;
        <input type="radio" name="rating" value="5"> &#9733; &#9733; &#9733; &#9733; &#9733;

        <br><br>

        <b>Your Comments:</b>

        <textarea name="comment" rows="5"
            placeholder="Write your feedback here..." required></textarea>

        <br><br>

        <input type="submit" value="Submit Feedback">
        <input type="reset" value="Clear">

    </form>

    <h2>Users Feedback</h2>

    <?php

    if ($ratings && $ratings->num_rows > 0) {

        while ($row = $ratings->fetch_assoc()) {

            print('<div class="feedback-item">');

            print('<h3>' . htmlspecialchars($row['username']) . '</h3>');

            print('<p style="color: #d4a017;">');

            print(str_repeat('★', (int)$row['rating']));

            print('</p>');

            print('<p>' . htmlspecialchars($row['comment']) . '</p>');

            print('<small>' . htmlspecialchars($row['created_at']) . '</small>');

            print('</div>');
        }

    } else {

        print('<p>No feedback submitted yet.</p>');

    }

    ?>

</main>

<footer>

    <p><strong>Contact and useful links</strong></p>

    <p>
        University contact:
        <a href="mailto:info@imamu.edu.sa">info@imamu.edu.sa</a>
    </p>

    <p>
        <a href="https://x.com/IMSIU_edu_sa">University on X</a> |
        <a href="https://www.instagram.com/imamu_edu_sa/">University on Instagram</a> |
        <a href="https://www.instagram.com/ncvcksa/">NCVC on Instagram</a>
    </p>

    <p>&copy; 2026 Saudi Green Life. Student awareness project.</p>

    <p class="photo-credit">
        Background photo: 
        <a href="https://unsplash.com/photos/K-NlaXICAbc">
            Jeremiah Del Mar / Unsplash
        </a>
    </p>

</footer>

</body>
</html>
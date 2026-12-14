<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: signin.php');
    exit;
}require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $topics = $_POST['topic'] ?? [];
    $practices = $_POST['practice'] ?? [];
    $feedback = trim($_POST['feedback'] ?? '');

    if (!is_array($topics)) {
        $topics = [];
    }
    if (!is_array($practices)) {
        $practices = [];
    }

    if (empty($topics) && empty($practices)) {
        $error = 'Please select at least one option.';
    } elseif ($feedback === '') {
        $error = 'Please write your feedback.';
    } else {

        $topicsText = implode(', ', $topics);
        $practicesText = implode(', ', $practices);
        $userId = $_SESSION['user_id'];
        $stmt = $conn->prepare(
            "INSERT INTO surveys (user_id, topics, practices, feedback)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isss",
            $userId,
            $topicsText,
            $practicesText,
            $feedback
        );

        if ($stmt->execute()) {
            $_SESSION['survey_success'] = true;
            $_SESSION['survey_feedback_alert'] = $feedback;
            header('Location: survey.php');
            exit;
        } else {
            $error = 'Something went wrong. Please try again.';
        }

        $stmt->close();
    }
}

$page = file_get_contents(__DIR__ . '/survey.html');

$welcome = '';

if (!empty($_SESSION['welcome'])) {
    $welcome = '<p style="color:green">Welcome, '
        . htmlspecialchars($_SESSION['name'])
        . '!</p>';

    unset($_SESSION['welcome']);
}

$message = '';
$surveyFeedbackAlert = $_SESSION['survey_feedback_alert'] ?? '';
unset($_SESSION['survey_feedback_alert']);

if (!empty($_SESSION['survey_success'])) {
    $message = '<p style="color:green">
        Thank you! Your survey has been saved successfully.
        </p>';

    unset($_SESSION['survey_success']);
}

if ($error !== '') {
    $message = '<p style="color:red">'
        . htmlspecialchars($error)
        . '</p>';
}

$alertScript = '';
if ($surveyFeedbackAlert !== '') {
    $alertScript = '<script>alert(' . json_encode('Your survey comment: ' . $surveyFeedbackAlert, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ');</script>';
}

$extra = $alertScript . $welcome
    . '<p><a href="dashboard.php">My dashboard</a> | '
    . '<a href="logout.php">Sign out</a></p>'
    . $message;

echo str_replace('<main>', '<main>' . $extra, $page);
?>

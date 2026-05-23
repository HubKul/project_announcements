<?php 
$pageTitle = 'Logowanie';
$rootPath = '../';
require $rootPath . 'templates/header.php';

// --- LOGIKA STRONY (PHP) ---
$errors = [];

// Komunikat o sukcesie rejestracji
$success_message = (!empty($_GET["success"])) ? "Rejestracja przebiegła pomyślnie. Możesz się zalogować." : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"]);
    $haslo = $_POST["haslo"];

    if (empty($login) || empty($haslo)) {
        $errors[] = "Wypełnij wszystkie pola.";
    } else {
        $sql = "SELECT id, haslo FROM uzytkownicy WHERE login = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $hash);
            $stmt->fetch();
            if (password_verify($haslo, $hash)) {
                $_SESSION["user_id"] = $id;
                // Poprawne przekierowanie do strony głównej
                header("Location: " . $rootPath . "index.php"); 
                exit;
            } else {
                // Poprawiony komunikat błędu (bezpieczniejszy)
                $errors[] = "Nieprawidłowy login lub hasło.";
            }
        } else {
            $errors[] = "Nieprawidłowy login lub hasło.";
        }
    }
}
// --- KONIEC LOGIKI ---
?>

<h2>Logowanie</h2>

<?php
// Wyświetlanie komunikatów w nowych divach
if (!empty($success_message)) {
    echo "<div class='success'>" . htmlspecialchars($success_message) . "</div>";
}
if (!empty($errors)) {
    // Używamy diva .errors z listą w środku
    echo "<div class='errors'><ul>";
    foreach ($errors as $e) {
        echo "<li>" . htmlspecialchars($e) . "</li>";
    }
    echo "</ul></div>";
}
?>

<form method="POST">

    <div class="form-group">
        <label for="login">Login:</label>
        <input type="text" name="login" id="login" class="form-control" required>
    </div>

    <div class="form-group">
        <label for="haslo">Hasło:</label>
        <input type="password" name="haslo" id="haslo" class="form-control" required>
    </div>

    <button type="submit" class="form-button">Zaloguj</button>

</form>
<?php 
require $rootPath . 'templates/footer.php'; 
?>

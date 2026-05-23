<?php
$pageTitle = 'Rejestracja';
$rootPath = '../';
require $rootPath . 'templates/header.php';

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"]);
    $email = trim($_POST["email"]);
    $haslo = $_POST["haslo"];
    $haslo2 = $_POST["haslo2"];

    // Walidacja podstawowa
    if (empty($login) || empty($email) || empty($haslo) || empty($haslo2)) {
        $errors[] = "Wszystkie pola są wymagane.";
    }

    // --- NOWA WALIDACJA: Minimalna długość hasła ---
    if (strlen($haslo) < 4) {
        $errors[] = "Hasło musi mieć co najmniej 4 znaki.";
    }

    if ($haslo !== $haslo2) {
        $errors[] = "Hasła nie są takie same.";
    }

    // Sprawdzenie duplikatów
    if (empty($errors)) {
        $sql = "SELECT id FROM uzytkownicy WHERE login = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $login, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Login lub email jest już zajęty.";
        }
        $stmt->close();
    }

    // Jeśli brak błędów → zapis do bazy
    if (empty($errors)) {
        $hash = password_hash($haslo, PASSWORD_DEFAULT);

        $sql = "INSERT INTO uzytkownicy (login, haslo, email) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $login, $hash, $email);

        if ($stmt->execute()) {
            // Przekierowanie z parametrem sukcesu
            header("Location: login.php?success=1");
            exit;
        } else {
            $errors[] = "Wystąpił błąd podczas rejestracji.";
        }
    }
}
?>

<h2>Rejestracja</h2>

<?php
if (!empty($errors)) {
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
        <input type="text" name="login" id="login" class="form-control" value="<?php echo isset($_POST['login']) ? htmlspecialchars($_POST['login']) : ''; ?>" required>
    </div>

    <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" name="email" id="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
    </div>

    <div class="form-group">
        <label for="haslo">Hasło:</label>
        <input type="password" name="haslo" id="haslo" class="form-control" required>
        <div id="password-strength"></div>
    </div>

    <div class="form-group">
        <label for="haslo2">Powtórz hasło:</label>
        <input type="password" name="haslo2" id="haslo2" class="form-control" required>
    </div>

    <button type="submit" class="form-button">Zarejestruj</button>
</form>

<div style="text-align: center; margin-top: 20px;">
    Masz już konto? <a href="login.php">Zaloguj się tutaj</a>.
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const passwordInput = document.getElementById('haslo');
    const strengthMeter = document.getElementById('password-strength');

    passwordInput.addEventListener('input', function() {
        const val = passwordInput.value;
        let message = "";
        let className = "";

        if (val.length === 0) {
            message = ""; // Puste pole - brak komunikatu
        } else if (val.length < 4) {
            message = "Za krótkie (min. 4 znaki)";
            className = "strength-short";
        } else if (val.length < 8) {
            message = "Słabe (zalecane min. 8 znaków)";
            className = "strength-weak";
        } else {
            // Sprawdź czy ma liczby lub znaki specjalne dla "Silnego" hasła
            const hasNumber = /\d/.test(val);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(val);
            
            if (hasNumber || hasSpecial) {
                message = "Silne hasło";
                className = "strength-good";
            } else {
                message = "Średnie (dodaj cyfrę dla lepszej ochrony)";
                className = "strength-weak";
            }
        }

        strengthMeter.textContent = message;
        strengthMeter.className = className;
    });
});
</script>

<?php 
require $rootPath . 'templates/footer.php'; 
?>

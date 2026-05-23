<?php 
$pageTitle = 'Dodaj ogłoszenie';
$rootPath = '../';
require $rootPath . 'templates/header.php';

// Sprawdzenie czy użytkownik jest zalogowany
if (!isset($_SESSION["user_id"])) {
    header("Location: " . $rootPath . "auth/login.php");
    exit;
}

// --- LOGIKA POBRANIA KATEGORII ---
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
// --- KONIEC LOGIKI ---

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tytul = trim($_POST["tytul"]);
    $tresc = trim($_POST["tresc"]);
    // POPRAWKA: Pobieramy ID kategorii, a nie tekst
    $category_id = !empty($_POST["category_id"]) ? intval($_POST["category_id"]) : null;
    $cena = !empty($_POST["cena"]) ? floatval($_POST["cena"]) : null;
    $user_id = $_SESSION["user_id"];

    $photo_name = null;
    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['photo']['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        $max_size = 3 * 1024 * 1024; 

        if (!array_key_exists($mime, $allowed_mimes)) {
            $errors[] = "Dozwolone formaty zdjęć: JPG, PNG, WEBP. Wysłano fałszywy format.";
        } elseif ($_FILES['photo']['size'] > $max_size) {
            $errors[] = "Maksymalny rozmiar pliku to 3 MB.";
        } else {
            $ext = $allowed_mimes[$mime];
            $photo_name = uniqid("img_") . "." . $ext;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $rootPath . "uploads/" . $photo_name)) {
                $errors[] = "Nie udało się zapisać zdjęcia.";
                $photo_name = null;
            }
        }
    }

    // Walidacja
    if (empty($tytul) || empty($tresc)) {
        $errors[] = "Tytuł i treść są wymagane.";
    }
    if (empty($category_id)) {
        $errors[] = "Musisz wybrać kategorię.";
    }

    // Zapis do bazy
    if (empty($errors)) {
        // POPRAWKA: Zmieniony SQL - wstawiamy category_id
        $sql = "INSERT INTO ogloszenia (tytul, tresc, category_id, cena, id_uzytkownika, data_dodania, zdjecie)
                VALUES (?, ?, ?, ?, ?, NOW(), ?)";
        $stmt = $conn->prepare($sql);
        // POPRAWKA: Zmienione typy w bind_param (s-s-i-d-i-s)
        $stmt->bind_param("ssidis", $tytul, $tresc, $category_id, $cena, $user_id, $photo_name);

        if ($stmt->execute()) {
            header("Location: lista.php?success=1");
            exit;
        } else {
            $errors[] = "Nie udało się dodać ogłoszenia. Błąd: " . $stmt->error;
        }
    }
}
?>

<h2>Dodaj ogłoszenie</h2>

<?php
if (!empty($errors)) {
    echo "<div class='errors'><ul>";
    foreach ($errors as $e) {
        echo "<li>" . htmlspecialchars($e) . "</li>";
    }
    echo "</ul></div>";
}
?>

<form method="POST" enctype="multipart/form-data">

    <div class="form-group">
        <label for="tytul">Tytuł:</label>
        <input type="text" name="tytul" id="tytul" class="form-control" required>
    </div>
    
    <div class="form-group">
        <label for="category_id">Kategoria:</label>
        <select name="category_id" id="category_id" class="form-control" required>
            <option value="">-- Wybierz kategorię --</option>
            <?php 
            if ($categories_result->num_rows > 0) {
                while($cat = $categories_result->fetch_assoc()) {
                    echo "<option value='" . $cat['id'] . "'>" . htmlspecialchars($cat['name']) . "</option>";
                }
            }
            ?>
        </select>
    </div>

    <div class="form-group">
        <label for="tresc">Treść:</label>
        <textarea name="tresc" id="tresc" class="form-control" required></textarea>
    </div>

    <div class="form-group">
        <label for="cena">Cena (opcjonalnie):</label>
        <input type="number" step="0.01" name="cena" id="cena" class="form-control">
    </div>

    <div class="form-group">
        <label for="photo">Zdjęcie (opcjonalnie):</label>
        <input type="file" name="photo" id="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>

    <button type="submit" class="form-button">Dodaj ogłoszenie</button>
</form>

<?php 
require $rootPath . 'templates/footer.php'; 
?>
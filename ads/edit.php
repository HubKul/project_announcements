<?php 
$pageTitle = 'Edytuj ogłoszenie';
$rootPath = '../';
require $rootPath . 'templates/header.php';

// --- LOGIKA STRONY ---
if (!isset($_SESSION['user_id'])) {
    die("Musisz być zalogowany, aby edytować ogłoszenia.");
}
if (!isset($_GET['id'])) {
    die("Nie podano ID ogłoszenia.");
}

$id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];
$errors = [];

// --- Krok 1: Pobranie ogłoszenia (tak jak wcześniej) ---
$sql_ogloszenie = "SELECT * FROM ogloszenia WHERE id = ? AND id_uzytkownika = ?";
$stmt_ogloszenie = $conn->prepare($sql_ogloszenie);
$stmt_ogloszenie->bind_param("ii", $id, $user_id);
$stmt_ogloszenie->execute();
$result_ogloszenie = $stmt_ogloszenie->get_result();

if ($result_ogloszenie->num_rows == 0) {
    die("Nie znaleziono ogłoszenia lub nie masz do niego dostępu.");
}
$ogloszenie = $result_ogloszenie->fetch_assoc();
$stmt_ogloszenie->close();

// --- Krok 2: Pobranie WSZYSTKICH kategorii (nowość) ---
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");


// --- Krok 3: Obsługa formularza (zapis zmian) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $tytul = trim($_POST['tytul']);
    $tresc = trim($_POST['tresc']);
    // POPRAWKA: Pobieramy ID kategorii
    $category_id = !empty($_POST["category_id"]) ? intval($_POST["category_id"]) : null;
    $cena = !empty($_POST["cena"]) ? floatval($_POST["cena"]) : null;
    $photo_name = $ogloszenie['zdjecie']; // Stara nazwa zdjęcia

    // Logika uploadu nowego zdjęcia (bez zmian)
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
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $rootPath . "uploads/" . $photo_name)) {
                if ($ogloszenie['zdjecie'] && file_exists($rootPath . "uploads/" . $ogloszenie['zdjecie'])) {
                    unlink($rootPath . "uploads/" . $ogloszenie['zdjecie']);
                }
            } else {
                $errors[] = "Nie udało się zapisać nowego zdjęcia.";
                $photo_name = $ogloszenie['zdjecie'];
            }
        }
    }

    // Walidacja
    if (empty($tytul) || empty($tresc)) $errors[] = "Tytuł i treść są wymagane.";
    if (empty($category_id)) $errors[] = "Musisz wybrać kategorię.";

    // Aktualizacja bazy
    if (empty($errors)) {
        // POPRAWKA: Zmieniony SQL - aktualizujemy category_id
        $sql_update = "UPDATE ogloszenia
                       SET tytul=?, tresc=?, category_id=?, cena=?, zdjecie=?
                       WHERE id=? AND id_uzytkownika=?";
        
        $stmt_update = $conn->prepare($sql_update);
        // POPRAWKA: Zmienione typy (s-s-i-d-s-i-i)
        $stmt_update->bind_param("ssidsii", $tytul, $tresc, $category_id, $cena, $photo_name, $id, $user_id);

        if ($stmt_update->execute()) {
            header("Location: szczegoly.php?id=" . $id . "&success=1");
            exit;
        } else {
            $errors[] = "Błąd podczas aktualizacji: " . $stmt_update->error;
        }
    }
}
// --- KONIEC LOGIKI ---
?>

<h2>Edytuj ogłoszenie</h2>

<?php
if (!empty($errors)) {
    echo "<div class='errors'><ul>";
    foreach ($errors as $e) {
        echo "<li>" . htmlspecialchars($e) . "</li>";
    }
    echo "</ul></div>";
}
?>

<form method="post" enctype="multipart/form-data">

    <div class="form-group">
        <label for="tytul">Tytuł:</label>
        <input type="text" name="tytul" id="tytul" class="form-control" value="<?php echo htmlspecialchars($ogloszenie['tytul']); ?>" required>
    </div>

    <div class="form-group">
        <label for="category_id">Kategoria:</label>
        <select name="category_id" id="category_id" class="form-control" required>
            <option value="">-- Wybierz kategorię --</option>
            <?php 
            if ($categories_result->num_rows > 0) {
                while($cat = $categories_result->fetch_assoc()) {
                    // Sprawdzamy, czy ID kategorii jest takie samo jak ID kategorii ogłoszenia
                    $selected = ($cat['id'] == $ogloszenie['category_id']) ? 'selected' : '';
                    echo "<option value='" . $cat['id'] . "' " . $selected . ">" . htmlspecialchars($cat['name']) . "</option>";
                }
            }
            ?>
        </select>
    </div>

    <div class="form-group">
        <label for="tresc">Treść:</label>
        <textarea name="tresc" id="tresc" class="form-control" required><?php echo htmlspecialchars($ogloszenie['tresc']); ?></textarea>
    </div>

    <div class="form-group">
        <label for="cena">Cena (PLN):</label>
        <input type="number" step="0.01" name="cena" id="cena" class="form-control" value="<?php echo $ogloszenie['cena']; ?>">
    </div>

    <div class="form-group">
        <label for="photo">Zdjęcie (opcjonalnie – pozostaw puste, aby nie zmieniać):</label>
        <input type="file" name="photo" id="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
        <br>
        <?php if ($ogloszenie['zdjecie']): ?>
            Aktualne zdjęcie:<br>
            <img src="<?php echo $rootPath; ?>uploads/<?php echo $ogloszenie['zdjecie']; ?>" style="max-height: 100px; border-radius: 5px; margin-top: 10px;">
        <?php endif; ?>
    </div>

    <button type="submit" class="form-button">Zapisz zmiany</button>
</form>

<br>
<a href="szczegoly.php?id=<?php echo $id; ?>">← Anuluj</a>

<?php 
require $rootPath . 'templates/footer.php'; 
?>

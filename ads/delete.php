<?php
$pageTitle = 'Dodaj ogłoszenie';
$rootPath = '../';
require $rootPath . 'templates/header.php';

// Musi być zalogowany
if (!isset($_SESSION['user_id'])) {
    die("Musisz być zalogowany, aby usunąć ogłoszenie.");
}

if (!isset($_GET['id'])) {
    die("Nie podano ID ogłoszenia.");
}

$id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// POPRAWKA: Użycie "prepared statements" do walidacji właściciela
// Najpierw pobieramy nazwę zdjęcia, aby je usunąć z serwera
$sql = "SELECT zdjecie FROM ogloszenia WHERE id = ? AND id_uzytkownika = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows == 0) {
    die("Nie znaleziono ogłoszenia lub nie masz do niego dostępu.");
}

$stmt->bind_result($zdjecie_do_usuniecia);
$stmt->fetch();
$stmt->close();

// POPRAWKA: Użycie "prepared statements" do usunięcia
$delete = "DELETE FROM ogloszenia WHERE id = ? AND id_uzytkownika = ?";
$stmt_del = $conn->prepare($delete);
$stmt_del->bind_param("ii", $id, $user_id);


if ($stmt_del->execute()) {
    // Jeśli usunięto z bazy, usuń też zdjęcie (jeśli istniało)
    if ($zdjecie_do_usuniecia && file_exists("../uploads/" . $zdjecie_do_usuniecia)) {
        unlink("../uploads/" . $zdjecie_do_usuniecia);
    }
    
    header("Location: my_announcements.php"); // Przekierowanie na listę "moich" ogłoszeń
    exit;
} else {
    echo "Błąd podczas usuwania: " . $conn->error;
}
?>

<?php 
require $rootPath . 'templates/footer.php'; // Dołączamy stopkę
?>



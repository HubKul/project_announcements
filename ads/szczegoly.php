<?php
$pageTitle = 'Szczegóły ogłoszenia';
$rootPath = '../';
require $rootPath . 'templates/header.php'; 

// --- LOGIKA STRONY ---
if (!isset($_GET['id'])) {
    die("Nie podano ID ogłoszenia.");
}
$id = intval($_GET['id']);

$sql = "SELECT ogloszenia.*, uzytkownicy.login, uzytkownicy.email, categories.name AS category_name
        FROM ogloszenia
        JOIN uzytkownicy ON ogloszenia.id_uzytkownika = uzytkownicy.id
        LEFT JOIN categories ON ogloszenia.category_id = categories.id
        WHERE ogloszenia.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows == 0) {
    die("Nie znaleziono ogłoszenia.");
}
$ogloszenie = $result->fetch_assoc();

// Ustawiamy tytuł strony
$pageTitle = htmlspecialchars($ogloszenie['tytul']);

$cena_wyswietl = ($ogloszenie['cena'] === null || $ogloszenie['cena'] === "") 
    ? "Do negocjacji" 
    : number_format($ogloszenie['cena'], 2) . " zł";
// --- KONIEC LOGIKI ---
?>

<script>document.title = "<?php echo addslashes($pageTitle); ?>";</script>

<div style="margin-bottom: 15px;">
    <a href="lista.php">← Wróć do listy ogłoszeń</a>
</div>

<h2><?php echo htmlspecialchars($ogloszenie['tytul']); ?></h2>

<p><strong>Kategoria:</strong> <?php echo htmlspecialchars($ogloszenie['category_name'] ?? 'Brak'); ?></p>

<?php if (!empty($ogloszenie['zdjecie'])): ?>
    <div class="detail-img">
        <img src="<?php echo $rootPath . 'uploads/' . htmlspecialchars($ogloszenie['zdjecie']); ?>" alt="<?php echo htmlspecialchars($ogloszenie['tytul']); ?>">
    </div>
<?php endif; ?>

<div class="detail-price">
    <?php echo $cena_wyswietl; ?>
</div>

<div class="detail-meta">
    <strong>Sprzedający:</strong> <?php echo htmlspecialchars($ogloszenie['login']); ?><br>
    <strong>Data dodania:</strong> <?php echo $ogloszenie['data_dodania']; ?>
</div>

<div class="detail-description">
    <?php echo nl2br(htmlspecialchars($ogloszenie['tresc'])); ?>
</div>

<div style="margin: 30px 0; text-align: center; padding-top: 20px; border-top: 1px dashed #ddd;">
    <a href="generate_pdf.php?id=<?php echo $ogloszenie['id']; ?>" target="_blank" class="btn-pdf">
        📄 Pobierz ulotkę (PDF)
    </a>
</div>

<div class="contact-box">
    <?php
    $subject = "Pytanie o ogłoszenie: " . htmlspecialchars($ogloszenie['tytul']);
    $mailto_link = "mailto:" . htmlspecialchars($ogloszenie['email']) . "?subject=" . rawurlencode($subject);
    ?>
    
    <p>Zainteresowany ofertą?</p>
    <a href="<?php echo $mailto_link; ?>" class="btn-contact">
        ✉ Napisz do sprzedającego
    </a>
</div>

<?php
// Opcje edycji tylko dla właściciela
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $ogloszenie['id_uzytkownika']) {
    echo "<div class='detail-actions'>";
    echo "<p>Zarządzaj swoim ogłoszeniem:</p>";
    echo "<a href='edit.php?id={$ogloszenie['id']}' class='edit'>Edytuj</a>";
    echo "<a href='delete.php?id={$ogloszenie['id']}' class='delete' onclick=\"return confirm('Na pewno usunąć?')\">Usuń</a>";
    echo "</div>";
}
?>

<?php 
require $rootPath . 'templates/footer.php'; 
?>

<?php
// ads/generate_pdf.php

// 1. Ładowanie autoloader'a Composera (zakładamy, że folder vendor jest w głównym katalogu)
require_once '../vendor/autoload.php';
require_once "../db_connect.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// 2. Walidacja ID
if (!isset($_GET['id'])) {
    die("Nie podano ID ogłoszenia.");
}
$id = intval($_GET['id']);

// 3. Pobranie danych z bazy (JOIN tabeli uzytkownicy i categories)
$sql = "SELECT ogloszenia.*, uzytkownicy.email, categories.name AS category_name
        FROM ogloszenia
        JOIN uzytkownicy ON ogloszenia.id_uzytkownika = uzytkownicy.id
        LEFT JOIN categories ON ogloszenia.category_id = categories.id
        WHERE ogloszenia.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Ogłoszenie nie istnieje.");
}
$ogloszenie = $result->fetch_assoc();

// 4. Przygotowanie ścieżki do obrazka (Dompdf wymaga ścieżki systemowej, nie URL)
// dirname(__DIR__) cofa nas z folderu 'ads' do głównego folderu
$baseDir = dirname(__DIR__); 
$imagePath = '';
if (!empty($ogloszenie['zdjecie'])) {
    $fullPath = $baseDir . '/uploads/' . $ogloszenie['zdjecie'];
    if (file_exists($fullPath)) {
        $imagePath = $fullPath;
    }
}

// Formatowanie ceny
$cena = ($ogloszenie['cena'] === null || $ogloszenie['cena'] === "") 
    ? "Do negocjacji" 
    : number_format($ogloszenie['cena'], 2) . " zł";

// 5. Budowanie HTML dla PDF
// Używamy stylów inline, bo Dompdf tak je najlepiej interpretuje
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; color: #333; line-height: 1.6; }
        .container { width: 100%; text-align: center; }
        
        .header { margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #2c3e50; font-size: 24px; text-transform: uppercase; }
        .category { color: #7f8c8d; font-size: 14px; margin-top: 5px; }

        .image-box { margin: 20px 0; text-align: center; }
        .image-box img { max-width: 100%; max-height: 400px; border-radius: 4px; border: 1px solid #ddd; }

        .price-box { 
            background-color: #27ae60; 
            color: white; 
            display: inline-block; 
            padding: 10px 30px; 
            font-size: 22px; 
            font-weight: bold; 
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .content { text-align: left; margin: 20px 40px; font-size: 14px; border-top: 1px solid #eee; padding-top: 20px; }
        
        .contact-section { 
            margin-top: 40px; 
            background-color: #f8f9fa; 
            padding: 20px; 
            border: 2px dashed #3498db;
        }
        .contact-section h3 { margin-top: 0; color: #3498db; }
        
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 10px; color: #aaa; }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="header">
            <h1>' . htmlspecialchars($ogloszenie['tytul']) . '</h1>
            <div class="category">Kategoria: ' . htmlspecialchars($ogloszenie['category_name'] ?? 'Inne') . '</div>
        </div>

        <div class="image-box">';
        if ($imagePath) {
            // Konwersja obrazka do base64 (najbezpieczniejsza metoda dla Dompdf)
            $type = pathinfo($imagePath, PATHINFO_EXTENSION);
            $data = file_get_contents($imagePath);
            $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            $html .= '<img src="' . $base64 . '">';
        } else {
            $html .= '<div style="padding:50px; background:#eee; color:#888;">Brak zdjęcia</div>';
        }
        $html .= '
        </div>

        <div class="price-box">
            ' . $cena . '
        </div>

        <div class="content">
            <strong>Opis ogłoszenia:</strong><br><br>
            ' . nl2br(htmlspecialchars($ogloszenie['tresc'])) . '
        </div>

        <div class="contact-section">
            <h3>Zainteresowany? Skontaktuj się!</h3>
            <p><strong>Email sprzedawcy:</strong> ' . htmlspecialchars($ogloszenie['email']) . '</p>
            <p>Data dodania ogłoszenia: ' . $ogloszenie['data_dodania'] . '</p>
        </div>

        <div class="footer">
            Wygenerowano z serwisu Ogłoszenia24 | ' . date("Y-m-d H:i") . '
        </div>
    </div>
</body>
</html>';

// 6. Konfiguracja i generowanie PDF
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans'); // Kluczowe dla polskich znaków
$options->set('isRemoteEnabled', true);      // Pozwala na ładowanie obrazków

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Ustawienie formatu A4 w orientacji pionowej
$dompdf->setPaper('A4', 'portrait');

// Renderowanie
$dompdf->render();

// Wyrzucenie pliku do przeglądarki (stream)
// 'Attachment' => 0 oznacza otwarcie w przeglądarce, 1 oznacza pobranie
$dompdf->stream("ogloszenie_" . $id . ".pdf", ["Attachment" => 0]);
?>
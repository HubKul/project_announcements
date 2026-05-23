# System Ogłoszeń (Classified Ads Platform)

W pełni funkcjonalna, nowoczesna platforma do wystawiania i przeglądania ogłoszeń, napisana w języku PHP. Aplikacja oferuje system rejestracji użytkowników, zarządzanie własnymi ofertami (dodawanie, edycja, usuwanie) oraz wyszukiwanie i sortowanie ogłoszeń.

## ✨ Funkcjonalności

- **Autoryzacja Użytkowników:** Bezpieczny system rejestracji i logowania (hasła szyfrowane algorytmem BCRYPT).
- **Zarządzanie Ogłoszeniami:** Autoryzowani użytkownicy mogą dodawać nowe ogłoszenia, podawać ceny, opisy i kategorie, a także je edytować i usuwać.
- **Bezpieczny Upload Zdjęć:** Możliwość dodawania zdjęć do ofert. Mechanizm obsługujący upload chroni przed wykonaniem złośliwego kodu (RCE), weryfikując fizyczny nagłówek MIME (finfo) przesyłanych plików.
- **Wyszukiwanie i Filtrowanie:** Użytkownicy mogą przeszukiwać ogłoszenia po kategoriach oraz dowolnych frazach tekstowych. Wyniki można sortować (np. po cenie, od najnowszych) oraz działa wbudowany system stronnicowania (pagination).
- **Generowanie PDF:** Możliwość wygenerowania ulotki w formie pliku PDF dla konkretnego ogłoszenia (przycisk w szczegółach oferty).
- **Ochrona przed SQL Injection oraz XSS:** Zapytania bazodanowe korzystają z mechanizmu *Prepared Statements*, a tekst na froncie jest bezpiecznie escapowany (`htmlspecialchars`).
- **Bezpieczna Konfiguracja:** Wykorzystanie paczki `vlucas/phpdotenv` oraz pliku `.env` do ładowania poświadczeń do bazy danych, bez ich wyciekania do repozytorium gita.

## 🛠️ Stack Technologiczny

- **Backend:** PHP 8+
- **Baza danych:** MySQL / MariaDB
- **Zarządzanie pakietami:** Composer
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)

## 🚀 Instalacja i uruchomienie (Localhost)

Skopiuj repozytorium do swojego środowiska serwerowego (np. XAMPP, WAMP, Laragon).

### 1. Pobranie i instalacja zależności
Musisz zainstalować pakiety środowiskowe używając Composera:
```bash
git clone <url_twojego_repozytorium>
cd projekt_ogloszenia
composer install
```

### 2. Baza danych
1. Utwórz nową, pustą bazę danych w swoim narzędziu np. phpMyAdmin (nazwij ją np. `ogloszenia`).
2. Zaimportuj czystą strukturę tabel korzystając z dołączonego pliku `schema.sql`.

### 3. Konfiguracja połączenia
1. Skopiuj dostarczony plik szablonu konfiguracji środowiska:
   ```bash
   cp .env.example .env
   ```
2. Otwórz wygenerowany plik `.env` i wpisz prawdziwe dane uwierzytelniające dla własnej bazy danych:
   ```env
   DB_HOST=localhost
   DB_USER=twoj_uzytkownik
   DB_PASS=twoje_haslo
   DB_NAME=ogloszenia
   ```

### 4. Uruchomienie
Twoja aplikacja powinna być teraz gotowa do działania. Otwórz przeglądarkę i wejdź na lokalny adres projektu:
```text
http://localhost/projekt/ogloszenia/
```

## 🔒 Bezpieczeństwo
Aplikacja jest przystosowana do pracy na serwerze zdalnym, ukrywając wrażliwe dane poza wzrokiem niepowołanych użytkowników (wymaga skonfigurowania blokady dostępu z zewnątrz do pliku `.env` przez odpowiedni `htaccess` w razie korzystania z Apache). W systemie została wdrożona rygorystyczna blokada plików przesyłanych przez użytkownika.

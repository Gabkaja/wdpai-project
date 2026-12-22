# AGENTS.md

Instrukcje dla agentów pracujących w tym repozytorium.

## Projekt

StreamRip — katalog kart kolekcjonerskich dla widzów streama. Aplikacja PHP 8.3
bez frameworka: własny router, kontrolery i widoki `.html.php`.

## Tech stack

| Warstwa | Technologia |
|---|---|
| Backend | PHP 8.3 (bez frameworka) |
| Serwer HTTP | Nginx + php-fpm |
| Autoload | Composer (PSR-4) |
| Konteneryzacja | Docker Compose |
| Baza danych | PostgreSQL (PDO, `pdo_pgsql`) |
| Tunel publiczny | ngrok (opcjonalnie, statyczna domena) |

## Uruchomienie

Przed pierwszym buildem wygeneruj lokalny certyfikat (klucz `docker/nginx/certs/server.key` jest poza repozytorium):

```bash
sh docker/nginx/certs/generate.sh
```

Jeśli host nie ma `openssl`, użyj kontenera:

```bash
docker run --rm -v "$PWD/docker/nginx/certs:/certs" alpine:3.20 sh -c "apk add --no-cache openssl >/dev/null && sh /certs/generate.sh"
```

Następnie:

```bash
docker compose up --build -d
```

Aplikacja: https://localhost:8080 (HTTPS na porcie `APP_PORT`). HTTP na
http://localhost:8081 (`APP_HTTP_PORT`) przekierowuje na HTTPS.

Jednorazowa usługa `composer` instaluje zależności do `vendor/` przed startem
`php` i `cron`, więc świeży klon nie wymaga lokalnego Composera ani
zacommitowanego `vendor/`. Usługa nie dostaje sekretów aplikacji; `.env` i `.git`
są wykluczone z kontekstu budowania przez `.dockerignore`.

Domyślny `docker compose up --build -d` uruchamia wszystkie usługi, w tym `cron`.
Sam worker: `docker compose up -d --build cron`. Panel ngroka: http://localhost:4040
(gdy tunel działa).

Po zmianach w `composer.json` lub strukturze namespace:

```bash
docker compose run --rm composer
docker compose exec php composer dump-autoload
```

Pierwsze polecenie reinstaluje zależności (i odświeża autoloader), drugie jest
potrzebne tylko po zmianach autoload/namespace.

## Ngrok i wystawienie publiczne

- Usługa `ngrok` w `docker-compose.yaml` tuneluje `server:443` (HTTPS) na statyczną domenę z `NGROK_DOMAIN`. Uruchamia się ją przez `docker compose up -d ngrok`.
- Polecenie agenta to `["http", "--url=${NGROK_DOMAIN}", "server:443"]`; ngrok sam używa HTTPS dla portu 443 i nie weryfikuje self-signed certyfikatu upstream. `--domain` jest przestarzałe. `NGROK_AUTHTOKEN` i `NGROK_DOMAIN` czyta wyłącznie usługa `ngrok`, nie kontener `php`.
- Token i domena żyją tylko w `.env`. Token nieprawidłowy/obcięty powoduje pętlę
  restartów (`ERR_NGROK_105`); domena musi być zarezerwowana na koncie ngrok
  (**Domains**), inaczej tunel nie wstanie. Darmowy plan pokazuje przeglądarce
  stronę ostrzegawczą ngroka.
- Nie dodawaj Basic Auth na poziomie tunelu — autoryzację `/admin` realizują sesje i
  role aplikacji.
- Przy publicznym wystawieniu obowiązuje: `APP_ENV=production` i `APP_DEBUG=false`
  (brak wyjścia debugowania), porty PostgreSQL (`5432`) i Mailpita (`8025`, `1025`)
  zbindowane do `127.0.0.1`, a Nginx blokuje ukryte pliki
  (`location ~ /\.(?!well-known).* { deny all; }`), żeby nie dało się pobrać `.env`
  ani `.git`.

## Struktura

```
public/index.php              # front controller — jedyny punkt wejścia HTTP
public/css/style.css          # style
public/js/api.js              # klient Fetch API (CSRF, timeout, koperta JSON)
public/js/theme.js            # motyw jasny/ciemny i podgląd hasła
public/js/sound.js            # hak Web Audio (obecnie placeholder: configure/play nic nie robią)
public/js/packs/              # moduły strony paczek: index, state, buy, open, settings, history, stage, ui, messages
public/js/admin/              # moduły panelu admina: grafiki kart, usuwanie karty, filtry i grupowanie logów
public/views/*.html.php       # widoki (fragmenty treści wstawiane do layoutu)
public/views/layout.html.php  # wspólny layout (header, content, footer)
public/views/admin/*.html.php # podstrony panelu admina (karty, użytkownicy, logi)
public/views/admin-bot.html.php # panel bota Kick
public/views/partials/*.php   # partiale: header, footer, card-list, menu użytkownika
public/views/partials/admin-layout.html.php # layout panelu admina z nawigacją sekcji
public/uploads/avatars/       # awatary (poza .gitkeep ignorowane przez git)
public/uploads/cards/         # grafiki kart (poza .gitkeep ignorowane przez git)
src/Routing.php               # router (rejestracja + dispatch)
src/controllers/              # kontrolery (namespace App\Controller)
src/Model/                    # modele danych (namespace App\Model)
src/Repository/               # źródła danych (namespace App\Repository)
src/Repository/PackRepository.php           # kupno i otwieranie paczek, historia
src/Repository/UserSettingsRepository.php   # ustawienia otwierania per użytkownik
src/Repository/RarityRepository.php         # rzadkości i szanse (LEFT JOIN cards)
src/Repository/EmailVerificationRepository.php # tokeny weryfikacji e-mail (hash SHA-256, TTL, jednorazowość, cooldown)
src/Repository/LoginAttemptRepository.php # nieudane logowania do throttlingu
src/Service/AuthValidationService.php # walidacja rejestracji i limitów wejścia
src/Service/LoginThrottleService.php  # progi blokady logowania (5/900 s)
src/Service/MailService.php   # transport SMTP PHPMailera konfigurowany z MAIL_*
src/Service/EmailVerificationService.php # wystawianie tokenów, lokalizowany e-mail weryfikacyjny
src/controllers/EmailVerificationController.php # strona weryfikacji i ponownego wysłania
src/Container.php             # współdzielone PDO i UserRepository
src/Database.php              # fabryka połączenia PDO (statyczny cache)
database/                     # numerowane skrypty SQL (schemat, widoki, dane startowe)
database/07-pack-stock-and-settings.sql # users.unopened_packs, pack_purchases, user_settings, is_new
database/08-pack-purchase-limit.sql     # pack_settings.max_purchase_packs
database/12-kick-points.sql              # users.kick_points
database/13-pack-purchase-points-split.sql # podział punktów i ledger point_transactions
database/14-bot-schema.sql               # tabele bota (settings, credentials, commands, events, logs)
database/15-cron.sql                     # cron_runs
database/16-point-transaction-reference-text.sql # reference_id jako tekst
database/17-bot-public-url-and-notices.sql # public_url i bot_unlinked_notices
database/18-bot-command-log-reason.sql # reason, delivery_type i http_status w logu komend
database/19-email-verification.sql # users.email_verified_at i email_verification_tokens
database/20-card-image.sql # cards.image_path
database/22-login-attempts.sql # login_attempts (throttling logowania)
src/Service/CardImageProcessor.php # walidacja grafiki karty, crop 600x840, WebP, zapis i usuwanie
src/Service/KickBotClient.php # OAuth bota, wysyłka czatu, subskrypcje zdarzeń
src/Service/BotEventProcessor.php # punkty, komendy i status live z webhooka
src/Service/BotCommandHandler.php # parsowanie komend, cooldowny, odpowiedzi
src/Service/BotTokenService.php   # szyfrowane tokeny bota
src/Service/BotMessageRenderer.php # lokalizowane odpowiedzi bota
src/Service/BotPointsService.php   # naliczanie punktów z czatu i cooldowny
src/Service/BotTokenCipher.php     # szyfrowanie tokenów AES-256-GCM
src/Service/KickWebhookVerifier.php # weryfikacja podpisu webhooka
src/Repository/BotSettingsStore.php # interfejs odczytu ustawień bota i cache klucza publicznego
src/Service/KickPublicKeyFetcher.php # interfejs pobierania klucza publicznego Kicka
src/Repository/PointTransactionRepository.php # ledger punktów i idempotencja
tests/                        # testy jednostkowe PHPUnit (namespace App\Tests)
tests/Support/                # pomocnicze klasy testowe (np. kontroler do testów routera)
tests/Service/                # testy serwisów (szyfrowanie tokenów, webhook, walidacja, bot)
phpunit.xml.dist              # konfiguracja PHPUnit (bootstrap, cache, strict warnings/risky)
src/controllers/KickWebhookController.php # podpisany endpoint webhooka Kick
src/Service/Cron/             # zadania cron (purge, refresh token, subskrypcje)
bin/cron.php                  # punkt wejścia crona
bin/simulate-kick-event.php   # lokalna symulacja zdarzeń Kick
docker/cron/                  # crontab dla usługi cron
docker/nginx/certs/           # skrypt generowania certyfikatu (certyfikat i klucz poza repo)
docker/ngrok/ngrok.yml        # konfiguracja agenta ngrok
docker/                       # konfiguracja nginx, php, db
```

## Architektura — obowiązujące zasady

Przepływ: **nginx → `public/index.php` → `Routing::dispatch()` → kontroler → widok**.

- **Trasy** rejestruje się wyłącznie w `public/index.php` przez `$routing->get(...)` /
  `$routing->post(...)`. Nie dodawaj routingu w kontrolerach.
- **Parametry trasy** zapisuje się jako `{nazwa}`; router obsługuje tylko wartości
  cyfrowe (`\d+`) i konwertuje je na `int`.
- **Kontrolery** dziedziczą po `App\Controller\AppController` (wymusza to `dispatch()`,
  inaczej `RuntimeException`). Klasy są `final`, akcje zwracają `void`.
- **Dane** przekazuje się do widoku wyłącznie przez `$this->render('nazwa', [...])`.
  Klucze tablicy stają się zmiennymi w widoku (`extract`).
- **Layout**: `render()` domyślnie wstawia widok do `public/views/layout.html.php`
  (jako `$content`); layout sam wywołuje partiale `header` i `footer`. Widoki nie
  wywołują ich samodzielnie. Pełną stronę bez layoutu renderuje się przez
  `$this->render(..., null)` (np. `/overlay`).
- **Partiale** wywołuje się przez `$this->partial('nazwa', [...])`; trafiają do
  `public/views/partials/`.
- **Escaping**: każdy tekst z danych wstawiaj przez `htmlspecialchars(...)`.
  Liczby rzutuj przez `(int)` / formatuj `number_format(...)`.
- **Dane źródłowe**: karty, ranking i dane panelu admina pochodzą z PostgreSQL przez `App\Repository\*`. Dane `/profile` pozostają lokalnie w kontrolerze do czasu wdrożenia sesji.
- **404**: brak trasy obsługuje `public/index.php` (`dispatch()` zwraca `false` →
  `DefaultController::notFound()`). `CardController::show()` sam ustawia 404, gdy
  karta nie istnieje. Nieobsłużony wyjątek jest łapany w `public/index.php`,
  logowany do `system_logs` przez `LogRepository::add()` (z fallbackiem na
  `error_log()`), a użytkownik widzi stronę 500 przez
  `DefaultController::serverError()`.

## Baza danych (PostgreSQL)

- Połączenie tworzy wyłącznie `App\Database::connect()` (PDO, `pdo_pgsql`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`). Konfiguracja z `getenv()`: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, przekazywane do kontenera `php` w `docker-compose.yaml` z `.env`. Nie twórz `config.php` ani stałych z hasłami. Wewnątrz Dockera host bazy to `db`, port `5432`.
- SQL wolno pisać tylko w `src/Repository/`. Kontrolery i widoki nie znają PDO ani SQL.
- Każde zapytanie z wartością spoza kodu: `prepare()` + `execute()` z nazwanymi parametrami. Zakaz konkatenacji i interpolacji. `query()` tylko dla stałych zapytań bez parametrów.
- Modele w `src/Model/` (`App\Model`): `final`, bez PDO i SQL, typy jawne. Repozytorium mapuje wiersz na model w prywatnej metodzie `mapRowTo<Model>`. Nie twórz katalogów `src/models` ani `src/repositories`.
- Repozytoria dostają `PDO` przez konstruktor. `App\Database::connect()` cache'uje połączenie, a kontrolery pobierają wspólne `PDO` i `UserRepository` przez `App\Container` (`pdo()`, `userRepository()`), zamiast tworzyć nowe instancje.
- Schemat i dane startowe: `database/NN-nazwa.sql`, montowane do `/docker-entrypoint-initdb.d`. Wykonują się tylko przy pustym wolumenie (`docker compose down -v`, potem `docker compose up --build -d`). Zmianę schematu po scommitowaniu zapisuj w nowym pliku z kolejnym numerem.
- Konwencje SQL: słowa kluczowe wielkimi literami, nazwy w `snake_case`, tabele w liczbie mnogiej, klucze główne `GENERATED ALWAYS AS IDENTITY`, `TIMESTAMPTZ` dla dat, każdy klucz obcy z jawnym `ON DELETE`, nazwane ograniczenia (`<tabela>_<kolumna>_check`).
- Transakcje (`beginTransaction()`, `commit()`, `rollBack()`) tylko w repozytoriach; przy wyjątku `rollBack()` i ponowny `throw`.
- Komunikaty błędów PDO nie trafiają do użytkownika ani do widoku; szczegóły idą do `error_log()` lub `system_logs`.
- Zakaz komentarzy dotyczy też docblocków i plików SQL.
- Nie dodawaj ORM ani bibliotek do obsługi bazy.

## Sesje i uwierzytelnianie

- Sesje natywne PHP, uruchamiane wyłącznie przez klasę `App\Session` (`src/Session.php`). Nie wołaj `session_start()` nigdzie indziej.
- Ustawienia cookie sesji: `HttpOnly`, `SameSite=Lax`, `Secure`, `session.use_strict_mode=1`, `session.use_only_cookies=1`.
- HTTPS wymusza Nginx (port 80 → 301 na 443) oraz `SecurityController::requireHttps()` na trasach logowania i rejestracji. `Session::isHttps()` rozpoznaje `HTTPS` i `X-Forwarded-Proto`.
- W sesji przechowuj wyłącznie `user_id` (int) i token CSRF. Rola i dane użytkownika są za każdym razem odczytywane z bazy przez `UserRepository` pobierany z `App\Container`. Nigdy nie ufaj roli ani id pochodzącym z POST, GET, cookie ani nagłówków.
- Po udanym logowaniu: `session_regenerate_id(true)`. Wylogowanie jest trasą POST z CSRF: wyczyszczenie `$_SESSION`, `session_destroy()` i wygaszenie cookie sesji.
- Walidacja wejścia żyje w `App\Service\AuthValidationService`: e-mail max 255 znaków, hasło 8-72 znaki, nazwa użytkownika 3-50 znaków. Limity są egzekwowane po stronie serwera i odzwierciedlone w `maxlength` formularzy.
- Throttling logowania: `App\Service\LoginThrottleService` i `App\Repository\LoginAttemptRepository` (`login_attempts`) blokują parę IP/e-mail na 15 minut po 5 nieudanych próbach w 15 minut (HTTP 429 z `Retry-After: 900`); udane logowanie czyści licznik. Nieudane próby trafiają do `system_logs` jako `warning` z e-mailem i IP, nigdy z hasłem.
- Wpisy `login_attempts` starsze niż 30 dni usuwa `PurgeLoginAttemptsTask` (cron `15 4 * * *`).
- Hasła wyłącznie przez `password_hash(..., PASSWORD_DEFAULT)` i `password_verify(...)`. Błędne logowanie zwraca ten sam ogólny komunikat niezależnie od tego, czy e-mail istnieje.
- Każda trasa POST wymaga ważnego tokenu CSRF (pole ukryte `csrf_token`, porównanie przez `hash_equals`). Wylogowanie jest trasą POST.
- Ochrona tras: `AppController::requireLogin()` i `AppController::requireRole(string $role)`. Niezalogowany → przekierowanie na `/login`; zalogowany bez wymaganej roli → 403. Strony chronione wysyłają `Cache-Control: no-store`.
- Po udanym POST zawsze przekierowanie (Post/Redirect/Get). Przy błędach walidacji: ponowne wyrenderowanie formularza ze statusem 422.
- Trasy POST rejestruje się tak jak GET, w `public/index.php`.

## HTTPS

- Nginx nasłuchuje na 443 z certyfikatem `docker/nginx/certs/server.crt` i kluczem `server.key`; oba są generowane lokalnie przez `generate.sh` i ignorowane przez git (w repo są tylko `generate.sh` i `.gitkeep`).
- Port 80 (`APP_HTTP_PORT`) zwraca 301 na `https://$host:APP_PORT` (`HTTPS_PORT` w kontenerze).
- Nginx ustawia HSTS, `fastcgi_param HTTPS on` i `X-Forwarded-Proto https`; trasy logowania i rejestracji dodatkowo wymuszają HTTPS przez `SecurityController::requireHttps()`.
- Cookie sesji ma zawsze `Secure`; lokalny self-signed certyfikat wymaga jednorazowej akceptacji w przeglądarce.

## Weryfikacja e-mail

- Wiadomości wysyła wyłącznie `App\Service\MailService` przez PHPMailera (`isSMTP()`); konfiguracja tylko z `getenv()`: `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` (`none`|`tls`|`ssl`), `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`. Nie twórz `config.php`.
- Lokalnie celem jest usługa `mailpit` (`mailpit:1025`, bez szyfrowania i uwierzytelniania); podgląd w http://localhost:8025. Przełączenie na prawdziwy SMTP to wyłącznie zmiana `MAIL_*` w `.env`.
- Link weryfikacyjny buduje `EmailVerificationService` z `APP_URL`, z fallbackiem na `BOT_PUBLIC_URL` i `http://localhost:8080`. Nigdy nie używaj nagłówka `Host`.
- Token: `random_bytes(32)` (base64url), w bazie wyłącznie hash SHA-256 (`email_verification_tokens.token_hash`, UNIQUE), TTL 24 h, jednorazowość przez `used_at`, porównania i wyszukiwanie po hashu. Stałe TTL i cooldownu żyją w `EmailVerificationRepository`.
- `GET /verify-email?token=...` pokazuje ogólną stronę sukcesu lub błędu; nie ujawnia, czy token był zły, wygasły czy zużyty.
- `POST /verify-email/resend` wymaga CSRF, ma cooldown 60 s na konto i zawsze przekierowuje (PRG) z tym samym komunikatem niezależnie od istnienia adresu (brak enumeracji).
- Niezweryfikowane konto nie loguje się hasłem ani przez Kick; po poprawnym haśle widzi komunikat z linkiem do ponownego wysłania. Konta seedowe i istniejące oznaczono jako zweryfikowane w migracji 19.
- Błąd SMTP nie przerywa rejestracji: konto powstaje, błąd trafia do `system_logs` bez haseł i tokenów, użytkownik widzi przetłumaczony komunikat. Wyjątki PDO/SMTP nigdy nie trafiają do widoku.
- E-mail ma część HTML i tekstową (`AltBody`), UTF-8; temat i treść pochodzą z kluczy `mail.verification.*` w katalogach językowych według cookie `lang`.
- Wyczyszczone tokeny usuwa zadanie cron `purge-email-tokens` (`PurgeEmailTokensTask`).

## Integracja z Kick (OAuth)

- Kick OAuth 2.1 z obowiązkowym PKCE: `code_verifier` (losowe bajty, base64url) i `state` generowane przez `random_bytes`, przechowywane wyłącznie w sesji i zużywane jednorazowo; `state` porównuj przez `hash_equals`; `code_challenge_method=S256`.
- Konfiguracja z `getenv()`: `KICK_CLIENT_ID`, `KICK_CLIENT_SECRET`, `KICK_REDIRECT_URI`, przekazywane do kontenera `php` w `docker-compose.yaml` z `.env`. Nigdy nie loguj ani nie renderuj sekretu, kodu autoryzacyjnego ani tokenów.
- Wywołania HTTP do Kicka tylko przez `App\Service\KickClient` (`src/Service/KickClient.php`), na `curl` z PHP (bez nowych bibliotek), z timeoutem. Szczegóły endpointów i pól odpowiedzi weryfikuj w oficjalnej dokumentacji https://docs.kick.com, nie zgaduj.
- Tokeny dostępowe Kicka nie są zapisywane w bazie, o ile zadanie tego wyraźnie nie wymaga. Z odpowiedzi API zapisujemy tylko `kick_user_id` i `kick_username`.
- Tożsamość z Kicka jest wiązana z kontem wyłącznie przez `kick_user_id` (tabela `kick_accounts`), nigdy przez nazwę ani e-mail.
- Wejście przez Kick nie omija ról ani sesji: po udanym callbacku wołaj `Session::login()` tak jak przy logowaniu hasłem.

## Bot Kick (webhooki i punkty z czatu)

- Bot działa wyłącznie na podpisanych webhookach Kick (`POST /webhooks/kick`, typy `chat.message.sent` i `livestream.status.updated`); nie ma publicznego websocketa. Podpis RSA-SHA256 liczy się z `{messageId}.{timestamp}.{rawBody}`, a klucz publiczny pochodzi z `GET https://api.kick.com/public/v1/public-key` i jest cache'owany w `bot_settings.public_key`.
- Konfiguracja wyłącznie z `getenv()`: `BOT_KICK_CLIENT_ID`, `BOT_KICK_CLIENT_SECRET`, `BOT_KICK_REDIRECT_URI`, `BOT_KICK_BROADCASTER_ID`, `BOT_TOKEN_ENCRYPTION_KEY`, `BOT_PUBLIC_URL`; przekazywane do usług `php` i `cron`.
- Tokeny bota są szyfrowane AES-256-GCM (`BotTokenCipher`, klucz wyprowadzany z `BOT_TOKEN_ENCRYPTION_KEY`) i trzymane w `bot_credentials`. Nigdy nie renderuj ani nie loguj tokenów, kodu autoryzacyjnego ani sekretu.
- OAuth **token użytkownika** (konto, które zatwierdziło aplikację) wysyła wiadomości jako konto bota Kick (`@StreamRipBot`), nie jako konto OAuth. **Token aplikacji** (`client_credentials`) służy wyłącznie do subskrypcji zdarzeń i sprawdzania ich stanu. Konto bota musi być moderatorem na czacie streamera.
- `BOT_KICK_BROADCASTER_ID` to tylko fallback; źródłem prawdy jest numeryczny `bot_settings.broadcaster_user_id` (ID kanału, nie slug). Gdy Kick odrzuci `type: "bot"` z HTTP 404, klient ponawia `type: "user"` z `broadcaster_user_id`.
- Parametry punktów, cooldownów i retencji są w `bot_settings`; zmieniaj je przez `/admin/bot`, nie wpisuj na sztywno w PHP.
- Są dwa salda: `users.points` (strona) i `users.kick_points` (Kick). Czat nalicza wyłącznie `kick_points` przez `PointTransactionRepository` (ledger `point_transactions`, źródło `chat`, idempotencja po `reference_id`). Zakup paczki zużywa oba salda według `pack_settings.point_spend_order` (`kick_first` domyślnie, `site_first`).
- Komendy: wbudowane odpowiedzi w katalogach `bot.command.*`, własne szablony w `bot_commands`. Bot ignoruje wiadomości anonimowe, własne i zduplikowane eventy.
- Zadania cykliczne tylko przez `bin/cron.php` (`App\Service\Cron\CronRunner`, blokady advisory, wpisy w `cron_runs`); kontener `cron` uruchamia `docker/cron/root`. Harmonogram: `refresh-token` co 5 min, `purge-events` co 15 min, `check-subscriptions` co 30 min, `purge-logs` codziennie o 04:00, `purge-email-tokens` codziennie o 04:30. Test: `docker compose exec -T cron php bin/cron.php <task|all>`; logi: `docker compose logs -f cron`, historia w `cron_runs`, błędy też w `system_logs`.
- Do lokalnych testów używaj `bin/simulate-kick-event.php` (omija podpis HTTP, ale zachowuje reguły biznesowe).
- SQL wyłącznie w `src/Repository/`; kontrolery i serwisy nie znają PDO poza przekazaniem połączenia.

## Paczki kart i transakcje

- Paczki są kupowane i otwierane osobno. Kupno: `PackRepository::buy()` w jednej transakcji: `SELECT ... FOR UPDATE` na wierszu użytkownika, odjęcie `cost_points * quantity` punktów, zwiększenie `users.unopened_packs`, wpis w `pack_purchases`, wpis `info` w `system_logs`. Otwarcie: `PackRepository::openFromStock()` w jednej transakcji: blokada wiersza użytkownika, zmniejszenie `unopened_packs`, losowanie, wpisy `pack_openings` i `pack_opening_cards`, aktualizacja `user_cards`, wpis `info` w logu. Każdy wyjątek: `rollBack()` i ponowny `throw`.
- Parametry są w bazie: `pack_settings` (`cards_per_pack`, `cost_points`, `max_bulk_packs`) i `rarities.drop_weight`. Nie wpisuj ich na sztywno w PHP.
- Losowanie wyłącznie przez `random_int()`: najpierw rzadkość wg wag (pomijaj rzadkości bez kart), potem losowa karta tej rzadkości. Karty mogą się powtarzać. `pack_opening_cards.is_new` oznacza pierwszą kopię karty w kolekcji użytkownika (wynik `RETURNING quantity` z upsertu równy 1).
- Ustawienia otwierania są per użytkownik w `user_settings`; brak wiersza oznacza wartości domyślne (takie same w kodzie i w bazie); zapis przez UPSERT.
- Wyjątki biznesowe to `\DomainException` z kodem w komunikacie: `insufficient_points`, `no_unopened_packs`, `invalid_quantity`, `user_not_found`, `pack_not_configured`. Nie twórz własnych klas wyjątków.
- Punkty i magazyn paczek zmienia się wyłącznie w repozytoriach, nigdy na podstawie wartości z żądania.
- Wynik otwarcia (`GET /packs/{id}`) widzi tylko właściciel; cudzy lub nieistniejący wpis = 404.
- Podsumowanie otwarcia pojawia się z opóźnieniem pod kartami, nie zastępuje ich; scena ma stałą wysokość, więc okno nie zmienia rozmiaru między seal, kartami i podsumowaniem.

## Settings

- Settings routes live under `/settings/{account,packs,privacy,performance}`; `/settings` redirects to `/settings/account`.
- All settings pages are handled by `App\Controller\SettingsController` (final, extends `AppController`), require a logged-in user (reuse `AppController::requireLogin()`), and render inside a shared settings layout with a side navigation.
- Routes are registered only in `public/index.php`.
- The user menu (avatar or initial + dropdown: Profile, Settings, Admin for admins, Logout) is a single partial included by the main layout; logout stays a POST with CSRF token.
- Avatar files live in `public/uploads/avatars/{user_id}.webp`, column `users.avatar_path` is nullable; no avatar means a circle with the user's initial.
- Per-user preferences live in `user_settings`; new columns only via new migration files `database/NN-*.sql` with the next free number.
- Lite mode: `user_settings.lite_mode`; when enabled `<html>` gets class `is-lite`, which disables box-shadow glows, backdrop-filter, animations and transitions; pack opening skips animations and lists use page size 12 instead of 24.
- Collection visibility: `user_settings.collection_visibility` (`public` | `private`, default `public`); private hides the card list on `/users/{id}`, leaderboard stays public, admins see everything.
- Password change requires the current password, new password min 8 chars and different from the old one, calls `session_regenerate_id(true)`, writes to `system_logs` without any password in the context, and does not log out other devices.
- Avatar upload: JPG/PNG/WebP, max 2 MB, validated by MIME via `finfo`, cropped to a 256x256 square, saved as WebP (requires the `gd` extension in the php Dockerfile).

## Grafiki kart

- Grafika karty jest opcjonalna i zarządzana wyłącznie w panelu admina (`/admin/cards`); `cards.icon` pozostaje wymaganą ikoną zastępczą. Kolumna `cards.image_path` (nullable) powstaje w `database/20-card-image.sql`.
- Walidacja i konwersja wyłącznie w `App\Service\CardImageProcessor`: JPG/PNG/WebP, max 2 MB, max 4000 px na bok, crop centralny do 600x840, WebP quality 85. Plik trafia do `public/uploads/cards/{card_id}.webp`, a w bazie zapis jest ścieżką względną `uploads/cards/{card_id}.webp`.
- Formularz create/edit ma `enctype="multipart/form-data"`, pole `image`, checkbox `remove_image` i podgląd w `public/js/admin/cards.js`. Wybrany plik ma pierwszeństwo nad `remove_image`; podmiana zapisuje nowy plik, usunięcie czyści `image_path` i kasuje plik.
- Błąd grafiki nie cofa zapisu tekstu karty: karta zostaje zapisana bez grafiki, błąd idzie do `system_logs`, a użytkownik widzi flash `admin.flash.card_image_failed`. Usunięcie karty kasuje plik dopiero po udanym `CardRepository::delete()`.
- URL grafiki buduje `AppController::cardImageUrl()` z `?v=filemtime`; brak grafiki daje `null`. API kolekcji i otwarcia paczek zwraca pole `image_url` (`null` bez grafiki).
- Widoki pokazują grafikę, gdy istnieje, a w przeciwnym razie dotychczasową ikonę. Styl obrazów nie może zmieniać układu kart; lite mode nie wyłącza samych obrazów.

## JSON API

- Trasy `/api/...` rejestruje się w `public/index.php`; kontrolery `*ApiController` dziedziczą po `AppController` i odpowiadają wyłącznie JSON przez `AppController::json()`. Bez przekierowań i HTML. Każda odpowiedź ma `Cache-Control: no-store`.
- Niezalogowany: 401 `unauthenticated` (JSON, nie przekierowanie). Brak roli: 403 `forbidden`.
- CSRF: każdy POST pod `/api/` wymaga nagłówka `X-CSRF-Token` (porównanie `hash_equals` z tokenem sesji); błąd = 403 `csrf_failed`.
- Koperta: sukces `{"ok":true,"data":{...}}`, błąd `{"ok":false,"error":{"code":"snake_case","message":"English text","fields":{...}}}` (`fields` tylko przy 422).
- Statusy: 400 `invalid_json`, 401, 403, 404 `not_found`, 409 konflikty biznesowe (`insufficient_points`, `no_unopened_packs`), 422 `validation_failed`, 500 `internal_error`.
- Walidacja ścisła: typy (liczby całkowite w JSON, nie napisy), zakresy, nieznane pola odrzucane. Nigdy nie zwracaj haszy haseł, tokenów ani komunikatów PDO.
- Nieobsłużony wyjątek na ścieżce zaczynającej się od `/api/` zwraca JSON 500 (`internal_error`) zamiast strony HTML; szczegóły trafiają do `system_logs`.
- Reguła Post/Redirect/Get nie dotyczy tras `/api/`.

## Logi systemowe

- `/admin/logs` filtruje po `user`, `user_id`, `level` (`info`, `warning`, `error`), `q` (wiadomość, do 100 znaków), `from`, `to` (`YYYY-MM-DD`) oraz `page`. `log={id}` wskazuje wpis do otwarcia i przewinięcia.
- Filtrowanie i stronicowanie żyją wyłącznie w `LogFilterFactory` i `LogRepository`; widok nie zna SQL. `pageForEntry()` wyznacza stronę zawierającą wskazany wpis pod aktywnymi filtrami.
- Wpisy grupuje się po dniach. Domyślnie otwarta jest grupa dzisiejsza, starsze są zwinięte, a przy aktywnym filtrze wszystkie grupy są otwarte. Wpis rozwija pełną wiadomość, id, pełną datę i pretty-printed JSON kontekstu; dostępne są kopiowanie JSON i link do wpisu.
- Pierwsza strona ma 50 wpisów (25 w lite mode). `Load more` pobiera kolejną stronę z `GET /api/admin/logs` i dopisuje wpisy bez przeładowania; API jest tylko dla admina (401/403) i zwraca m.in. `day`, `day_label`, `time_label`, `context_json`.
- `q` jest podświetlane przez `<mark>`: serwer escapuje fragmenty i buduje znaczniki, a JS dla doładowanych wpisów używa text nodes i `<mark>`, nigdy `innerHTML`.
- Linki logów przechodzą przez `live-search.js`; parametr `?log` zostaje w URL, a `MutationObserver` otwiera i przewija do wpisu po podmianie wyników.

## Frontend (CSS/JS)

- Czysty JavaScript (moduły ES) w `public/js/`, bez bibliotek i bez kroku budowania. Strony renderuje serwer; JS rozszerza interaktywne widoki (paczki, kolekcje i sortowanie profilu).
- Całe Fetch API przechodzi przez jeden moduł `public/js/api.js`: `credentials: 'same-origin'`, nagłówki `Accept` i `Content-Type: application/json`, `X-CSRF-Token` z `<meta name="csrf-token">`, timeout 10 s przez `AbortController`, parsowanie JSON, mapowanie statusów HTTP na błędy z `code` i `message`. UI zawsze pokazuje stan ładowania (`aria-busy`), sukces i błąd.
- Dane z JSON wstawiaj przez `textContent` i API DOM, nigdy przez `innerHTML`.
- Animacje w CSS (tylko `transform` i `opacity`), wyłączane przy `prefers-reduced-motion: reduce` (wynik od razu widoczny).
- Dźwięk przez Web Audio API w `public/js/sound.js` (synteza, bez plików audio), `AudioContext` tworzony leniwie po geście użytkownika, z poszanowaniem ustawień `sound_enabled` i `sound_volume`.
- Dostępność: interaktywne elementy to prawdziwe `<button>`, widoczny fokus, obsługa klawiatury, wyniki ogłaszane przez region `aria-live="polite"`.
- CSS w BEM, korzystaj z tokenów z `public/css/style.css`.
- Filtry katalogu, profilu i rankingu to parametry GET renderowane po stronie serwera; linki filtrów zachowują pozostałe parametry, a SQL pozostaje w repozytoriach.
- Filtry katalogu, profilu i rankingu odświeżają wyniki na żywo przez `public/js/ui/live-search.js` (debounce wyszukiwania, podmiana regionów `data-live-search-results`, `replaceState` dla wyszukiwania i `pushState` dla filtrów, `popstate` dla wstecz/dalej, zachowany fokus i `aria-busy`); formularz oznaczaj `data-live-search`, a wynikowe fragmenty `data-live-search-results`. Kolekcje w paczkach i profilu publicznym korzystają z debounced API.
- Responsywność jest mobile-first, breakpointy w `rem`: `40rem` (etykiety przycisków gościa, padding przycisków), `45rem` (nawigacja mobilna zmienia się w poziomą, układ ustawień i panelu admina), `48rem` (dwukolumnowe układy, podium, formularz admina, podgląd karty, sidebar paczek 20rem), `64rem` (nagłówek w jednym wierszu, sidebar paczek 26rem, profil w dwóch kolumnach).
- Strona nie może przewijać się poziomo przy szerokości od `320px`; szerokie tabele i listy przewijają się wewnątrz własnych kontenerów `overflow-x: auto`, a siatki używają `minmax(0, 1fr)`, `min-width: 0` i `overflow-wrap: anywhere` zamiast `white-space: nowrap` na tekstach.
- Interaktywne elementy mają co najmniej `44px` wysokości lub boku (`--size-control-md`); mniejsze chipy rzadkości korzystają z `--size-control-sm`. Pola formularzy mają `font-size: 1rem` (brak zoomu na iOS). Elementy przy krawędziach ekranu i dialogi uwzględniają `env(safe-area-inset-*)` oraz `viewport-fit=cover`.
- Menu rozwijane (język, konto) muszą mieścić się w viewport (`max-width: calc(100vw - 2rem)`), zamykać się po wyborze pozycji, kliknięciu poza menu i klawiszem Escape; menu mobilne nawigacji zamyka się Escape i przy zmianie breakpointu.

## Konwencje kodu

- **Nie dodawaj frameworków ani zależności bez zgody.**
- `declare(strict_types=1);` w każdym pliku PHP.
- Typy parametrów i wartości zwracanych zawsze jawnie.
- Wcięcie 4 spacje, otwierający `{` w nowej linii dla klas/metod.
- Code, commit messages and catalog keys are English; user-visible text lives only in the language catalogs (no comments in code).
- **Nie dodawaj komentarzy** do kodu, chyba że zostaniesz o to poproszony.
- Klasy domenowe/Repository jako `final`; brak dziedziczenia poza `AppController`.
- HTML: semantyczny, dostępny (`aria-*`, `role`), nazwy klas w BEM
  (`block__element--modifier`).

## Localization

- Supported languages: `en` (default and fallback) and `pl`. Catalogs: `src/lang/en.php` and `src/lang/pl.php`, each returns a flat array with dotted English keys (`nav.about`, `auth.login.invalid_credentials`, `api.error.csrf_failed`, `js.packs.saving`).
- No user-visible text hard-coded in views, controllers, services or JS: titles, labels, placeholders, aria-labels, alt, flash messages, validation and API error messages, `confirm()` texts, 404/403/500 pages.
- Use `t('key', ['name' => $x])` and `tn('key', $count, [...])` (global helpers from `src/i18n.php`). Placeholders use `{name}`; both languages must use the same set. Output is always escaped: `<?= htmlspecialchars(t('nav.about')) ?>`. Catalog values are plain text, never HTML.
- Plurals: a plural entry is an array with CLDR categories. English needs `one` and `other`; Polish needs `one`, `few`, `many`, `other` (`one`: 1; `few`: ends in 2-4 except 12-14; `many`: other integers). `{count}` is added automatically.
- Missing key falls back to the English catalog, then to the key itself.
- API: `error.code` stays stable and untranslated; `error.message` and `fields` messages are translated by key (`api.error.<code>`, `api.validation.<field>.<rule>`). Business `\DomainException` keeps the code in the message; the boundary (controller) maps the code to a translated text.
- JS: texts come from the `js.*` keys, injected by the layout as `<script type="application/json" id="i18n-data">`; `public/js/i18n.js` exposes `t()`/`tn()` (uses `Intl.PluralRules`) and the current language from `<html lang>`.
- Language selection: cookie `lang` (`en`|`pl`), default `en`, no `Accept-Language` detection; changed through `POST /language` (CSRF, local redirect only). `<html lang>` always reflects the current language, including the overlay page.
- Dates and numbers go through `App\Formatter` in PHP and `Intl` with the current language in JS; no `intl` PHP extension is used.
- Not translated: card names, descriptions and rarities from the database, `system_logs` entries, error codes, CSS classes.
- Every new text needs a key in both catalogs; run `docker compose exec -T php php bin/check-lang.php` before committing.

### Polish glossary

- pack = paczka, card = karta, collection = kolekcja, leaderboard = ranking,
  rarity = rzadkość, drop = drop, viewer = widz, points = punkty, stream = stream,
  profile = profil, settings = ustawienia, log in = zaloguj się,
  log out = wyloguj się, register = zarejestruj się, avatar = awatar,
  admin = administrator, "Load more" = "Pokaż więcej", "Retry" = "Spróbuj ponownie",
  "Saved" = "Zapisano", "Saving…" = "Zapisywanie…".
- Tone: natural and direct (second-person singular, lowercase, or impersonal
  forms), no calques from English and no "Państwo".

## Stan prac / znane placeholdery

Nie traktuj poniższych jako błędów do „naprawienia” bez polecenia:

- Formularz promo code w `/profile` nie ma trasy POST (celowy placeholder do czasu wdrożenia kolekcji i punktów). Upload awatara jest w `/settings/account`.
- `public/js/sound.js` jest placeholderem: `configure()` i `play()` nic nie robią, więc ustawienia dźwięku są zapisywane, ale nie odtwarzają audio.
- Routing obsługuje tylko parametry numeryczne (świadome, tymczasowe).
- Punkty z czatu naliczają się tylko z webhooków `chat.message.sent`; aplikacja nie mierzy czasu oglądania i nie odtwarza wiadomości utraconych, gdy webhook, bot lub tunel był offline.
- Darmowy plan ngroka pokazuje w przeglądarce ekran ostrzegawczy; to ograniczenie planu, nie błąd aplikacji.
- Katalog `src/controllers` (mała litera) odbiega od PSR-4 (`src/Controller`) i działa
  dzięki osobnemu mapowaniu w `composer.json`. Zmiana nazwy jest planowana, ale
  niskopriorytetowa — nie wykonuj jej przy okazji innych zadań.

## Testy jednostkowe

- Testy piszemy w PHPUnit 12 (`phpunit/phpunit` w `require-dev`, konfiguracja w `phpunit.xml.dist`), wyłącznie w `tests/` z namespace `App\Tests\` (`autoload-dev`). Uruchomienie: `docker compose exec -T php composer test` (alias `vendor/bin/phpunit`).
- Testy są odizolowane od bazy, sieci i zegara: mocki i stuby PHPUnit (`createMock`, `createStub`) dla interfejsów zamiast finalnych klas z PDO; czas przez stałe `DateTimeImmutable`; klucze RSA generowane w `setUpBeforeClass`; `getenv()`/`$_COOKIE`/`Translator::setCurrent()` przywracane w `tearDown`.
- Zakaz komentarzy i docblocków w testach — adnotacje PHPUnit (`#[DataProvider]`, `#[CoversClass]`, `#[Test]`) i opisowe nazwy metod `test...`.
- Każda klasa testowa jest `final`, ma `declare(strict_types=1);` i nie zależy od kolejności uruchomienia (`--order-by=random` musi przechodzić).
- Nowa logika backendu (serwisy, router, tłumaczenia, formatery, walidacja, renderowanie wiadomości) wymaga testów pozytywnych i negatywnych w tym samym commicie/PR.
- Gdy test wymaga mocka, a zależność jest finalną klasą, wydziel interfejs w `src/` i wstrzykuj go przez konstruktor zamiast sięgać po PDO/statyczne wywołania.
- Celowo nietestowane jednostkowo: repozytoria i logika wymieszana z SQL/PDO (`EmailVerificationRepository`, losowanie w `PackRepository`, `CardArtwork` z produkcyjnymi ścieżkami, `BotCommandHandler`/`BotPointsService` z finalnymi repozytoriami), kontrolery HTTP i frontend — te weryfikuje się ręcznie.

## Weryfikacja

W projekcie nie ma skonfigurowanego lintera ani statycznej analizy; testy jednostkowe
działają przez PHPUnit. Przed uznaniem zadania za gotowe:

1. Sprawdź składnię zmienionych plików: `php -l <plik>` (lokalnie lub w kontenerze).
2. Uruchom `docker compose exec -T php composer test` (musi przechodzić także z `--order-by=random`; nie może wymagać działającej bazy).
3. Jeśli zmieniałeś autoload/namespace: `docker compose exec -T php composer dump-autoload`.
4. Przetestuj ręcznie dotknięte trasy pod https://localhost:8080; HTTP na http://localhost:8081 musi zwracać 301.
5. Po zmianie `database/*.sql`: `docker compose down -v && docker compose up --build -d`, potem sprawdź strukturę przez `docker compose exec -T db psql`.
6. Uruchom `docker compose exec -T php php bin/check-lang.php` po zmianach tekstów.
7. Po zmianach auth sprawdź, że 5 nieudanych logowań daje 429 z `Retry-After: 900`, `login_attempts` rośnie, a `system_logs` nie zawiera hasła.
8. Po zmianach HTTPS sprawdź certyfikat, cookie `Secure; HttpOnly; SameSite=Lax` i nagłówek HSTS przez `curl -k -I https://localhost:8080/login`; `docker/nginx/certs/server.key` nie może trafić do repo.

Jeśli dodasz kolejne narzędzia (PHPStan, linter) — zaktualizuj tę sekcję.

## Git

- Nie commituj, nie pushuj i nie twórz PR bez wyraźnego polecenia.
- Branch dla każdej funkcji; małe, logiczne commity.
- Łącz branch z `main` merge commitem (`git merge --no-ff`); nie używaj
  fast-forward przy merge'u funkcji.
- Nie usuwaj branchy po merge'u — mają zostać w repozytorium.
- Commity po angielsku: `feat: short description` — nie dodawaj zakresu w nawiasach
  (`feat(theme):`).
- Sekrety wyłącznie w `.env` (poza repozytorium).

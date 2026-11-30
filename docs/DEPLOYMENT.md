# Gamevers - uruchamianie projektu

## Technologie

- Laravel
- PHP
- Vue 3
- Vite
- Pinia
- MySQL
- Docker Compose
- Nginx

## Srodowisko deweloperskie

    sudo docker compose up -d --build

Frontend: http://localhost:5173
Backend: http://localhost:8000

## Kompilacja produkcyjna

    sudo docker compose run --rm --no-deps frontend npm run build

## Serwer produkcyjny

Nalezy polaczyc glowny plik Docker Compose
z plikiem compose.production.yaml.

Przed uruchomieniem frontend-production
nalezy zatrzymac frontend deweloperski,
poniewaz oba korzystaja z portu 5173.

## Bezpieczenstwo

Pliki .env, hasla, klucze aplikacji i kopie
baz danych nie powinny trafic do repozytorium.

Lokalna konfiguracja Nginx nie zastępuje
pelnej konfiguracji publicznego serwera HTTPS.

## Dokumentacja jakosci

Szczegolowy audyt i plan rozwoju: QUALITY.md.

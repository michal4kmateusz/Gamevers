# Gamevers - jakosc projektu

## Standardy

- WCAG 2.2 AA - standard docelowy.
- Core Web Vitals.
- Techniczne SEO.
- Responsywnosc RWD.
- Semantyczny HTML.
- Produkcyjna kompilacja Vue.
- Architektura Laravel REST API.

## Ostatnie wyniki Lighthouse

- Performance: 88/100.
- Accessibility: 96/100.
- Best Practices: 96/100.
- SEO: 100/100.
- Agentic Browsing: 3/4.

Wyniki dotycza lokalnego audytu.
Nie stanowia certyfikatu zgodnosci WCAG.

## Cele Core Web Vitals

- LCP: maksymalnie 2.5 sekundy.
- CLS: maksymalnie 0.1.
- INP: maksymalnie 200 ms.

## Optymalizacje wprowadzone podczas projektu

- Minifikacja JavaScript i CSS.
- Lazy loading widokow Vue.
- Lazy loading obrazow kart.
- Produkcyjny serwer Nginx.
- Kompresja GZIP.
- Cache plikow statycznych.
- Metadane SEO i Open Graph.
- Dane strukturalne Schema.org.
- Widoczny fokus klawiatury.
- Obsluga prefers-reduced-motion.
- Poprawki kontrastu.
- Sterowanie automatycznym sliderem.
- Podstawowe pliki robots.txt i llms.txt.

## Plan dalszego rozwoju

### Wydajnosc

- [ ] Konwersja obrazow do WebP lub AVIF.
- [ ] Responsywne obrazy srcset i sizes.
- [ ] Optymalizacja obrazow LCP.
- [ ] Ograniczenie zbednych zapytan API.
- [ ] Optymalizacja pozostalych animacji.
- [ ] Weryfikacja nieuzywanego JavaScriptu.
- [ ] Weryfikacja back-forward cache.
- [ ] Optymalizacja cache zewnetrznych zasobow.
- [ ] Optymalizacja fontow.
- [ ] Ograniczenie zasobow blokujacych renderowanie.

### Dostepnosc WCAG 2.2 AA

- [ ] Pelny audyt kontrastu wszystkich podstron.
- [ ] Testy nawigacji klawiatura.
- [ ] Testy czytnikow ekranowych.
- [ ] Weryfikacja opisow alternatywnych.
- [ ] Dostepne formularze i komunikaty bledow.
- [ ] Weryfikacja hierarchii naglowkow.
- [ ] Testy powiekszenia tekstu do 200 procent.
- [ ] Testy reflow przy szerokosci 320 px.
- [ ] Kontrola rozmiarow celow interaktywnych.
- [ ] Kontrola niezaslonietego fokusu.
- [ ] Dostepna obsluga GIF i animacji.
- [ ] Dostepne uwierzytelnianie.
- [ ] Pelny audyt manualny WCAG.

### SEO

- [ ] Docelowa domena publiczna.
- [ ] Weryfikacja adresow URL bez hash.
- [ ] Dynamiczna sitemap.xml.
- [ ] Adresy kanoniczne.
- [ ] Indywidualne metadane kazdej gry.
- [ ] Dane strukturalne VideoGame.
- [ ] Weryfikacja indeksowania.
- [ ] Google Search Console.
- [ ] Renderowanie SSR lub prerendering.
- [ ] Poprawna obsluga stron 404.
- [ ] Weryfikacja ai-catalog.json.

### Wdrozenie produkcyjne

- [ ] HTTPS i certyfikat SSL.
- [ ] HTTP/2 lub HTTP/3.
- [ ] Konfiguracja docelowego hostingu.
- [ ] Automatyczne kopie zapasowe.
- [ ] Monitoring bledow aplikacji.
- [ ] CI/CD przez GitHub Actions.
- [ ] Automatyczne testy regresji.
- [ ] Monitoring wydajnosci.

## Status

Projekt demonstracyjny rozwijany w Laravel,
Vue, MySQL, Docker i Nginx.

Pelna zgodnosc WCAG wymaga osobnej weryfikacji.

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pioneer Beer Quiz</title>

    <meta name="description" content="Předveď své znalosti v pub kvízu nejenom o chmelu a pivu!">

    <!-- Open Graph (Facebook, WhatsApp, LinkedIn...) -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://beer-quiz.filipurban.cz/">
    <meta property="og:title" content="Pioneer Beer kvíz Žatec">
    <meta property="og:description" content="Předveď své znalosti v pub kvízu nejenom o chmelu a pivu!">
    <meta property="og:image" content="{{ asset('/images/og_image.jpg') }}">
    <meta property="og:site_name" content="Pioneer Beer kvíz">
    <meta property="og:locale" content="cs_CZ">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="https://beer-quiz.filipurban.cz/">
    <meta name="twitter:title" content="Pioneer Beer kvíz Žatec">
    <meta name="twitter:description" content="Předveď své znalosti v pub kvízu nejenom o chmelu a pivu!">
    <meta name="twitter:image" content="{{ asset('/images/og_image.jpg') }}">

    <!-- Schema.org (pro lepší zobrazení ve vyhledávačích) -->
    <script type="application/ld+json">
        {
          "@@context": "https://schema.org",
          "@@type": "Event",
          "name": "Pioneer Beer kvíz Žatec",
          "description": "Předveď své znalosti v pub kvízu nejenom o chmelu a pivu!",
          "image": "{{ asset('/images/og_image.jpg') }}",
          "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
          "eventStatus": "https://schema.org/EventScheduled",
          "location": {
            "@@type": "Place",
            "name": "Pioneer Beer",
            "address": {
              "@@type": "PostalAddress",
              "streetAddress": "nám. Prokopa Velkého 303",
              "addressLocality": "Žatec",
              "postalCode": "43801",
              "addressCountry": "CZ"
            }
          },
          "offers": {
            "@@type": "Offer",
            "price": "150",
            "priceCurrency": "CZK",
            "url": "https://beer-quiz.filipurban.cz/",
            "availability": "https://schema.org/InStock"
          }
        }
    </script>

    <!-- Canonical URL (pro SEO) -->
    <link rel="canonical" href="https://beer-quiz.filipurban.cz/">

    @if (request()->path() === '/')
        <!-- Úvodní stránka hned stahuje data o nejbližším kole, nečeká na načtení JS -->
        <link rel="preload" href="/api/events/next" as="fetch" crossorigin="anonymous">
    @endif

    <!-- Písmo (latin + latin-ext pro češtinu) z vlastního serveru; načítá se hned, ne až po CSS -->
    @foreach (['latin-ext', 'latin'] as $subset)
        <link rel="preload" href="{{ Vite::asset("node_modules/@fontsource-variable/figtree/files/figtree-{$subset}-wght-normal.woff2") }}" as="font" type="font/woff2" crossorigin>
    @endforeach

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/favicon/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon/favicon.svg" />
    <link rel="shortcut icon" href="/favicon/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Pioneer Beer Quiz" />
    <link rel="manifest" href="/favicon/site.webmanifest" />

    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body>
    <div id="app" class="bg-primary min-h-screen w-full"></div>
</body>

</html>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('images/cat.svg') }}" type="image/svg+xml">

    <title>Assistant virtuel - Marche-en-Famenne</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet"/>

    @vite(['resources/css/app.css'])
</head>
<body class="bg-white font-sans text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">
    <header class="border-b border-neutral-200 dark:border-neutral-800">
        <nav class="mx-auto flex max-w-4xl items-center justify-between px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2 font-semibold">
                <img src="{{ asset('images/cat.svg') }}" alt="" width="32" height="32">
                Marche-en-Famenne
            </a>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('chat') }}" class="rounded-md px-3 py-2 hover:bg-neutral-100 dark:hover:bg-neutral-900">Chat</a>
                <a href="{{ route('filament.admin.auth.login') }}" class="rounded-md border border-neutral-300 px-3 py-2 hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-900">Connexion</a>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-4xl px-6 py-16">
        <section class="text-center">
            <img src="{{ asset('images/cat.svg') }}" alt="" width="96" height="96" class="mx-auto mb-6">
            <h1 class="text-4xl font-semibold tracking-tight">L'assistant virtuel de Marche-en-Famenne</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-neutral-600 dark:text-neutral-400">
                Posez vos questions sur la ville : commerces, démarches administratives, agenda des événements,
                publications légales ou décisions du conseil communal. L'assistant cherche la réponse dans les données officielles de la ville
                et vous donne le lien vers la source.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('chat') }}" class="rounded-md bg-neutral-900 px-5 py-3 font-medium text-white hover:bg-neutral-700 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                    Démarrer une conversation
                </a>
                <a href="{{ route('filament.admin.auth.login') }}" class="rounded-md border border-neutral-300 px-5 py-3 font-medium hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-900">
                    Se connecter
                </a>
            </div>
        </section>

        <section class="mt-20">
            <h2 class="text-2xl font-semibold">Comment ça marche ?</h2>
            <p class="mt-4 text-neutral-600 dark:text-neutral-400">
                L'assistant est un agent conversationnel. Pour chaque question, il interroge les sources ci-dessous,
                puis rédige une réponse courte dans votre langue. Il n'invente ni adresse, ni horaire, ni montant :
                si les sources ne contiennent pas la réponse, il vous le dit et vous renvoie vers
                <a href="https://www.marche.be" class="underline">www.marche.be</a> ou l'administration communale.
            </p>
            <p class="mt-4 text-neutral-600 dark:text-neutral-400">
                Le chat est accessible sans compte. Votre conversation est liée à votre navigateur et disparaît
                à la fin de votre session.
            </p>
        </section>

        <section class="mt-16">
            <h2 class="text-2xl font-semibold">Les sources</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                <li class="rounded-lg border border-neutral-200 p-5 dark:border-neutral-800">
                    <h3 class="font-semibold">Le bottin</h3>
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        L'annuaire des commerces, entreprises, associations et services de la commune.
                    </p>
                    <a href="https://bottin.marche.be" class="mt-3 inline-block text-sm underline">bottin.marche.be</a>
                </li>
                <li class="rounded-lg border border-neutral-200 p-5 dark:border-neutral-800">
                    <h3 class="font-semibold">Le site de la ville</h3>
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        Les pages et documents de www.marche.be : services communaux, démarches, actualités, règlements,
                        tourisme, sport, culture, social…
                    </p>
                    <a href="https://www.marche.be" class="mt-3 inline-block text-sm underline">www.marche.be</a>
                </li>
                <li class="rounded-lg border border-neutral-200 p-5 dark:border-neutral-800">
                    <h3 class="font-semibold">L'agenda</h3>
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        Les événements à venir à Marche-en-Famenne.
                    </p>
                    <a href="https://www.marche.be/tourisme/agenda-des-manifestations/" class="mt-3 inline-block text-sm underline">Agenda des manifestations</a>
                </li>
                <li class="rounded-lg border border-neutral-200 p-5 dark:border-neutral-800">
                    <h3 class="font-semibold">Les publications légales</h3>
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        Les ordonnances de police, fermetures de voirie, règlements et taxes publiés par la commune.
                    </p>
                    <a href="https://www.deliberations.be/marche-en-famenne/publications" class="mt-3 inline-block text-sm underline">deliberations.be</a>
                </li>
                <li class="rounded-lg border border-neutral-200 p-5 dark:border-neutral-800">
                    <h3 class="font-semibold">Les décisions du conseil communal</h3>
                    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                        Les points votés en séance depuis avril 2023 : budgets, travaux, marchés publics, subsides,
                        nominations… ainsi que les projets de décision des prochaines séances.
                    </p>
                    <a href="https://www.deliberations.be/marche-en-famenne/decisions" class="mt-3 inline-block text-sm underline">deliberations.be</a>
                </li>
            </ul>
        </section>
    </main>

    <footer class="border-t border-neutral-200 dark:border-neutral-800">
        <div class="mx-auto max-w-4xl px-6 py-6 text-sm text-neutral-500">
            Ville de Marche-en-Famenne
        </div>
    </footer>
</body>
</html>

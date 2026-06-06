<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Ordonnance</title>
    <style>
        @page {
            margin: 34px 38px;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            line-height: 1.55;
        }

        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 18px;
        }

        .cabinet-name {
            color: #0f172a;
            font-size: 24px;
            font-weight: 700;
            margin: 0;
        }

        .cabinet-meta {
            color: #475569;
            margin-top: 6px;
        }

        .document-title {
            color: #0f172a;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1px;
            margin: 30px 0 18px;
            text-align: center;
            text-transform: uppercase;
        }

        .info-grid {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin-bottom: 28px;
            padding: 16px 18px;
        }

        .info-line {
            margin-bottom: 8px;
        }

        .label {
            color: #475569;
            display: inline-block;
            font-weight: 700;
            width: 120px;
        }

        .prescription-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            min-height: 270px;
            padding: 18px;
        }

        .prescription-title {
            color: #0f172a;
            font-size: 15px;
            font-weight: 700;
            margin: 0 0 14px;
        }

        .prescription-list {
            margin: 0;
            padding-left: 18px;
        }

        .prescription-list li {
            margin-bottom: 9px;
        }

        .signature {
            margin-top: 54px;
            text-align: right;
        }

        .signature-line {
            border-top: 1px solid #0f172a;
            display: inline-block;
            margin-top: 44px;
            padding-top: 8px;
            text-align: center;
            width: 220px;
        }

        .footer {
            border-top: 1px solid #e2e8f0;
            bottom: 0;
            color: #64748b;
            font-size: 10px;
            left: 0;
            padding-top: 10px;
            position: fixed;
            right: 0;
            text-align: center;
        }
    </style>
</head>
<body>
    <header class="header">
        <h1 class="cabinet-name">{{ $cabinet['nom'] }}</h1>
        <div class="cabinet-meta">
            @if($cabinet['adresse'])
                {{ $cabinet['adresse'] }}
            @endif
            @if($cabinet['telephone'])
                | Tél. : {{ $cabinet['telephone'] }}
            @endif
            @if($cabinet['email'])
                | Email : {{ $cabinet['email'] }}
            @endif
        </div>
    </header>

    <main>
        <h2 class="document-title">Ordonnance médicale</h2>

        <section class="info-grid">
            <div class="info-line">
                <span class="label">Médecin</span>
                Dr. {{ $medecin?->name ?? 'Non renseigné' }}
            </div>
            <div class="info-line">
                <span class="label">Patient</span>
                {{ $patient?->prenom }} {{ $patient?->nom }}
            </div>
            <div class="info-line">
                <span class="label">Date</span>
                {{ optional($ordonnance->date_prescription)->format('d/m/Y') }}
            </div>
            @if($ordonnance->titre)
                <div class="info-line">
                    <span class="label">Objet</span>
                    {{ $ordonnance->titre }}
                </div>
            @endif
        </section>

        <section class="prescription-box">
            <h3 class="prescription-title">Prescriptions</h3>

            @if(count($prescriptions) > 0)
                <ol class="prescription-list">
                    @foreach($prescriptions as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ol>
            @else
                <p>Aucune prescription renseignée.</p>
            @endif
        </section>

        <section class="signature">
            <div class="signature-line">
                Signature et cachet du médecin
            </div>
        </section>
    </main>

    <footer class="footer">
        Document généré automatiquement depuis le système de gestion du cabinet dentaire.
    </footer>
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $document->titre() }} {{ $document->numero }}</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    .bandeau { background: #e8f4fd; color: #01579b; border-bottom: 3px solid #0288d1; padding: 18px 20px; margin-bottom: 20px; }
    .bandeau h1 { font-size: 22px; margin: 0 0 4px 0; }
    .bandeau .infos { font-size: 10px; line-height: 1.5; opacity: 0.95; }
    .titre { margin: 0 0 18px 0; }
    .titre h2 { font-size: 26px; margin: 0; color: #0288d1; text-transform: uppercase; letter-spacing: 1px; }
    .titre .numero { font-size: 13px; color: #555; margin-top: 2px; }
    .bloc-client { background: #e8f4fd; border-left: 4px solid #0288d1; padding: 10px 14px; margin-bottom: 20px; }
    .bloc-client h3 { margin: 0 0 4px 0; font-size: 11px; text-transform: uppercase; color: #0288d1; }
    .bloc-client p { margin: 0; line-height: 1.5; }
    table.lignes th { background: #0288d1; color: #fff; text-align: left; padding: 8px; font-size: 11px; }
    table.lignes td { padding: 8px; border-bottom: 1px solid #e3e3e3; }
    table.lignes tr:nth-child(even) td { background: #f7f7f7; }
    table.lignes td.num, table.lignes th.num { text-align: right; }
    table.totaux { width: 45%; margin-left: 55%; margin-top: 15px; }
    table.totaux td { padding: 6px 8px; }
    table.totaux td.libelle { text-align: left; }
    table.totaux td.valeur { text-align: right; }
    table.totaux tr.total td { font-weight: bold; font-size: 14px; color: #fff; background: #0288d1; }
    .notes { margin-top: 20px; color: #555; }
    .signature { margin-top: 60px; }
    .signature td { vertical-align: top; }
    .signature .case { border-top: 1px solid #999; padding-top: 5px; width: 45%; color: #555; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #888; border-top: 1px solid #ddd; padding-top: 6px; }
</style>
</head>
<body>

<table class="bandeau">
    <tr>
        <td>
            <h1>{{ $document->company->raison_sociale }}</h1>
            <div class="infos">
                {{ $document->company->adresse }}@if($document->company->ville), {{ $document->company->ville }}@endif
                @if($document->company->telephone) &nbsp;|&nbsp; Tél : {{ $document->company->telephone }}@endif
                @if($document->company->email) &nbsp;|&nbsp; {{ $document->company->email }}@endif<br>
                @if($document->company->ice)ICE : {{ $document->company->ice }} @endif
                @if($document->company->if) &nbsp;|&nbsp; IF : {{ $document->company->if }} @endif
                @if($document->company->rc) &nbsp;|&nbsp; RC : {{ $document->company->rc }}@endif
            </div>
        </td>
    </tr>
</table>

<div class="titre">
    <h2>{{ $document->titre() }}</h2>
    <div class="numero">N° {{ $document->numero }} — {{ $document->date->format('d/m/Y') }}</div>
    @if($document->date_echeance)<div class="numero">Échéance : {{ $document->date_echeance->format('d/m/Y') }}</div>@endif
</div>

<div class="bloc-client">
    <h3>Client</h3>
    <p>
        <strong>{{ $document->client->nom }}</strong><br>
        @if($document->client->adresse){{ $document->client->adresse }}@if($document->client->ville), {{ $document->client->ville }}@endif<br>@endif
        @if($document->client->ice)ICE : {{ $document->client->ice }}<br>@endif
        @if($document->client->telephone)Tél : {{ $document->client->telephone }}<br>@endif
        @if($document->client->email)E-mail : {{ $document->client->email }}@endif
    </p>
</div>

<table class="lignes">
    <thead>
        <tr>
            <th>Désignation</th>
            <th class="num">Quantité</th>
            <th class="num">Prix HT</th>
            <th class="num">TVA %</th>
            <th class="num">Total HT</th>
            <th class="num">Total TTC</th>
        </tr>
    </thead>
    <tbody>
        @foreach($document->lignes as $ligne)
        <tr>
            <td>{{ $ligne->designation }}</td>
            <td class="num">{{ number_format($ligne->quantite, 2, ',', ' ') }}</td>
            <td class="num">{{ number_format($ligne->prix_ht, 2, ',', ' ') }} MAD</td>
            <td class="num">{{ number_format($ligne->taux_tva, 0, ',', ' ') }} %</td>
            <td class="num">{{ number_format($ligne->total_ht, 2, ',', ' ') }} MAD</td>
            <td class="num">{{ number_format($ligne->total_ttc, 2, ',', ' ') }} MAD</td>
        </tr>
        @endforeach
    </tbody>
</table>

<table class="totaux">
    <tr><td class="libelle">Total HT</td><td class="valeur">{{ number_format($document->total_ht, 2, ',', ' ') }} MAD</td></tr>
    <tr><td class="libelle">Total TVA</td><td class="valeur">{{ number_format($document->total_tva, 2, ',', ' ') }} MAD</td></tr>
    <tr class="total"><td class="libelle">Total TTC</td><td class="valeur">{{ number_format($document->total_ttc, 2, ',', ' ') }} MAD</td></tr>
</table>

@if($document->notes)
<div class="notes">
    <strong>Notes :</strong><br>
    {{ $document->notes }}
</div>
@endif

<table class="signature">
    <tr>
        <td class="case">Cachet et signature</td>
        <td style="width: 10%;"></td>
        <td class="case">Signature du client</td>
    </tr>
</table>

<div class="footer">
    {{ $document->company->raison_sociale }} — {{ $document->titre() }} {{ $document->numero }} du {{ $document->date->format('d/m/Y') }} — Document généré par Facturo
</div>

</body>
</html>

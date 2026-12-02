<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $document->titre() }} {{ $document->numero }}</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    .header { border-bottom: 3px solid #1f3a5f; padding-bottom: 10px; margin-bottom: 20px; }
    .header h1 { color: #1f3a5f; font-size: 22px; margin: 0 0 4px 0; }
    .header .infos { color: #555; line-height: 1.5; }
    .title-block { margin: 10px 0 20px 0; }
    .title-block h2 { font-size: 20px; margin: 0; color: #1f3a5f; }
    .title-block .numero { font-size: 13px; color: #555; }
    .bloc-client { margin-bottom: 20px; }
    .bloc-client h3 { margin: 0 0 4px 0; font-size: 12px; text-transform: uppercase; color: #1f3a5f; }
    .bloc-client p { margin: 0; line-height: 1.5; }
    table.lignes th { background: #1f3a5f; color: #fff; text-align: left; padding: 7px 8px; font-size: 11px; }
    table.lignes td { padding: 7px 8px; border-bottom: 1px solid #ddd; }
    table.lignes td.num, table.lignes th.num { text-align: right; }
    table.totaux { width: 45%; margin-left: 55%; margin-top: 15px; }
    table.totaux td { padding: 5px 8px; }
    table.totaux td.libelle { text-align: left; }
    table.totaux td.valeur { text-align: right; }
    table.totaux tr.total td { font-weight: bold; font-size: 13px; border-top: 2px solid #1f3a5f; }
    .notes { margin-top: 20px; color: #555; }
    .signature { margin-top: 60px; }
    .signature td { vertical-align: top; padding-top: 10px; }
    .signature .case { border-top: 1px solid #999; padding-top: 5px; width: 45%; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 9px; color: #888; border-top: 1px solid #ddd; padding-top: 6px; }
</style>
</head>
<body>

<table class="header">
    <tr>
        <td>
            <h1>{{ $document->company->raison_sociale }}</h1>
            <div class="infos">
                {{ $document->company->adresse }}@if($document->company->ville), {{ $document->company->ville }}@endif<br>
                @if($document->company->telephone)Tél : {{ $document->company->telephone }}<br>@endif
                @if($document->company->email)E-mail : {{ $document->company->email }}<br>@endif
                @if($document->company->ice)ICE : {{ $document->company->ice }} @endif
                @if($document->company->if) &mdash; IF : {{ $document->company->if }} @endif
                @if($document->company->rc) &mdash; RC : {{ $document->company->rc }}@endif
            </div>
        </td>
        <td style="text-align: right; vertical-align: top;">
            <div class="title-block">
                <h2>{{ $document->titre() }}</h2>
                <div class="numero">N° {{ $document->numero }}</div>
                <div>Date : {{ $document->date->format('d/m/Y') }}</div>
                @if($document->date_echeance)<div>Échéance : {{ $document->date_echeance->format('d/m/Y') }}</div>@endif
            </div>
        </td>
    </tr>
</table>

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

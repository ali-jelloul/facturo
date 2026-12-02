import { formatMAD } from '../lib/totals.js'
import { typeLabel, formatDate } from '../lib/labels.js'

/**
 * Aperçu HTML d'un document, rendu dans le style du modèle choisi
 * (classique / moderne / minimal) : en-tête société, bloc client,
 * tableau des lignes, totaux HT/TVA/TTC, zone « Cachet et signature ».
 */
export default function DocumentPreview({ document, company }) {
  if (!document) return null
  const template = document.template || 'classique'
  const lignes = document.lignes || []
  const client = document.client || {}

  return (
    <div className={`doc-preview doc-preview--${template}`} data-testid="document-preview">
      <header className="doc-preview__header">
        <div className="doc-preview__company">
          <h2>{company?.raison_sociale || 'Votre société'}</h2>
          {company?.adresse && <p>{company.adresse}</p>}
          {company?.ville && <p>{company.ville}</p>}
          {company?.telephone && <p>Tél : {company.telephone}</p>}
          {company?.email && <p>{company.email}</p>}
          {company?.ice && <p>ICE : {company.ice}</p>}
          {company?.if && <p>IF : {company.if}</p>}
          {company?.rc && <p>RC : {company.rc}</p>}
        </div>
        <div className="doc-preview__meta">
          <h1>{typeLabel(document.type)}</h1>
          <p>
            <strong>N° :</strong> {document.numero || '—'}
          </p>
          <p>
            <strong>Date :</strong> {formatDate(document.date)}
          </p>
          {document.date_echeance && (
            <p>
              <strong>Échéance :</strong> {formatDate(document.date_echeance)}
            </p>
          )}
        </div>
      </header>

      <section className="doc-preview__client">
        <h3>Client</h3>
        <p>
          <strong>{client.nom || '—'}</strong>
        </p>
        {client.adresse && <p>{client.adresse}</p>}
        {client.ville && <p>{client.ville}</p>}
        {client.telephone && <p>Tél : {client.telephone}</p>}
        {client.email && <p>{client.email}</p>}
        {client.ice && <p>ICE : {client.ice}</p>}
      </section>

      <table className="doc-preview__lines">
        <thead>
          <tr>
            <th>Désignation</th>
            <th>Qté</th>
            <th>Prix HT</th>
            <th>TVA</th>
            <th>Total HT</th>
            <th>Total TTC</th>
          </tr>
        </thead>
        <tbody>
          {lignes.length === 0 && (
            <tr>
              <td colSpan="6">Aucune ligne.</td>
            </tr>
          )}
          {lignes.map((ligne, i) => (
            <tr key={ligne.id || i}>
              <td>{ligne.designation}</td>
              <td>{ligne.quantite}</td>
              <td>{formatMAD(ligne.prix_ht)}</td>
              <td>{ligne.taux_tva} %</td>
              <td>{formatMAD(ligne.total_ht)}</td>
              <td>{formatMAD(ligne.total_ttc)}</td>
            </tr>
          ))}
        </tbody>
      </table>

      <div className="doc-preview__totals">
        <p>
          Total HT : <strong>{formatMAD(document.total_ht)}</strong>
        </p>
        <p>
          TVA : <strong>{formatMAD(document.total_tva)}</strong>
        </p>
        <p className="doc-preview__ttc">
          Total TTC : <strong>{formatMAD(document.total_ttc)}</strong>
        </p>
      </div>

      {document.notes && (
        <section className="doc-preview__notes">
          <h3>Notes</h3>
          <p>{document.notes}</p>
        </section>
      )}

      <footer className="doc-preview__footer">
        <div className="doc-preview__signature">
          <p>Cachet et signature</p>
        </div>
      </footer>
    </div>
  )
}

import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD } from '../lib/totals.js'
import { TYPES_DOCUMENT, typeLabel, statutLabel, formatDate } from '../lib/labels.js'

export default function Dashboard({ navigate }) {
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.dashboard
      .get()
      .then(setData)
      .catch((err) => setError(err.message || 'Impossible de charger le tableau de bord.'))
      .finally(() => setLoading(false))
  }, [])

  if (loading) return <p className="loading">Chargement du tableau de bord…</p>
  if (error) return <p className="error" role="alert">{error}</p>
  if (!data) return null

  const counts = data.counts || {}
  const impayees = data.factures_impayees || { count: 0, montant: 0 }
  const recent = data.recent || []
  const revenus = data.revenus_mensuels || []
  const maxRevenu = Math.max(0, ...revenus.map((r) => Number(r.montant) || 0))

  return (
    <div>
      <h1 className="page-title">Tableau de bord</h1>

      <div className="stat-grid">
        <div className="stat-card">
          <span className="stat-label">Chiffre d'affaires du mois</span>
          <strong className="stat-value">{formatMAD(data.ca_mois)}</strong>
        </div>
        <div className="stat-card stat-card--warning">
          <span className="stat-label">Factures impayées</span>
          <strong className="stat-value">{impayees.count}</strong>
          <span className="stat-sub">{formatMAD(impayees.montant)}</span>
        </div>
        <div className="stat-card">
          <span className="stat-label">Paiements reçus</span>
          <strong className="stat-value">{formatMAD(data.paiements_recus)}</strong>
        </div>
        <div className="stat-card">
          <span className="stat-label">Dépenses du mois</span>
          <strong className="stat-value">{formatMAD(data.depenses_mois)}</strong>
        </div>
        <div className="stat-card">
          <span className="stat-label">Résultat net</span>
          <strong className="stat-value">{formatMAD(data.resultat_net)}</strong>
        </div>
        {TYPES_DOCUMENT.map((t) => (
          <button
            key={t.value}
            type="button"
            className="stat-card stat-card--clickable"
            onClick={() => navigate('documents', { type: t.value })}
          >
            <span className="stat-label">{t.label}</span>
            <strong className="stat-value">{counts[t.value] || 0}</strong>
          </button>
        ))}
      </div>

      {revenus.length > 0 && (
        <section className="card">
          <h2>Revenus des 6 derniers mois</h2>
          <div className="bar-chart" role="img" aria-label="Revenus mensuels des 6 derniers mois">
            {revenus.map((r) => (
              <div key={r.mois} className="bar-chart__item">
                <span className="bar-chart__value">{formatMAD(r.montant)}</span>
                <div
                  className="bar-chart__bar"
                  style={{ height: `${maxRevenu > 0 ? Math.max(4, Math.round((Number(r.montant) / maxRevenu) * 100)) : 0}%` }}
                  title={`${r.label} : ${formatMAD(r.montant)}`}
                />
                <span className="bar-chart__label">{r.label}</span>
              </div>
            ))}
          </div>
        </section>
      )}

      <section className="card">
        <h2>Documents récents</h2>
        {recent.length === 0 ? (
          <p className="empty">Aucun document récent.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Numéro</th>
                  <th>Type</th>
                  <th>Client</th>
                  <th>Date</th>
                  <th>Statut</th>
                  <th>Total TTC</th>
                </tr>
              </thead>
              <tbody>
                {recent.map((doc) => (
                  <tr key={doc.id} onClick={() => navigate('document-detail', { id: doc.id })} className="clickable-row">
                    <td>{doc.numero}</td>
                    <td>{typeLabel(doc.type)}</td>
                    <td>{doc.client?.nom || '—'}</td>
                    <td>{formatDate(doc.date)}</td>
                    <td>
                      <span className={`badge badge--${doc.statut}`}>{statutLabel(doc.statut)}</span>
                    </td>
                    <td>{formatMAD(doc.total_ttc)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  )
}

import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD } from '../lib/totals.js'
import { typeLabel, statutLabel, formatDate } from '../lib/labels.js'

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
        {Object.entries(counts).map(([type, count]) => (
          <button
            key={type}
            type="button"
            className="stat-card stat-card--clickable"
            onClick={() => navigate('documents', { type })}
          >
            <span className="stat-label">{typeLabel(type)}</span>
            <strong className="stat-value">{count}</strong>
          </button>
        ))}
      </div>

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

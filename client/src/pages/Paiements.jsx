import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD } from '../lib/totals.js'
import { methodeLabel, formatDate } from '../lib/labels.js'

export default function Paiements({ navigate }) {
  const [paiements, setPaiements] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    api.paiements
      .list()
      .then((data) => setPaiements(data.paiements || []))
      .catch((err) => setError(err.message || 'Impossible de charger les paiements.'))
      .finally(() => setLoading(false))
  }, [])

  const total = paiements.reduce((sum, p) => sum + (Number(p.montant) || 0), 0)

  return (
    <div>
      <h1 className="page-title">Paiements</h1>

      <div className="stat-grid">
        <div className="stat-card">
          <span className="stat-label">Total reçu</span>
          <strong className="stat-value">{formatMAD(total)}</strong>
          <span className="stat-sub">{paiements.length} paiement(s)</span>
        </div>
      </div>

      {error && <p className="error" role="alert">{error}</p>}

      {loading ? (
        <p className="loading">Chargement des paiements…</p>
      ) : paiements.length === 0 ? (
        <p className="empty card">Aucun paiement enregistré pour le moment.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Document</th>
                <th>Méthode</th>
                <th>Note</th>
                <th>Montant</th>
              </tr>
            </thead>
            <tbody>
              {paiements.map((p) => (
                <tr key={p.id}>
                  <td>{formatDate(p.date)}</td>
                  <td>
                    {p.document_id ? (
                      <button
                        type="button"
                        className="link"
                        onClick={() => navigate('document-detail', { id: p.document_id })}
                      >
                        {p.document_numero || `#${p.document_id}`}
                      </button>
                    ) : (
                      p.document_numero || '—'
                    )}
                  </td>
                  <td>{methodeLabel(p.methode)}</td>
                  <td>{p.note || '—'}</td>
                  <td>{formatMAD(p.montant)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}

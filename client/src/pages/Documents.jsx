import { useCallback, useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD } from '../lib/totals.js'
import { TYPES_DOCUMENT, STATUTS, typeLabel, statutLabel, formatDate } from '../lib/labels.js'
import { isReadOnly } from '../lib/roles.js'

export default function Documents({ navigate, initialType = '', user }) {
  const [documents, setDocuments] = useState([])
  const [type, setType] = useState(initialType)
  const [statut, setStatut] = useState('')
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    api.documents
      .list({ type, statut, search })
      .then((data) => setDocuments(data.documents || []))
      .catch((err) => setError(err.message || 'Impossible de charger les documents.'))
      .finally(() => setLoading(false))
  }, [type, statut, search])

  useEffect(load, [load])

  async function handleDelete(id, numero) {
    if (!window.confirm(`Supprimer le document ${numero} ?`)) return
    try {
      await api.documents.remove(id)
      load()
    } catch (err) {
      setError(err.message || 'Impossible de supprimer ce document.')
    }
  }

  const readOnly = isReadOnly(user?.role)

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">Documents</h1>
        {!readOnly && (
          <button type="button" className="btn btn-primary" onClick={() => navigate('document-new')}>
            + Nouveau document
          </button>
        )}
      </div>

      <div className="card filters">
        <label>
          Type
          <select value={type} onChange={(e) => setType(e.target.value)}>
            <option value="">Tous les types</option>
            {TYPES_DOCUMENT.map((t) => (
              <option key={t.value} value={t.value}>
                {t.label}
              </option>
            ))}
          </select>
        </label>
        <label>
          Statut
          <select value={statut} onChange={(e) => setStatut(e.target.value)}>
            <option value="">Tous les statuts</option>
            {STATUTS.map((s) => (
              <option key={s.value} value={s.value}>
                {s.label}
              </option>
            ))}
          </select>
        </label>
        <label className="filters-search">
          Recherche
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Numéro ou nom du client…"
          />
        </label>
      </div>

      {error && <p className="error" role="alert">{error}</p>}

      {loading ? (
        <p className="loading">Chargement des documents…</p>
      ) : documents.length === 0 ? (
        <p className="empty card">Aucun document ne correspond à ces critères.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Numéro</th>
                <th>Type</th>
                <th>Client</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Total TTC</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {documents.map((doc) => (
                <tr key={doc.id}>
                  <td>{doc.numero}</td>
                  <td>{typeLabel(doc.type)}</td>
                  <td>{doc.client?.nom || '—'}</td>
                  <td>{formatDate(doc.date)}</td>
                  <td>
                    <span className={`badge badge--${doc.statut}`}>{statutLabel(doc.statut)}</span>
                  </td>
                  <td>{formatMAD(doc.total_ttc)}</td>
                  <td className="actions">
                    <button type="button" className="btn btn-small" onClick={() => navigate('document-detail', { id: doc.id })}>
                      Voir
                    </button>
                    {!readOnly && (
                      <>
                        <button type="button" className="btn btn-small" onClick={() => navigate('document-edit', { id: doc.id })}>
                          Modifier
                        </button>
                        <button type="button" className="btn btn-small btn-danger" onClick={() => handleDelete(doc.id, doc.numero)}>
                          Supprimer
                        </button>
                      </>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}

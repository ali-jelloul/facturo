import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD } from '../lib/totals.js'
import { CATEGORIES_DEPENSES, categorieLabel, formatDate } from '../lib/labels.js'
import { isReadOnly } from '../lib/roles.js'

const emptyForm = { categorie: 'autre', montant: '', date: new Date().toISOString().slice(0, 10), note: '' }

export default function Depenses({ user }) {
  const [depenses, setDepenses] = useState([])
  const [totaux, setTotaux] = useState({})
  const [total, setTotal] = useState(0)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [form, setForm] = useState(emptyForm)
  const [editingId, setEditingId] = useState(null)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)

  const readOnly = isReadOnly(user?.role)

  function load() {
    setLoading(true)
    api.depenses
      .list()
      .then((data) => {
        setDepenses(data.depenses || [])
        setTotaux(data.totaux_par_categorie || {})
        setTotal(Number(data.total) || 0)
      })
      .catch((err) => setError(err.message || 'Impossible de charger les dépenses.'))
      .finally(() => setLoading(false))
  }

  useEffect(load, [])

  function startCreate() {
    setForm(emptyForm)
    setEditingId(null)
    setShowForm(true)
  }

  function startEdit(depense) {
    setForm({
      categorie: depense.categorie || 'autre',
      montant: depense.montant ?? '',
      date: depense.date ? String(depense.date).slice(0, 10) : '',
      note: depense.note || '',
    })
    setEditingId(depense.id)
    setShowForm(true)
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    setMessage('')
    try {
      const payload = { ...form, montant: Number(form.montant) }
      if (editingId) await api.depenses.update(editingId, payload)
      else await api.depenses.create(payload)
      setShowForm(false)
      setForm(emptyForm)
      setEditingId(null)
      setMessage(editingId ? 'Dépense mise à jour.' : 'Dépense ajoutée.')
      load()
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement de la dépense.")
    } finally {
      setSaving(false)
    }
  }

  async function handleDelete(id) {
    if (!window.confirm('Supprimer cette dépense ?')) return
    try {
      await api.depenses.remove(id)
      load()
    } catch (err) {
      setError(err.message || 'Impossible de supprimer cette dépense.')
    }
  }

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">Dépenses</h1>
        {!readOnly && (
          <button type="button" className="btn btn-primary" onClick={startCreate}>
            + Nouvelle dépense
          </button>
        )}
      </div>

      {readOnly && (
        <p className="form-hint">Vous êtes en lecture seule : vous pouvez consulter les dépenses, mais pas les modifier.</p>
      )}
      {error && <p className="error" role="alert">{error}</p>}
      {message && <p className="success" role="status">{message}</p>}

      <div className="stat-grid">
        {CATEGORIES_DEPENSES.map((c) => (
          <div key={c.value} className="stat-card">
            <span className="stat-label">{c.label}</span>
            <strong className="stat-value">{formatMAD(totaux[c.value] || 0)}</strong>
          </div>
        ))}
        <div className="stat-card stat-card--warning">
          <span className="stat-label">Total des dépenses</span>
          <strong className="stat-value">{formatMAD(total)}</strong>
        </div>
      </div>

      {showForm && !readOnly && (
        <form className="card form-card" onSubmit={handleSubmit}>
          <h2>{editingId ? 'Modifier la dépense' : 'Nouvelle dépense'}</h2>
          <div className="form-row">
            <label>
              Catégorie *
              <select value={form.categorie} onChange={(e) => setForm({ ...form, categorie: e.target.value })}>
                {CATEGORIES_DEPENSES.map((c) => (
                  <option key={c.value} value={c.value}>
                    {c.label}
                  </option>
                ))}
              </select>
            </label>
            <label>
              Montant (MAD) *
              <input
                type="number"
                min="0"
                step="0.01"
                value={form.montant}
                onChange={(e) => setForm({ ...form, montant: e.target.value })}
                required
              />
            </label>
            <label>
              Date *
              <input type="date" value={form.date} onChange={(e) => setForm({ ...form, date: e.target.value })} required />
            </label>
          </div>
          <label>
            Note
            <textarea value={form.note} onChange={(e) => setForm({ ...form, note: e.target.value })} rows="2" />
          </label>
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? 'Enregistrement…' : 'Enregistrer'}
            </button>
            <button type="button" className="btn btn-secondary" onClick={() => setShowForm(false)}>
              Annuler
            </button>
          </div>
        </form>
      )}

      {loading ? (
        <p className="loading">Chargement des dépenses…</p>
      ) : depenses.length === 0 ? (
        <p className="empty card">Aucune dépense enregistrée pour le moment.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Date</th>
                <th>Catégorie</th>
                <th>Note</th>
                <th>Montant</th>
                {!readOnly && <th>Actions</th>}
              </tr>
            </thead>
            <tbody>
              {depenses.map((d) => (
                <tr key={d.id}>
                  <td>{formatDate(d.date)}</td>
                  <td>{categorieLabel(d.categorie)}</td>
                  <td>{d.note || '—'}</td>
                  <td>{formatMAD(d.montant)}</td>
                  {!readOnly && (
                    <td className="actions">
                      <button type="button" className="btn btn-small" onClick={() => startEdit(d)}>
                        Modifier
                      </button>
                      <button type="button" className="btn btn-small btn-danger" onClick={() => handleDelete(d.id)}>
                        Supprimer
                      </button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}

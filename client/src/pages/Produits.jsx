import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { formatMAD, TAUX_TVA } from '../lib/totals.js'
import { isReadOnly } from '../lib/roles.js'

const emptyForm = { designation: '', description: '', prix_ht: '', taux_tva: 20 }

export default function Produits({ user }) {
  const [produits, setProduits] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [form, setForm] = useState(emptyForm)
  const [editingId, setEditingId] = useState(null)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)

  function load() {
    setLoading(true)
    api.produits
      .list()
      .then((data) => setProduits(data.produits || []))
      .catch((err) => setError(err.message || 'Impossible de charger les produits.'))
      .finally(() => setLoading(false))
  }

  useEffect(load, [])

  function startCreate() {
    setForm(emptyForm)
    setEditingId(null)
    setShowForm(true)
  }

  function startEdit(produit) {
    setForm({
      designation: produit.designation || '',
      description: produit.description || '',
      prix_ht: produit.prix_ht ?? '',
      taux_tva: produit.taux_tva ?? 20,
    })
    setEditingId(produit.id)
    setShowForm(true)
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    try {
      const payload = { ...form, prix_ht: Number(form.prix_ht), taux_tva: Number(form.taux_tva) }
      if (editingId) await api.produits.update(editingId, payload)
      else await api.produits.create(payload)
      setShowForm(false)
      setForm(emptyForm)
      setEditingId(null)
      load()
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement du produit.")
    } finally {
      setSaving(false)
    }
  }

  async function handleDelete(id, designation) {
    if (!window.confirm(`Supprimer le produit « ${designation} » ?`)) return
    try {
      await api.produits.remove(id)
      load()
    } catch (err) {
      setError(err.message || 'Impossible de supprimer ce produit.')
    }
  }

  const readOnly = isReadOnly(user?.role)

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">Produits &amp; services</h1>
        {!readOnly && (
          <button type="button" className="btn btn-primary" onClick={startCreate}>
            + Nouveau produit
          </button>
        )}
      </div>

      {error && <p className="error" role="alert">{error}</p>}

      {showForm && (
        <form className="card form-card" onSubmit={handleSubmit}>
          <h2>{editingId ? 'Modifier le produit' : 'Nouveau produit'}</h2>
          <label>
            Désignation *
            <input value={form.designation} onChange={(e) => setForm({ ...form, designation: e.target.value })} required />
          </label>
          <label>
            Description
            <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} rows="2" />
          </label>
          <div className="form-row">
            <label>
              Prix HT (MAD) *
              <input
                type="number"
                min="0"
                step="0.01"
                value={form.prix_ht}
                onChange={(e) => setForm({ ...form, prix_ht: e.target.value })}
                required
              />
            </label>
            <label>
              Taux TVA
              <select value={form.taux_tva} onChange={(e) => setForm({ ...form, taux_tva: Number(e.target.value) })}>
                {TAUX_TVA.map((t) => (
                  <option key={t} value={t}>
                    {t} %
                  </option>
                ))}
              </select>
            </label>
          </div>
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
        <p className="loading">Chargement des produits…</p>
      ) : produits.length === 0 ? (
        <p className="empty card">Aucun produit pour le moment. Créez votre premier produit ou service.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Désignation</th>
                <th>Description</th>
                <th>Prix HT</th>
                <th>TVA</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {produits.map((produit) => (
                <tr key={produit.id}>
                  <td>{produit.designation}</td>
                  <td>{produit.description || '—'}</td>
                  <td>{formatMAD(produit.prix_ht)}</td>
                  <td>{produit.taux_tva} %</td>
                  <td className="actions">
                    {!readOnly && (
                      <>
                        <button type="button" className="btn btn-small" onClick={() => startEdit(produit)}>
                          Modifier
                        </button>
                        <button type="button" className="btn btn-small btn-danger" onClick={() => handleDelete(produit.id, produit.designation)}>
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

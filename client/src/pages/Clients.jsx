import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { isReadOnly } from '../lib/roles.js'

const emptyForm = { nom: '', ice: '', email: '', telephone: '', adresse: '', ville: '' }

export default function Clients({ user }) {
  const [clients, setClients] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [form, setForm] = useState(emptyForm)
  const [editingId, setEditingId] = useState(null)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)

  function load() {
    setLoading(true)
    api.clients
      .list()
      .then((data) => setClients(data.clients || []))
      .catch((err) => setError(err.message || 'Impossible de charger les clients.'))
      .finally(() => setLoading(false))
  }

  useEffect(load, [])

  function startCreate() {
    setForm(emptyForm)
    setEditingId(null)
    setShowForm(true)
  }

  function startEdit(client) {
    setForm({
      nom: client.nom || '',
      ice: client.ice || '',
      email: client.email || '',
      telephone: client.telephone || '',
      adresse: client.adresse || '',
      ville: client.ville || '',
    })
    setEditingId(client.id)
    setShowForm(true)
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    try {
      if (editingId) await api.clients.update(editingId, form)
      else await api.clients.create(form)
      setShowForm(false)
      setForm(emptyForm)
      setEditingId(null)
      load()
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement du client.")
    } finally {
      setSaving(false)
    }
  }

  async function handleDelete(id, nom) {
    if (!window.confirm(`Supprimer le client « ${nom} » ?`)) return
    try {
      await api.clients.remove(id)
      load()
    } catch (err) {
      setError(err.message || 'Impossible de supprimer ce client.')
    }
  }

  const readOnly = isReadOnly(user?.role)

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">Clients</h1>
        {!readOnly && (
          <button type="button" className="btn btn-primary" onClick={startCreate}>
            + Nouveau client
          </button>
        )}
      </div>

      {error && <p className="error" role="alert">{error}</p>}

      {showForm && (
        <form className="card form-card" onSubmit={handleSubmit}>
          <h2>{editingId ? 'Modifier le client' : 'Nouveau client'}</h2>
          <label>
            Nom / Raison sociale *
            <input value={form.nom} onChange={(e) => setForm({ ...form, nom: e.target.value })} required />
          </label>
          <div className="form-row">
            <label>
              ICE
              <input value={form.ice} onChange={(e) => setForm({ ...form, ice: e.target.value })} />
            </label>
            <label>
              Téléphone
              <input value={form.telephone} onChange={(e) => setForm({ ...form, telephone: e.target.value })} />
            </label>
          </div>
          <label>
            E-mail
            <input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
          </label>
          <label>
            Adresse
            <input value={form.adresse} onChange={(e) => setForm({ ...form, adresse: e.target.value })} />
          </label>
          <label>
            Ville
            <input value={form.ville} onChange={(e) => setForm({ ...form, ville: e.target.value })} />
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
        <p className="loading">Chargement des clients…</p>
      ) : clients.length === 0 ? (
        <p className="empty card">Aucun client pour le moment. Créez votre premier client.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nom</th>
                <th>ICE</th>
                <th>E-mail</th>
                <th>Téléphone</th>
                <th>Ville</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {clients.map((client) => (
                <tr key={client.id}>
                  <td>{client.nom}</td>
                  <td>{client.ice || '—'}</td>
                  <td>{client.email || '—'}</td>
                  <td>{client.telephone || '—'}</td>
                  <td>{client.ville || '—'}</td>
                  <td className="actions">
                    {!readOnly && (
                      <>
                        <button type="button" className="btn btn-small" onClick={() => startEdit(client)}>
                          Modifier
                        </button>
                        <button type="button" className="btn btn-small btn-danger" onClick={() => handleDelete(client.id, client.nom)}>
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

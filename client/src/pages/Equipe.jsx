import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { ROLES, roleLabel, formatDate } from '../lib/labels.js'
import { canManageTeam } from '../lib/roles.js'

const emptyForm = { name: '', email: '', password: '', role: 'assistant' }

export default function Equipe({ user }) {
  const [users, setUsers] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [form, setForm] = useState(emptyForm)
  const [showForm, setShowForm] = useState(false)
  const [saving, setSaving] = useState(false)

  const isAdmin = canManageTeam(user?.role)

  function load() {
    setLoading(true)
    api.equipe
      .list()
      .then((data) => setUsers(data.users || []))
      .catch((err) => setError(err.message || "Impossible de charger l'équipe."))
      .finally(() => setLoading(false))
  }

  useEffect(load, [])

  if (!isAdmin) {
    return (
      <div>
        <h1 className="page-title">Équipe</h1>
        <p className="error" role="alert">
          Seul un administrateur peut gérer l'équipe.
        </p>
      </div>
    )
  }

  async function handleCreate(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    setMessage('')
    try {
      await api.equipe.create(form)
      setForm(emptyForm)
      setShowForm(false)
      setMessage('Membre ajouté à l\'équipe.')
      load()
    } catch (err) {
      setError(err.message || "Erreur lors de l'ajout du membre.")
    } finally {
      setSaving(false)
    }
  }

  async function handleRoleChange(member, newRole) {
    if (newRole === member.role) return
    setError('')
    setMessage('')
    try {
      const data = await api.equipe.updateRole(member.id, newRole)
      setUsers((prev) => prev.map((u) => (u.id === member.id ? data.user || { ...u, role: newRole } : u)))
      setMessage(`Rôle de ${member.name} mis à jour.`)
    } catch (err) {
      setError(err.message || 'Impossible de modifier le rôle.')
    }
  }

  async function handleDelete(member) {
    if (!window.confirm(`Supprimer le membre « ${member.name} » (${member.email}) ?`)) return
    setError('')
    setMessage('')
    try {
      await api.equipe.remove(member.id)
      setMessage(`Membre ${member.name} supprimé.`)
      load()
    } catch (err) {
      setError(err.message || 'Impossible de supprimer ce membre.')
    }
  }

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">Équipe</h1>
        <button type="button" className="btn btn-primary" onClick={() => setShowForm((v) => !v)}>
          {showForm ? 'Annuler' : '+ Nouveau membre'}
        </button>
      </div>

      {error && <p className="error" role="alert">{error}</p>}
      {message && <p className="success" role="status">{message}</p>}

      {showForm && (
        <form className="card form-card" onSubmit={handleCreate}>
          <h2>Nouveau membre</h2>
          <label>
            Nom *
            <input value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
          </label>
          <label>
            E-mail *
            <input
              type="email"
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
              required
            />
          </label>
          <label>
            Mot de passe *
            <input
              type="password"
              value={form.password}
              onChange={(e) => setForm({ ...form, password: e.target.value })}
              required
            />
          </label>
          <label>
            Rôle *
            <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>
              {ROLES.filter((r) => r.value !== 'admin').map((r) => (
                <option key={r.value} value={r.value}>
                  {r.label}
                </option>
              ))}
            </select>
          </label>
          <p className="form-hint">Seuls les rôles Assistant et Utilisateur peuvent être créés ici.</p>
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? 'Enregistrement…' : 'Ajouter le membre'}
            </button>
          </div>
        </form>
      )}

      {loading ? (
        <p className="loading">Chargement de l'équipe…</p>
      ) : users.length === 0 ? (
        <p className="empty card">Aucun membre pour le moment.</p>
      ) : (
        <div className="card table-wrap">
          <table>
            <thead>
              <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle</th>
                <th>Créé le</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {users.map((member) => (
                <tr key={member.id}>
                  <td>
                    {member.name}
                    {user?.id === member.id && ' (vous)'}
                  </td>
                  <td>{member.email}</td>
                  <td>
                    <span className={`badge badge--role-${member.role}`}>{roleLabel(member.role)}</span>
                  </td>
                  <td>{formatDate(member.created_at)}</td>
                  <td className="actions">
                    <select
                      aria-label={`Rôle de ${member.name}`}
                      value={member.role}
                      onChange={(e) => handleRoleChange(member, e.target.value)}
                    >
                      {ROLES.map((r) => (
                        <option key={r.value} value={r.value}>
                          {r.label}
                        </option>
                      ))}
                    </select>
                    <button
                      type="button"
                      className="btn btn-small btn-danger"
                      onClick={() => handleDelete(member)}
                    >
                      Supprimer
                    </button>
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

import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { TYPES_DOCUMENT, TEMPLATES, typeLabel, templateLabel, templateDescription } from '../lib/labels.js'
import { canManageSettings } from '../lib/roles.js'
import { TAUX_TVA } from '../lib/totals.js'

const emptyCompany = {
  raison_sociale: '',
  ice: '',
  if: '',
  rc: '',
  adresse: '',
  ville: '',
  telephone: '',
  email: '',
  devise: 'MAD',
  tva_defaut: 20,
}

export default function Settings({ company: initialCompany, onCompanyUpdated, user }) {
  const [company, setCompany] = useState(emptyCompany)
  const [templates, setTemplates] = useState({})
  const [prefixes, setPrefixes] = useState({})
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [savingCompany, setSavingCompany] = useState(false)
  const [savingTemplates, setSavingTemplates] = useState(false)
  const [savingNumerotation, setSavingNumerotation] = useState(false)
  const [passwordForm, setPasswordForm] = useState({ current_password: '', password: '', password_confirmation: '' })
  const [savingPassword, setSavingPassword] = useState(false)
  const [passwordError, setPasswordError] = useState('')
  const [passwordMessage, setPasswordMessage] = useState('')

  // Sans utilisateur fourni (anciens usages), on conserve l'accès complet.
  const canManage = !user || canManageSettings(user.role)

  useEffect(() => {
    Promise.all([api.settings.getCompany(), api.settings.getTemplates(), api.settings.getNumerotation()])
      .then(([companyData, templatesData, numerotationData]) => {
        setCompany({ ...emptyCompany, ...(companyData.company || {}) })
        setTemplates(templatesData.templates || {})
        setPrefixes(numerotationData.prefixes || {})
      })
      .catch((err) => {
        // Si l'API n'a pas encore les données, on part des infos de /auth/me.
        if (initialCompany) setCompany({ ...emptyCompany, ...initialCompany })
        setError(err.message || 'Impossible de charger les paramètres.')
      })
      .finally(() => setLoading(false))
  }, [initialCompany])

  async function handleCompanySubmit(e) {
    e.preventDefault()
    setSavingCompany(true)
    setError('')
    setMessage('')
    try {
      const data = await api.settings.updateCompany({
        ...company,
        tva_defaut: Number(company.tva_defaut),
      })
      setCompany({ ...emptyCompany, ...(data.company || company) })
      onCompanyUpdated?.(data.company || company)
      setMessage('Profil de la société enregistré.')
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement de la société.")
    } finally {
      setSavingCompany(false)
    }
  }

  async function handleTemplatesSubmit(e) {
    e.preventDefault()
    setSavingTemplates(true)
    setError('')
    setMessage('')
    try {
      const data = await api.settings.updateTemplates({ templates })
      setTemplates(data.templates || templates)
      setMessage('Modèles par défaut enregistrés.')
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement des modèles.")
    } finally {
      setSavingTemplates(false)
    }
  }

  async function handleNumerotationSubmit(e) {
    e.preventDefault()
    setSavingNumerotation(true)
    setError('')
    setMessage('')
    try {
      const data = await api.settings.updateNumerotation({ prefixes })
      setPrefixes(data.prefixes || prefixes)
      setMessage('Numérotation enregistrée.')
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement de la numérotation.")
    } finally {
      setSavingNumerotation(false)
    }
  }

  async function handlePasswordSubmit(e) {
    e.preventDefault()
    setSavingPassword(true)
    setPasswordError('')
    setPasswordMessage('')
    try {
      const data = await api.auth.changePassword(passwordForm)
      setPasswordForm({ current_password: '', password: '', password_confirmation: '' })
      setPasswordMessage(data.message || 'Mot de passe modifié.')
    } catch (err) {
      setPasswordError(err.message || 'Impossible de modifier le mot de passe.')
    } finally {
      setSavingPassword(false)
    }
  }

  if (loading) return <p className="loading">Chargement des paramètres…</p>

  return (
    <div>
      <h1 className="page-title">Paramètres</h1>
      {error && <p className="error" role="alert">{error}</p>}
      {message && <p className="success" role="status">{message}</p>}
      {!canManage && (
        <p className="form-hint">
          Vous n'êtes pas administrateur : le profil de la société, les modèles et la numérotation sont en lecture
          seule. Seul le changement de mot de passe est disponible.
        </p>
      )}

      <form className="card form-card" onSubmit={handleCompanySubmit}>
        <h2>Profil de la société</h2>
        <fieldset disabled={!canManage} className="fieldset--plain">
          <label>
            Raison sociale *
            <input value={company.raison_sociale} onChange={(e) => setCompany({ ...company, raison_sociale: e.target.value })} required />
          </label>
          <div className="form-row">
            <label>
              ICE
              <input value={company.ice} onChange={(e) => setCompany({ ...company, ice: e.target.value })} />
            </label>
            <label>
              IF
              <input value={company.if} onChange={(e) => setCompany({ ...company, if: e.target.value })} />
            </label>
            <label>
              RC
              <input value={company.rc} onChange={(e) => setCompany({ ...company, rc: e.target.value })} />
            </label>
          </div>
          <label>
            Adresse
            <input value={company.adresse} onChange={(e) => setCompany({ ...company, adresse: e.target.value })} />
          </label>
          <div className="form-row">
            <label>
              Ville
              <input value={company.ville} onChange={(e) => setCompany({ ...company, ville: e.target.value })} />
            </label>
            <label>
              Téléphone
              <input value={company.telephone} onChange={(e) => setCompany({ ...company, telephone: e.target.value })} />
            </label>
          </div>
          <label>
            E-mail
            <input type="email" value={company.email} onChange={(e) => setCompany({ ...company, email: e.target.value })} />
          </label>
          <div className="form-row">
            <label>
              Devise
              <input value={company.devise} onChange={(e) => setCompany({ ...company, devise: e.target.value })} />
            </label>
            <label>
              TVA par défaut
              <select value={company.tva_defaut} onChange={(e) => setCompany({ ...company, tva_defaut: Number(e.target.value) })}>
                {TAUX_TVA.map((t) => (
                  <option key={t} value={t}>
                    {t} %
                  </option>
                ))}
              </select>
            </label>
          </div>
        </fieldset>
        {canManage && (
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={savingCompany}>
              {savingCompany ? 'Enregistrement…' : 'Enregistrer la société'}
            </button>
          </div>
        )}
      </form>

      <form className="card form-card" onSubmit={handleTemplatesSubmit}>
        <h2>Modèles par défaut</h2>
        <p className="form-hint">Choisissez le modèle appliqué par défaut à chaque type de document.</p>
        <fieldset disabled={!canManage} className="fieldset--plain">
          {TYPES_DOCUMENT.map((t) => (
            <label key={t.value}>
              {typeLabel(t.value)}
              <select
                value={templates[t.value] || 'classique'}
                onChange={(e) => setTemplates({ ...templates, [t.value]: e.target.value })}
              >
                {TEMPLATES.map((tpl) => (
                  <option key={tpl.value} value={tpl.value}>
                    {templateLabel(tpl.value)} — {templateDescription(tpl.value)}
                  </option>
                ))}
              </select>
            </label>
          ))}
        </fieldset>
        {canManage && (
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={savingTemplates}>
              {savingTemplates ? 'Enregistrement…' : 'Enregistrer les modèles'}
            </button>
          </div>
        )}
      </form>

      <form className="card form-card" onSubmit={handleNumerotationSubmit}>
        <h2>Numérotation</h2>
        <p className="form-hint">Préfixe utilisé pour numéroter chaque type de document.</p>
        <fieldset disabled={!canManage} className="fieldset--plain">
          {TYPES_DOCUMENT.map((t) => (
            <label key={t.value}>
              {typeLabel(t.value)}
              <input
                value={prefixes[t.value] ?? t.prefixe}
                onChange={(e) => setPrefixes({ ...prefixes, [t.value]: e.target.value })}
              />
            </label>
          ))}
        </fieldset>
        {canManage && (
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={savingNumerotation}>
              {savingNumerotation ? 'Enregistrement…' : 'Enregistrer la numérotation'}
            </button>
          </div>
        )}
      </form>

      <form className="card form-card" onSubmit={handlePasswordSubmit}>
        <h2>Changer mon mot de passe</h2>
        {passwordError && <p className="error" role="alert">{passwordError}</p>}
        {passwordMessage && <p className="success" role="status">{passwordMessage}</p>}
        <label>
          Mot de passe actuel *
          <input
            type="password"
            value={passwordForm.current_password}
            onChange={(e) => setPasswordForm({ ...passwordForm, current_password: e.target.value })}
            required
            autoComplete="current-password"
          />
        </label>
        <label>
          Nouveau mot de passe *
          <input
            type="password"
            value={passwordForm.password}
            onChange={(e) => setPasswordForm({ ...passwordForm, password: e.target.value })}
            required
            autoComplete="new-password"
          />
        </label>
        <label>
          Confirmer le nouveau mot de passe *
          <input
            type="password"
            value={passwordForm.password_confirmation}
            onChange={(e) => setPasswordForm({ ...passwordForm, password_confirmation: e.target.value })}
            required
            autoComplete="new-password"
          />
        </label>
        <div className="form-actions">
          <button type="submit" className="btn btn-primary" disabled={savingPassword}>
            {savingPassword ? 'Enregistrement…' : 'Changer le mot de passe'}
          </button>
        </div>
      </form>
    </div>
  )
}

import { useState } from 'react'
import { api, setToken } from '../api.js'

const initialCompany = {
  raison_sociale: '',
  ice: '',
  if: '',
  rc: '',
  adresse: '',
  ville: '',
  telephone: '',
  email: '',
}

export default function Register({ onAuth, goLogin }) {
  const [company, setCompany] = useState(initialCompany)
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  function setCompanyField(field, value) {
    setCompany((c) => ({ ...c, [field]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setErrors({})
    setLoading(true)
    try {
      const data = await api.auth.register({
        company,
        user: { name, email, password, password_confirmation: passwordConfirmation },
      })
      setToken(data.token)
      onAuth(data.user, data.company)
    } catch (err) {
      setError(err.message || "Erreur lors de l'inscription.")
      if (err.errors) setErrors(err.errors)
    } finally {
      setLoading(false)
    }
  }

  const fieldError = (field) => errors[field]?.[0] || errors[`company.${field}`]?.[0] || errors[`user.${field}`]?.[0]

  return (
    <div className="auth-page">
      <div className="auth-card auth-card--wide">
        <h1 className="logo">Facturo</h1>
        <p className="auth-subtitle">Créez votre compte entreprise en une étape</p>
        <h2>Inscription</h2>
        {error && <p className="error" role="alert">{error}</p>}
        <form onSubmit={handleSubmit}>
          <fieldset>
            <legend>Votre société</legend>
            <label>
              Raison sociale *
              <input
                value={company.raison_sociale}
                onChange={(e) => setCompanyField('raison_sociale', e.target.value)}
                required
                placeholder="SARL Exemple"
              />
              {fieldError('raison_sociale') && <span className="field-error">{fieldError('raison_sociale')}</span>}
            </label>
            <div className="form-row">
              <label>
                ICE
                <input value={company.ice} onChange={(e) => setCompanyField('ice', e.target.value)} placeholder="001234567000001" />
              </label>
              <label>
                IF
                <input value={company.if} onChange={(e) => setCompanyField('if', e.target.value)} placeholder="12345678" />
              </label>
              <label>
                RC
                <input value={company.rc} onChange={(e) => setCompanyField('rc', e.target.value)} placeholder="123456" />
              </label>
            </div>
            <label>
              Adresse
              <input value={company.adresse} onChange={(e) => setCompanyField('adresse', e.target.value)} placeholder="Rue, quartier…" />
            </label>
            <div className="form-row">
              <label>
                Ville
                <input value={company.ville} onChange={(e) => setCompanyField('ville', e.target.value)} placeholder="Casablanca" />
              </label>
              <label>
                Téléphone
                <input value={company.telephone} onChange={(e) => setCompanyField('telephone', e.target.value)} placeholder="+212 6 00 00 00 00" />
              </label>
            </div>
            <label>
              E-mail de la société
              <input type="email" value={company.email} onChange={(e) => setCompanyField('email', e.target.value)} placeholder="contact@entreprise.ma" />
            </label>
          </fieldset>

          <fieldset>
            <legend>Administrateur</legend>
            <label>
              Nom complet *
              <input value={name} onChange={(e) => setName(e.target.value)} required placeholder="Ali Jelloul" />
            </label>
            <label>
              Adresse e-mail *
              <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required placeholder="vous@entreprise.ma" />
              {fieldError('email') && <span className="field-error">{fieldError('email')}</span>}
            </label>
            <div className="form-row">
              <label>
                Mot de passe *
                <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required autoComplete="new-password" />
                {fieldError('password') && <span className="field-error">{fieldError('password')}</span>}
              </label>
              <label>
                Confirmer le mot de passe *
                <input type="password" value={passwordConfirmation} onChange={(e) => setPasswordConfirmation(e.target.value)} required autoComplete="new-password" />
              </label>
            </div>
          </fieldset>

          <button type="submit" className="btn btn-primary btn-block" disabled={loading}>
            {loading ? 'Création du compte…' : 'Créer mon compte'}
          </button>
        </form>
        <p className="auth-switch">
          Déjà un compte ?{' '}
          <button type="button" className="link" onClick={goLogin}>
            Se connecter
          </button>
        </p>
      </div>
    </div>
  )
}

import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { computeLineTotals, formatMAD, TAUX_TVA, TVA_DEFAUT } from '../lib/totals.js'
import { STATUTS, TEMPLATES, GROUPES_TYPES, typesDuGroupe } from '../lib/labels.js'
import TotalsBox from '../components/TotalsBox.jsx'

const emptyLine = () => ({ designation: '', quantite: 1, prix_ht: '', taux_tva: TVA_DEFAUT })

function today() {
  return new Date().toISOString().slice(0, 10)
}

export default function DocumentForm({ documentId, navigate }) {
  const isEdit = Boolean(documentId)
  const [clients, setClients] = useState([])
  const [produits, setProduits] = useState([])
  const [type, setType] = useState('facture')
  const [clientId, setClientId] = useState('')
  const [date, setDate] = useState(today())
  const [dateEcheance, setDateEcheance] = useState('')
  const [statut, setStatut] = useState('brouillon')
  const [template, setTemplate] = useState('classique')
  const [notes, setNotes] = useState('')
  const [lignes, setLignes] = useState([emptyLine()])
  const [loading, setLoading] = useState(isEdit)
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api.clients.list().then((d) => setClients(d.clients || [])).catch(() => {})
    api.produits.list().then((d) => setProduits(d.produits || [])).catch(() => {})
    if (isEdit) {
      api.documents
        .get(documentId)
        .then((data) => {
          const doc = data.document
          setType(doc.type)
          setClientId(doc.client_id ? String(doc.client_id) : '')
          setDate(doc.date ? String(doc.date).slice(0, 10) : today())
          setDateEcheance(doc.date_echeance ? String(doc.date_echeance).slice(0, 10) : '')
          setStatut(doc.statut || 'brouillon')
          setTemplate(doc.template || 'classique')
          setNotes(doc.notes || '')
          setLignes(
            (doc.lignes || []).map((l) => ({
              designation: l.designation || '',
              quantite: l.quantite ?? 1,
              prix_ht: l.prix_ht ?? '',
              taux_tva: l.taux_tva ?? TVA_DEFAUT,
            })),
          )
        })
        .catch((err) => setError(err.message || 'Impossible de charger ce document.'))
        .finally(() => setLoading(false))
    }
  }, [documentId, isEdit])

  function updateLigne(index, field, value) {
    setLignes((prev) => prev.map((l, i) => (i === index ? { ...l, [field]: value } : l)))
  }

  function fillFromProduit(index, produitId) {
    const produit = produits.find((p) => String(p.id) === String(produitId))
    if (!produit) return
    setLignes((prev) =>
      prev.map((l, i) =>
        i === index ? { ...l, designation: produit.designation, prix_ht: produit.prix_ht, taux_tva: produit.taux_tva ?? TVA_DEFAUT } : l,
      ),
    )
  }

  function addLigne() {
    setLignes((prev) => [...prev, emptyLine()])
  }

  function removeLigne(index) {
    setLignes((prev) => (prev.length > 1 ? prev.filter((_, i) => i !== index) : prev))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    if (!clientId) {
      setError('Choisissez un client.')
      return
    }
    setError('')
    setSaving(true)
    try {
      const payload = {
        type,
        client_id: Number(clientId),
        date,
        date_echeance: dateEcheance || null,
        statut,
        template,
        notes,
        lignes: lignes.map((l) => ({
          designation: l.designation,
          quantite: Number(l.quantite),
          prix_ht: Number(l.prix_ht),
          taux_tva: Number(l.taux_tva),
        })),
      }
      let result
      if (isEdit) result = await api.documents.update(documentId, payload)
      else result = await api.documents.create(payload)
      navigate('document-detail', { id: result.document.id })
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement du document.")
    } finally {
      setSaving(false)
    }
  }

  if (loading) return <p className="loading">Chargement du document…</p>

  return (
    <div>
      <h1 className="page-title">{isEdit ? 'Modifier le document' : 'Nouveau document'}</h1>
      {error && <p className="error" role="alert">{error}</p>}

      <form onSubmit={handleSubmit}>
        <div className="card form-card">
          <div className="form-row">
            <label>
              Type de document *
              <select value={type} onChange={(e) => setType(e.target.value)}>
                {GROUPES_TYPES.map((groupe) => (
                  <optgroup key={groupe.label} label={groupe.label}>
                    {typesDuGroupe(groupe.label).map((t) => (
                      <option key={t.value} value={t.value}>
                        {t.label}
                      </option>
                    ))}
                  </optgroup>
                ))}
              </select>
            </label>
            <label>
              Client *
              <select value={clientId} onChange={(e) => setClientId(e.target.value)} required>
                <option value="">— Choisir un client —</option>
                {clients.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.nom}
                  </option>
                ))}
              </select>
            </label>
          </div>
          <div className="form-row">
            <label>
              Date *
              <input type="date" value={date} onChange={(e) => setDate(e.target.value)} required />
            </label>
            <label>
              Date d'échéance
              <input type="date" value={dateEcheance} onChange={(e) => setDateEcheance(e.target.value)} />
            </label>
            <label>
              Statut
              <select value={statut} onChange={(e) => setStatut(e.target.value)}>
                {STATUTS.map((s) => (
                  <option key={s.value} value={s.value}>
                    {s.label}
                  </option>
                ))}
              </select>
            </label>
          </div>

          <fieldset className="template-picker">
            <legend>Modèle du document</legend>
            <div className="template-options">
              {TEMPLATES.map((t) => (
                <label key={t.value} className={`template-option ${template === t.value ? 'template-option--selected' : ''}`}>
                  <input type="radio" name="template" value={t.value} checked={template === t.value} onChange={() => setTemplate(t.value)} />
                  <span className="template-option__name">{t.label}</span>
                  <span className="template-option__desc">{t.description}</span>
                  <span className={`template-option__preview template-option__preview--${t.value}`}>Aa</span>
                </label>
              ))}
            </div>
          </fieldset>
        </div>

        <div className="card">
          <h2>Lignes du document</h2>
          <div className="lines">
            {lignes.map((ligne, i) => {
              const lineTotals = computeLineTotals(ligne)
              return (
                <div key={i} className="line-row">
                  <label className="line-field line-field--produit">
                    Produit
                    <select
                      aria-label={`Produit de la ligne ${i + 1}`}
                      value=""
                      onChange={(e) => fillFromProduit(i, e.target.value)}
                    >
                      <option value="">— Choisir un produit —</option>
                      {produits.map((p) => (
                        <option key={p.id} value={p.id}>
                          {p.designation} — {formatMAD(p.prix_ht)}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="line-field line-field--designation">
                    Désignation *
                    <input
                      value={ligne.designation}
                      onChange={(e) => updateLigne(i, 'designation', e.target.value)}
                      required
                      placeholder="Désignation"
                    />
                  </label>
                  <label className="line-field">
                    Quantité *
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      aria-label={`Quantité de la ligne ${i + 1}`}
                      value={ligne.quantite}
                      onChange={(e) => updateLigne(i, 'quantite', e.target.value)}
                      required
                    />
                  </label>
                  <label className="line-field">
                    Prix HT (MAD) *
                    <input
                      type="number"
                      min="0"
                      step="0.01"
                      aria-label={`Prix HT de la ligne ${i + 1}`}
                      value={ligne.prix_ht}
                      onChange={(e) => updateLigne(i, 'prix_ht', e.target.value)}
                      required
                    />
                  </label>
                  <label className="line-field">
                    TVA
                    <select
                      aria-label={`Taux TVA de la ligne ${i + 1}`}
                      value={ligne.taux_tva}
                      onChange={(e) => updateLigne(i, 'taux_tva', Number(e.target.value))}
                    >
                      {TAUX_TVA.map((t) => (
                        <option key={t} value={t}>
                          {t} %
                        </option>
                      ))}
                    </select>
                  </label>
                  <span className="line-total" data-testid={`line-total-${i}`}>
                    {formatMAD(lineTotals.total_ttc)}
                  </span>
                  <button
                    type="button"
                    className="btn btn-small btn-danger line-remove"
                    onClick={() => removeLigne(i)}
                    disabled={lignes.length === 1}
                    aria-label={`Supprimer la ligne ${i + 1}`}
                  >
                    ×
                  </button>
                </div>
              )
            })}
          </div>
          <button type="button" className="btn btn-secondary" onClick={addLigne}>
            + Ajouter une ligne
          </button>
          <TotalsBox lignes={lignes} />
        </div>

        <div className="card form-card">
          <label>
            Notes
            <textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows="3" placeholder="Notes, conditions de paiement…" />
          </label>
          <div className="form-actions">
            <button type="submit" className="btn btn-primary" disabled={saving}>
              {saving ? 'Enregistrement…' : isEdit ? 'Enregistrer les modifications' : 'Créer le document'}
            </button>
            <button type="button" className="btn btn-secondary" onClick={() => navigate('documents')}>
              Annuler
            </button>
          </div>
        </div>
      </form>
    </div>
  )
}

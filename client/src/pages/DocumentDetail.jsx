import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { statutLabel, templateLabel, METHODES_PAIEMENT, methodeLabel, formatDate } from '../lib/labels.js'
import { formatMAD } from '../lib/totals.js'
import { canWrite, isReadOnly } from '../lib/roles.js'
import DocumentPreview from '../components/DocumentPreview.jsx'

function today() {
  return new Date().toISOString().slice(0, 10)
}

export default function DocumentDetail({ documentId, navigate, company, user }) {
  const [document, setDocument] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [downloading, setDownloading] = useState(false)
  const [paiements, setPaiements] = useState([])
  const [paiementsError, setPaiementsError] = useState('')
  const [payForm, setPayForm] = useState({ montant: '', methode: 'especes', date: today(), note: '' })
  const [savingPayment, setSavingPayment] = useState(false)

  const readOnly = isReadOnly(user?.role)
  const writer = canWrite(user?.role)

  useEffect(() => {
    let cancelled = false
    api.documents
      .get(documentId)
      .then((data) => {
        if (cancelled) return
        const doc = data.document
        setDocument(doc)
        if (doc?.type !== 'facture') return
        // Les montants payés viennent du document ; si l'API ne les fournit pas,
        // on les récupère via l'endpoint dédié aux paiements.
        return api.documents.paiements
          .list(documentId)
          .then((payData) => {
            if (cancelled) return
            setPaiements(payData.paiements || [])
            if (doc.montant_paye === undefined || doc.reste_a_payer === undefined) {
              setDocument((prev) =>
                prev
                  ? { ...prev, montant_paye: payData.montant_paye ?? 0, reste_a_payer: payData.reste_a_payer ?? prev.total_ttc }
                  : prev,
              )
            }
          })
          .catch((err) => {
            if (!cancelled) setPaiementsError(err.message || 'Impossible de charger les paiements.')
          })
      })
      .catch((err) => {
        if (!cancelled) setError(err.message || 'Impossible de charger ce document.')
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })
    return () => {
      cancelled = true
    }
  }, [documentId])

  async function handleDownloadPdf() {
    setDownloading(true)
    setError('')
    try {
      const blob = await api.documents.pdf(documentId)
      const url = URL.createObjectURL(blob)
      const a = window.document.createElement('a')
      a.href = url
      a.download = `${document?.numero || `document-${documentId}`}.pdf`
      a.click()
      URL.revokeObjectURL(url)
    } catch (err) {
      setError(err.message || 'Impossible de télécharger le PDF.')
    } finally {
      setDownloading(false)
    }
  }

  async function handleDelete() {
    if (!window.confirm(`Supprimer le document ${document?.numero} ?`)) return
    try {
      await api.documents.remove(documentId)
      navigate('documents')
    } catch (err) {
      setError(err.message || 'Impossible de supprimer ce document.')
    }
  }

  async function handleAddPayment(e) {
    e.preventDefault()
    setSavingPayment(true)
    setPaiementsError('')
    try {
      const data = await api.documents.paiements.create(documentId, {
        montant: Number(payForm.montant),
        methode: payForm.methode,
        date: payForm.date,
        note: payForm.note || undefined,
      })
      if (data.paiement) setPaiements((prev) => [...prev, data.paiement])
      if (data.document) {
        setDocument((prev) => ({ ...prev, ...data.document }))
      }
      setPayForm({ montant: '', methode: 'especes', date: today(), note: '' })
    } catch (err) {
      setPaiementsError(err.message || "Erreur lors de l'enregistrement du paiement.")
    } finally {
      setSavingPayment(false)
    }
  }

  async function handleDeletePayment(paiement) {
    if (!window.confirm(`Supprimer ce paiement de ${formatMAD(paiement.montant)} ?`)) return
    try {
      const data = await api.documents.paiements.remove(documentId, paiement.id)
      setPaiements((prev) => prev.filter((p) => p.id !== paiement.id))
      if (data?.document) setDocument((prev) => ({ ...prev, ...data.document }))
      else {
        // Recharger les montants depuis l'endpoint dédié si le serveur ne les renvoie pas.
        const refreshed = await api.documents.paiements.list(documentId)
        setPaiements(refreshed.paiements || [])
        setDocument((prev) =>
          prev
            ? { ...prev, montant_paye: refreshed.montant_paye ?? prev.montant_paye, reste_a_payer: refreshed.reste_a_payer ?? prev.reste_a_payer }
            : prev,
        )
      }
    } catch (err) {
      setPaiementsError(err.message || 'Impossible de supprimer ce paiement.')
    }
  }

  if (loading) return <p className="loading">Chargement du document…</p>
  if (error && !document) return <p className="error" role="alert">{error}</p>
  if (!document) return null

  const totalTtc = Number(document.total_ttc) || 0
  const montantPaye = Number(document.montant_paye) || 0
  const resteAPayer = document.reste_a_payer !== undefined ? Number(document.reste_a_payer) : totalTtc - montantPaye
  const progression = totalTtc > 0 ? Math.min(100, Math.round((montantPaye / totalTtc) * 100)) : 0

  return (
    <div>
      <div className="page-header">
        <h1 className="page-title">
          {document.numero} — <span className={`badge badge--${document.statut}`}>{statutLabel(document.statut)}</span>
        </h1>
        <div className="page-header__actions">
          <button type="button" className="btn btn-primary" onClick={handleDownloadPdf} disabled={downloading}>
            {downloading ? 'Téléchargement…' : 'Télécharger PDF'}
          </button>
          {!readOnly && (
            <>
              <button type="button" className="btn" onClick={() => navigate('document-edit', { id: documentId })}>
                Modifier
              </button>
              <button type="button" className="btn btn-danger" onClick={handleDelete}>
                Supprimer
              </button>
            </>
          )}
        </div>
      </div>

      {error && <p className="error" role="alert">{error}</p>}
      <p className="detail-meta">
        Modèle : <strong>{templateLabel(document.template)}</strong>
      </p>

      <DocumentPreview document={document} company={company} />

      {document.type === 'facture' && (
        <section className="card" aria-label="Paiements">
          <h2>Paiements</h2>
          {paiementsError && <p className="error" role="alert">{paiementsError}</p>}

          <div className="payment-progress">
            <div className="payment-progress__row">
              <span>
                Payé : <strong>{formatMAD(montantPaye)}</strong> / {formatMAD(totalTtc)}
              </span>
              <span>
                Reste à payer : <strong>{formatMAD(resteAPayer)}</strong>
              </span>
            </div>
            <div className="progress-bar" role="progressbar" aria-valuenow={progression} aria-valuemin="0" aria-valuemax="100">
              <div className="progress-bar__fill" style={{ width: `${progression}%` }} />
            </div>
            <span className="stat-sub">{progression} % payé</span>
          </div>

          {paiements.length === 0 ? (
            <p className="empty">Aucun paiement enregistré pour cette facture.</p>
          ) : (
            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Méthode</th>
                    <th>Note</th>
                    <th>Montant</th>
                    {writer && <th>Actions</th>}
                  </tr>
                </thead>
                <tbody>
                  {paiements.map((p) => (
                    <tr key={p.id}>
                      <td>{formatDate(p.date)}</td>
                      <td>{methodeLabel(p.methode)}</td>
                      <td>{p.note || '—'}</td>
                      <td>{formatMAD(p.montant)}</td>
                      {writer && (
                        <td className="actions">
                          <button
                            type="button"
                            className="btn btn-small btn-danger"
                            onClick={() => handleDeletePayment(p)}
                          >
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

          {writer && (
            <form className="payment-form" onSubmit={handleAddPayment}>
              <h3>Ajouter un paiement</h3>
              <div className="form-row">
                <label>
                  Montant (MAD) *
                  <input
                    type="number"
                    min="0.01"
                    step="0.01"
                    value={payForm.montant}
                    onChange={(e) => setPayForm({ ...payForm, montant: e.target.value })}
                    required
                  />
                </label>
                <label>
                  Méthode *
                  <select value={payForm.methode} onChange={(e) => setPayForm({ ...payForm, methode: e.target.value })}>
                    {METHODES_PAIEMENT.map((m) => (
                      <option key={m.value} value={m.value}>
                        {m.label}
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  Date *
                  <input
                    type="date"
                    value={payForm.date}
                    onChange={(e) => setPayForm({ ...payForm, date: e.target.value })}
                    required
                  />
                </label>
              </div>
              <label>
                Note
                <input value={payForm.note} onChange={(e) => setPayForm({ ...payForm, note: e.target.value })} />
              </label>
              <div className="form-actions">
                <button type="submit" className="btn btn-primary" disabled={savingPayment}>
                  {savingPayment ? 'Enregistrement…' : 'Ajouter le paiement'}
                </button>
              </div>
            </form>
          )}
        </section>
      )}
    </div>
  )
}

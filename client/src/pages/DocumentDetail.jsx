import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { statutLabel, templateLabel } from '../lib/labels.js'
import DocumentPreview from '../components/DocumentPreview.jsx'

export default function DocumentDetail({ documentId, navigate, company }) {
  const [document, setDocument] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [downloading, setDownloading] = useState(false)

  useEffect(() => {
    api.documents
      .get(documentId)
      .then((data) => setDocument(data.document))
      .catch((err) => setError(err.message || 'Impossible de charger ce document.'))
      .finally(() => setLoading(false))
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

  if (loading) return <p className="loading">Chargement du document…</p>
  if (error && !document) return <p className="error" role="alert">{error}</p>
  if (!document) return null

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
          <button type="button" className="btn" onClick={() => navigate('document-edit', { id: documentId })}>
            Modifier
          </button>
          <button type="button" className="btn btn-danger" onClick={handleDelete}>
            Supprimer
          </button>
        </div>
      </div>

      {error && <p className="error" role="alert">{error}</p>}
      <p className="detail-meta">
        Modèle : <strong>{templateLabel(document.template)}</strong>
      </p>

      <DocumentPreview document={document} company={company} />
    </div>
  )
}

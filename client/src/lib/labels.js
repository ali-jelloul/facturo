// Libellés français des types, statuts et modèles de documents.

export const TYPES_DOCUMENT = [
  { value: 'facture', label: 'Facture', prefixe: 'FAC' },
  { value: 'devis', label: 'Devis', prefixe: 'DEV' },
  { value: 'bon_commande', label: 'Bon de commande', prefixe: 'BC' },
  { value: 'bon_livraison', label: 'Bon de livraison', prefixe: 'BL' },
  { value: 'recu', label: 'Reçu', prefixe: 'REC' },
  { value: 'avoir', label: 'Avoir', prefixe: 'AV' },
]

export const STATUTS = [
  { value: 'brouillon', label: 'Brouillon' },
  { value: 'envoye', label: 'Envoyé' },
  { value: 'paye', label: 'Payé' },
  { value: 'partiellement_paye', label: 'Partiellement payé' },
  { value: 'annule', label: 'Annulé' },
]

export const TEMPLATES = [
  { value: 'classique', label: 'Classique' },
  { value: 'moderne', label: 'Moderne' },
  { value: 'minimal', label: 'Minimal' },
]

export function typeLabel(type) {
  return TYPES_DOCUMENT.find((t) => t.value === type)?.label || type || '—'
}

export function statutLabel(statut) {
  return STATUTS.find((s) => s.value === statut)?.label || statut || '—'
}

export function templateLabel(template) {
  return TEMPLATES.find((t) => t.value === template)?.label || template || '—'
}

export function formatDate(dateStr) {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  if (Number.isNaN(d.getTime())) return dateStr
  return d.toLocaleDateString('fr-FR')
}

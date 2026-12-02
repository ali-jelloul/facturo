// Libellés français des types, statuts, modèles, rôles, catégories et méthodes.

export const TYPES_DOCUMENT = [
  { value: 'facture', label: 'Facture', prefixe: 'FAC' },
  { value: 'facture_proforma', label: 'Facture proforma', prefixe: 'PRO' },
  { value: 'facture_acompte', label: "Facture d'acompte", prefixe: 'ACP' },
  { value: 'devis', label: 'Devis', prefixe: 'DEV' },
  { value: 'recu', label: 'Reçu', prefixe: 'REC' },
  { value: 'avoir', label: 'Avoir', prefixe: 'AV' },
  { value: 'bon_commande', label: 'Bon de commande', prefixe: 'BC' },
  { value: 'bon_livraison', label: 'Bon de livraison', prefixe: 'BL' },
  { value: 'bon_reception', label: 'Bon de réception', prefixe: 'BR' },
  { value: 'bon_entree', label: "Bon d'entrée", prefixe: 'BE' },
  { value: 'bon_sortie', label: 'Bon de sortie', prefixe: 'BS' },
  { value: 'bon_retour', label: 'Bon de retour', prefixe: 'BRT' },
]

// Regroupement des types pour la barre latérale et les formulaires.
export const GROUPES_TYPES = [
  {
    label: 'Ventes & facturation',
    types: ['facture', 'facture_proforma', 'facture_acompte', 'devis', 'recu', 'avoir'],
  },
  {
    label: 'Commandes & stock',
    types: ['bon_commande', 'bon_livraison', 'bon_reception', 'bon_entree', 'bon_sortie', 'bon_retour'],
  },
]

export function typesDuGroupe(groupeLabel) {
  const groupe = GROUPES_TYPES.find((g) => g.label === groupeLabel)
  if (!groupe) return []
  return groupe.types
    .map((value) => TYPES_DOCUMENT.find((t) => t.value === value))
    .filter(Boolean)
}

export const STATUTS = [
  { value: 'brouillon', label: 'Brouillon' },
  { value: 'envoye', label: 'Envoyé' },
  { value: 'paye', label: 'Payé' },
  { value: 'partiellement_paye', label: 'Partiellement payé' },
  { value: 'annule', label: 'Annulé' },
]

export const TEMPLATES = [
  { value: 'classique', label: 'Classique', description: 'Sobre et traditionnel' },
  { value: 'moderne', label: 'Moderne', description: 'Épuré avec bandeau coloré' },
  { value: 'minimal', label: 'Minimal', description: 'Très épuré, sans fioritures' },
  { value: 'elegant', label: 'Élégant', description: 'Marine et doré, haut de gamme' },
  { value: 'corporate', label: 'Corporate', description: 'Bleu professionnel' },
  { value: 'azur', label: 'Azur', description: 'Bleu clair et aéré' },
  { value: 'terracotta', label: 'Terracotta', description: 'Tons chauds terracotta' },
]

export const ROLES = [
  { value: 'admin', label: 'Administrateur' },
  { value: 'assistant', label: 'Assistant' },
  { value: 'user', label: 'Utilisateur' },
]

export const CATEGORIES_DEPENSES = [
  { value: 'loyer', label: 'Loyer' },
  { value: 'fournitures', label: 'Fournitures' },
  { value: 'transport', label: 'Transport' },
  { value: 'salaires', label: 'Salaires' },
  { value: 'autre', label: 'Autre' },
]

export const METHODES_PAIEMENT = [
  { value: 'especes', label: 'Espèces' },
  { value: 'virement', label: 'Virement' },
  { value: 'cheque', label: 'Chèque' },
  { value: 'carte', label: 'Carte' },
]

export function typeLabel(type) {
  return TYPES_DOCUMENT.find((t) => t.value === type)?.label || type || '—'
}

export function typePrefixe(type) {
  return TYPES_DOCUMENT.find((t) => t.value === type)?.prefixe || ''
}

export function statutLabel(statut) {
  return STATUTS.find((s) => s.value === statut)?.label || statut || '—'
}

export function templateLabel(template) {
  return TEMPLATES.find((t) => t.value === template)?.label || template || '—'
}

export function templateDescription(template) {
  return TEMPLATES.find((t) => t.value === template)?.description || ''
}

export function roleLabel(role) {
  return ROLES.find((r) => r.value === role)?.label || role || '—'
}

export function categorieLabel(categorie) {
  return CATEGORIES_DEPENSES.find((c) => c.value === categorie)?.label || categorie || '—'
}

export function methodeLabel(methode) {
  return METHODES_PAIEMENT.find((m) => m.value === methode)?.label || methode || '—'
}

export function formatDate(dateStr) {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  if (Number.isNaN(d.getTime())) return dateStr
  return d.toLocaleDateString('fr-FR')
}

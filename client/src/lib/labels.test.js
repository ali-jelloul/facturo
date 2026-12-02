import { describe, it, expect } from 'vitest'
import {
  TYPES_DOCUMENT,
  TEMPLATES,
  GROUPES_TYPES,
  typesDuGroupe,
  ROLES,
  CATEGORIES_DEPENSES,
  METHODES_PAIEMENT,
  typeLabel,
  typePrefixe,
  templateLabel,
  templateDescription,
  roleLabel,
  categorieLabel,
  methodeLabel,
} from './labels.js'

describe('TYPES_DOCUMENT — 12 types', () => {
  it('contient exactement les 12 types du contrat', () => {
    expect(TYPES_DOCUMENT).toHaveLength(12)
    expect(TYPES_DOCUMENT.map((t) => t.value)).toEqual([
      'facture',
      'facture_proforma',
      'facture_acompte',
      'devis',
      'recu',
      'avoir',
      'bon_commande',
      'bon_livraison',
      'bon_reception',
      'bon_entree',
      'bon_sortie',
      'bon_retour',
    ])
  })

  it('associe le bon préfixe à chaque type', () => {
    expect(Object.fromEntries(TYPES_DOCUMENT.map((t) => [t.value, t.prefixe]))).toEqual({
      facture: 'FAC',
      facture_proforma: 'PRO',
      facture_acompte: 'ACP',
      devis: 'DEV',
      recu: 'REC',
      avoir: 'AV',
      bon_commande: 'BC',
      bon_livraison: 'BL',
      bon_reception: 'BR',
      bon_entree: 'BE',
      bon_sortie: 'BS',
      bon_retour: 'BRT',
    })
  })

  it('typeLabel et typePrefixe retournent les libellés attendus', () => {
    expect(typeLabel('facture_proforma')).toBe('Facture proforma')
    expect(typeLabel('bon_retour')).toBe('Bon de retour')
    expect(typePrefixe('bon_retour')).toBe('BRT')
    expect(typeLabel('inconnu')).toBe('inconnu')
  })

  it('les deux groupes couvrent les 12 types sans doublon', () => {
    const groupes = GROUPES_TYPES.map((g) => typesDuGroupe(g.label).map((t) => t.value))
    expect(groupes[0]).toEqual(['facture', 'facture_proforma', 'facture_acompte', 'devis', 'recu', 'avoir'])
    expect(groupes[1]).toEqual(['bon_commande', 'bon_livraison', 'bon_reception', 'bon_entree', 'bon_sortie', 'bon_retour'])
    expect([...groupes[0], ...groupes[1]].sort()).toEqual(TYPES_DOCUMENT.map((t) => t.value).sort())
  })
})

describe('TEMPLATES — 7 modèles', () => {
  it('contient exactement les 7 modèles du contrat, avec descriptions', () => {
    expect(TEMPLATES).toHaveLength(7)
    expect(TEMPLATES.map((t) => t.value)).toEqual([
      'classique',
      'moderne',
      'minimal',
      'elegant',
      'corporate',
      'azur',
      'terracotta',
    ])
    for (const t of TEMPLATES) {
      expect(t.description).toBeTruthy()
    }
  })

  it('retourne les libellés et descriptions attendus', () => {
    expect(templateLabel('elegant')).toBe('Élégant')
    expect(templateDescription('elegant')).toBe('Marine et doré, haut de gamme')
    expect(templateLabel('corporate')).toBe('Corporate')
    expect(templateDescription('corporate')).toBe('Bleu professionnel')
    expect(templateDescription('azur')).toBe('Bleu clair et aéré')
    expect(templateDescription('terracotta')).toBe('Tons chauds terracotta')
    expect(templateLabel('classique')).toBe('Classique')
  })
})

describe('ROLES', () => {
  it('contient admin, assistant et user', () => {
    expect(ROLES.map((r) => r.value)).toEqual(['admin', 'assistant', 'user'])
    expect(roleLabel('admin')).toBe('Administrateur')
    expect(roleLabel('assistant')).toBe('Assistant')
    expect(roleLabel('user')).toBe('Utilisateur')
  })
})

describe('CATEGORIES_DEPENSES et METHODES_PAIEMENT', () => {
  it('contient les 5 catégories de dépenses', () => {
    expect(CATEGORIES_DEPENSES.map((c) => c.value)).toEqual([
      'loyer',
      'fournitures',
      'transport',
      'salaires',
      'autre',
    ])
    expect(categorieLabel('loyer')).toBe('Loyer')
    expect(categorieLabel('salaires')).toBe('Salaires')
  })

  it('contient les 4 méthodes de paiement', () => {
    expect(METHODES_PAIEMENT.map((m) => m.value)).toEqual(['especes', 'virement', 'cheque', 'carte'])
    expect(methodeLabel('especes')).toBe('Espèces')
    expect(methodeLabel('virement')).toBe('Virement')
    expect(methodeLabel('cheque')).toBe('Chèque')
    expect(methodeLabel('carte')).toBe('Carte')
  })
})

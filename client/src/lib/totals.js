// Calculs HT / TVA / TTC — fonctions pures (aucun appel réseau).
// Par ligne : total_ht = quantite * prix_ht
//             total_tva = total_ht * taux_tva / 100
//             total_ttc = total_ht + total_tva
// Tous les montants sont arrondis à 2 décimales.

export function round2(n) {
  return Math.round((Number(n) || 0) * 100) / 100
}

export function computeLineTotals(ligne) {
  const quantite = Number(ligne?.quantite) || 0
  const prix_ht = Number(ligne?.prix_ht) || 0
  const taux_tva = Number(ligne?.taux_tva) || 0
  const total_ht = round2(quantite * prix_ht)
  const total_tva = round2((total_ht * taux_tva) / 100)
  const total_ttc = round2(total_ht + total_tva)
  return { total_ht, total_tva, total_ttc }
}

export function computeTotals(lignes = []) {
  let total_ht = 0
  let total_tva = 0
  let total_ttc = 0
  for (const ligne of lignes || []) {
    const t = computeLineTotals(ligne)
    total_ht += t.total_ht
    total_tva += t.total_tva
    total_ttc += t.total_ttc
  }
  return {
    total_ht: round2(total_ht),
    total_tva: round2(total_tva),
    total_ttc: round2(total_ttc),
  }
}

/** Formate un montant en dirhams : 1234.56 -> "1 234,56 MAD" */
export function formatMAD(n) {
  const value = Number(n) || 0
  // fr-FR utilise une espace insécable (étroite) comme séparateur de milliers ;
  // on la normalise en espace simple pour un affichage stable.
  const formatted = value
    .toLocaleString('fr-FR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
    .replace(/[\u202F\u00A0]/g, ' ')
  return `${formatted} MAD`
}

export const TAUX_TVA = [0, 7, 10, 14, 20]
export const TVA_DEFAUT = 20

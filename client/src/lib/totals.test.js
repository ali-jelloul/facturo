import { describe, it, expect } from 'vitest'
import { computeTotals, computeLineTotals, formatMAD, round2 } from './totals.js'

describe('computeLineTotals', () => {
  it('calcule HT, TVA et TTC pour une ligne à 20 %', () => {
    expect(computeLineTotals({ quantite: 2, prix_ht: 100, taux_tva: 20 })).toEqual({
      total_ht: 200,
      total_tva: 40,
      total_ttc: 240,
    })
  })

  it('calcule une ligne à 0 % de TVA', () => {
    expect(computeLineTotals({ quantite: 3, prix_ht: 50, taux_tva: 0 })).toEqual({
      total_ht: 150,
      total_tva: 0,
      total_ttc: 150,
    })
  })

  it('retourne 0 pour une quantité nulle', () => {
    expect(computeLineTotals({ quantite: 0, prix_ht: 100, taux_tva: 20 })).toEqual({
      total_ht: 0,
      total_tva: 0,
      total_ttc: 0,
    })
  })

  it('arrondit à 2 décimales', () => {
    // 3 × 33,33 = 99,99 ; TVA 20 % = 19,998 -> 20,00 ; TTC = 119,99
    expect(computeLineTotals({ quantite: 3, prix_ht: 33.33, taux_tva: 20 })).toEqual({
      total_ht: 99.99,
      total_tva: 20,
      total_ttc: 119.99,
    })
  })

  it('traite les valeurs manquantes comme 0', () => {
    expect(computeLineTotals({})).toEqual({ total_ht: 0, total_tva: 0, total_ttc: 0 })
  })
})

describe('computeTotals', () => {
  it('retourne 0 pour une liste vide', () => {
    expect(computeTotals([])).toEqual({ total_ht: 0, total_tva: 0, total_ttc: 0 })
  })

  it('additionne plusieurs lignes au même taux', () => {
    expect(
      computeTotals([
        { quantite: 1, prix_ht: 100, taux_tva: 20 },
        { quantite: 2, prix_ht: 50, taux_tva: 20 },
      ]),
    ).toEqual({ total_ht: 200, total_tva: 40, total_ttc: 240 })
  })

  it('mélange les taux de TVA (0 %, 7 %, 10 %, 14 %, 20 %)', () => {
    const result = computeTotals([
      { quantite: 1, prix_ht: 100, taux_tva: 0 },
      { quantite: 1, prix_ht: 100, taux_tva: 7 },
      { quantite: 1, prix_ht: 100, taux_tva: 10 },
      { quantite: 1, prix_ht: 100, taux_tva: 14 },
      { quantite: 1, prix_ht: 100, taux_tva: 20 },
    ])
    // HT : 500 ; TVA : 0 + 7 + 10 + 14 + 20 = 51 ; TTC : 551
    expect(result).toEqual({ total_ht: 500, total_tva: 51, total_ttc: 551 })
  })

  it('ignore une ligne à quantité zéro dans les totaux', () => {
    expect(
      computeTotals([
        { quantite: 0, prix_ht: 999, taux_tva: 20 },
        { quantite: 1, prix_ht: 100, taux_tva: 20 },
      ]),
    ).toEqual({ total_ht: 100, total_tva: 20, total_ttc: 120 })
  })

  it('arrondit les totaux à 2 décimales', () => {
    const result = computeTotals([{ quantite: 3, prix_ht: 0.1, taux_tva: 20 }])
    expect(result.total_ht).toBe(0.3)
    expect(result.total_tva).toBe(0.06)
    expect(result.total_ttc).toBe(0.36)
  })
})

describe('round2', () => {
  it('arrondit 1,005 à 1,01 (arrondi bancaire classique via Math.round)', () => {
    expect(round2(2.345)).toBe(2.35)
    expect(round2(2.344)).toBe(2.34)
  })
})

describe('formatMAD', () => {
  it('formate 1234,56 en style français avec MAD', () => {
    expect(formatMAD(1234.56)).toBe('1 234,56 MAD')
  })

  it('formate 0', () => {
    expect(formatMAD(0)).toBe('0,00 MAD')
  })

  it('formate un montant entier avec 2 décimales', () => {
    expect(formatMAD(240)).toBe('240,00 MAD')
  })
})

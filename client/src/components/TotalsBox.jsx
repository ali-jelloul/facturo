import { computeTotals, formatMAD } from '../lib/totals.js'

/** Affiche les totaux HT / TVA / TTC d'un ensemble de lignes, en direct. */
export default function TotalsBox({ lignes }) {
  const { total_ht, total_tva, total_ttc } = computeTotals(lignes)
  return (
    <div className="totals-box" data-testid="totals-box">
      <div className="totals-row">
        <span>Total HT</span>
        <strong data-testid="total-ht">{formatMAD(total_ht)}</strong>
      </div>
      <div className="totals-row">
        <span>TVA</span>
        <strong data-testid="total-tva">{formatMAD(total_tva)}</strong>
      </div>
      <div className="totals-row totals-ttc">
        <span>Total TTC</span>
        <strong data-testid="total-ttc">{formatMAD(total_ttc)}</strong>
      </div>
    </div>
  )
}

import { describe, it, expect } from 'vitest'
import { render, screen } from '@testing-library/react'
import TotalsBox from './TotalsBox.jsx'

describe('TotalsBox', () => {
  it('affiche les totaux HT / TVA / TTC pour des lignes à taux mixtes', () => {
    render(
      <TotalsBox
        lignes={[
          { quantite: 2, prix_ht: 100, taux_tva: 20 },
          { quantite: 1, prix_ht: 100, taux_tva: 7 },
        ]}
      />,
    )
    // HT : 300 ; TVA : 40 + 7 = 47 ; TTC : 347
    expect(screen.getByTestId('total-ht')).toHaveTextContent('300,00 MAD')
    expect(screen.getByTestId('total-tva')).toHaveTextContent('47,00 MAD')
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('347,00 MAD')
  })

  it('affiche des zéros pour une liste vide', () => {
    render(<TotalsBox lignes={[]} />)
    expect(screen.getByTestId('total-ht')).toHaveTextContent('0,00 MAD')
    expect(screen.getByTestId('total-tva')).toHaveTextContent('0,00 MAD')
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('0,00 MAD')
  })

  it('met à jour les totaux quand les lignes changent', () => {
    const { rerender } = render(<TotalsBox lignes={[{ quantite: 1, prix_ht: 100, taux_tva: 20 }]} />)
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('120,00 MAD')
    rerender(<TotalsBox lignes={[{ quantite: 2, prix_ht: 100, taux_tva: 20 }]} />)
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('240,00 MAD')
  })
})

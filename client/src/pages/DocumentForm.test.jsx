import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import DocumentForm from './DocumentForm.jsx'

function mockFetch() {
  return vi.stubGlobal(
    'fetch',
    vi.fn((url) => {
      const body = url.includes('/clients')
        ? { clients: [{ id: 1, nom: 'Client Test' }] }
        : url.includes('/produits')
          ? { produits: [] }
          : {}
      return Promise.resolve({ ok: true, json: () => Promise.resolve(body) })
    }),
  )
}

describe('DocumentForm — calcul des totaux en direct', () => {
  beforeEach(() => mockFetch())
  afterEach(() => vi.unstubAllGlobals())

  it('recalcule le total TTC de la ligne et les totaux globaux quand on saisit un prix', async () => {
    const user = userEvent.setup()
    render(<DocumentForm navigate={() => {}} />)

    // Attendre le chargement asynchrone des clients depuis l'API mockée.
    await screen.findByText('Client Test')
    const clientSelect = screen.getByLabelText('Client *')
    await user.selectOptions(clientSelect, '1')

    const prixInput = screen.getByLabelText('Prix HT de la ligne 1')
    await user.clear(prixInput)
    await user.type(prixInput, '100')

    // Ligne : 1 × 100 HT, TVA 20 % -> 120,00 MAD TTC
    expect(screen.getByTestId('line-total-0')).toHaveTextContent('120,00 MAD')
    expect(screen.getByTestId('total-ht')).toHaveTextContent('100,00 MAD')
    expect(screen.getByTestId('total-tva')).toHaveTextContent('20,00 MAD')
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('120,00 MAD')
  })

  it('ajoute une ligne et cumule les totaux', async () => {
    const user = userEvent.setup()
    render(<DocumentForm navigate={() => {}} />)

    await screen.findByText('Client Test')
    const prixInput = screen.getByLabelText('Prix HT de la ligne 1')
    await user.clear(prixInput)
    await user.type(prixInput, '100')

    await user.click(screen.getByRole('button', { name: '+ Ajouter une ligne' }))

    const prixInput2 = screen.getByLabelText('Prix HT de la ligne 2')
    await user.clear(prixInput2)
    await user.type(prixInput2, '50')

    // 100 + 50 = 150 HT ; TVA 20 % = 30 ; TTC = 180
    expect(screen.getByTestId('total-ht')).toHaveTextContent('150,00 MAD')
    expect(screen.getByTestId('total-tva')).toHaveTextContent('30,00 MAD')
    expect(screen.getByTestId('total-ttc')).toHaveTextContent('180,00 MAD')
  })
})

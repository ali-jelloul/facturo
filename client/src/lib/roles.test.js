import { describe, it, expect } from 'vitest'
import { canWrite, canManageSettings, canManageTeam, isReadOnly } from './roles.js'

describe('canWrite', () => {
  it('autorise admin et assistant, refuse user', () => {
    expect(canWrite('admin')).toBe(true)
    expect(canWrite('assistant')).toBe(true)
    expect(canWrite('user')).toBe(false)
    expect(canWrite(undefined)).toBe(false)
  })
})

describe('canManageSettings', () => {
  it('autorise uniquement admin', () => {
    expect(canManageSettings('admin')).toBe(true)
    expect(canManageSettings('assistant')).toBe(false)
    expect(canManageSettings('user')).toBe(false)
  })
})

describe('canManageTeam', () => {
  it('autorise uniquement admin', () => {
    expect(canManageTeam('admin')).toBe(true)
    expect(canManageTeam('assistant')).toBe(false)
    expect(canManageTeam('user')).toBe(false)
  })
})

describe('isReadOnly', () => {
  it('est vrai uniquement pour user', () => {
    expect(isReadOnly('user')).toBe(true)
    expect(isReadOnly('admin')).toBe(false)
    expect(isReadOnly('assistant')).toBe(false)
  })
})

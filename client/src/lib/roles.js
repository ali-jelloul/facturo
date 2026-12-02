// Règles de droits par rôle.
// admin : tout. assistant : créer/modifier/supprimer clients, produits,
// documents, paiements et dépenses, mais pas les paramètres ni l'équipe.
// user : lecture seule (GET uniquement).

export function canWrite(role) {
  return role === 'admin' || role === 'assistant'
}

export function canManageSettings(role) {
  return role === 'admin'
}

export function canManageTeam(role) {
  return role === 'admin'
}

export function isReadOnly(role) {
  return role === 'user'
}

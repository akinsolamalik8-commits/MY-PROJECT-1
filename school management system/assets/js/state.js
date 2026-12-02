/* Global state shared by all views. */
export const state = { user: null, meta: null, config: null };
export const can = (perm) => !!state.user && state.user.permissions.includes(perm);
export const setting = (key, fallback = '') => (state.meta?.settings?.[key] ?? state.user?.settings?.[key] ?? fallback);

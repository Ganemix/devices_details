/**
 * Datos predefinidos de autenticación y permisos (solo frontend).
 * Cuando exista backend, este módulo se reemplaza por la API real,
 * pero la matriz de permisos (permisiología) se mantiene igual.
 */

export type Role = 'administrador' | 'tecnico';
export type SectionId = 'panel' | 'procesos' | 'movimientos' | 'usuarios' | 'gestionarea'| 'config';
export type Action = 'ver' | 'crear' | 'editar' | 'baja' | 'exportar';

export interface Section {
  id: SectionId;
  name: string;
  path: string;
}

export interface User {
  id: string;
  username: string;
  password: string; // Solo demo: jamás exponer claves en el frontend real
  name: string;
  role: Role;
}

/** Nombre de la cookie de sesión mock. */
export const SESSION_COOKIE = 'pasantias_sesion';

export const USERS: User[] = [
  { id: 'u1', username: 'admin', password: 'admin123', name: 'Ana Ríos', role: 'administrador' },
  { id: 'u2', username: 'tecnico', password: 'tec123', name: 'Luis Ledesma', role: 'tecnico' },
];

/** Catálogo de secciones del sistema. */
export const SECTIONS: Section[] = [
  { id: 'panel', name: 'Panel', path: '/panel' },
  { id: 'procesos', name: 'Procesos', path: '/processes' },
  { id: 'movimientos', name: 'Movimientos', path: '/movements' },
  { id: 'usuarios', name: 'Usuarios', path: '/users' },
  { id: 'gestionarea', name: 'Gestión de Área', path: '/managementArea' },
  { id: 'config', name: 'Config', path: '/config' }
];

/**
 * Matriz de permisos: rol -> sección -> acciones permitidas.
 * Una sección ausente significa acceso denegado (y no se muestra en el menú).
 * Regla de auditoría: los procesos son de solo lectura para cualquiera.
 */
const PERMISSIONS_MATRIX: Record<Role, Partial<Record<SectionId, Action[]>>> = {
  administrador: {
    panel: ['ver', 'exportar'],
    procesos: ['ver'],
    movimientos: ['ver', 'crear', 'editar', 'baja', 'exportar'],
    usuarios: ['ver', 'crear', 'editar', 'baja', 'exportar'],
    gestionarea: ['ver', 'crear', 'editar', 'baja', 'exportar'],
    config: ['ver', 'crear', 'editar', 'baja', 'exportar'],
  },
  tecnico: {
    panel: ['ver'],
    // El técnico no ve P|rocesos: la bitácora de auditoría es sensible.
    movimientos: ['ver', 'crear', 'editar'],
    config: ['ver', 'crear', 'editar', 'baja'],
  },
};

export function can(role: Role, section: SectionId, action: Action = 'ver'): boolean {
  return (PERMISSIONS_MATRIX[role][section] ?? []).includes(action);
}

/** Secciones visibles para un rol, en orden de navegación. */
export function sectionsFor(role: Role): Section[] {
  return SECTIONS.filter((section) => can(role, section.id));
}

/** Valida credenciales contra los datos predefinidos. Devuelve el usuario o null. */
export function validateCredentials(username: unknown, password: unknown): User | null {
  return USERS.find((user) => user.username === username && user.password === password) ?? null;
}

/**
 * Lee la sesión mock desde el header Cookie crudo.
 * (En dev, leer headers marca la página como dinámica y la cookie se ve bien.)
 */
export function userFromCookie(cookieHeader: string | null | undefined): User | null {
  const value = /(?:^|;\s*)pasantias_sesion=([^;]+)/.exec(cookieHeader ?? '')?.[1];
  return USERS.find((user) => user.id === decodeURIComponent(value ?? '')) ?? null;
}

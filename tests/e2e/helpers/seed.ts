import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

export interface SeedUser {
  id: number;
  email: string;
  nombre: string;
}

export interface SeedCliente {
  id: number;
  nombre: string;
  ruc: string;
}

export interface SeedData {
  database: string;
  baseUrl: string;
  password: string;
  users: {
    admin: SeedUser;
    operador1: SeedUser;
    operador2: SeedUser;
  };
  clientes: {
    a: SeedCliente;
    b: SeedCliente;
    c: SeedCliente;
    inactivo: SeedCliente;
  };
  facturas: {
    pendiente: number;
    pagado: number;
    adeudado: number;
    cancelado: number;
    legacy: number;
    op1: number;
    op2: number;
    op2SalidaId: number | null;
  };
}

const authDir = resolve(import.meta.dirname, '../.auth');

export function loadSeed(): SeedData {
  return JSON.parse(readFileSync(resolve(authDir, 'seed.json'), 'utf8')) as SeedData;
}

export function authState(role: 'admin' | 'operador1' | 'operador2'): string {
  return resolve(authDir, `${role}.json`);
}

let seq = 0;
export function uniqueTag(prefix: string): string {
  seq += 1;
  return `${prefix}-${Date.now().toString(36)}-${seq}`;
}

export function uniqueRuc(): string {
  const num = String(Math.floor(10000000 + Math.random() * 89999999));
  return `209${num}`;
}

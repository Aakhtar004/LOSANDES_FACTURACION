import { inflateSync } from 'node:zlib';
import { expect } from '@playwright/test';

export interface PdfInspection {
  bytes: number;
  header: string;
  pageCount: number;
  extractedText: string;
  compactText: string;
}

export function inspectPdfBuffer(buffer: Buffer): PdfInspection {
  const header = buffer.subarray(0, 8).toString('latin1');
  expect(header.startsWith('%PDF-'), `Invalid PDF header: ${header}`).toBe(true);
  expect(buffer.length).toBeGreaterThan(1000);

  const raw = buffer.toString('latin1');
  const pageMatches = raw.match(/\/Type\s*\/Page(?!s)\b/g);
  const pageCount = pageMatches ? pageMatches.length : 0;

  const chunks: string[] = [];
  const streamRegex = /stream\r?\n([\s\S]*?)\r?\nendstream/g;
  let match: RegExpExecArray | null;
  while ((match = streamRegex.exec(raw)) !== null) {
    const streamBuf = Buffer.from(match[1], 'latin1');
    try {
      const inflated = inflateSync(streamBuf);
      chunks.push(inflated.toString('latin1'));
    } catch {
      chunks.push(match[1]);
    }
  }

  // Extract literal strings from PDF text operators (TJ/Tj)
  const textParts: string[] = [];
  for (const chunk of chunks) {
    const parenRegex = /\(([^()\\]*(?:\\.[^()\\]*)*)\)/g;
    let pm: RegExpExecArray | null;
    while ((pm = parenRegex.exec(chunk)) !== null) {
      textParts.push(
        pm[1]
          .replace(/\\n/g, ' ')
          .replace(/\\r/g, ' ')
          .replace(/\\t/g, ' ')
          .replace(/\\\(/g, '(')
          .replace(/\\\)/g, ')')
          .replace(/\\\\/g, '\\')
      );
    }
  }

  const extractedText = textParts
    .join(' ')
    .replace(/\u0000/g, '')
    .replace(/\s+/g, ' ')
    .trim();
  const compactText = extractedText.replace(/[^A-Za-z0-9\-/.,:#$áéíóúÁÉÍÓÚñÑ]/g, '');

  return {
    bytes: buffer.length,
    header: header.trim(),
    pageCount,
    extractedText,
    compactText,
  };
}

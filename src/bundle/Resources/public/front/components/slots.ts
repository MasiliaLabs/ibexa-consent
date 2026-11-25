import type { RenderText } from '../types/consent.types';

/** The way a visitor sees a text: as it is. */
export const plainText: RenderText = (_slot, value) => value;

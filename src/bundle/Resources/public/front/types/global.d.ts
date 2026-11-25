import type { MasiliaConsentApi, MountOptions } from './consent.types';

declare global {
    interface Window {
        masiliaConsent?: MasiliaConsentApi;
        MasiliaConsent?: {
            mount(options?: MountOptions): () => void;
        };
        dataLayer?: unknown[];
    }
}

export {};

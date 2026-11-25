import type { Choices, ServiceInfo } from '../types/consent.types';

// Which cookies belong to a refused service, and what Google's consent mode is told.

export function matchesPattern(name: string, pattern: string): boolean {
    return pattern.endsWith('*') ? name.startsWith(pattern.slice(0, -1)) : name === pattern;
}

function toRemove(names: string[], services: ServiceInfo[], choices: Choices, patterns: (service: ServiceInfo) => string[]): string[] {
    const found = new Set<string>();
    for (const service of services) {
        if (choices[service.category] === true) {
            continue;
        }
        for (const name of names) {
            if (patterns(service).some((pattern) => matchesPattern(name, pattern))) {
                found.add(name);
            }
        }
    }

    return [...found];
}

/** The cookies present that belong to a service whose category is not accepted. */
export function cookiesToRemove(names: string[], services: ServiceInfo[], choices: Choices): string[] {
    return toRemove(names, services, choices, (service) => service.cookies);
}

/** The keys of localStorage / sessionStorage present that belong to a service whose category is not accepted. */
export function storageKeysToRemove(keys: string[], services: ServiceInfo[], choices: Choices): string[] {
    return toRemove(keys, services, choices, (service) => service.storage ?? []);
}

export type ConsentSignal = 'granted' | 'denied';

/** Google consent mode v2 signals for the choices. */
export function consentModeFor(choices: Choices): Record<string, ConsentSignal> {
    const flag = (id: string): ConsentSignal => (choices[id] === true ? 'granted' : 'denied');

    return {
        analytics_storage: flag('analytics'),
        ad_storage: flag('marketing'),
        ad_user_data: flag('marketing'),
        ad_personalization: flag('marketing'),
        functionality_storage: flag('preferences'),
        personalization_storage: flag('preferences'),
        security_storage: 'granted',
    };
}

export const DENIED_BY_DEFAULT: Record<string, ConsentSignal> = consentModeFor({});

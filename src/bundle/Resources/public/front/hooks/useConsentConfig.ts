import { useEffect, useState } from 'react';

import { fetchConfig } from '../services/consentApi';
import type { ConsentConfig } from '../types/consent.types';

/** The configuration of the site: the one given, or the one the API answers. Null until it is known, and when there is none to show. */
export function useConsentConfig(api: string | undefined, given: ConsentConfig | undefined): ConsentConfig | null {
    const [config, setConfig] = useState<ConsentConfig | null>(given ?? null);

    useEffect(() => {
        if (given !== undefined || api === undefined) {
            return undefined;
        }
        let current = true;
        void fetchConfig(api).then((fetched) => {
            if (current) {
                setConfig(fetched);
            }
        });

        return () => {
            current = false;
        };
    }, [api, given]);

    return config;
}

import { request } from '@masilia-admin-kit/http';
import type { ApiResult, Fetcher } from '@masilia-admin-kit/http';
import { toBody } from './doc';
import type { LogEntry, SiteDocument, SitesData, StatsData } from './types';

/** The base of the API of the page, from the address of its `sites` route (the page knows its siteaccess prefix: the script does not guess it). */
export function apiBase(sitesUrl: string): string {
    return sitesUrl.replace(/\/sites$/, '');
}

export function createApi(fetcher: Fetcher, failed: string, base: string) {
    const site = (identifier: string): string => `${base}/sites/${encodeURIComponent(identifier)}`;

    return {
        sites: () => request<SitesData>(fetcher, 'GET', `${base}/sites`, undefined, failed),
        read: (identifier: string) => request<SiteDocument>(fetcher, 'GET', site(identifier), undefined, failed),
        init: (identifier: string) => request<SiteDocument>(fetcher, 'POST', `${site(identifier)}/init`, undefined, failed),
        save: (doc: SiteDocument) => request<SiteDocument>(fetcher, 'PUT', site(doc.site.identifier), toBody(doc), failed),
        publish: (identifier: string) => request<SiteDocument>(fetcher, 'POST', `${site(identifier)}/publish`, undefined, failed),
        discard: (identifier: string) => request<SiteDocument>(fetcher, 'POST', `${site(identifier)}/discard`, undefined, failed),
        stats: (identifier: string, days: number) => request<StatsData>(fetcher, 'GET', `${site(identifier)}/stats?days=${days}`, undefined, failed),
        import: (identifier: string, payload: unknown) => request<SiteDocument>(fetcher, 'POST', `${site(identifier)}/import`, payload, failed),
        exportUrl: (identifier: string): string => `${site(identifier)}/export`,
        log: (identifier: string) => request<{ entries: LogEntry[] }>(fetcher, 'GET', `${site(identifier)}/log`, undefined, failed),
    };
}

export type Api = ReturnType<typeof createApi>;
export type { ApiResult };

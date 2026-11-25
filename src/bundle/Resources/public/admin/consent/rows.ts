import type { SiteRow } from './types';

/** Where the policy of a site stands, as the list says it. */
export type RowStatus = 'none' | 'draft' | 'published' | 'changes';

/** In the order of the filter. */
export const ROW_STATUSES: readonly RowStatus[] = ['none', 'draft', 'published', 'changes'];

/** The colour of the badge of each status (the design system's tag types). */
export const ROW_TONES: Record<RowStatus, 'neutral' | 'warning' | 'success'> = { none: 'neutral', draft: 'warning', published: 'success', changes: 'warning' };

/** No policy yet; a policy never published; one that is live and was not touched since; one that is live and has changes not published. */
export function rowStatus(row: SiteRow): RowStatus {
    if (!row.policy.exists) {
        return 'none';
    }
    if (row.published === null) {
        return 'draft';
    }

    return row.published.hasChanges ? 'changes' : 'published';
}

/** Lower case, without accents: what a search compares. */
export function normalize(text: string): string {
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

/** The rows that match a search (the name, the identifier or an address of the site) and a status ('' for any). */
export function matches(rows: readonly SiteRow[], query: string, status: RowStatus | ''): SiteRow[] {
    const needle = normalize(query);

    return rows.filter((row) => {
        if (status !== '' && rowStatus(row) !== status) {
            return false;
        }

        return needle === '' || [row.name, row.identifier, ...row.hosts.flatMap((front) => [front.host, front.url])].some((text) => normalize(text).includes(needle));
    });
}

/** By name, then by identifier; the list the server gives is in the order of the registry. */
export function sortRows(rows: readonly SiteRow[]): SiteRow[] {
    return [...rows].sort((a, b) => a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }) || a.identifier.localeCompare(b.identifier));
}

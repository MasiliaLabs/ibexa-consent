export type Texts = Record<string, string>;
export type ByLanguage = Record<string, Texts>;

export interface CategoryDto {
    identifier: string;
    required: boolean;
    defaultEnabled: boolean;
    texts: ByLanguage;
}

export interface ServiceDto {
    provider: string;
    /** The name of this one among several of the same provider ("" for a provider added once) */
    instance: string;
    category: string;
    settings: Record<string, string>;
    enabled: boolean;
}

export interface CookieDto {
    pattern: string;
    category: string;
    provider: string | null;
    lifetime: string | null;
    texts: ByLanguage;
}

export interface CatalogueEntry {
    identifier: string;
    label: string;
    category: string;
    cookies: string[];
    requiredSettings: string[];
    /** The editor may add it several times, each with its own name */
    multiple: boolean;
    /** Keys of localStorage / sessionStorage the service uses (listed with its cookies) */
    storage: string[];
    /** What each cookie or key is for and how long it lives, by language, by name or pattern */
    details: Record<string, { purpose: Record<string, string>; expiry: Record<string, string> }>;
}

export interface PolicyDto {
    version: number;
    status: 'draft' | 'published';
    retentionDays: number;
    cookieName: string;
    style: { position: string; layout: string; theme: string; accent: string; emphasis: string; reopen: string };
}

/** What the API gives for a site, and takes back (the catalogue, the status and the version are read-only). */
export interface SiteDocument {
    site: { identifier: string; name: string };
    languages: string[];
    exists: boolean;
    policy: PolicyDto | null;
    /** What is live: its version, when, and whether the working copy has changed since */
    published: { version: number; at: string; hasChanges: boolean } | null;
    previews: { language: string; url: string }[];
    texts: ByLanguage;
    categories: CategoryDto[];
    services: ServiceDto[];
    cookies: CookieDto[];
    catalogue: CatalogueEntry[];
}

export interface SiteSummary {
    identifier: string;
    name: string;
    status: string;
    /** The role of the user lets him change the policy of this site, not only see it */
    canManage: boolean;
}

export interface SitesData {
    canManage: boolean;
    sites: SiteSummary[];
}

export interface StatsData {
    from: string;
    to: string;
    decisions: number;
    categories: { id: string; accepted: number; refused: number; rate: number }[];
    days: { day: string; decisions: number }[];
}

export interface LogEntry {
    date: string;
    siteaccess: string;
    version: number;
    choices: Record<string, boolean>;
    action: string;
    ip: string | null;
}

import type { ReactNode } from 'react';

/** What the banner reads from the API (GET masilia/consent/config) and keeps in the cookie. The texts are already in the language of the siteaccess. */

export type Choices = Record<string, boolean>;

export interface Texts {
    title: string;
    text: string;
    accept: string;
    reject: string;
    customize?: string;
    save?: string;
    manage?: string;
    close?: string;
    intro?: string;
    required?: string;
    overview?: string;
    cookies_used?: string;
    col_name?: string;
    col_provider?: string;
    col_purpose?: string;
    col_expiry?: string;
    /** The link to the policy of privacy, shown when there is an address */
    policy_label?: string;
    policy_url?: string;
}

/**
 * A text of the banner or of the panel, as the components name it when they draw it: a text of the policy, or the name or the
 * description of a category.
 */
export type TextSlot =
    | { kind: 'text'; key: keyof Texts }
    | { kind: 'category'; id: string; key: 'name' | 'description' };

/**
 * How a text is drawn. The visitor gets it as it is (`plainText`); the preview of the admin wraps it so that a click edits it.
 * The components never look at what it returns.
 */
export type RenderText = (slot: TextSlot, value: string) => ReactNode;

export interface CookieInfo {
    name: string;
    provider: string;
    purpose: string;
    expiry: string;
}

export interface Category {
    id: string;
    required: boolean;
    default: boolean;
    name: string;
    description: string;
    cookies: CookieInfo[];
}

/** A service of the site: the cookies it sets (names or patterns such as "_ga_*") are removed when its category is withdrawn. */
export interface ServiceInfo {
    id: string;
    category: string;
    cookies: string[];
    /** Keys of localStorage / sessionStorage the service uses: removed with its cookies */
    storage?: string[];
}

export interface Style {
    position?: string;
    layout?: string;
    theme?: string;
    accent?: string;
    /** `equal`: refusing is as visible as accepting (the default); `accept`: accepting is the main button */
    emphasis?: string;
    /** `floating`: a small button reopens the panel once the visitor has chosen (the default); `none` */
    reopen?: string;
}

export interface ConsentConfig {
    site: string;
    siteaccess: string;
    version: number;
    cookieName: string;
    retentionDays: number;
    cookieDomain: string | null;
    language: string;
    dir: 'ltr' | 'rtl';
    texts: Texts;
    style: Style;
    categories: Category[];
    services: ServiceInfo[];
    logUrl?: string;
    /** An editor sees the draft: nothing is read, stored, sent or reloaded */
    preview?: boolean;
}

/** The value of the consent cookie: version of the policy, choices, time (seconds). */
export interface StoredConsent {
    v: number;
    c: Choices;
    t: number;
}

export interface MountOptions {
    /** Address of the configuration; by default the data-api of the script tag */
    api?: string;
    /** A configuration given instead of fetched (tests, previews) */
    config?: ConsentConfig;
    /** Where to mount; by default an element created at the end of <body> */
    element?: HTMLElement;
    /** The script tag that started the app (its data-* are the defaults) */
    script?: HTMLScriptElement | null;
}

/** What the page can ask the banner: window.masiliaConsent */
export interface MasiliaConsentApi {
    has(category: string): boolean;
    choices(): Choices;
    open(): void;
    /**
     * Calls back with the choices each time the visitor decides (not in a preview). With `immediate`, also now when he has decided
     * already. Returns what takes the listener away.
     */
    onChange(callback: (choices: Choices) => void, options?: { immediate?: boolean }): () => void;
}

import type { ByLanguage, CategoryDto, CookieDto, ServiceDto, SiteDocument } from './types';

/** The edits of the document of a policy, as pure functions: each returns a new document (the page keeps the saved one to know what changed). */

export const POSITIONS = ['bottom', 'bottom-left', 'bottom-right', 'top'] as const;
export const LAYOUTS = ['card', 'bar'] as const;
export const THEMES = ['light', 'dark', 'auto'] as const;
export const EMPHASES = ['equal', 'accept'] as const;
export const REOPENS = ['floating', 'none'] as const;

/** The texts of the banner and of the panel, in the order of the form. */
export const TEXT_KEYS = ['title', 'text', 'accept', 'reject', 'customize', 'save', 'manage', 'close', 'policy_label', 'policy_url', 'intro', 'required', 'overview', 'cookies_used', 'col_name', 'col_provider', 'col_purpose', 'col_expiry'] as const;

/** The ones a policy cannot be published without. */
export const REQUIRED_TEXTS = ['title', 'text', 'accept', 'reject'] as const;

function withText(byLanguage: ByLanguage, language: string, key: string, value: string): ByLanguage {
    return { ...byLanguage, [language]: { ...(byLanguage[language] ?? {}), [key]: value } };
}

export function setBannerText(doc: SiteDocument, language: string, key: string, value: string): SiteDocument {
    return { ...doc, texts: withText(doc.texts, language, key, value) };
}

export function setPolicyField(doc: SiteDocument, field: 'retentionDays' | 'cookieName', value: string): SiteDocument {
    if (doc.policy === null) return doc;
    const policy = field === 'retentionDays' ? { ...doc.policy, retentionDays: Number.parseInt(value, 10) || 0 } : { ...doc.policy, cookieName: value };

    return { ...doc, policy };
}

export function setStyle(doc: SiteDocument, field: 'position' | 'layout' | 'theme' | 'accent' | 'emphasis' | 'reopen', value: string): SiteDocument {
    return doc.policy === null ? doc : { ...doc, policy: { ...doc.policy, style: { ...doc.policy.style, [field]: value } } };
}

/** The colours of the badges of the design system. */
export type Tone = 'primary' | 'primary-alt' | 'success' | 'info' | 'warning' | 'neutral';

const KNOWN_TONES: Record<string, Tone> = { necessary: 'info', analytics: 'primary', preferences: 'success', marketing: 'warning' };
const OTHER_TONES: readonly Tone[] = ['primary-alt', 'info', 'success', 'warning', 'primary', 'neutral'];

/** The colour of the badge of a category: one of its own for the four that every policy starts with, and a steady one (the same each time) for a category the editor made. */
export function categoryTone(identifier: string): Tone {
    const known = KNOWN_TONES[identifier];
    if (known !== undefined) {
        return known;
    }
    let hash = 0;
    for (const char of identifier) {
        hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    }

    return OTHER_TONES[hash % OTHER_TONES.length];
}

export function slug(name: string): string {
    return name.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 60);
}

export function addCategory(doc: SiteDocument, language: string, name: string): SiteDocument {
    const identifier = slug(name);
    if (identifier.length < 2 || doc.categories.some((c) => c.identifier === identifier)) return doc;
    const category: CategoryDto = { identifier, required: false, defaultEnabled: false, texts: { [language]: { name, description: '' } } };

    return { ...doc, categories: [...doc.categories, category] };
}

/** A category that services or cookies still use cannot go, and "necessary" never goes. */
export function canRemoveCategory(doc: SiteDocument, identifier: string): boolean {
    return identifier !== 'necessary' && !doc.services.some((s) => s.category === identifier) && !doc.cookies.some((c) => c.category === identifier);
}

export function removeCategory(doc: SiteDocument, identifier: string): SiteDocument {
    return canRemoveCategory(doc, identifier) ? { ...doc, categories: doc.categories.filter((c) => c.identifier !== identifier) } : doc;
}

export function setCategoryText(doc: SiteDocument, identifier: string, language: string, key: 'name' | 'description', value: string): SiteDocument {
    return { ...doc, categories: doc.categories.map((c) => (c.identifier === identifier ? { ...c, texts: withText(c.texts, language, key, value) } : c)) };
}

export function setCategoryDefault(doc: SiteDocument, identifier: string, value: boolean): SiteDocument {
    return { ...doc, categories: doc.categories.map((c) => (c.identifier === identifier && !c.required ? { ...c, defaultEnabled: value } : c)) };
}

/** What tells two services of a site apart: the provider, and the name when the provider is added several times. */
export function serviceKey(service: { provider: string; instance: string }): string {
    return `${service.provider}#${service.instance}`;
}

export function instanceName(name: string): string {
    return slug(name).slice(0, 40);
}

/** Adds a service of the catalogue with its category and empty settings. A provider that is added once cannot be added again; one that allows several needs a name that is not used. */
export function addService(doc: SiteDocument, provider: string, instance = ''): SiteDocument {
    const entry = doc.catalogue.find((c) => c.identifier === provider);
    if (entry === undefined) return doc;
    const name = entry.multiple ? instanceName(instance) : '';
    if (entry.multiple && name === '') return doc;
    const candidate = { provider, instance: name };
    if (doc.services.some((s) => serviceKey(s) === serviceKey(candidate))) return doc;
    // The category of the provider when the site has it; else the first one a visitor can refuse (never "necessary": it is always on, so
    // the service would run without consent). The validator refuses a category that does not exist.
    const category = doc.categories.some((c) => c.identifier === entry.category) ? entry.category : (doc.categories.find((c) => !c.required)?.identifier ?? entry.category);
    const settings = Object.fromEntries(entry.requiredSettings.map((setting) => [setting, '']));
    const service: ServiceDto = { provider, instance: name, category, settings, enabled: true };

    return { ...doc, services: [...doc.services, service] };
}

export function updateService(doc: SiteDocument, key: string, change: Partial<ServiceDto>): SiteDocument {
    return { ...doc, services: doc.services.map((s) => (serviceKey(s) === key ? { ...s, ...change } : s)) };
}

export function setServiceSetting(doc: SiteDocument, key: string, name: string, value: string): SiteDocument {
    return { ...doc, services: doc.services.map((s) => (serviceKey(s) === key ? { ...s, settings: { ...s.settings, [name]: value } } : s)) };
}

export function removeService(doc: SiteDocument, key: string): SiteDocument {
    return { ...doc, services: doc.services.filter((s) => serviceKey(s) !== key) };
}

export function addCookie(doc: SiteDocument, pattern: string): SiteDocument {
    const clean = pattern.trim();
    if (clean === '' || doc.cookies.some((c) => c.pattern === clean)) return doc;
    const cookie: CookieDto = { pattern: clean, category: doc.categories[0]?.identifier ?? 'necessary', provider: null, lifetime: null, texts: {} };

    return { ...doc, cookies: [...doc.cookies, cookie] };
}

export function updateCookie(doc: SiteDocument, index: number, change: Partial<CookieDto>): SiteDocument {
    return { ...doc, cookies: doc.cookies.map((c, i) => (i === index ? { ...c, ...change } : c)) };
}

export function setCookieText(doc: SiteDocument, index: number, language: string, value: string): SiteDocument {
    return { ...doc, cookies: doc.cookies.map((c, i) => (i === index ? { ...c, texts: withText(c.texts, language, 'description', value) } : c)) };
}

export function removeCookie(doc: SiteDocument, index: number): SiteDocument {
    return { ...doc, cookies: doc.cookies.filter((_, i) => i !== index) };
}

/** What the API takes: the document without what is read-only. */
/** The name of a language in the language of the admin: "French (fr)"; the code alone when the runtime does not know it. */
export function languageLabel(code: string, locale: string = typeof document === 'undefined' ? 'en' : document.documentElement.lang || 'en'): string {
    try {
        const name = new Intl.DisplayNames([locale], { type: 'language' }).of(code);

        return name !== undefined && name !== code ? `${name} (${code})` : code;
    } catch {
        return code;
    }
}

/** What a policy that was brought by a file carries from the environment it was written in: the filled settings of the enabled services (the id of a measure, a script address). One line per service, "Name: id=…". */
export function servicesToCheck(doc: SiteDocument): string[] {
    return doc.services.flatMap((service) => {
        const settings = Object.entries(service.settings).filter(([, value]) => value !== '');
        if (!service.enabled || settings.length === 0) {
            return [];
        }
        const name = doc.catalogue.find((c) => c.identifier === service.provider)?.label ?? service.provider;

        return [`${service.instance === '' ? name : `${name} · ${service.instance}`}: ${settings.map(([key, value]) => `${key}=${value}`).join(', ')}`];
    });
}

export function toBody(doc: SiteDocument): Record<string, unknown> {
    return { policy: doc.policy, texts: doc.texts, categories: doc.categories, services: doc.services, cookies: doc.cookies };
}

export function isDirty(saved: SiteDocument | null, current: SiteDocument | null): boolean {
    return saved !== null && current !== null && JSON.stringify(toBody(saved)) !== JSON.stringify(toBody(current));
}

/** The languages of the site whose texts are not complete: a visitor who speaks one would get another language, and a publication is refused. */
export function incompleteLanguages(doc: SiteDocument): string[] {
    return doc.languages.filter((language) => {
        const texts = doc.texts[language] ?? {};
        const bannerMissing = REQUIRED_TEXTS.some((key) => (texts[key] ?? '').trim() === '');
        const categoryMissing = doc.categories.some((category) => (category.texts[language]?.name ?? '').trim() === '');

        return bannerMissing || categoryMissing;
    });
}

/** The services of the catalogue that match a search (in the name or the cookies) and a category, the ones already added left out unless they can be added again. */
export function filterCatalogue(doc: SiteDocument, query: string, category: string): SiteDocument['catalogue'] {
    const needle = query.trim().toLowerCase();

    return doc.catalogue.filter((entry) => {
        if (!entry.multiple && doc.services.some((s) => s.provider === entry.identifier)) return false;
        if (category !== '' && entry.category !== category) return false;

        return needle === '' || entry.label.toLowerCase().includes(needle) || entry.identifier.includes(needle) || entry.cookies.some((cookie) => cookie.toLowerCase().includes(needle));
    });
}

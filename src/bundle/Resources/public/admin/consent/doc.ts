import type { ByLanguage, CategoryDto, CookieDto, ServiceDto, SiteDocument } from './types';

/** The edits of the document of a policy, as pure functions: each returns a new document (the page keeps the saved one to know what changed). */

export const POSITIONS = ['bottom', 'bottom-left', 'bottom-right', 'top'] as const;
export const LAYOUTS = ['card', 'bar'] as const;
export const THEMES = ['light', 'dark', 'auto'] as const;

function withText(byLanguage: ByLanguage, language: string, key: string, value: string): ByLanguage {
    return { ...byLanguage, [language]: { ...(byLanguage[language] ?? {}), [key]: value } };
}

export function setBannerText(doc: SiteDocument, language: string, key: string, value: string): SiteDocument {
    return { ...doc, texts: withText(doc.texts, language, key, value) };
}

export function addLanguage(doc: SiteDocument, language: string): SiteDocument {
    return doc.languages.includes(language) ? doc : { ...doc, languages: [...doc.languages, language] };
}

export function setPolicyField(doc: SiteDocument, field: 'retentionDays' | 'cookieName', value: string): SiteDocument {
    if (doc.policy === null) return doc;
    const policy = field === 'retentionDays' ? { ...doc.policy, retentionDays: Number.parseInt(value, 10) || 0 } : { ...doc.policy, cookieName: value };

    return { ...doc, policy };
}

export function setStyle(doc: SiteDocument, field: 'position' | 'layout' | 'theme' | 'accent', value: string): SiteDocument {
    return doc.policy === null ? doc : { ...doc, policy: { ...doc.policy, style: { ...doc.policy.style, [field]: value } } };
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

export function addService(doc: SiteDocument, provider: string): SiteDocument {
    const entry = doc.catalogue.find((c) => c.identifier === provider);
    if (entry === undefined || doc.services.some((s) => s.provider === provider)) return doc;
    const category = doc.categories.some((c) => c.identifier === entry.category) ? entry.category : (doc.categories[0]?.identifier ?? entry.category);
    const settings = Object.fromEntries(entry.requiredSettings.map((name) => [name, '']));
    const service: ServiceDto = { provider, category, settings, enabled: true };

    return { ...doc, services: [...doc.services, service] };
}

export function updateService(doc: SiteDocument, provider: string, change: Partial<ServiceDto>): SiteDocument {
    return { ...doc, services: doc.services.map((s) => (s.provider === provider ? { ...s, ...change } : s)) };
}

export function setServiceSetting(doc: SiteDocument, provider: string, name: string, value: string): SiteDocument {
    return { ...doc, services: doc.services.map((s) => (s.provider === provider ? { ...s, settings: { ...s.settings, [name]: value } } : s)) };
}

export function removeService(doc: SiteDocument, provider: string): SiteDocument {
    return { ...doc, services: doc.services.filter((s) => s.provider !== provider) };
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
export function toBody(doc: SiteDocument): Record<string, unknown> {
    return { policy: doc.policy, texts: doc.texts, categories: doc.categories, services: doc.services, cookies: doc.cookies };
}

export function isDirty(saved: SiteDocument | null, current: SiteDocument | null): boolean {
    return saved !== null && current !== null && JSON.stringify(toBody(saved)) !== JSON.stringify(toBody(current));
}

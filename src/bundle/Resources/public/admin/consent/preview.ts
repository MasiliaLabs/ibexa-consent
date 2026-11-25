import type { Category, ConsentConfig, CookieInfo, TextSlot, Texts } from '../../front/types/consent.types';
import { REQUIRED_TEXTS, setBannerText, setCategoryText, TEXT_KEYS } from './doc';
import type { ByLanguage, SiteDocument } from './types';

/**
 * What the preview of the admin draws: the configuration a visitor would get from the document being edited, and the way a text of
 * the banner or of the panel leads back to the field of the document that holds it. It mirrors what the server builds for the front
 * (Snapshot\SnapshotBuilder and Config\ConfigBuilder) for the categories, their cookies and the texts, and nothing else: the
 * document itself is never sent.
 */

/** The languages written from right to left (as Language\LanguageCodes on the server). */
const RTL = ['ar', 'he', 'fa', 'ur'];

export function isRtl(language: string): boolean {
    return RTL.includes(language);
}

/** The text of a language, else English, else the first one written: what the server's TextPicker gives a visitor. */
export function pickText(byLanguage: Record<string, string> | undefined, language: string): string {
    if (byLanguage === undefined) {
        return '';
    }

    return byLanguage[language] || byLanguage.en || Object.values(byLanguage).find((value) => value !== '') || '';
}

/** The key of a slot, as the preview writes it in `data-slot`: "text:title", "category:analytics:name". */
export function slotKey(slot: TextSlot): string {
    return slot.kind === 'text' ? `text:${slot.key}` : `category:${slot.id}:${slot.key}`;
}

export function parseSlotKey(key: string | undefined): TextSlot | null {
    if (key === undefined) {
        return null;
    }
    const [kind, ...rest] = key.split(':');
    if (kind === 'text' && rest.length === 1 && (TEXT_KEYS as readonly string[]).includes(rest[0])) {
        return { kind: 'text', key: rest[0] as keyof Texts };
    }
    const name = rest[rest.length - 1];
    if (kind === 'category' && rest.length >= 2 && (name === 'name' || name === 'description')) {
        return { kind: 'category', id: rest.slice(0, -1).join(':'), key: name };
    }

    return null;
}

/**
 * Where the server's validator reports a problem with a slot, most precise first (PolicyValidator): a text of the banner is
 * `texts.<language>.<key>`; the name of a category is `categories.<i>.texts.<language>.name` when a publication needs it in a language,
 * and `categories.<i>.texts` when it has no name at all. A description is never refused.
 */
export function slotProblemPaths(doc: SiteDocument, language: string, slot: TextSlot): string[] {
    if (slot.kind === 'text') {
        return [`texts.${language}.${slot.key}`];
    }
    const index = doc.categories.findIndex((c) => c.identifier === slot.id);

    return slot.key === 'name' && index !== -1 ? [`categories.${index}.texts.${language}.name`, `categories.${index}.texts`] : [];
}

/** The texts a policy cannot be published without: an empty one is shown as wrong before the server says so. */
export function isRequiredSlot(slot: TextSlot): boolean {
    return slot.kind === 'text' ? (REQUIRED_TEXTS as readonly string[]).includes(slot.key) : slot.key === 'name';
}

/** What the document holds for a slot, in a language ('' when nothing is written). */
export function slotValue(doc: SiteDocument, language: string, slot: TextSlot): string {
    if (slot.kind === 'text') {
        return doc.texts[language]?.[slot.key] ?? '';
    }

    return doc.categories.find((c) => c.identifier === slot.id)?.texts[language]?.[slot.key] ?? '';
}

/** The document with a slot written, in one language only. */
export function setSlot(doc: SiteDocument, language: string, slot: TextSlot, value: string): SiteDocument {
    return slot.kind === 'text' ? setBannerText(doc, language, slot.key, value) : setCategoryText(doc, slot.id, language, slot.key, value);
}

/** The cookies and the keys of the services of the site, and the cookies declared by hand, listed by category as the panel does. */
function cookiesByCategory(doc: SiteDocument, language: string): Record<string, CookieInfo[]> {
    const listed: Record<string, CookieInfo[]> = {};
    for (const service of doc.services) {
        const entry = doc.catalogue.find((c) => c.identifier === service.provider);
        if (entry === undefined || !service.enabled) {
            continue;
        }
        for (const pattern of [...entry.cookies, ...entry.storage]) {
            const detail = entry.details[pattern];
            (listed[service.category] ??= []).push({ name: pattern, provider: entry.label, purpose: pickText(detail?.purpose, language), expiry: pickText(detail?.expiry, language) });
        }
    }
    for (const cookie of doc.cookies) {
        const purposes: Record<string, string> = Object.fromEntries(Object.entries(cookie.texts as ByLanguage).map(([lang, texts]) => [lang, texts.description ?? '']));
        (listed[cookie.category] ??= []).push({ name: cookie.pattern, provider: cookie.provider ?? '', purpose: pickText(purposes, language), expiry: cookie.lifetime ?? '' });
    }

    return listed;
}

/**
 * The configuration of the banner for the document, in a language. A text that is not written yet is replaced by what
 * `placeholder(slot)` says, so that its place is drawn and can be clicked; the link to the policy is drawn even without an address.
 */
export function previewConfig(doc: SiteDocument, language: string, placeholder: (slot: TextSlot) => string): ConsentConfig | null {
    const policy = doc.policy;
    if (policy === null) {
        return null;
    }
    const written = doc.texts[language] ?? {};
    const texts: Record<string, string> = {};
    for (const key of TEXT_KEYS) {
        texts[key] = written[key] || placeholder({ kind: 'text', key });
    }
    texts.policy_url = written.policy_url || '#';

    const cookies = cookiesByCategory(doc, language);
    const categories: Category[] = doc.categories.map((category) => {
        const own = category.texts[language] ?? {};

        return {
            id: category.identifier,
            required: category.required,
            default: category.required || category.defaultEnabled,
            name: own.name || placeholder({ kind: 'category', id: category.identifier, key: 'name' }),
            description: own.description || placeholder({ kind: 'category', id: category.identifier, key: 'description' }),
            cookies: cookies[category.identifier] ?? [],
        };
    });

    return {
        site: doc.site.identifier,
        siteaccess: '',
        version: policy.version,
        cookieName: policy.cookieName,
        retentionDays: policy.retentionDays,
        cookieDomain: null,
        language,
        dir: isRtl(language) ? 'rtl' : 'ltr',
        texts: texts as unknown as Texts,
        style: { ...policy.style },
        categories,
        services: [],
        preview: true,
    };
}

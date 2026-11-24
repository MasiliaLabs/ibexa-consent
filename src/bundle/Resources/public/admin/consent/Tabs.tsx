import React, { useState } from 'react';

import { CheckboxField } from '@masilia-admin-kit/Checkbox';
import { DropdownField } from '@masilia-admin-kit/Dropdown';
import { TextField } from '@masilia-admin-kit/Field';
import { messageFor } from '@masilia-admin-kit/http';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { Notice } from '@masilia-admin-kit/Notice';
import {
    addCategory, addCookie, addService, canRemoveCategory, LAYOUTS, POSITIONS, THEMES, removeCategory, removeCookie, removeService, setBannerText,
    setCategoryDefault, setCategoryText, setCookieText, setPolicyField, setServiceSetting, setStyle, updateCookie, updateService,
} from './doc';
import { t } from './messages';
import type { LogEntry, SiteDocument } from './types';

export interface TabProps {
    doc: SiteDocument;
    language: string;
    problems: FieldProblem[];
    disabled: boolean;
    onChange: (doc: SiteDocument) => void;
}

const BANNER_KEYS = ['title', 'text', 'accept', 'reject', 'customize', 'save', 'manage', 'close', 'intro', 'required', 'overview', 'cookies_used', 'col_name', 'col_provider', 'col_purpose', 'col_expiry'] as const;
const REQUIRED_KEYS: readonly string[] = ['title', 'text', 'accept', 'reject'];

export function BannerTab({ doc, language, problems, disabled, onChange }: TabProps): React.ReactElement {
    const texts = doc.texts[language] ?? {};

    return (
        <div className="masilia-consent-form">
            {BANNER_KEYS.map((key) => (
                <TextField
                    key={`${language}-${key}`}
                    label={t(`text.${key}`)}
                    value={texts[key] ?? ''}
                    disabled={disabled}
                    required={REQUIRED_KEYS.includes(key)}
                    error={messageFor(problems, `texts.${language}.${key}`)}
                    onChange={(value) => onChange(setBannerText(doc, language, key, value))}
                />
            ))}
        </div>
    );
}

export function CategoriesTab({ doc, language, problems, disabled, onChange }: TabProps): React.ReactElement {
    const [name, setName] = useState('');

    return (
        <div className="masilia-consent-form">
            {doc.categories.map((category, index) => {
                const texts = category.texts[language] ?? {};
                const removable = canRemoveCategory(doc, category.identifier);

                return (
                    <fieldset className="masilia-consent-card" key={category.identifier}>
                        <legend><code>{category.identifier}</code></legend>
                        <TextField
                            label={t('cat.name')}
                            value={texts.name ?? ''}
                            disabled={disabled}
                            error={messageFor(problems, `categories.${index}.texts`)}
                            onChange={(value) => onChange(setCategoryText(doc, category.identifier, language, 'name', value))}
                        />
                        <TextField
                            label={t('cat.description')}
                            value={texts.description ?? ''}
                            disabled={disabled}
                            onChange={(value) => onChange(setCategoryText(doc, category.identifier, language, 'description', value))}
                        />
                        <CheckboxField
                            label={t('cat.default')}
                            checked={category.required || category.defaultEnabled}
                            disabled={disabled || category.required}
                            hint={category.required ? t('cat.required') : undefined}
                            onChange={(value) => onChange(setCategoryDefault(doc, category.identifier, value))}
                        />
                        {!category.required ? (
                            <button
                                type="button"
                                className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small"
                                disabled={disabled || !removable}
                                title={removable ? undefined : t('cat.in_use')}
                                onClick={() => onChange(removeCategory(doc, category.identifier))}
                            >
                                {t('cat.remove', { name: texts.name ?? category.identifier })}
                            </button>
                        ) : null}
                    </fieldset>
                );
            })}
            <div className="masilia-consent-add">
                <TextField label={t('cat.add')} value={name} placeholder={t('cat.add.placeholder')} disabled={disabled} onChange={setName} />
                <button
                    type="button"
                    className="btn ibexa-btn ibexa-btn--secondary"
                    disabled={disabled || name.trim() === ''}
                    onClick={() => { onChange(addCategory(doc, language, name.trim())); setName(''); }}
                >
                    {t('cat.add')}
                </button>
            </div>
        </div>
    );
}

export function ServicesTab({ doc, problems, disabled, onChange }: TabProps): React.ReactElement {
    const [choice, setChoice] = useState('');
    const available = doc.catalogue.filter((entry) => !doc.services.some((s) => s.provider === entry.identifier));
    const categories = doc.categories.map((c) => ({ value: c.identifier, label: c.texts[doc.languages[0]]?.name ?? c.identifier }));

    return (
        <div className="masilia-consent-form">
            {doc.services.length === 0 ? <Notice>{t('svc.none')}</Notice> : null}
            {doc.services.map((service, index) => {
                const entry = doc.catalogue.find((c) => c.identifier === service.provider);

                return (
                    <fieldset className="masilia-consent-card" key={service.provider}>
                        <legend>{entry?.label ?? service.provider}</legend>
                        <CheckboxField label={t('svc.enabled')} checked={service.enabled} disabled={disabled} onChange={(value) => onChange(updateService(doc, service.provider, { enabled: value }))} />
                        <DropdownField
                            label={t('svc.category')}
                            value={service.category}
                            options={categories}
                            disabled={disabled}
                            error={messageFor(problems, `services.${index}.category`)}
                            onChange={(value) => onChange(updateService(doc, service.provider, { category: value }))}
                        />
                        {(entry?.requiredSettings ?? []).map((name) => (
                            <TextField
                                key={name}
                                label={t('svc.setting', { name })}
                                value={service.settings[name] ?? ''}
                                disabled={disabled}
                                required
                                error={messageFor(problems, `services.${index}.settings`)}
                                onChange={(value) => onChange(setServiceSetting(doc, service.provider, name, value))}
                            />
                        ))}
                        {entry !== undefined && entry.cookies.length > 0 ? <p className="masilia-consent-muted">{t('svc.cookies', { list: entry.cookies.join(', ') })}</p> : null}
                        <button type="button" className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" disabled={disabled} onClick={() => onChange(removeService(doc, service.provider))}>
                            {t('svc.remove', { name: entry?.label ?? service.provider })}
                        </button>
                    </fieldset>
                );
            })}
            {available.length > 0 ? (
                <div className="masilia-consent-add">
                    <DropdownField
                        label={t('svc.add')}
                        value={choice}
                        options={available.map((entry) => ({ value: entry.identifier, label: entry.label }))}
                        emptyLabel={t('svc.choose')}
                        disabled={disabled}
                        onChange={setChoice}
                    />
                    <button type="button" className="btn ibexa-btn ibexa-btn--secondary" disabled={disabled || choice === ''} onClick={() => { onChange(addService(doc, choice)); setChoice(''); }}>
                        {t('svc.add')}
                    </button>
                </div>
            ) : null}
        </div>
    );
}

export function CookiesTab({ doc, language, problems, disabled, onChange }: TabProps): React.ReactElement {
    const [pattern, setPattern] = useState('');
    const categories = doc.categories.map((c) => ({ value: c.identifier, label: c.texts[language]?.name ?? c.identifier }));

    return (
        <div className="masilia-consent-form">
            {doc.cookies.length === 0 ? <Notice>{t('ck.empty')}</Notice> : null}
            {doc.cookies.map((cookie, index) => (
                <fieldset className="masilia-consent-card" key={cookie.pattern}>
                    <legend><code>{cookie.pattern}</code></legend>
                    <DropdownField
                        label={t('ck.category')}
                        value={cookie.category}
                        options={categories}
                        disabled={disabled}
                        error={messageFor(problems, `cookies.${index}.category`)}
                        onChange={(value) => onChange(updateCookie(doc, index, { category: value }))}
                    />
                    <TextField label={t('ck.provider')} value={cookie.provider ?? ''} disabled={disabled} onChange={(value) => onChange(updateCookie(doc, index, { provider: value === '' ? null : value }))} />
                    <TextField label={t('ck.lifetime')} value={cookie.lifetime ?? ''} disabled={disabled} onChange={(value) => onChange(updateCookie(doc, index, { lifetime: value === '' ? null : value }))} />
                    <TextField label={t('ck.description')} value={cookie.texts[language]?.description ?? ''} disabled={disabled} onChange={(value) => onChange(setCookieText(doc, index, language, value))} />
                    <button type="button" className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" disabled={disabled} onClick={() => onChange(removeCookie(doc, index))}>
                        {t('ck.remove', { name: cookie.pattern })}
                    </button>
                </fieldset>
            ))}
            <div className="masilia-consent-add">
                <TextField label={t('ck.add')} value={pattern} placeholder={t('ck.add.placeholder')} disabled={disabled} error={messageFor(problems, `cookies.${doc.cookies.length}.pattern`)} onChange={setPattern} />
                <button type="button" className="btn ibexa-btn ibexa-btn--secondary" disabled={disabled || pattern.trim() === ''} onClick={() => { onChange(addCookie(doc, pattern)); setPattern(''); }}>
                    {t('ck.add')}
                </button>
            </div>
        </div>
    );
}

export function StyleTab({ doc, problems, disabled, onChange }: TabProps): React.ReactElement {
    const policy = doc.policy;
    if (policy === null) {
        return <></>;
    }

    return (
        <div className="masilia-consent-form">
            <DropdownField
                label={t('style.position')}
                value={policy.style.position}
                options={POSITIONS.map((value) => ({ value, label: t(`pos.${value}`) }))}
                disabled={disabled}
                error={messageFor(problems, 'policy.style.position')}
                onChange={(value) => onChange(setStyle(doc, 'position', value))}
            />
            <DropdownField
                label={t('style.layout')}
                value={policy.style.layout}
                options={LAYOUTS.map((value) => ({ value, label: t(`layout.${value}`) }))}
                disabled={disabled}
                error={messageFor(problems, 'policy.style.layout')}
                onChange={(value) => onChange(setStyle(doc, 'layout', value))}
            />
            <DropdownField
                label={t('style.theme')}
                value={policy.style.theme}
                options={THEMES.map((value) => ({ value, label: t(`theme.${value}`) }))}
                disabled={disabled}
                error={messageFor(problems, 'policy.style.theme')}
                onChange={(value) => onChange(setStyle(doc, 'theme', value))}
            />
            <TextField
                label={t('style.accent')}
                value={policy.style.accent}
                placeholder="#1A56DB"
                hint={t('style.accent.hint')}
                disabled={disabled}
                error={messageFor(problems, 'policy.style.accent')}
                onChange={(value) => onChange(setStyle(doc, 'accent', value))}
            />
            <TextField
                label={t('style.retention')}
                type="number"
                min="1"
                max="730"
                value={String(policy.retentionDays)}
                hint={t('style.retention.hint')}
                disabled={disabled}
                error={messageFor(problems, 'policy.retentionDays')}
                onChange={(value) => onChange(setPolicyField(doc, 'retentionDays', value))}
            />
            <TextField
                label={t('style.cookie_name')}
                value={policy.cookieName}
                disabled={disabled}
                error={messageFor(problems, 'policy.cookieName')}
                onChange={(value) => onChange(setPolicyField(doc, 'cookieName', value))}
            />
            <Notice>{t('style.theme_hint')}</Notice>
        </div>
    );
}

export function LogTab({ entries }: { entries: LogEntry[] | null }): React.ReactElement {
    if (entries === null || entries.length === 0) {
        return <Notice role="status">{entries === null ? t('ui.loading') : t('log.empty')}</Notice>;
    }

    return (
        <table className="table ibexa-table masilia-consent-log">
            <thead>
                <tr>
                    <th>{t('log.date')}</th>
                    <th>{t('log.siteaccess')}</th>
                    <th>{t('log.version')}</th>
                    <th>{t('log.choices')}</th>
                    <th>{t('log.ip')}</th>
                </tr>
            </thead>
            <tbody>
                {entries.map((entry, index) => (
                    <tr key={`${entry.date}-${index}`}>
                        <td>{new Date(entry.date).toLocaleString()}</td>
                        <td>{entry.siteaccess}</td>
                        <td>{entry.version}</td>
                        <td>{Object.entries(entry.choices).map(([id, value]) => `${id}: ${value ? t('log.accepted') : t('log.refused')}`).join(', ')}</td>
                        <td>{entry.ip ?? ''}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

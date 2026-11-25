import React, { useState } from 'react';

import { CheckboxField } from '@masilia-admin-kit/Checkbox';
import { DropdownField } from '@masilia-admin-kit/Dropdown';
import { TextField } from '@masilia-admin-kit/Field';
import { messageFor } from '@masilia-admin-kit/http';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { IconButton } from '@masilia-admin-kit/IconButton';
import { Button, Tag } from '@masilia-admin-kit/ids';
import { Notice } from '@masilia-admin-kit/Notice';
import { Section } from '@masilia-admin-kit/Section';
import { DataTable, TableHeader } from '@masilia-admin-kit/Table';
import { CatalogueDialog } from './Catalogue';
import { InfoTip } from './InfoTip';
import type { Column } from '@masilia-admin-kit/Table';
import {
    addCategory, addCookie, addService, canRemoveCategory, categoryTone, incompleteLanguages, instanceName, REQUIRED_TEXTS, TEXT_KEYS, removeCategory, removeCookie, removeService, serviceKey, setBannerText,
    setCategoryDefault, setCategoryText, setCookieText, setServiceSetting, updateCookie, updateService,
} from './doc';
import { t } from './messages';
import { StatTile } from '@masilia-admin-kit/StatTile';
import type { LogEntry, SiteDocument, StatsData } from './types';

export interface TabProps {
    doc: SiteDocument;
    language: string;
    problems: FieldProblem[];
    disabled: boolean;
    onChange: (doc: SiteDocument) => void;
    onLanguage: (language: string) => void;
}

/** The name of a language in the language of the admin: "French (fr)". */
function languageLabel(code: string): string {
    try {
        const name = new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'language' }).of(code);

        return name !== undefined && name !== code ? `${name} (${code})` : code;
    } catch {
        return code;
    }
}

/**
 * The language the texts of the tab are written in, among the languages of the site. It leads the tab, as the toolbar of a tab does on
 * the AI settings page. A site with one language only says which.
 */
export function LanguageSelect({ doc, language, onLanguage }: Pick<TabProps, 'doc' | 'language' | 'onLanguage'>): React.ReactElement {
    const incomplete = incompleteLanguages(doc);

    return doc.languages.length > 1 ? (
        <DropdownField label={t('lang.label')} value={language} options={doc.languages.map((code) => ({ value: code, label: incomplete.includes(code) ? `${languageLabel(code)} — ${t('lang.incomplete')}` : languageLabel(code) }))} onChange={onLanguage} />
    ) : (
        <Tag type={incomplete.includes(language) ? 'warning' : 'neutral'} size="small">{incomplete.includes(language) ? `${languageLabel(language)} — ${t('lang.incomplete')}` : languageLabel(language)}</Tag>
    );
}

function LanguageBar({ doc, language, onLanguage }: Pick<TabProps, 'doc' | 'language' | 'onLanguage'>): React.ReactElement {
    return (
        <div className="masilia-consent-toolbar">
            <LanguageSelect doc={doc} language={language} onLanguage={onLanguage} />
        </div>
    );
}

/** A section opens by itself when one of its fields has a problem to show. */
export function hasProblem(problems: FieldProblem[], prefix: string): boolean {
    return problems.some((problem) => problem.path === prefix || problem.path.startsWith(`${prefix}.`));
}

/** The title of a section, as the AI settings page writes one: the name, tags, then a muted summary. */
function Title({ name, children, summary, tip }: { name: string; children?: React.ReactNode; summary?: string; tip?: string }): React.ReactElement {
    return (
        <span className="masilia-consent-title">
            <strong>{name}</strong>
            {children}
            {tip !== undefined && tip !== '' ? <InfoTip text={tip} focusable={false} /> : null}
            {summary !== undefined && summary !== '' ? <span className="masilia-consent-muted">{summary}</span> : null}
        </span>
    );
}

/** Every text of the banner and of the panel as a form: what the preview cannot reach by keyboard, and where the validator's problems show. */
export function TextsForm({ doc, language, problems, disabled, onChange }: Omit<TabProps, 'onLanguage'>): React.ReactElement {
    const texts = doc.texts[language] ?? {};

    return (
        <div className="masilia-consent-form">
            {TEXT_KEYS.map((key) => (
                <TextField
                    key={`${language}-${key}`}
                    label={t(`text.${key}`)}
                    value={texts[key] ?? ''}
                    disabled={disabled}
                    required={(REQUIRED_TEXTS as readonly string[]).includes(key)}
                    error={messageFor(problems, `texts.${language}.${key}`)}
                    onChange={(value) => onChange(setBannerText(doc, language, key, value))}
                />
            ))}
        </div>
    );
}

export function CategoriesTab({ doc, language, problems, disabled, onChange, onLanguage }: TabProps): React.ReactElement {
    const [name, setName] = useState('');

    return (
        <div className="masilia-consent-form">
            <LanguageBar doc={doc} language={language} onLanguage={onLanguage} />
            <TableHeader
                headline={t('tab.categories')}
                count={doc.categories.length}
                actions={(
                    <>
                        <input
                            className="ibexa-input ibexa-input--text form-control masilia-consent-inline-input"
                            value={name}
                            placeholder={t('cat.add.placeholder')}
                            aria-label={t('cat.add')}
                            disabled={disabled}
                            onChange={(event) => setName(event.target.value)}
                        />
                        <Button type="secondary" size="small" icon="add" disabled={disabled || name.trim() === ''} onClick={() => { onChange(addCategory(doc, language, name.trim())); setName(''); }}>
                            {t('cat.add')}
                        </Button>
                    </>
                )}
            />
            {doc.categories.map((category, index) => {
                const texts = category.texts[language] ?? {};
                const label = texts.name ?? category.identifier;
                const removable = canRemoveCategory(doc, category.identifier);

                return (
                    <Section
                        key={category.identifier}
                        open={hasProblem(problems, `categories.${index}`)}
                        title={(
                            <Title name={label} summary={category.identifier}>
                                {category.required ? <Tag type="info" size="small">{t('cat.required.tag')}</Tag> : null}
                                {!category.required && category.defaultEnabled ? <Tag type="neutral" size="small">{t('cat.default')}</Tag> : null}
                            </Title>
                        )}
                    >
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
                            <div className="masilia-consent-row-actions">
                                <IconButton icon="trash" label={removable ? t('cat.remove', { name: label }) : t('cat.in_use')} disabled={disabled || !removable} onClick={() => onChange(removeCategory(doc, category.identifier))} />
                            </div>
                        ) : null}
                    </Section>
                );
            })}
        </div>
    );
}

export function ServicesTab({ doc, problems, disabled, onChange }: TabProps): React.ReactElement {
    const [adding, setAdding] = useState(false);
    const categories = doc.categories.map((c) => ({ value: c.identifier, label: c.texts[doc.languages[0]]?.name ?? c.identifier }));

    return (
        <div className="masilia-consent-form">
            <TableHeader
                headline={t('tab.services')}
                count={doc.services.length}
                actions={<Button type="secondary" size="small" icon="add" disabled={disabled} onClick={() => setAdding(true)}>{t('svc.add')}</Button>}
            />
            {adding ? <CatalogueDialog doc={doc} onAdd={(provider, instance) => onChange(addService(doc, provider, instance))} onClose={() => setAdding(false)} /> : null}
            {doc.services.length === 0 ? <Notice>{t('svc.none')}</Notice> : null}
            {doc.services.map((service, index) => {
                const entry = doc.catalogue.find((c) => c.identifier === service.provider);
                const base = entry?.label ?? service.provider;
                const label = service.instance === '' ? base : `${base} · ${service.instance}`;
                const key = serviceKey(service);
                const category = categories.find((c) => c.value === service.category)?.label ?? service.category;

                return (
                    <Section
                        key={key}
                        open={hasProblem(problems, `services.${index}`)}
                        title={(
                            <Title
                                name={label}
                                tip={entry !== undefined && entry.cookies.length > 0 ? t('svc.cookies', { list: entry.cookies.join(', ') }) : ''}
                            >
                                <Tag type={categoryTone(service.category)} size="small">{category}</Tag>
                                {!service.enabled ? <Tag type="warning" size="small">{t('svc.off')}</Tag> : null}
                            </Title>
                        )}
                    >
                        <CheckboxField label={t('svc.enabled')} checked={service.enabled} disabled={disabled} onChange={(value) => onChange(updateService(doc, key, { enabled: value }))} />
                        <DropdownField
                            label={t('svc.category')}
                            value={service.category}
                            options={categories}
                            disabled={disabled}
                            error={messageFor(problems, `services.${index}.category`)}
                            onChange={(value) => onChange(updateService(doc, key, { category: value }))}
                        />
                        {(entry?.requiredSettings ?? []).map((setting) => (
                            <TextField
                                key={setting}
                                label={t('svc.setting', { name: setting })}
                                value={service.settings[setting] ?? ''}
                                disabled={disabled}
                                required
                                error={messageFor(problems, `services.${index}.settings`)}
                                onChange={(value) => onChange(setServiceSetting(doc, key, setting, value))}
                            />
                        ))}
                        <div className="masilia-consent-row-actions">
                            <IconButton icon="trash" label={t('svc.remove', { name: label })} disabled={disabled} onClick={() => onChange(removeService(doc, key))} />
                        </div>
                    </Section>
                );
            })}
        </div>
    );
}

export function CookiesTab({ doc, language, problems, disabled, onChange, onLanguage }: TabProps): React.ReactElement {
    const [pattern, setPattern] = useState('');
    const categories = doc.categories.map((c) => ({ value: c.identifier, label: c.texts[language]?.name ?? c.identifier }));

    return (
        <div className="masilia-consent-form">
            <LanguageBar doc={doc} language={language} onLanguage={onLanguage} />
            <TableHeader
                headline={t('tab.cookies')}
                count={doc.cookies.length}
                actions={(
                    <>
                        <input
                            className="ibexa-input ibexa-input--text form-control masilia-consent-inline-input"
                            value={pattern}
                            placeholder={t('ck.add.placeholder')}
                            aria-label={t('ck.add')}
                            disabled={disabled}
                            onChange={(event) => setPattern(event.target.value)}
                        />
                        <Button type="secondary" size="small" icon="add" disabled={disabled || pattern.trim() === ''} onClick={() => { onChange(addCookie(doc, pattern)); setPattern(''); }}>
                            {t('ck.add')}
                        </Button>
                    </>
                )}
            />
            {doc.cookies.length === 0 ? <Notice>{t('ck.empty')}</Notice> : null}
            {doc.cookies.map((cookie, index) => (
                <Section
                    key={cookie.pattern}
                    open={hasProblem(problems, `cookies.${index}`)}
                    title={(
                        <Title name={cookie.pattern} summary={[cookie.provider, cookie.lifetime].filter(Boolean).join(' · ')}>
                            <Tag type={categoryTone(cookie.category)} size="small">{categories.find((c) => c.value === cookie.category)?.label ?? cookie.category}</Tag>
                        </Title>
                    )}
                >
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
                    <div className="masilia-consent-row-actions">
                        <IconButton icon="trash" label={t('ck.remove', { name: cookie.pattern })} disabled={disabled} onClick={() => onChange(removeCookie(doc, index))} />
                    </div>
                </Section>
            ))}
        </div>
    );
}

export function LogTab({ entries }: { entries: LogEntry[] | null }): React.ReactElement {
    const columns: Column<LogEntry>[] = [
        { key: 'date', header: t('log.date'), render: (entry) => new Date(entry.date).toLocaleString() },
        { key: 'siteaccess', header: t('log.siteaccess'), render: (entry) => entry.siteaccess },
        { key: 'version', header: t('log.version'), render: (entry) => entry.version },
        { key: 'action', header: t('log.action'), render: (entry) => t(`log.action.${entry.action}`) },
        {
            key: 'choices',
            header: t('log.choices'),
            render: (entry) => Object.entries(entry.choices).map(([id, value]) => (
                <Tag key={id} type={value ? 'success' : 'neutral'} size="small">{`${id}: ${value ? t('log.accepted') : t('log.refused')}`}</Tag>
            )),
        },
        { key: 'ip', header: t('log.ip'), render: (entry) => entry.ip ?? '' },
    ];

    return (
        <div className="masilia-consent-form masilia-consent-form--wide">
            <TableHeader headline={t('tab.log')} count={entries?.length} />
            {entries === null ? (
                <Notice role="status">{t('ui.loading')}</Notice>
            ) : (
                <DataTable columns={columns} rows={entries} rowKey={(entry) => `${entry.date}-${entry.siteaccess}-${entry.ip ?? ''}`} empty={{ info: t('log.empty') }} label={t('tab.log')} />
            )}
        </div>
    );
}

/** What the visitors chose: the number of choices, the rate of acceptance of each category, and the choices of each day. The counts hold no trace of a visitor. */
export function StatsTab({ doc, language, stats, days, onDays }: { doc: SiteDocument; language: string; stats: StatsData | null; days: number; onDays: (days: number) => void }): React.ReactElement {
    if (stats === null) {
        return <Notice role="status">{t('ui.loading')}</Notice>;
    }
    const name = (id: string): string => doc.categories.find((c) => c.identifier === id)?.texts[language]?.name ?? id;
    const columns: Column<StatsData['categories'][number]>[] = [
        { key: 'category', header: t('stats.category'), render: (row) => name(row.id) },
        { key: 'accepted', header: t('stats.accepted'), render: (row) => row.accepted },
        { key: 'refused', header: t('stats.refused'), render: (row) => row.refused },
        { key: 'rate', header: t('stats.rate'), render: (row) => (
            <span className="masilia-consent-rate"><span className="masilia-consent-rate__bar"><span style={{ width: `${row.rate}%` }} /></span>{row.rate}%</span>
        ) },
    ];
    const peak = Math.max(1, ...stats.days.map((d) => d.decisions));

    return (
        <div className="masilia-consent-form masilia-consent-form--wide">
            <TableHeader
                headline={t('tab.stats')}
                notice={t('stats.period', { days: stats.days.length })}
                actions={(
                    <DropdownField
                        label={t('stats.days')}
                        hideLabel
                        value={String(days)}
                        options={[30, 90].map((value) => ({ value: String(value), label: t('stats.period', { days: value }) }))}
                        onChange={(value) => onDays(Number(value))}
                    />
                )}
            />
            <div className="masilia-consent-tiles">
                <StatTile value={stats.decisions} label={t('stats.decisions')} />
                {stats.categories.map((category) => <StatTile key={category.id} value={`${category.rate}%`} label={`${name(category.id)} · ${t('stats.rate')}`} />)}
            </div>
            {stats.decisions === 0 ? <Notice>{t('stats.empty')}</Notice> : null}
            <DataTable columns={columns} rows={stats.categories} rowKey={(row) => row.id} empty={{ info: t('stats.empty') }} label={t('tab.stats')} />
            <TableHeader plain headline={t('stats.days')} />
            <div className="masilia-consent-days" role="img" aria-label={t('stats.days')}>
                {stats.days.map((d) => (
                    <span key={d.day} className="masilia-consent-days__bar" title={`${d.day}: ${d.decisions}`}>
                        <span style={{ height: `${(d.decisions / peak) * 100}%` }} />
                    </span>
                ))}
            </div>
        </div>
    );
}

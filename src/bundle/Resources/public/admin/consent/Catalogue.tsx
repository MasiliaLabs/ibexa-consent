import React, { useMemo, useState } from 'react';

import { Dialog } from '@masilia-admin-kit/Dialog';
import { Button, Tag } from '@masilia-admin-kit/ids';
import { Notice } from '@masilia-admin-kit/Notice';
import { SearchInput } from '@masilia-admin-kit/SearchInput';
import { categoryTone, filterCatalogue, instanceName } from './doc';
import { InfoTip } from './InfoTip';
import { t } from './messages';
import type { SiteDocument } from './types';

interface CatalogueDialogProps {
    doc: SiteDocument;
    onAdd: (provider: string, instance: string) => void;
    onClose: () => void;
}

/** The services a site can add, in a window: a search (name or cookie), a filter by category, and for each one what it sets and a button to add it. */
export function CatalogueDialog({ doc, onAdd, onClose }: CatalogueDialogProps): React.ReactElement {
    const [query, setQuery] = useState('');
    const [category, setCategory] = useState('');
    const [names, setNames] = useState<Record<string, string>>({});
    const found = useMemo(() => filterCatalogue(doc, query, category), [doc, query, category]);
    const categories = [...new Set(doc.catalogue.map((entry) => entry.category))];

    return (
        <Dialog title={t('catalogue.title')} variant="panel" onClose={onClose} closeLabel={t('catalogue.close')}>
            <div className="masilia-consent-catalogue">
                <SearchInput value={query} onChange={setQuery} placeholder={t('catalogue.search')} clearLabel={t('catalogue.clear')} />
                <div className="masilia-consent-catalogue__filters" role="group" aria-label={t('svc.category')}>
                    <Button type={category === '' ? 'primary' : 'secondary'} size="small" extraAria={{ 'aria-pressed': category === '' }} onClick={() => setCategory('')}>{t('catalogue.all')}</Button>
                    {categories.map((id) => (
                        <Button key={id} type={category === id ? 'primary' : 'secondary'} size="small" extraAria={{ 'aria-pressed': category === id }} onClick={() => setCategory(id)}>{id}</Button>
                    ))}
                </div>
                {found.length === 0 ? <Notice role="status">{t('catalogue.empty')}</Notice> : null}
                <ul className="masilia-consent-catalogue__list">
                    {found.map((entry) => {
                        const name = names[entry.identifier] ?? '';
                        const taken = entry.multiple && doc.services.some((s) => s.provider === entry.identifier && s.instance === instanceName(name));
                        const ready = !entry.multiple || (instanceName(name) !== '' && !taken);

                        return (
                            <li key={entry.identifier} className="masilia-consent-catalogue__item">
                                <div className="masilia-consent-catalogue__what">
                                    <div className="masilia-consent-catalogue__head">
                                        <strong>{entry.label}</strong>
                                        <Tag type={categoryTone(entry.category)} size="small">{entry.category}</Tag>
                                        {entry.cookies.length > 0 ? <InfoTip text={t('svc.cookies', { list: entry.cookies.join(', ') })} /> : null}
                                    </div>
                                </div>
                                {entry.multiple ? (
                                    <input
                                        className="ibexa-input ibexa-input--text form-control masilia-consent-inline-input"
                                        value={name}
                                        placeholder={t('svc.instance.placeholder')}
                                        aria-label={`${t('svc.instance')} (${entry.label})`}
                                        onChange={(event) => setNames({ ...names, [entry.identifier]: event.target.value })}
                                    />
                                ) : null}
                                <Button type="secondary" size="small" icon="add" disabled={!ready} onClick={() => { onAdd(entry.identifier, name); onClose(); }}>{t('catalogue.add')}</Button>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </Dialog>
    );
}

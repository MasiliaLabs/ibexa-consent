import React, { useCallback, useEffect, useMemo, useState } from 'react';

import { AssetsProvider, TranslatorProvider } from '@masilia-admin-kit/ids';
import { ConfirmDialog } from '@masilia-admin-kit/ConfirmDialog';
import { DropdownField } from '@masilia-admin-kit/Dropdown';
import { TextField } from '@masilia-admin-kit/Field';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { iconPath } from '@masilia-admin-kit/icons';
import { notify } from '@masilia-admin-kit/notify';
import { Notice } from '@masilia-admin-kit/Notice';
import { Spinner } from '@masilia-admin-kit/Spinner';
import { Tabs } from '@masilia-admin-kit/Tabs';
import { apiBase, createApi } from './api';
import { addLanguage, isDirty } from './doc';
import { t } from './messages';
import { BannerTab, CategoriesTab, CookiesTab, LogTab, ServicesTab, StyleTab } from './Tabs';
import type { LogEntry, SiteDocument, SitesData } from './types';

interface ConsentAppProps {
    /** The address of the `sites` route of the API, as the page's siteaccess builds it */
    sitesUrl: string;
}

/** The cookies page: pick a site among the ones of this admin, edit its policy by tab, save, publish. */
export function ConsentApp({ sitesUrl }: ConsentAppProps): React.ReactElement {
    const api = useMemo(() => createApi((input, init) => window.fetch(input, init), t('ui.failed'), apiBase(sitesUrl)), [sitesUrl]);
    const [sites, setSites] = useState<SitesData | null>(null);
    const [siteId, setSiteId] = useState('');
    const [saved, setSaved] = useState<SiteDocument | null>(null);
    const [doc, setDoc] = useState<SiteDocument | null>(null);
    const [problems, setProblems] = useState<FieldProblem[]>([]);
    const [tab, setTab] = useState('banner');
    const [language, setLanguage] = useState('');
    const [newLanguage, setNewLanguage] = useState('');
    const [adding, setAdding] = useState(false);
    const [entries, setEntries] = useState<LogEntry[] | null>(null);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [busy, setBusy] = useState(false);
    const [confirming, setConfirming] = useState(false);

    const show = useCallback((next: SiteDocument): void => {
        setSaved(next);
        setDoc(next);
        setProblems([]);
        setLanguage((current) => (next.languages.includes(current) ? current : (next.languages[0] ?? '')));
    }, []);

    useEffect(() => {
        void api.sites().then((result) => {
            if (result.ok) {
                setSites(result.data);
                setSiteId(result.data.sites[0]?.identifier ?? '');
            } else {
                setFailed(true);
            }
            setLoading(false);
        });
    }, [api]);

    useEffect(() => {
        if (siteId === '') {
            return;
        }
        setEntries(null);
        void api.read(siteId).then((result) => (result.ok ? show(result.data) : setFailed(true)));
    }, [api, siteId, show]);

    useEffect(() => {
        if (tab === 'log' && siteId !== '' && saved?.exists === true) {
            void api.log(siteId).then((result) => setEntries(result.ok ? result.data.entries : []));
        }
    }, [api, tab, siteId, saved?.exists]);

    const run = async (action: () => Promise<{ ok: true; data: SiteDocument } | { ok: false; message: string; problems: FieldProblem[] }>, flash: string): Promise<void> => {
        setBusy(true);
        const result = await action();
        setBusy(false);
        if (result.ok) {
            show(result.data);
            notify('success', flash);
        } else {
            setProblems(result.problems);
            notify('error', result.message);
        }
    };

    if (loading) {
        return <p role="status"><Spinner label={t('ui.loading')} /> {t('ui.loading')}</p>;
    }
    if (failed || sites === null) {
        return <p className="ibexa-alert ibexa-alert--error" role="alert">{t('ui.load_failed')}</p>;
    }
    if (sites.sites.length === 0) {
        return <Notice>{t('ui.no_sites')}</Notice>;
    }

    const canManage = sites.canManage;
    const dirty = isDirty(saved, doc);
    const policy = doc?.policy ?? null;
    const tabProps = doc === null ? null : { doc, language, problems, disabled: !canManage || busy, onChange: setDoc };

    return (
        <TranslatorProvider value={{ trans: (id) => t(id) }}>
            <AssetsProvider value={{ getIconPath: iconPath }}>
                <div className="masilia-consent-react">
                    <Notice>{t('ui.intro')}</Notice>
                    {sites.sites.length > 1 ? (
                        <DropdownField label={t('site.label')} value={siteId} options={sites.sites.map((s) => ({ value: s.identifier, label: s.name }))} onChange={setSiteId} />
                    ) : (
                        <p><strong>{sites.sites[0].name}</strong></p>
                    )}
                    {doc !== null && !doc.exists ? (
                        <div className="masilia-consent-empty">
                            <Notice role="status">{t('policy.none')}</Notice>
                            {canManage ? (
                                <button type="button" className="btn ibexa-btn ibexa-btn--primary" disabled={busy} onClick={() => void run(() => api.init(siteId), t('policy.created'))}>
                                    {t('policy.create')}
                                </button>
                            ) : null}
                        </div>
                    ) : null}
                    {doc !== null && doc.exists && policy !== null && tabProps !== null ? (
                        <>
                            <p className="masilia-consent-status" role="status">
                                {policy.status === 'published' ? t('status.published', { version: policy.version }) : t('status.draft')}
                                {dirty ? ` · ${t('action.unsaved')}` : ''}
                            </p>
                            <div className="masilia-consent-language">
                                <DropdownField label={t('lang.label')} value={language} options={doc.languages.map((l) => ({ value: l, label: l }))} onChange={setLanguage} />
                                {canManage && !adding ? (
                                    <button type="button" className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" onClick={() => setAdding(true)}>
                                        {t('lang.add')}
                                    </button>
                                ) : null}
                                {canManage && adding ? (
                                    <>
                                        <TextField label={t('lang.add')} value={newLanguage} hint={t('lang.add.hint')} autoFocus onChange={setNewLanguage} />
                                        <button
                                            type="button"
                                            className="btn ibexa-btn ibexa-btn--secondary"
                                            disabled={!/^[a-z]{2,3}$/.test(newLanguage)}
                                            onClick={() => { setDoc(addLanguage(doc, newLanguage)); setLanguage(newLanguage); setNewLanguage(''); setAdding(false); }}
                                        >
                                            {t('lang.add')}
                                        </button>
                                        <button type="button" className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" onClick={() => { setAdding(false); setNewLanguage(''); }}>
                                            {t('action.cancel')}
                                        </button>
                                    </>
                                ) : null}
                            </div>
                            <Tabs
                                label={t('tab.label')}
                                active={tab}
                                onChange={setTab}
                                tabs={[
                                    { id: 'banner', label: t('tab.banner'), content: <BannerTab {...tabProps} /> },
                                    { id: 'categories', label: t('tab.categories'), content: <CategoriesTab {...tabProps} /> },
                                    { id: 'services', label: t('tab.services'), content: <ServicesTab {...tabProps} /> },
                                    { id: 'cookies', label: t('tab.cookies'), content: <CookiesTab {...tabProps} /> },
                                    { id: 'style', label: t('tab.style'), content: <StyleTab {...tabProps} /> },
                                    { id: 'log', label: t('tab.log'), content: <LogTab entries={entries} /> },
                                ]}
                            />
                            {canManage ? (
                                <div className="masilia-consent-actions">
                                    <button type="button" className="btn ibexa-btn ibexa-btn--primary" disabled={busy || !dirty} onClick={() => void run(() => api.save(doc), t('flash.saved'))}>
                                        {busy ? t('action.saving') : t('action.save')}
                                    </button>
                                    <button type="button" className="btn ibexa-btn ibexa-btn--secondary" disabled={busy || dirty} title={dirty ? t('publish.unsaved') : undefined} onClick={() => setConfirming(true)}>
                                        {t('action.publish')}
                                    </button>
                                </div>
                            ) : null}
                        </>
                    ) : null}
                    {confirming ? (
                        <ConfirmDialog
                            title={t('publish.title')}
                            confirmLabel={t('action.publish')}
                            cancelLabel={t('action.cancel')}
                            busy={busy}
                            onCancel={() => setConfirming(false)}
                            onConfirm={() => { setConfirming(false); void run(() => api.publish(siteId), t('flash.published')); }}
                        >
                            {policy?.status === 'published' ? t('publish.again') : t('publish.first')}
                        </ConfirmDialog>
                    ) : null}
                </div>
            </AssetsProvider>
        </TranslatorProvider>
    );
}

import React, { useCallback, useEffect, useMemo, useState } from 'react';

import { ConfirmDialog } from '@masilia-admin-kit/ConfirmDialog';
import { DropdownField } from '@masilia-admin-kit/Dropdown';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { iconPath } from '@masilia-admin-kit/icons';
import { AssetsProvider, Button, Tag, TranslatorProvider } from '@masilia-admin-kit/ids';
import { notify } from '@masilia-admin-kit/notify';
import { Notice } from '@masilia-admin-kit/Notice';
import { Spinner } from '@masilia-admin-kit/Spinner';
import { TableHeader } from '@masilia-admin-kit/Table';
import { Tabs } from '@masilia-admin-kit/Tabs';
import { apiBase, createApi } from './api';
import { isDirty } from './doc';
import { t } from './messages';
import { BannerTab, CategoriesTab, CookiesTab, LogTab, ServicesTab, StyleTab } from './Tabs';
import type { LogEntry, SiteDocument, SitesData } from './types';

interface ConsentAppProps {
    /** The address of the `sites` route of the API, as the page's siteaccess builds it */
    sitesUrl: string;
}

/**
 * The cookies page, laid out as the AI settings page: a header with the state of the policy and its actions, then the tabs (the one
 * card of the page), whose repeated items are sections. An editor picks a site among the ones of this admin.
 */
export function ConsentApp({ sitesUrl }: ConsentAppProps): React.ReactElement {
    const api = useMemo(() => createApi((input, init) => window.fetch(input, init), t('ui.failed'), apiBase(sitesUrl)), [sitesUrl]);
    const [sites, setSites] = useState<SitesData | null>(null);
    const [siteId, setSiteId] = useState('');
    const [saved, setSaved] = useState<SiteDocument | null>(null);
    const [doc, setDoc] = useState<SiteDocument | null>(null);
    const [problems, setProblems] = useState<FieldProblem[]>([]);
    const [tab, setTab] = useState('banner');
    const [language, setLanguage] = useState('');
    const [entries, setEntries] = useState<LogEntry[] | null>(null);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [busy, setBusy] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [discarding, setDiscarding] = useState(false);
    const [publishProblems, setPublishProblems] = useState<FieldProblem[]>([]);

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

    const run = async (action: () => Promise<{ ok: true; data: SiteDocument } | { ok: false; message: string; problems: FieldProblem[] }>, flash: string, publishing = false): Promise<void> => {
        setBusy(true);
        const result = await action();
        setBusy(false);
        if (result.ok) {
            show(result.data);
            setPublishProblems([]);
            notify('success', flash);
        } else {
            setProblems(result.problems);
            setPublishProblems(publishing ? result.problems : []);
            notify('error', result.message);
        }
    };

    if (loading) {
        return <p role="status"><Spinner label={t('ui.loading')} /> {t('ui.loading')}</p>;
    }
    if (failed || sites === null) {
        return <div className="ibexa-alert ibexa-alert--error" role="alert">{t('ui.load_failed')}</div>;
    }
    if (sites.sites.length === 0) {
        return <Notice>{t('ui.no_sites')}</Notice>;
    }

    const canManage = sites.canManage;
    const dirty = isDirty(saved, doc);
    const policy = doc?.policy ?? null;
    const siteName = doc?.site.name ?? sites.sites[0].name;
    const tabProps = doc === null ? null : { doc, language, problems, disabled: !canManage || busy, onChange: setDoc, onLanguage: setLanguage };

    const published = doc?.published ?? null;
    const changed = published?.hasChanges === true;
    const state = policy === null
        ? null
        : published === null
            ? <Tag type="warning" size="small">{t('status.draft')}</Tag>
            : (
                <>
                    <Tag type="success" size="small">{t('status.published', { version: published.version })}</Tag>
                    {changed ? <Tag type="warning" size="small">{t('status.changes')}</Tag> : null}
                </>
            );
    // Publishing asks nothing of a policy whose working copy is what is live already.
    const nothingToPublish = published !== null && !changed;

    return (
        <TranslatorProvider value={{ trans: (id) => t(id) }}>
            <AssetsProvider value={{ getIconPath: iconPath }}>
              <div className="masilia-consent-react">
                {sites.sites.length > 1 ? (
                    <DropdownField label={t('site.label')} value={siteId} options={sites.sites.map((s) => ({ value: s.identifier, label: s.name }))} onChange={setSiteId} />
                ) : null}
                <section aria-label={siteName}>
                    <TableHeader
                        plain
                        headline={siteName}
                        notice={dirty ? `${t('ui.intro')} · ${t('action.unsaved')}` : t('ui.intro')}
                        actions={(
                            <>
                                {state}
                                {canManage && doc !== null && !doc.exists ? (
                                    <Button type="primary" size="small" disabled={busy} onClick={() => void run(() => api.init(siteId), t('policy.created'))}>{t('policy.create')}</Button>
                                ) : null}
                                {doc !== null && doc.exists ? doc.previews.map((preview) => (
                                    <a key={preview.language} className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" href={preview.url} target="_blank" rel="noopener noreferrer">
                                        {t('action.preview', { language: preview.language })}
                                    </a>
                                )) : null}
                                {canManage && doc !== null && doc.exists ? (
                                    <>
                                        {published !== null && changed ? (
                                            <Button type="tertiary" size="small" disabled={busy} onClick={() => setDiscarding(true)}>{t('action.discard')}</Button>
                                        ) : null}
                                        <Button type="secondary" size="small" disabled={busy || !dirty} onClick={() => doc !== null && void run(() => api.save(doc), t('flash.saved'))}>
                                            {busy ? t('action.saving') : t('action.save')}
                                        </Button>
                                        <Button type="primary" size="small" disabled={busy || dirty || nothingToPublish} title={dirty ? t('publish.unsaved') : nothingToPublish ? t('publish.nothing') : undefined} onClick={() => setConfirming(true)}>
                                            {t('action.publish')}
                                        </Button>
                                    </>
                                ) : null}
                            </>
                        )}
                    />
                    {doc !== null && !doc.exists ? <Notice role="status">{t('policy.none')}</Notice> : null}
                    {publishProblems.length > 0 ? (
                        <div className="ibexa-alert ibexa-alert--error" role="alert">
                            <strong>{t('publish.cannot')}</strong>
                            <ul>{publishProblems.map((problem) => <li key={`${problem.path}-${problem.message}`}><code>{problem.path}</code> {problem.message}</li>)}</ul>
                        </div>
                    ) : null}
                </section>
                {doc !== null && doc.exists && tabProps !== null ? (
                    <>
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
                    </>
                ) : null}
                {discarding ? (
                    <ConfirmDialog
                        title={t('discard.title')}
                        confirmLabel={t('action.discard')}
                        cancelLabel={t('action.cancel')}
                        danger
                        busy={busy}
                        onCancel={() => setDiscarding(false)}
                        onConfirm={() => { setDiscarding(false); void run(() => api.discard(siteId), t('flash.discarded')); }}
                    >
                        {t('discard.body')}
                    </ConfirmDialog>
                ) : null}
                {confirming ? (
                    <ConfirmDialog
                        title={t('publish.title')}
                        confirmLabel={t('action.publish')}
                        cancelLabel={t('action.cancel')}
                        busy={busy}
                        onCancel={() => setConfirming(false)}
                        onConfirm={() => { setConfirming(false); void run(() => api.publish(siteId), t('flash.published'), true); }}
                    >
                        {policy?.status === 'published' ? t('publish.again') : t('publish.first')}
                    </ConfirmDialog>
                ) : null}
              </div>
            </AssetsProvider>
        </TranslatorProvider>
    );
}
